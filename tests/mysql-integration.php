<?php
// Run only on a dedicated, migrated test database with APP_ENV=testing and DB_DATABASE=business_test.
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use App\Services\Operations;
if(!app()->environment('testing') || config('database.default')!=='mysql' || config('database.connections.mysql.database')!=='business_test') throw new RuntimeException('Use APP_ENV=testing and dedicated MySQL database business_test.');
function verify($condition,$message){if(!$condition)throw new RuntimeException($message);}
DB::beginTransaction();
try {
    $now=now();$tag=bin2hex(random_bytes(6));
    $user=DB::table('users')->insertGetId(['name'=>'Test','email'=>"$tag@example.test",'password'=>password_hash('test-password',PASSWORD_DEFAULT),'role'=>'owner','created_at'=>$now,'updated_at'=>$now]);
    $customer=DB::table('customers')->insertGetId(['name'=>'Test','email'=>"c$tag@example.test",'created_at'=>$now,'updated_at'=>$now]);
    $a=DB::table('products')->insertGetId(['name'=>'A','sku'=>"a$tag",'price_cents'=>1000,'stock'=>3,'created_at'=>$now,'updated_at'=>$now]);
    $b=DB::table('products')->insertGetId(['name'=>'B','sku'=>"b$tag",'price_cents'=>500,'stock'=>1,'created_at'=>$now,'updated_at'=>$now]);
    $ops=app(Operations::class);
    try{$ops->invoice($user,$customer,[['product_id'=>$a,'quantity'=>1],['product_id'=>$b,'quantity'=>2]]);throw new RuntimeException('Expected stock rejection');}catch(DomainException){}
    verify((int)DB::table('products')->where('id',$a)->value('stock')===3,'Stock rollback failed');
    $id=$ops->invoice($user,$customer,[['product_id'=>$a,'quantity'=>2],['product_id'=>$b,'quantity'=>1]]);
    verify((int)DB::table('invoices')->where('id',$id)->value('total_cents')===2500,'Invoice total incorrect');
    verify((int)DB::table('products')->where('id',$a)->value('stock')===1,'Stock not deducted');
    $ops->pay($user,$id,1000,'cash');$ops->pay($user,$id,1500,'bank');
    try{$ops->pay($user,$id,1,'cash');throw new RuntimeException('Expected payment rejection');}catch(DomainException){}
    verify((int)DB::table('payments')->where('invoice_id',$id)->sum('amount_cents')===2500,'Payment balance incorrect');
    verify(DB::table('activity_logs')->where('user_id',$user)->count()===3,'Activity logs missing');
    echo "MySQL integration checks passed.\n";
}finally{DB::rollBack();}
