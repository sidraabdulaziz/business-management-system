<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('users', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id(); $t->string('name'); $t->string('email')->unique(); $t->string('password');
            $t->enum('role',['owner','staff']); $t->rememberToken(); $t->timestamps();
        });
        Schema::create('customers', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id(); $t->string('name',120); $t->string('email',190)->unique(); $t->string('phone',40)->nullable(); $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id(); $t->string('sku',40)->unique(); $t->string('name',120); $t->unsignedBigInteger('price_cents'); $t->unsignedInteger('stock'); $t->timestamps();
        });
        Schema::create('invoices', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id(); $t->foreignId('customer_id')->constrained()->restrictOnDelete(); $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('total_cents'); $t->timestamps(); $t->index('created_at');
        });
        Schema::create('invoice_items', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id(); $t->foreignId('invoice_id')->constrained()->restrictOnDelete(); $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->string('product_name',120); $t->unsignedInteger('quantity'); $t->unsignedBigInteger('unit_price_cents'); $t->unique(['invoice_id','product_id']);
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id(); $t->foreignId('invoice_id')->constrained()->restrictOnDelete(); $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('amount_cents'); $t->enum('method',['cash','bank','card']); $t->timestamps(); $t->index('created_at');
        });
        Schema::create('expenses', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id(); $t->foreignId('user_id')->constrained()->restrictOnDelete(); $t->string('description',180); $t->string('category',40);
            $t->unsignedBigInteger('amount_cents'); $t->date('spent_on')->index(); $t->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id(); $t->foreignId('user_id')->constrained()->restrictOnDelete(); $t->string('action',60); $t->string('detail',240); $t->timestamp('created_at')->index();
        });
    }
    public function down(): void {
        foreach (['activity_logs','expenses','payments','invoice_items','invoices','products','customers','users'] as $table) Schema::dropIfExists($table);
    }
};
