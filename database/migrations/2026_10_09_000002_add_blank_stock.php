<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Versi aman: hanya membuat tabel/kolom yang belum ada.
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('blanks')) {
            Schema::create('blanks', function (Blueprint $t) {
                $t->id();
                $t->string('name', 120);
                $t->string('size', 20);
                $t->unsignedInteger('stock')->default(0);
                $t->unsignedInteger('buy_price')->default(0);
                $t->unique(['name', 'size']);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('purchase_blank_items')) {
            Schema::create('purchase_blank_items', function (Blueprint $t) {
                $t->id();
                $t->foreignId('purchase_id')->constrained()->cascadeOnDelete();
                $t->foreignId('blank_id')->constrained('blanks');
                $t->unsignedInteger('qty');
                $t->unsignedInteger('buy_price');
                $t->timestamps();
            });
        }
        if (! Schema::hasColumn('custom_orders', 'blank_name')) {
            Schema::table('custom_orders', fn (Blueprint $t) => $t->string('blank_name', 120)->nullable());
        }
        if (! Schema::hasColumn('custom_orders', 'material_cost')) {
            Schema::table('custom_orders', fn (Blueprint $t) => $t->unsignedInteger('material_cost')->default(0));
        }
    }
    public function down(): void {}
};
