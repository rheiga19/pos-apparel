<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id(); $t->string('name')->unique(); $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id(); $t->foreignId('category_id')->constrained();
            $t->string('name'); $t->boolean('active')->default(true); $t->timestamps();
        });
        Schema::create('variants', function (Blueprint $t) {
            $t->id(); $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('size'); $t->string('sku')->unique();
            $t->unsignedInteger('stock')->default(0);
            $t->unsignedInteger('buy_price')->default(0);
            $t->unsignedInteger('sell_price')->default(0);
            $t->unsignedInteger('min_stock')->default(3);
            $t->unique(['product_id', 'size']); $t->timestamps();
        });
        Schema::create('sales', function (Blueprint $t) {
            $t->id(); $t->string('invoice')->unique(); $t->foreignId('user_id')->constrained();
            $t->unsignedInteger('subtotal'); $t->unsignedInteger('discount')->default(0);
            $t->unsignedInteger('total'); $t->unsignedInteger('paid');
            $t->string('method')->default('cash'); $t->timestamps();
        });
        Schema::create('sale_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained();
            $t->unsignedInteger('qty'); $t->unsignedInteger('sell_price'); $t->unsignedInteger('buy_price');
            $t->timestamps();
        });
        Schema::create('purchases', function (Blueprint $t) {
            $t->id(); $t->string('supplier'); $t->foreignId('user_id')->constrained();
            $t->date('date'); $t->unsignedInteger('total'); $t->text('note')->nullable(); $t->timestamps();
        });
        Schema::create('purchase_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained();
            $t->unsignedInteger('qty'); $t->unsignedInteger('buy_price'); $t->timestamps();
        });
        Schema::create('custom_orders', function (Blueprint $t) {
            $t->id(); $t->string('invoice')->unique(); $t->foreignId('user_id')->constrained();
            $t->string('customer_name'); $t->string('customer_phone')->nullable();
            $t->string('product'); $t->string('print_type')->default('DTF');
            $t->string('print_size')->nullable(); $t->string('print_position')->nullable();
            $t->json('sizes'); $t->unsignedInteger('qty'); $t->unsignedInteger('price_per_pcs');
            $t->unsignedInteger('discount')->default(0); $t->unsignedInteger('total');
            $t->date('deadline')->nullable(); $t->string('design_file')->nullable();
            $t->string('status')->default('baru'); $t->text('note')->nullable(); $t->timestamps();
        });
        Schema::create('order_payments', function (Blueprint $t) {
            $t->id(); $t->foreignId('custom_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained(); $t->unsignedInteger('amount');
            $t->string('type')->default('dp'); $t->string('method')->default('cash'); $t->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['order_payments','custom_orders','purchase_items','purchases','sale_items','sales','variants','products','categories'] as $t) Schema::dropIfExists($t);
    }
};
