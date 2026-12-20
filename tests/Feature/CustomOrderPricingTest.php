<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CustomOrder;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Support\PosPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomOrderPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_custom_order_pricing(): void
    {
        $prices = Setting::customOrderPricingDefaults();
        foreach (['jersey', 'jersey_addons', 'baju', 'bahan_pelanggan', 'dtf'] as $priceType) {
            array_walk_recursive($prices[$priceType], function (&$price): void {
                $price = 10000;
            });
        }

        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('pricelist.custom-orders.save'), ['prices' => $prices]);

        $response->assertRedirect();
        $response->assertSessionHas('ok', 'Daftar harga pesanan custom berhasil disimpan.');
        $this->assertSame($prices, json_decode(Setting::val('custom_order_pricing'), true, 512, JSON_THROW_ON_ERROR));
    }

    public function test_custom_pricing_can_be_saved_without_a_duplicate_shirt_matrix(): void
    {
        $prices = Setting::customOrderPricingDefaults();
        $prices['baju']['cotton_combed_24s']['M'] = 40000;
        Setting::put('custom_order_pricing', json_encode($prices, JSON_THROW_ON_ERROR));
        unset($prices['shirt_categories'], $prices['baju']);
        $prices['jersey']['pendek']['japan']['M'] = 25000;

        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('pricelist.custom-orders.save'), ['prices' => $prices]);

        $response->assertRedirect();
        $savedPrices = json_decode(Setting::val('custom_order_pricing'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(25000, $savedPrices['jersey']['pendek']['japan']['M']);
        $this->assertSame(40000, $savedPrices['baju']['cotton_combed_24s']['M']);
    }

    public function test_admin_can_add_rename_and_remove_pricing_categories(): void
    {
        $prices = Setting::customOrderPricingDefaults();
        $prices['jersey_categories']['pendek'] = 'Jersey Reguler';
        unset($prices['jersey_categories']['atasan_saja'], $prices['jersey']['atasan_saja']);
        $prices['jersey_categories']['custom_raglan'] = 'Jersey Raglan';
        $prices['jersey']['custom_raglan'] = [
            'japan' => array_fill_keys(Setting::CUSTOM_ORDER_SIZES, null),
            'china' => array_fill_keys(Setting::CUSTOM_ORDER_SIZES, null),
        ];
        $prices['jersey']['custom_raglan']['japan']['M'] = 30000;
        $prices['shirt_categories']['cotton_combed_20s'] = 'Cotton Combed Premium';
        $prices['shirt_categories']['cotton_combed_26s'] = 'Cotton Combed 26s';
        $prices['baju']['cotton_combed_26s'] = array_fill_keys(Setting::CUSTOM_ORDER_SIZES, null);
        $prices['baju']['cotton_combed_26s']['M'] = 40000;

        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('pricelist.custom-orders.save'), ['prices' => $prices]);

        $response->assertRedirect();
        $this->assertSame($prices, json_decode(Setting::val('custom_order_pricing'), true, 512, JSON_THROW_ON_ERROR));
    }

    public function test_custom_orders_use_manual_jersey_category_and_stock_price_plus_print_fee(): void
    {
        $prices = Setting::customOrderPricingDefaults();
        $prices['jersey_categories']['custom_raglan'] = 'Jersey Raglan';
        $prices['jersey']['custom_raglan'] = [
            'japan' => array_fill_keys(Setting::CUSTOM_ORDER_SIZES, null),
            'china' => array_fill_keys(Setting::CUSTOM_ORDER_SIZES, null),
        ];
        $prices['jersey']['custom_raglan']['japan']['M'] = 30000;
        $prices['shirt_categories']['cotton_combed_26s'] = 'Cotton Combed 26s';
        $prices['baju']['cotton_combed_26s'] = array_fill_keys(Setting::CUSTOM_ORDER_SIZES, null);
        $prices['baju']['cotton_combed_26s']['M'] = 40000;
        Setting::put('custom_order_pricing', json_encode($prices, JSON_THROW_ON_ERROR));
        $blankProduct = $this->createPolosProduct(
            'Kaos polos stok 24s',
            PosPricing::priceItemKey('Kaos 24s', '24s Pendek Polos'),
        );

        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('orders.store'), [
                'customer_name' => 'Pelanggan Contoh',
                'items' => [
                    [
                        'type' => 'jersey',
                        'jersey_category' => 'custom_raglan',
                        'jersey_machine' => 'japan',
                        'players' => [['name' => 'Pemain Satu', 'number' => '10', 'size' => 'M']],
                    ],
                    [
                        'type' => 'baju',
                        'blank_product_id' => $blankProduct->id,
                        'sizes' => ['M' => 1],
                    ],
                ],
                'method' => 'cash',
            ]);

        $order = CustomOrder::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(115000, (int) $order->total);
        $this->assertSame('Jersey Raglan', $order->items[0]['jersey_category_label']);
        $this->assertSame(85000, $order->items[1]['size_prices']['M']);
        $this->assertSame($blankProduct->id, $order->items[1]['blank_product_id']);
        $this->assertSame(4, (int) $blankProduct->variants()->firstOrFail()->fresh()->stock);
    }

    public function test_cashier_cannot_change_custom_order_pricing(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('pricelist.custom-orders.save'), []);

        $response->assertForbidden();
        $this->assertDatabaseMissing('settings', ['key' => 'custom_order_pricing']);
    }

    public function test_jersey_order_uses_selected_machine_price_and_manual_discount(): void
    {
        $prices = Setting::customOrderPricingDefaults();
        $prices['jersey']['pendek']['japan']['M'] = 20000;
        $prices['jersey']['pendek']['china']['M'] = 15000;
        $prices['jersey']['panjang_hoodie']['japan']['M'] = 23000;
        Setting::put('custom_order_pricing', json_encode($prices, JSON_THROW_ON_ERROR));

        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('orders.store'), [
                'customer_name' => 'Tim Contoh',
                'items' => [[
                    'type' => 'jersey',
                    'name' => 'Jersey Tim',
                    'jersey_category' => 'panjang_hoodie',
                    'jersey_machine' => 'japan',
                    'price' => 1,
                    'players' => [
                        ['name' => 'Pemain Satu', 'size' => 'M'],
                        ['name' => 'Pemain Dua', 'number' => '11', 'size' => 'M'],
                    ],
                ]],
                'discount' => 5000,
                'dp' => 0,
                'method' => 'cash',
            ]);

        $order = CustomOrder::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(41000, (int) $order->total);
        $this->assertSame(46000, (int) $order->items[0]['subtotal']);
        $this->assertSame('japan', $order->items[0]['jersey_machine']);
        $this->assertSame('panjang_hoodie', $order->items[0]['jersey_category']);
        $this->assertSame('Jersey Panjang Hoodie', $order->items[0]['jersey_category_label']);
        $this->assertSame('', $order->items[0]['players'][0]['number']);
        $this->assertSame(23000, $order->items[0]['price_groups'][0]['price']);
    }

    public function test_jersey_order_adds_embos_timbul_and_stabilo_fees_to_each_piece(): void
    {
        $prices = Setting::customOrderPricingDefaults();
        $prices['jersey']['pendek']['china']['M'] = 25000;
        $prices['jersey']['pendek']['japan']['L'] = 27000;
        unset($prices['jersey_addons']);
        Setting::put('custom_order_pricing', json_encode($prices, JSON_THROW_ON_ERROR));
        $cashier = User::factory()->create(['role' => 'kasir']);

        $response = $this->actingAs($cashier)
            ->post(route('orders.store'), [
                'customer_name' => 'Tim Contoh',
                'items' => [
                    [
                        'type' => 'jersey',
                        'jersey_category' => 'pendek',
                        'jersey_machine' => 'china',
                        'jersey_emboss' => 'embos',
                        'jersey_stabilo' => '1',
                        'players' => [
                            ['name' => 'Pemain Satu', 'number' => '10', 'size' => 'M'],
                            ['name' => 'Pemain Dua', 'number' => '11', 'size' => 'M'],
                        ],
                    ],
                    [
                        'type' => 'jersey',
                        'jersey_category' => 'pendek',
                        'jersey_machine' => 'japan',
                        'jersey_emboss' => 'embos_timbul',
                        'players' => [['name' => 'Pemain Tiga', 'number' => '12', 'size' => 'L']],
                    ],
                ],
                'method' => 'cash',
            ]);

        $order = CustomOrder::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(137000, (int) $order->total);
        $this->assertSame(90000, (int) $order->items[0]['subtotal']);
        $this->assertSame(47000, (int) $order->items[1]['subtotal']);
        $this->assertSame(['M' => 45000], $order->items[0]['size_prices']);
        $this->assertSame([
            ['key' => 'embos', 'label' => 'Bahan Embos', 'price' => 10000],
            ['key' => 'stabilo', 'label' => 'Mesin Stabilo', 'price' => 10000],
        ], $order->items[0]['jersey_addons']);
        $this->assertSame(['L' => 47000], $order->items[1]['size_prices']);
        $this->assertSame([
            ['key' => 'embos_timbul', 'label' => 'Embos Timbul', 'price' => 20000],
        ], $order->items[1]['jersey_addons']);

        $this->actingAs($cashier)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Embos Timbul')
            ->assertSee('Mesin Stabilo');
    }

    public function test_custom_order_form_displays_jersey_input_modes_and_addon_options(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->get(route('orders.create'));

        $response->assertOk()
            ->assertSee('Bahan Embos')
            ->assertSee('Embos Timbul')
            ->assertSee('Mesin Stabilo')
            ->assertSee('Jumlah per ukuran')
            ->assertSee('Nomor (opsional)');
    }

    public function test_jersey_order_can_use_size_quantities_without_a_player_roster(): void
    {
        $prices = Setting::customOrderPricingDefaults();
        $prices['jersey']['pendek']['japan']['M'] = 30000;
        $prices['jersey']['pendek']['japan']['L'] = 32000;
        Setting::put('custom_order_pricing', json_encode($prices, JSON_THROW_ON_ERROR));

        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('orders.store'), [
                'customer_name' => 'Pelanggan Contoh',
                'items' => [[
                    'type' => 'jersey',
                    'jersey_category' => 'pendek',
                    'jersey_machine' => 'japan',
                    'jersey_input_mode' => 'sizes',
                    'sizes' => ['M' => 2, 'L' => 3],
                ]],
                'method' => 'cash',
            ]);

        $order = CustomOrder::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(156000, (int) $order->total);
        $this->assertSame(5, (int) $order->items[0]['qty']);
        $this->assertSame(['M' => 2, 'L' => 3], $order->items[0]['sizes']);
        $this->assertSame(['M' => 30000, 'L' => 32000], $order->items[0]['size_prices']);
        $this->assertNull($order->items[0]['players']);
    }

    public function test_jersey_order_requires_a_quantity_when_using_size_input_mode(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('orders.store'), [
                'customer_name' => 'Pelanggan Contoh',
                'items' => [[
                    'type' => 'jersey',
                    'jersey_category' => 'pendek',
                    'jersey_machine' => 'japan',
                    'jersey_input_mode' => 'sizes',
                    'sizes' => ['M' => 0],
                ]],
                'method' => 'cash',
            ]);

        $response->assertSessionHasErrors('items.0.sizes');
        $this->assertDatabaseCount('custom_orders', 0);
    }

    public function test_jersey_order_rejects_an_unsupported_emboss_addon(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('orders.store'), [
                'customer_name' => 'Tim Contoh',
                'items' => [[
                    'type' => 'jersey',
                    'jersey_category' => 'pendek',
                    'jersey_machine' => 'japan',
                    'jersey_emboss' => 'invalid',
                    'players' => [['name' => 'Pemain Satu', 'number' => '10', 'size' => 'M']],
                ]],
                'method' => 'cash',
            ]);

        $response->assertSessionHasErrors('items.0.jersey_emboss');
        $this->assertDatabaseCount('custom_orders', 0);
    }

    public function test_custom_baju_uses_stock_price_plus_print_fee_instead_of_legacy_shirt_rate(): void
    {
        $prices = Setting::customOrderPricingDefaults();
        $prices['jersey'] = [
            'japan' => ['M' => 20000],
            'china' => ['M' => 15000],
        ];
        $prices['baju'] = ['M' => 40000];
        unset($prices['jersey_categories'], $prices['shirt_categories']);
        Setting::put('custom_order_pricing', json_encode($prices, JSON_THROW_ON_ERROR));
        $blankProduct = $this->createPolosProduct(
            'Kaos polos stok',
            PosPricing::priceItemKey('Kaos 24s', '24s Pendek Polos'),
        );

        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('orders.store'), [
                'customer_name' => 'Tim Contoh',
                'items' => [
                    [
                        'type' => 'jersey',
                        'jersey_category' => 'panjang_polo',
                        'jersey_machine' => 'china',
                        'players' => [['name' => 'Pemain Satu', 'number' => '10', 'size' => 'M']],
                    ],
                    [
                        'type' => 'baju',
                        'blank_product_id' => $blankProduct->id,
                        'sizes' => ['M' => 1],
                    ],
                ],
                'method' => 'cash',
            ]);

        $order = CustomOrder::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(15000, (int) $order->items[0]['subtotal']);
        $this->assertSame(85000, (int) $order->items[1]['subtotal']);
    }

    public function test_other_custom_order_types_use_their_price_list_rates(): void
    {
        $prices = Setting::customOrderPricingDefaults();
        $prices['baju']['cotton_combed_20s']['M'] = 50000;
        $prices['bahan_pelanggan']['press'] = 12000;
        $prices['dtf']['Meter'] = 45000;
        Setting::put('custom_order_pricing', json_encode($prices, JSON_THROW_ON_ERROR));
        $blankProduct = $this->createPolosProduct(
            'Kaos polos untuk pesanan',
            PosPricing::priceItemKey('Kaos 24s', '24s Pendek Polos'),
        );

        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('orders.store'), [
                'customer_name' => 'Pelanggan Contoh',
                'items' => [
                    ['type' => 'baju', 'name' => 'Kaos', 'blank_product_id' => $blankProduct->id, 'sizes' => ['M' => 2]],
                    ['type' => 'bahan_pelanggan', 'name' => 'Bahan sendiri', 'qty' => 3, 'press' => 1],
                    ['type' => 'dtf', 'name' => 'DTF', 'qty' => 2, 'unit' => 'Meter'],
                ],
                'discount' => 6000,
                'dp' => 0,
                'method' => 'cash',
            ]);

        $order = CustomOrder::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(290000, (int) $order->total);
        $this->assertSame(170000, (int) $order->items[0]['subtotal']);
        $this->assertSame(36000, (int) $order->items[1]['subtotal']);
        $this->assertSame(90000, (int) $order->items[2]['subtotal']);
        $this->assertSame(3, (int) $blankProduct->variants()->firstOrFail()->fresh()->stock);
    }

    public function test_baju_print_fee_uses_updated_price_list_for_every_print_type(): void
    {
        Setting::put('pricelist_prices', json_encode([
            'sections' => [
                PosPricing::CUSTOM_ORDER_PRINT_SECTION => [
                    'items' => [
                        PosPricing::CUSTOM_ORDER_PRINT_ITEM => 'Rp 25.000 / pcs',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR));
        $blankProduct = $this->createPolosProduct(
            'Kaos polos stok 24s',
            PosPricing::priceItemKey('Kaos 24s', '24s Pendek Polos'),
        );

        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('orders.store'), [
                'customer_name' => 'Pelanggan Contoh',
                'items' => [[
                    'type' => 'baju',
                    'print_type' => 'Sablon Rubber',
                    'blank_product_id' => $blankProduct->id,
                    'sizes' => ['M' => 1],
                ]],
                'method' => 'cash',
            ]);

        $order = CustomOrder::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(90000, (int) $order->items[0]['subtotal']);
        $this->assertSame('Sablon Rubber', $order->items[0]['print_type']);
    }

    public function test_jersey_order_is_rejected_if_its_category_has_no_machine_size_price(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('orders.store'), [
                'customer_name' => 'Tim Contoh',
                'items' => [[
                    'type' => 'jersey',
                    'jersey_category' => 'pendek',
                    'jersey_machine' => 'japan',
                    'players' => [['name' => 'Pemain Satu', 'number' => '10', 'size' => 'M']],
                ]],
                'method' => 'cash',
            ]);

        $response->assertSessionHasErrors('items.0.type');
        $this->assertDatabaseCount('custom_orders', 0);
    }

    public function test_jersey_order_requires_a_category(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('orders.store'), [
                'customer_name' => 'Tim Contoh',
                'items' => [[
                    'type' => 'jersey',
                    'jersey_machine' => 'japan',
                    'players' => [['name' => 'Pemain Satu', 'number' => '10', 'size' => 'M']],
                ]],
                'method' => 'cash',
            ]);

        $response->assertSessionHasErrors('items.0.jersey_category');
        $this->assertDatabaseCount('custom_orders', 0);
    }

    public function test_shirt_order_requires_a_stock_product(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('orders.store'), [
                'customer_name' => 'Pelanggan Contoh',
                'items' => [[
                    'type' => 'baju',
                    'sizes' => ['M' => 1],
                ]],
                'method' => 'cash',
            ]);

        $response->assertSessionHasErrors('items.0.blank_product_id');
        $this->assertDatabaseCount('custom_orders', 0);
    }

    public function test_shirt_order_rejects_stock_without_a_pricelist_price(): void
    {
        $blankProduct = $this->createPolosProduct('Bahan tanpa pemetaan harga', null);

        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('orders.store'), [
                'customer_name' => 'Pelanggan Contoh',
                'items' => [[
                    'type' => 'baju',
                    'blank_product_id' => $blankProduct->id,
                    'sizes' => ['M' => 1],
                ]],
                'method' => 'cash',
            ]);

        $response->assertSessionHasErrors('items.0.type');
        $this->assertDatabaseCount('custom_orders', 0);
        $this->assertSame(5, (int) $blankProduct->variants()->firstOrFail()->fresh()->stock);
    }

    private function createPolosProduct(string $name, ?string $priceItemKey): Product
    {
        $category = Category::create(['name' => 'Bahan custom']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'kind' => 'polos',
            'active' => false,
            'pos_price_item_key' => $priceItemKey,
        ]);
        $product->variants()->create([
            'size' => 'M',
            'color' => '',
            'sku' => 'CUSTOM-'.$product->id.'-M',
            'stock' => 5,
            'buy_price' => 10000,
        ]);

        return $product;
    }
}
