<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('custom_orders', 'order_kind')) {
                $table->string('order_kind', 20)->default('lengkap')->after('invoice');
            }
            if (! Schema::hasColumn('custom_orders', 'unit')) {
                $table->string('unit', 20)->default('pcs')->after('qty');
            }
            if (! Schema::hasColumn('custom_orders', 'items')) {
                $table->json('items')->nullable()->after('players');
            }
        });
    }

    public function down(): void
    {
        Schema::table('custom_orders', function (Blueprint $table) {
            $table->dropColumn(['order_kind', 'unit', 'items']);
        });
    }
};