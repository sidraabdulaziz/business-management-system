<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Services\Operations;
use RuntimeException;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        if (!app()->environment('local')) throw new RuntimeException('Demo seeding is local only.');
        $owner=DB::table('users')->where('role','owner')->first();
        if (!$owner || DB::table('customers')->exists() || DB::table('products')->exists() || DB::table('invoices')->exists() || DB::table('expenses')->exists()) throw new RuntimeException('Create an owner first and use an empty business database.');
        DB::transaction(function()use($owner){
            $now=now();$customers=[];$products=[];
            foreach(['Northline Studio','Atlas & Co.','Harbor Office','Fieldwork Design','Woven Supply'] as $i=>$name) $customers[]=DB::table('customers')->insertGetId(['name'=>$name,'email'=>'customer'.($i+1).'@example.test','phone'=>null,'created_at'=>$now,'updated_at'=>$now]);
            foreach([['Desk organizer','DSK-01',4800,17],['Task lamp','LMP-02',12900,16],['Notebook set','NTB-03',2400,22],['Monitor stand','MON-04',8900,12],['Cable kit','CBL-05',1800,5]] as [$name,$sku,$price,$stock]) $products[]=DB::table('products')->insertGetId(['name'=>$name,'sku'=>$sku,'price_cents'=>$price,'stock'=>$stock,'created_at'=>$now,'updated_at'=>$now]);
            $ops=app(Operations::class);
            foreach([[0,0,8,6,38400],[1,1,5,4,30000],[2,2,10,3,24000],[3,3,8,2,0],[4,4,2,1,3600],[0,1,6,0,40000]] as [$customer,$product,$qty,$days,$paid]) {
                $id=$ops->invoice($owner->id,$customers[$customer],[['product_id'=>$products[$product],'quantity'=>$qty]]);
                $date=$now->copy()->subDays($days); DB::table('invoices')->where('id',$id)->update(['created_at'=>$date,'updated_at'=>$date]);
                if($paid>0){$ops->pay($owner->id,$id,$paid,'bank');DB::table('payments')->where('invoice_id',$id)->update(['created_at'=>$date,'updated_at'=>$date]);}
            }
            DB::table('expenses')->insert(['user_id'=>$owner->id,'description'=>'Workspace supplies','category'=>'Supplies','amount_cents'=>12500,'spent_on'=>$now->toDateString(),'created_at'=>$now,'updated_at'=>$now]);
        });
    }
}
