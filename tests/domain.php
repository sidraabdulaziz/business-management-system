<?php
require __DIR__.'/../app/Services/Rules.php';
use App\Services\Rules;
$n=0;
function check($got,$expected){global $n;if($got!==$expected)throw new RuntimeException('Mismatch: '.var_export($got,true));$n++;}
function rejects(callable $fn){global $n;try{$fn();}catch(DomainException){$n++;return;}throw new RuntimeException('Expected rejection');}
check(Rules::cents('0'),0);check(Rules::cents('12.3'),1230);check(Rules::cents('0.01'),1);check(Rules::cents('9999999.99'),999999999);
foreach(['-1','1e3','1.234','10000000',' 12','1.','00.1'] as $s)rejects(fn()=>Rules::cents($s));
check(Rules::quantities([['product_id'=>5,'quantity'=>2],['product_id'=>2,'quantity'=>3]]),[2=>3,5=>2]);
rejects(fn()=>Rules::quantities([]));rejects(fn()=>Rules::quantities([['product_id'=>1,'quantity'=>1],['product_id'=>1,'quantity'=>2]]));rejects(fn()=>Rules::quantities([['product_id'=>1,'quantity'=>0]]));rejects(fn()=>Rules::quantities([['product_id'=>1]]));
check(Rules::lineTotal(1299,3,4),3897);rejects(fn()=>Rules::lineTotal(1299,5,4));rejects(fn()=>Rules::lineTotal(-1,1,2));
check(Rules::balance(1000,400),600);check(Rules::balance(1000,1000),0);rejects(fn()=>Rules::balance(1000,1001));
Rules::payment(1000,400,600);$n++;rejects(fn()=>Rules::payment(1000,400,601));rejects(fn()=>Rules::payment(1000,400,0));
check(Rules::csvCell('=1+1'),"'=1+1");check(Rules::csvCell(' +1'),"' +1");check(Rules::csvCell('Northline'),'Northline');
echo "$n domain checks passed.\n";
