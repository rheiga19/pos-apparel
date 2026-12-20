<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Models\Variant;
use App\Support\PosPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_and_barcode_use_the_exact_pricelist_price(): void
    {
        $variant = $this->createVariant('Kaos partai bahan PE');

        $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->getJson(route('pos.search'))
            ->assertOk()
            ->assertJsonPath('0.name', 'Kaos partai bahan PE')
            ->assertJsonPath('0.variants.0.price', 25000);

        $this->getJson(route('pos.scan', ['code' => $variant->sku]))
            ->assertOk()
            ->assertJsonPath('price', 25000);
    }

    public function test_stock_product_can_be_created_without_a_selling_price(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('products.store'), [
                'category' => 'Kaos',
                'name' => '20s Pendek Polos',
                'kind' => 'jual',
                'pos_price_item_key' => PosPricing::priceItemKey('Kaos 20s', '20s Pendek Polos'),
                'active' => 1,
                'variants' => [[
                    'size' => 'M',
                    'color' => '',
                    'buy_price' => 10000,
                    'stock' => 5,
                ]],
            ])
            ->assertRedirect();

        $product = Product::where('name', '20s Pendek Polos')->firstOrFail();
        $variant = $product->variants()->firstOrFail();
        $this->assertSame(5, (int) $variant->stock);

        $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->getJson(route('pos.search'))
            ->assertOk()
            ->assertJsonPath('0.variants.0.price', 70000);
    }

    public function test_display_stock_requires_a_pricelist_item(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('products.store'), [
                'category' => 'Kaos',
                'name' => 'Kaos baru untuk kasir',
                'kind' => 'jual',
                'active' => 1,
                'variants' => [[
                    'size' => 'M',
                    'color' => '',
                    'buy_price' => 10000,
                    'stock' => 5,
                ]],
            ])
            ->assertSessionHasErrors('pos_price_item_key');

        $this->assertSame(0, Product::where('name', 'Kaos baru untuk kasir')->count());
    }

    public function test_blank_stock_requires_a_pricelist_item(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('products.store'), [
                'category' => 'Kaos',
                'name' => 'Bahan polos tanpa harga terkait',
                'kind' => 'polos',
                'variants' => [[
                    'size' => 'M',
                    'color' => '',
                    'buy_price' => 10000,
                    'stock' => 5,
                ]],
            ])
            ->assertSessionHasErrors('pos_price_item_key');

        $this->assertSame(0, Product::where('name', 'Bahan polos tanpa harga terkait')->count());
    }

    public function test_blank_stock_saves_its_pricelist_item_mapping(): void
    {
        $priceItemKey = PosPricing::priceItemKey(
            'Kaos 24s',
            '24s Pendek Polos',
        );

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('products.store'), [
                'category' => 'Kaos',
                'name' => '24s Pendek Polos untuk pesanan custom',
                'kind' => 'polos',
                'pos_price_item_key' => $priceItemKey,
                'variants' => [[
                    'size' => 'M',
                    'color' => '',
                    'buy_price' => 30000,
                    'stock' => 5,
                ]],
            ])
            ->assertRedirect();

        $product = Product::where('name', '24s Pendek Polos untuk pesanan custom')->firstOrFail();
        $this->assertSame($priceItemKey, $product->pos_price_item_key);
        $this->assertSame(5, (int) $product->variants()->firstOrFail()->stock);
    }

    public function test_custom_print_fee_cannot_be_selected_as_a_stock_price(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('products.store'), [
                'category' => 'Layanan',
                'name' => 'Stok dengan harga layanan cetak',
                'kind' => 'polos',
                'pos_price_item_key' => PosPricing::priceItemKey(
                    PosPricing::CUSTOM_ORDER_PRINT_SECTION,
                    PosPricing::CUSTOM_ORDER_PRINT_ITEM,
                ),
                'variants' => [[
                    'size' => 'M',
                    'color' => '',
                    'buy_price' => 10000,
                    'stock' => 5,
                ]],
            ])
            ->assertSessionHasErrors('pos_price_item_key');

        $this->assertSame(0, Product::where('name', 'Stok dengan harga layanan cetak')->count());
    }

    public function test_pos_uses_selected_pricelist_item_when_stock_name_differs(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('products.store'), [
                'category' => 'Kaos',
                'name' => 'Kaos Cotton Combed 24s Display',
                'kind' => 'jual',
                'pos_price_item_key' => PosPricing::priceItemKey(
                    'Kaos 24s',
                    'Kaos Sablon 24s Cotton Combed Pendek',
                ),
                'active' => 1,
                'variants' => [[
                    'size' => 'M',
                    'color' => '',
                    'buy_price' => 30000,
                    'stock' => 5,
                ]],
            ])
            ->assertRedirect();

        $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->getJson(route('pos.search'))
            ->assertOk()
            ->assertJsonPath('0.name', 'Kaos Cotton Combed 24s Display')
            ->assertJsonPath('0.variants.0.price', 85000);
    }

    public function test_checkout_uses_pricelist_size_surcharge_and_saves_price_snapshot(): void
    {
        $variant = $this->createVariant('20s Pendek Polos', 'XXL');
        $cashier = User::factory()->create(['role' => 'kasir']);

        $this->actingAs($cashier)
            ->postJson(route('pos.checkout'), [
                'items' => [['id' => $variant->id, 'qty' => 2]],
                'method' => 'cash',
                'paid' => 150000,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'paid');

        $sale = Sale::firstOrFail();
        $this->assertSame(150000, (int) $sale->subtotal);
        $this->assertSame(3, (int) $variant->fresh()->stock);
        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'variant_id' => $variant->id,
            'qty' => 2,
            'sell_price' => 75000,
        ]);
    }

    public function test_ambiguous_pricelist_item_requires_manual_price_before_sale(): void
    {
        $variant = $this->createVariant('Kaos Polo Kombinasi');
        $cashier = User::factory()->create(['role' => 'kasir']);
        $admin = User::factory()->create(['role' => 'admin']);

        $searchResponse = $this->actingAs($cashier)->getJson(route('pos.search'));
        $searchResponse->assertOk();
        $this->assertSame([], $searchResponse->json());

        $this->postJson(route('pos.checkout'), [
            'items' => [['id' => $variant->id, 'qty' => 1]],
            'method' => 'cash',
            'paid' => 85000,
        ])->assertUnprocessable();
        $this->assertSame(0, Sale::count());

        $this->actingAs($cashier)
            ->post(route('pricelist.pos-manual-prices.save'), [
                'manual_prices' => [$variant->id => 85000],
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('pricelist.index'))
            ->assertOk()
            ->assertSee("manual_prices[{$variant->id}]", false);

        $this->actingAs($admin)
            ->post(route('pricelist.pos-manual-prices.save'), [
                'manual_prices' => [$variant->id => 85000],
            ])
            ->assertRedirect()
            ->assertSessionHas('ok', 'Harga POS manual berhasil disimpan.');

        $this->assertSame(
            [$variant->id => 85000],
            json_decode(Setting::val('pos_manual_prices'), true, 512, JSON_THROW_ON_ERROR),
        );

        $this->actingAs($cashier)
            ->getJson(route('pos.search'))
            ->assertOk()
            ->assertJsonPath('0.variants.0.price', 85000);

        $this->postJson(route('pos.checkout'), [
            'items' => [['id' => $variant->id, 'qty' => 1]],
            'method' => 'cash',
            'paid' => 85000,
        ])->assertOk();

        $this->assertSame(85000, (int) Sale::firstOrFail()->subtotal);
    }

    public function test_checkout_rejects_nonmatching_names_without_changing_stock(): void
    {
        $variant = $this->createVariant('kaos partai bahan PE');

        $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->postJson(route('pos.checkout'), [
                'items' => [['id' => $variant->id, 'qty' => 1]],
                'method' => 'cash',
                'paid' => 25000,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Pilih item harga dari Daftar Harga atau atur harga manual jika nominalnya ganda.');

        $this->assertSame(5, (int) $variant->fresh()->stock);
        $this->assertSame(0, Sale::count());
    }

    public function test_jersey_price_list_items_are_excluded_from_regular_pos(): void
    {
        $this->createVariant('Jersey Sport (kaos / sweater)');

        $response = $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->getJson(route('pos.search'));

        $response->assertOk();
        $this->assertSame([], $response->json());
    }

    public function test_manual_price_cannot_be_assigned_to_a_single_price_item(): void
    {
        $variant = $this->createVariant('Kaos partai bahan PE');

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('pricelist.pos-manual-prices.save'), [
                'manual_prices' => [$variant->id => 85000],
            ])
            ->assertSessionHasErrors("manual_prices.{$variant->id}");

        $this->assertNull(Setting::val('pos_manual_prices'));
    }

    public function test_admin_price_list_update_changes_pos_price_and_clears_old_manual_price(): void
    {
        $variant = $this->createVariant(
            'Polo Kombinasi Stok',
            'M',
            PosPricing::priceItemKey('Polo', 'Kaos Polo Kombinasi'),
        );
        Setting::put('pos_manual_prices', json_encode([$variant->id => 85000], JSON_THROW_ON_ERROR));
        $priceList = $this->priceListPayload();
        $priceList['price_list']['sections'][4]['items'][2]['price'] = 'Rp 92.000 / pcs';

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('pricelist.prices.save'), $priceList)
            ->assertRedirect()
            ->assertSessionHas('ok');

        $this->assertSame(
            [],
            json_decode(Setting::val('pos_manual_prices'), true, 512, JSON_THROW_ON_ERROR),
        );

        $this->get(route('pricelist.index'))
            ->assertOk()
            ->assertSee('Rp 92.000 / pcs');

        $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->getJson(route('pos.search'))
            ->assertOk()
            ->assertJsonPath('0.variants.0.price', 92000);
    }

    public function test_denim_and_jacket_models_can_be_priced_and_mapped_to_stock(): void
    {
        $models = [
            ['id' => 'denim', 'category' => 'denim', 'name' => 'Denim Straight', 'price' => 145000],
            ['id' => 'jaket', 'category' => 'jaket', 'name' => 'Jaket Hoodie', 'price' => 225000],
            ['id' => 'denim_slim', 'category' => 'denim', 'name' => 'Denim Slim', 'price' => null],
        ];

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('pricelist.models.save'), ['models' => $models])
            ->assertRedirect()
            ->assertSessionHas('ok');

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('products.store'), [
                'category' => 'Pakaian',
                'name' => 'Stok Denim Slim',
                'kind' => 'jual',
                'pos_price_item_key' => 'model_denim_slim',
                'active' => 1,
                'variants' => [[
                    'size' => 'M',
                    'color' => '',
                    'buy_price' => 10000,
                    'stock' => 5,
                ]],
            ])
            ->assertRedirect();

        $variant = Product::where('name', 'Stok Denim Slim')->firstOrFail()->variants()->firstOrFail();
        $cashier = User::factory()->create(['role' => 'kasir']);
        $this->actingAs($cashier)->getJson(route('pos.search'))->assertOk()->assertExactJson([]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('pricelist.pos-manual-prices.save'), [
                'manual_prices' => [$variant->id => 50000],
            ])
            ->assertSessionHasErrors("manual_prices.{$variant->id}");

        $models[2]['name'] = 'Denim Slim Fit';
        $models[2]['price'] = 155000;
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('pricelist.models.save'), ['models' => $models])
            ->assertRedirect()
            ->assertSessionHas('ok');

        $this->actingAs($cashier)
            ->getJson(route('pos.search'))
            ->assertOk()
            ->assertJsonPath('0.name', 'Stok Denim Slim')
            ->assertJsonPath('0.variants.0.price', 155000);
    }

    public function test_price_list_page_shows_unpriced_denim_and_jacket_models(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('pricelist.index'))
            ->assertOk()
            ->assertSee('Daftar model Denim dan Jaket')
            ->assertSee('Denim')
            ->assertSee('Jaket')
            ->assertSee('Belum diatur');
    }

    public function test_model_used_by_stock_cannot_be_removed_from_price_list(): void
    {
        $this->createVariant('Stok Denim', 'M', 'model_denim');
        $models = [
            ['id' => 'denim_another', 'category' => 'denim', 'name' => 'Denim Lain', 'price' => null],
            ['id' => 'jaket', 'category' => 'jaket', 'name' => 'Jaket', 'price' => null],
        ];

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('pricelist.models.save'), ['models' => $models])
            ->assertSessionHasErrors('models');

        $this->assertNull(Setting::val('pricelist_model_items'));
    }

    public function test_non_admin_cannot_save_denim_and_jacket_models(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('pricelist.models.save'), ['models' => Setting::priceListModels()])
            ->assertForbidden();

        $this->assertNull(Setting::val('pricelist_model_items'));
    }

    public function test_non_admin_cannot_update_price_list(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->post(route('pricelist.prices.save'), $this->priceListPayload())
            ->assertForbidden();

        $this->assertNull(Setting::val('pricelist_prices'));
    }

    public function test_price_list_update_rejects_markup_and_does_not_save(): void
    {
        $priceList = $this->priceListPayload();
        $priceList['price_list']['sections'][1]['items'][0]['price'] = '<script>alert(1)</script>';

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('pricelist.prices.save'), $priceList)
            ->assertSessionHasErrors('price_list.sections.1.items.0.price');

        $this->assertNull(Setting::val('pricelist_prices'));
    }

    public function test_price_list_update_requires_a_rupiah_amount(): void
    {
        $priceList = $this->priceListPayload();
        $priceList['price_list']['sections'][1]['items'][0]['price'] = 'Harga promosi';

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('pricelist.prices.save'), $priceList)
            ->assertSessionHasErrors('price_list.sections.1.items.0.price');

        $this->assertNull(Setting::val('pricelist_prices'));
    }

    private function createVariant(string $productName, string $size = 'M', ?string $priceItemKey = null): Variant
    {
        $category = Category::create(['name' => 'Kategori POS']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => $productName,
            'kind' => 'jual',
            'active' => true,
            'pos_price_item_key' => $priceItemKey,
        ]);

        return $product->variants()->create([
            'size' => $size,
            'color' => '',
            'sku' => 'POS-'.str_replace(' ', '-', strtoupper($productName)).'-'.$size,
            'stock' => 5,
            'buy_price' => 10000,
        ]);
    }

    private function priceListPayload(): array
    {
        $sections = [];

        foreach (config('pricelist.sections') as $sectionIndex => $section) {
            foreach ($section['items'] as $itemIndex => $item) {
                $sections[$sectionIndex]['items'][$itemIndex]['price'] = $item['price'];
            }

            if (isset($section['addon'])) {
                $sections[$sectionIndex]['addon']['price'] = $section['addon']['price'];
            }
        }

        return ['price_list' => ['sections' => $sections]];
    }
}
