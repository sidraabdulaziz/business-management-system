<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\{Rules,Operations};
use DomainException;
class BusinessController {
    private function amount(string $s, bool $positive=true): int {
        try { $n=Rules::cents($s); if ($positive && $n===0) throw new DomainException('Amount must be positive.'); return $n; }
        catch(DomainException $e) { throw ValidationException::withMessages(['amount'=>$e->getMessage()]); }
    }
    private function attempt(callable $fn) {
        try { return $fn(); } catch(DomainException $e) { throw ValidationException::withMessages(['operation'=>$e->getMessage()]); }
    }
    private function invoiceQuery() {
        return DB::table('invoices as i')->join('customers as c','c.id','=','i.customer_id')
            ->leftJoinSub(DB::table('payments')->selectRaw('invoice_id, SUM(amount_cents) AS paid')->groupBy('invoice_id'),'p','p.invoice_id','=','i.id')
            ->select('i.*','c.name as customer')->selectRaw('COALESCE(p.paid, 0) AS paid');
    }
    private function metrics(bool $owner): array {
        $sales=(int)DB::table('invoices')->sum('total_cents'); $paid=(int)DB::table('payments')->sum('amount_cents');
        return ['sales'=>$sales,'paid'=>$paid,'outstanding'=>$sales-$paid,'customers'=>DB::table('customers')->count(), 'low'=>DB::table('products')->where('stock','<=',5)->count(),'expenses'=>$owner?(int)DB::table('expenses')->sum('amount_cents'):null];
    }
    public function dashboard(Request $r) {
        $owner=$r->user()->isOwner(); $m=$this->metrics($owner);
        $recent=$this->invoiceQuery()->orderByDesc('i.id')->limit(6)->get();
        $stock=DB::table('products')->where('stock','<=',5)->orderBy('stock')->limit(5)->get();
        $days=[]; for($i=6;$i>=0;$i--) { $day=now()->subDays($i); $days[]=['label'=>$day->format('D'),'sales'=>(int)DB::table('invoices')->whereBetween('created_at',[$day->copy()->startOfDay(),$day->copy()->endOfDay()])->sum('total_cents')]; }
        return view('dashboard',compact('m','recent','stock','days'));
    }
    private function search(Request $r): string { $value=$r->query('q',''); return is_string($value) ? substr(trim($value),0,100) : ''; }
    public function customers(Request $r) {
        $q=$this->search($r); $rows=DB::table('customers')->when($q!=='',fn($b)=>$b->where(fn($s)=>$s->where('name','like',"%$q%")->orWhere('email','like',"%$q%")))->orderByDesc('id')->paginate(15)->withQueryString();
        return view('records',['type'=>'customers','rows'=>$rows,'q'=>$q]);
    }
    public function addCustomer(Request $r) {
        $v=$r->validate(['name'=>'required|string|max:120','email'=>'required|email:rfc|max:190|unique:customers,email','phone'=>'nullable|string|max:40']);
        DB::transaction(function() use($v,$r){$id=DB::table('customers')->insertGetId($v+['created_at'=>now(),'updated_at'=>now()]); Operations::log($r->user()->id,'Customer created','Customer #'.$id);});
        return back()->with('status','Customer added.');
    }
    public function products(Request $r) {
        $q=$this->search($r); $rows=DB::table('products')->when($q!=='',fn($b)=>$b->where(fn($s)=>$s->where('name','like',"%$q%")->orWhere('sku','like',"%$q%")))->when($r->query('low')==='1',fn($b)=>$b->where('stock','<=',5))->orderByDesc('id')->paginate(15)->withQueryString();
        return view('records',['type'=>'products','rows'=>$rows,'q'=>$q]);
    }
    public function addProduct(Request $r) {
        $v=$r->validate(['name'=>'required|string|max:120','sku'=>'required|string|max:40|unique:products,sku','price'=>'required|string|max:12','stock'=>'required|integer|min:0|max:1000000']); $price=$this->amount($v['price']); unset($v['price']);
        DB::transaction(function()use($v,$price,$r){$id=DB::table('products')->insertGetId($v+['price_cents'=>$price,'created_at'=>now(),'updated_at'=>now()]);Operations::log($r->user()->id,'Product created','Product #'.$id);});
        return back()->with('status','Product added.');
    }
    public function restock(Request $r,int $id) {
        $v=$r->validate(['quantity'=>'required|integer|min:1|max:1000000']);
        DB::transaction(function()use($r,$id,$v){$p=DB::table('products')->where('id',$id)->lockForUpdate()->first(); abort_unless($p,404); if($p->stock+$v['quantity']>1000000) throw ValidationException::withMessages(['quantity'=>'Stock limit exceeded.']); DB::table('products')->where('id',$id)->increment('stock',$v['quantity'],['updated_at'=>now()]);Operations::log($r->user()->id,'Stock received','Product #'.$id.' +'.$v['quantity']);});
        return back()->with('status','Stock received.');
    }
    public function invoices(Request $r) {
        $q=$this->search($r); $filter=$r->query('status','all'); $query=$this->invoiceQuery()->when($q!=='',fn($b)=>$b->where('c.name','like',"%$q%"));
        if($filter==='open') $query->whereRaw('i.total_cents > COALESCE(p.paid,0)'); elseif($filter==='paid') $query->whereRaw('i.total_cents = COALESCE(p.paid,0)');
        $rows=$query->orderByDesc('i.id')->paginate(15)->withQueryString(); return view('invoices',compact('rows','q','filter'));
    }
    public function newInvoice() { return view('new-invoice',['customers'=>DB::table('customers')->orderBy('name')->get(),'products'=>DB::table('products')->where('stock','>',0)->orderBy('name')->get()]); }
    public function addInvoice(Request $r,Operations $ops) {
        $v=$r->validate(['customer_id'=>'required|integer|exists:customers,id','lines'=>'required|array|max:10','lines.*.product_id'=>'nullable|integer|min:1','lines.*.quantity'=>'nullable|integer|min:1|max:1000']);
        $lines=array_values(array_filter($v['lines'],fn($l)=>!empty($l['product_id'])||!empty($l['quantity'])));
        $id=$this->attempt(fn()=>$ops->invoice($r->user()->id,(int)$v['customer_id'],$lines)); return redirect('/invoices/'.$id)->with('status','Invoice created.');
    }
    public function invoice(int $id) {
        $invoice=$this->invoiceQuery()->where('i.id',$id)->first(); abort_unless($invoice,404);
        return view('invoice',['invoice'=>$invoice,'items'=>DB::table('invoice_items')->where('invoice_id',$id)->get(),'payments'=>DB::table('payments')->where('invoice_id',$id)->orderByDesc('id')->get()]);
    }
    public function pay(Request $r,int $id,Operations $ops) {
        $v=$r->validate(['amount'=>'required|string|max:12','method'=>'required|in:cash,bank,card']); $amount=$this->amount($v['amount']); $this->attempt(fn()=>$ops->pay($r->user()->id,$id,$amount,$v['method'])); return back()->with('status','Payment recorded.');
    }
    public function expenses(Request $r) {
        $q=$this->search($r); $rows=DB::table('expenses')->when($q!=='',fn($b)=>$b->where('description','like',"%$q%"))->orderByDesc('spent_on')->orderByDesc('id')->paginate(15)->withQueryString(); return view('records',['type'=>'expenses','rows'=>$rows,'q'=>$q]);
    }
    public function addExpense(Request $r) {
        $v=$r->validate(['description'=>'required|string|max:180','category'=>'required|in:Rent,Utilities,Supplies,Transport,Other','amount'=>'required|string|max:12','spent_on'=>'required|date_format:Y-m-d|before_or_equal:today']); $amount=$this->amount($v['amount']); unset($v['amount']);
        DB::transaction(function()use($r,$v,$amount){$id=DB::table('expenses')->insertGetId($v+['amount_cents'=>$amount,'user_id'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);Operations::log($r->user()->id,'Expense recorded','Expense #'.$id);}); return back()->with('status','Expense recorded.');
    }
    private function period(Request $r): array { $v=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d|after_or_equal:from']); $from=$v['from']??now()->startOfMonth()->toDateString(); $to=$v['to']??now()->toDateString(); if($from>$to) throw ValidationException::withMessages(['to'=>'End date must follow start date.']); return [$from,$to]; }
    public function reports(Request $r) {
        [$from,$to]=$this->period($r); $range=[$from.' 00:00:00',$to.' 23:59:59'];
        $sales=(int)DB::table('invoices')->whereBetween('created_at',$range)->sum('total_cents'); $paid=(int)DB::table('payments')->whereBetween('created_at',$range)->sum('amount_cents'); $expenses=(int)DB::table('expenses')->whereBetween('spent_on',[$from,$to])->sum('amount_cents');
        $rows=$this->invoiceQuery()->whereBetween('i.created_at',$range)->orderByDesc('i.id')->paginate(15)->withQueryString(); return view('reports',compact('from','to','sales','paid','expenses','rows'));
    }
    public function export(Request $r) {
        [$from,$to]=$this->period($r); $query=$this->invoiceQuery()->whereBetween('i.created_at',[$from.' 00:00:00',$to.' 23:59:59'])->orderBy('i.id');
        return response()->streamDownload(function()use($query){$f=fopen('php://output','w'); fputcsv($f,['Invoice','Customer','Issued','Total USD','Paid USD (all time)','Outstanding USD'],',','"',''); foreach($query->cursor() as $i) fputcsv($f,[$i->id,Rules::csvCell($i->customer),$i->created_at,number_format($i->total_cents/100,2,'.',''),number_format($i->paid/100,2,'.',''),number_format(($i->total_cents-$i->paid)/100,2,'.','')],',','"',''); fclose($f);},'invoices-'.$from.'-'.$to.'.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
    }
    public function activity() { $rows=DB::table('activity_logs as a')->join('users as u','u.id','=','a.user_id')->select('a.*','u.name')->orderByDesc('a.id')->paginate(20); return view('records',['type'=>'activity','rows'=>$rows,'q'=>'']); }
}
