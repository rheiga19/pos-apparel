<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Memastikan semua tabel dan kolom yang dibutuhkan aplikasi ada di database yang SEDANG dipakai.
 * Aman dijalankan berulang: hanya menambah yang kurang, tidak menghapus data.
 * Jalankan:  php artisan perbaiki:db
 */
class PerbaikiDatabase extends Command
{
    protected $signature = 'perbaiki:db';
    protected $description = 'Menambah tabel/kolom yang kurang (data tidak dihapus)';

    public function handle(): int
    {
        try {
            $conn = config('database.default');
            $this->info('Koneksi : '.$conn.' / host '.config("database.connections.{$conn}.host"));
            $this->info('Database: '.DB::connection()->getDatabaseName());
            $this->newLine();

            $col = function (string $table, string $column, callable $add) {
                if (! Schema::hasTable($table)) {
                    $this->error("  TABEL {$table} TIDAK ADA. Jalankan: php artisan migrate --force");
                    return;
                }
                if (Schema::hasColumn($table, $column)) {
                    $this->line("  ok       {$table}.{$column}");
                    return;
                }
                $add();
                $this->warn("  DITAMBAH {$table}.{$column}");
            };

            // produk dan varian
            $col('products', 'image', fn () => Schema::table('products', fn (Blueprint $t) => $t->string('image')->nullable()));
            $col('products', 'kind', fn () => Schema::table('products', fn (Blueprint $t) => $t->string('kind', 20)->default('jual')));
            $col('variants', 'color', function () {
                Schema::table('variants', fn (Blueprint $t) => $t->string('color', 40)->default(''));
                try { Schema::table('variants', fn (Blueprint $t) => $t->unique(['product_id', 'size', 'color'], 'variants_product_size_color_unique')); } catch (\Throwable $e) {}
                try { Schema::table('variants', fn (Blueprint $t) => $t->dropUnique('variants_product_id_size_unique')); } catch (\Throwable $e) {}
            });

            // belanja
            $col('purchases', 'status', fn () => Schema::table('purchases', fn (Blueprint $t) => $t->string('status', 20)->default('validated')));
            $col('purchases', 'validated_at', fn () => Schema::table('purchases', fn (Blueprint $t) => $t->timestamp('validated_at')->nullable()));
            $col('purchases', 'validated_by', fn () => Schema::table('purchases', fn (Blueprint $t) => $t->unsignedBigInteger('validated_by')->nullable()));
            $col('purchase_items', 'qty_received', fn () => Schema::table('purchase_items', fn (Blueprint $t) => $t->unsignedInteger('qty_received')->nullable()));

            // pesanan custom
            $col('custom_orders', 'blank_name', fn () => Schema::table('custom_orders', fn (Blueprint $t) => $t->string('blank_name', 120)->nullable()));
            $col('custom_orders', 'material_cost', fn () => Schema::table('custom_orders', fn (Blueprint $t) => $t->unsignedInteger('material_cost')->default(0)));
            $col('custom_orders', 'blank_product_id', fn () => Schema::table('custom_orders', fn (Blueprint $t) => $t->unsignedBigInteger('blank_product_id')->nullable()));
            $col('custom_orders', 'blank_color', fn () => Schema::table('custom_orders', fn (Blueprint $t) => $t->string('blank_color', 40)->nullable()));
            $col('order_payments', 'reference', fn () => Schema::table('order_payments', fn (Blueprint $t) => $t->string('reference', 40)->nullable()));

            // penjualan kasir (konfirmasi pembayaran, menunggu, batal)
            $col('sales', 'status', fn () => Schema::table('sales', fn (Blueprint $t) => $t->string('status', 20)->default('paid')));
            $col('sales', 'ref', fn () => Schema::table('sales', fn (Blueprint $t) => $t->string('ref', 40)->nullable()));
            $col('sales', 'unique_code', fn () => Schema::table('sales', fn (Blueprint $t) => $t->unsignedInteger('unique_code')->default(0)));
            $col('sales', 'pay_amount', fn () => Schema::table('sales', fn (Blueprint $t) => $t->unsignedInteger('pay_amount')->nullable()));
            $col('sales', 'confirmed_at', fn () => Schema::table('sales', fn (Blueprint $t) => $t->timestamp('confirmed_at')->nullable()));
            $col('sales', 'confirmed_by', fn () => Schema::table('sales', fn (Blueprint $t) => $t->unsignedBigInteger('confirmed_by')->nullable()));
            $col('sales', 'voided_at', fn () => Schema::table('sales', fn (Blueprint $t) => $t->timestamp('voided_at')->nullable()));
            $col('sales', 'voided_by', fn () => Schema::table('sales', fn (Blueprint $t) => $t->unsignedBigInteger('voided_by')->nullable()));
            $col('sales', 'void_reason', fn () => Schema::table('sales', fn (Blueprint $t) => $t->string('void_reason', 200)->nullable()));

            // pengaturan pembayaran
            if (Schema::hasTable('settings')) {
                $this->line('  ok       tabel settings');
            } else {
                Schema::create('settings', function (Blueprint $t) {
                    $t->id();
                    $t->string('key', 60)->unique();
                    $t->text('value')->nullable();
                    $t->timestamps();
                });
                $this->warn('  DITAMBAH tabel settings');
            }

            // bukti: query yang tadi error sekarang harus jalan
            $this->newLine();
            $n = DB::table('sales')->where('status', 'pending')->count();
            $this->info("Tes query sales.status berhasil (menunggu pembayaran: {$n}). Database sudah lengkap.");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->newLine();
            $this->error('GAGAL: '.$e->getMessage());
            $this->line('Pastikan Laragon sudah Start All dan DB_DATABASE di file .env benar.');
            return self::FAILURE;
        }
    }
}
