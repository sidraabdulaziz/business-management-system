<?php
namespace App\Services;
use DomainException;
final class Rules {
    public static function cents(string $amount): int {
        if (!preg_match('/\A(?:0|[1-9][0-9]{0,6})(?:\.([0-9]{1,2}))?\z/', $amount)) throw new DomainException('Enter a valid amount with up to two decimal places.');
        [$whole,$fraction] = array_pad(explode('.', $amount, 2),2,'');
        return (int)$whole * 100 + (int)str_pad($fraction,2,'0');
    }
    public static function quantities(array $lines): array {
        if (!$lines || count($lines)>10) throw new DomainException('Add one to ten line items.');
        $out=[];
        foreach($lines as $line) {
            $id=filter_var($line['product_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $qty=filter_var($line['quantity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000]]);
            if ($id===false || $qty===false || isset($out[$id])) throw new DomainException('Each product must be unique with quantity from 1 to 1000.');
            $out[$id]=$qty;
        }
        ksort($out,SORT_NUMERIC); return $out;
    }
    public static function balance(int $total, int $paid): int {
        if ($total<0 || $paid<0 || $paid>$total) throw new DomainException('Invalid invoice balance.');
        return $total-$paid;
    }
    public static function payment(int $total,int $paid,int $amount): void {
        if ($amount<=0 || $amount>self::balance($total,$paid)) throw new DomainException('Payment must be positive and cannot exceed the outstanding balance.');
    }
    public static function lineTotal(int $price,int $quantity,int $stock): int {
        if ($price<0 || $price>999999999 || $quantity<1 || $quantity>1000 || $quantity>$stock) throw new DomainException('Invalid line item or insufficient stock.');
        return $price*$quantity;
    }
    public static function csvCell(string $value): string {
        return preg_match('/\A[\x00-\x20]*[=+\-@]/',$value) || preg_match('/\A[\t\r\n]/',$value) ? "'".$value : $value;
    }
}
