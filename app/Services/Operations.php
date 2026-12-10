<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use DomainException;
class Operations {
    public static function log(int $user,string $action,string $detail): void {
        DB::table('activity_logs')->insert(['user_id'=>$user,'action'=>$action,'detail'=>$detail,'created_at'=>now()]);
    }
    public function invoice(int $user,int $customer,array $lines): int {
        $quantities=Rules::quantities($lines);
        return DB::transaction(function() use($user,$customer,$quantities) {
            if (!DB::table('customers')->where('id',$customer)->exists()) throw new DomainException('Customer not found.');
            $items=[]; $total=0;
            foreach($quantities as $id=>$qty) {
                $p=DB::table('products')->where('id',$id)->lockForUpdate()->first();
                if (!$p) throw new DomainException('Product not found.');
                $total+=Rules::lineTotal((int)$p->price_cents,$qty,(int)$p->stock);
                $items[]=['product_id'=>$id,'product_name'=>$p->name,'quantity'=>$qty,'unit_price_cents'=>$p->price_cents];
                DB::table('products')->where('id',$id)->decrement('stock',$qty,['updated_at'=>now()]);
            }
            $invoice=DB::table('invoices')->insertGetId(['customer_id'=>$customer,'user_id'=>$user,'total_cents'=>$total,'created_at'=>now(),'updated_at'=>now()]);
            foreach($items as $item) DB::table('invoice_items')->insert($item+['invoice_id'=>$invoice]);
            self::log($user,'Invoice created','Invoice #'.$invoice);
            return $invoice;
        },3);
    }
    public function pay(int $user,int $invoice,int $amount,string $method): void {
        if (!in_array($method,['cash','bank','card'],true)) throw new DomainException('Invalid payment method.');
        DB::transaction(function() use($user,$invoice,$amount,$method) {
            $record=DB::table('invoices')->where('id',$invoice)->lockForUpdate()->first();
            if (!$record) throw new DomainException('Invoice not found.');
            $paid=(int)DB::table('payments')->where('invoice_id',$invoice)->sum('amount_cents');
            Rules::payment((int)$record->total_cents,$paid,$amount);
            DB::table('payments')->insert(['invoice_id'=>$invoice,'user_id'=>$user,'amount_cents'=>$amount,'method'=>$method,'created_at'=>now(),'updated_at'=>now()]);
            self::log($user,'Payment recorded','Invoice #'.$invoice);
        },3);
    }
}
