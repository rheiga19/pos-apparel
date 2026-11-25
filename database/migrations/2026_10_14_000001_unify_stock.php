<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Stok terpadu: jenis barang (jual/polos/sablon), warna, belanja berstatus catatan -> validasi.
// Aman dijalankan berulang (semua langkah dicek dulu). Data lama tidak dihapus.
return new class extends Migration {
    public function up(): void
    {
        // 1. jenis barang
        if (! Schema::hasColumn('products', 'kind')) {
            Schema::table('products', fn (Blueprint $t) => $t->string('kind', 20)->default('jual'));
        }

        // 2. warna per varian + unik per (produk, ukuran, warna)
        if (! Schema::hasColumn('variants', 'color')) {
            Schema::table('variants', fn (Blueprint $t) => $t->string('color', 40)->default(''));
            Schema::table('variants', fn (Blueprint $t) => $t->unique(['product_id', 'size', 'color'], 'variants_product_size_color_unique'));
            try {
                Schema::table('variants', fn (Blueprint $t) => $t->dropUnique('variants_product_id_size_unique'));
            } catch (\Throwable $e) {
                // index lama sudah tidak ada / namanya berbeda: aman dilewati
            }
        }

        // 3. belanja: catatan -> validasi (data lama dianggap sudah valid)
        if (! Schema::hasColumn('purchases', 'status')) {
            Schema::table('purchases', function (Blueprint $t) {
                $t->string('status', 20)->default('validated');
                $t->timestamp('validated_at')->nullable();
                $t->unsignedBigInteger('validated_by')->nullable();
            });
        }
        if (! Schema::hasColumn('purchase_items', 'qty_received')) {
            Schema::table('purchase_items', fn (Blueprint $t) => $t->unsignedInteger('qty_received')->nullable());
        }

        // 4. pesanan custom: bahan polos = produk polos + warna
        if (! Schema::hasColumn('custom_orders', 'blank_name')) {
            Schema::table('custom_orders', fn (Blueprint $t) => $t->string('blank_name', 120)->nullable());
        }
        if (! Schema::hasColumn('custom_orders', 'material_cost')) {
            Schema::table('custom_orders', fn (Blueprint $t) => $t->unsignedInteger('material_cost')->default(0));
        }
        if (! Schema::hasColumn('custom_orders', 'blank_product_id')) {
            Schema::table('custom_orders', function (Blueprint $t) {
                $t->unsignedBigInteger('blank_product_id')->nullable();
                $t->string('blank_color', 40)->nullable();
            });
        }

        // 5. pindahkan Stok Polos lama ke Stok Barang (jenis polos) bila ada datanya
        $this->moveOldBlanks();
    }

    private function moveOldBlanks(): void
    {
        if (! Schema::hasTable('blanks') || ! DB::table('blanks')->exists()) return;

        $now = now();
        $cat = DB::table('categories')->where('name', 'Polos')->first();
        $catId = $cat ? $cat->id : DB::table('categories')->insertGetId(['name' => 'Polos', 'created_at' => $now, 'updated_at' => $now]);

        $map = [];
        foreach (DB::table('blanks')->orderBy('id')->get()->groupBy('name') as $name => $rows) {
            $pid = DB::table('products')->insertGetId([
                'category_id' => $catId, 'name' => $name, 'kind' => 'polos', 'active' => false,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($rows as $b) {
                $vid = DB::table('variants')->insertGetId([
                    'product_id' => $pid, 'size' => $b->size, 'color' => '', 'sku' => (string) \Illuminate\Support\Str::uuid(),
                    'stock' => $b->stock, 'buy_price' => $b->buy_price, 'sell_price' => 0, 'min_stock' => 5,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('variants')->where('id', $vid)->update(['sku' => sprintf('NS%05d', $vid)]);
                $map[$b->id] = $vid;
            }
        }

        if (Schema::hasTable('purchase_blank_items')) {
            foreach (DB::table('purchase_blank_items')->get() as $pi) {
                if (! isset($map[$pi->blank_id])) continue;
                DB::table('purchase_items')->insert([
                    'purchase_id' => $pi->purchase_id, 'variant_id' => $map[$pi->blank_id],
                    'qty' => $pi->qty, 'buy_price' => $pi->buy_price, 'qty_received' => $pi->qty,
                    'created_at' => $pi->created_at, 'updated_at' => $pi->updated_at,
                ]);
            }
            DB::table('purchase_blank_items')->delete();
        }
        DB::table('blanks')->delete();
    }

    public function down(): void
    {
        // sengaja kosong: migrasi perbaikan, tidak menghapus data
    }
};
