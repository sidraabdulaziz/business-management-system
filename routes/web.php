<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SessionController as Session;
use App\Http\Controllers\BusinessController as Business;
Route::middleware('guest')->group(function(){
    Route::get('/login',[Session::class,'create'])->name('login');
    Route::post('/login',[Session::class,'store'])->middleware('throttle:5,1');
});
Route::middleware('auth')->group(function(){
    Route::post('/logout',[Session::class,'destroy']);
    Route::get('/',[Business::class,'dashboard']);
    Route::get('/customers',[Business::class,'customers']); Route::post('/customers',[Business::class,'addCustomer']);
    Route::get('/products',[Business::class,'products']); Route::post('/products',[Business::class,'addProduct']);
    Route::post('/products/{id}/stock',[Business::class,'restock'])->whereNumber('id');
    Route::get('/invoices',[Business::class,'invoices']); Route::get('/invoices/create',[Business::class,'newInvoice']);
    Route::post('/invoices',[Business::class,'addInvoice']);
    Route::get('/invoices/{id}',[Business::class,'invoice'])->whereNumber('id');
    Route::post('/invoices/{id}/payments',[Business::class,'pay'])->whereNumber('id');
    Route::middleware('owner')->group(function(){
        Route::get('/expenses',[Business::class,'expenses']); Route::post('/expenses',[Business::class,'addExpense']);
        Route::get('/reports',[Business::class,'reports']); Route::get('/reports/export',[Business::class,'export']);
        Route::get('/activity',[Business::class,'activity']);
    });
});
