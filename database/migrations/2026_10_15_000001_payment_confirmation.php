<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Konfirmasi pembayaran QRIS/transfer manual, transaksi menunggu/batal, pengaturan pembayaran.
// Aman dijalankan berulang. Transaksi lama otomatis berstatus "paid".
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('sales', 'status')) {
            Schema::table('sales', function (Blueprint $t) {
                $t->string('status', 20)->default('paid');          // paid | pending | void
                $t->string('ref', 40)->nullable();                  // referensi pembayaran (4 digit terakhir)
                $t->unsignedInteger('unique_code')->default(0);     // kode unik transfer
                $t->unsignedInteger('pay_amount')->nullable();      // nominal yang masuk (total + kode unik)
                $t->timestamp('confirmed_at')->nullable();
                $t->unsignedBigInteger('confirmed_by')->nullable();
                $t->timestamp('voided_at')->nullable();
                $t->unsignedBigInteger('voided_by')->nullable();
                $t->string('void_reason', 200)->nullable();
            });
        }
        if (! Schema::hasColumn('order_payments', 'reference')) {
            Schema::table('order_payments', fn (Blueprint $t) => $t->string('reference', 40)->nullable());
        }
        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $t) {
                $t->id();
                $t->string('key', 60)->unique();
                $t->text('value')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void {}
};
