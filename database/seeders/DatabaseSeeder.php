<?php

namespace Database\Seeders;

use App\Models\{Category, Product, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['Super Admin', 'super@orizadigitalprinting.test', 'superadmin'], ['Admin', 'admin@orizadigitalprinting.test', 'admin'], ['Kasir', 'kasir@orizadigitalprinting.test', 'kasir']] as [$n, $e, $r]) {
            User::create(['name' => $n, 'email' => $e, 'role' => $r, 'password' => 'password']);
        }
        $data = [
            'Kaos Polos' => ['Kaos Cotton 30s' => [55000, 90000]],
            'Kaos Sablon' => ['Kaos Sablon Ready' => [45000, 85000]],
            'Hoodie' => ['Hoodie Fleece' => [95000, 175000]],
            'Kemeja' => ['Kemeja Flannel' => [85000, 150000]],
        ];
        foreach ($data as $cat => $products) {
            $c = Category::create(['name' => $cat]);
            foreach ($products as $name => [$buy, $sell]) {
                $p = Product::create(['category_id' => $c->id, 'name' => $name]);
                foreach (['S', 'M', 'L', 'XL', 'XXL'] as $s) {
                    $p->variants()->create([
                        'size' => $s, 'sku' => strtoupper(Str::slug($name, '')).'-'.$s,
                        'stock' => random_int(5, 20), 'buy_price' => $buy, 'sell_price' => $sell,
                    ]);
                }
            }
        }
    }
}
