<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Models\Variant;
use App\Support\PosPricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function priceList(Request $request, PosPricing $posPricing): View
    {
        $manualVariants = Variant::with('product')
            ->whereHas('product', fn ($query) => $query->whereIn('kind', ['jual', 'polos', 'jasa']))
            ->orderBy('product_id')
            ->orderBy('size')
            ->get()
            ->filter(fn (Variant $variant) => $posPricing->needsManualPrice($variant->product))
            ->values();

        return view('pricelist.index', [
            'list' => Setting::printedPriceList(),
            'customPricing' => Setting::customOrderPricing(),
            'models' => old('models', Setting::priceListModels()),
            'modelCategories' => Setting::PRICE_LIST_MODEL_CATEGORIES,
            'canEditPricing' => $request->user()->isAdmin(),
            'manualVariants' => $manualVariants,
            'manualPrices' => $posPricing->manualPrices(),
        ]);
    }

    public function savePriceListModels(Request $request, PosPricing $posPricing): RedirectResponse
    {
        $data = $request->validate([
            'models' => 'required|array|min:2|max:100',
            'models.*' => 'required|array:id,category,name,price',
            'models.*.id' => ['required', 'string', 'regex:/\A[a-z0-9_-]{1,54}\z/', 'distinct'],
            'models.*.category' => ['required', 'string', 'in:denim,jaket'],
            'models.*.name' => 'required|string|max:80',
            'models.*.price' => 'nullable|integer|min:1|max:4294967295',
        ]);

        $models = array_map(fn (array $model): array => [
            'id' => $model['id'],
            'category' => $model['category'],
            'name' => trim($model['name']),
            'price' => $model['price'] === null ? null : (int) $model['price'],
        ], $data['models']);

        $categories = array_unique(array_column($models, 'category'));
        if (array_diff(array_keys(Setting::PRICE_LIST_MODEL_CATEGORIES), $categories) !== []) {
            throw ValidationException::withMessages([
                'models' => 'Daftar harga harus memiliki minimal satu model Denim dan satu model Jaket.',
            ]);
        }

        $normalizedNames = array_map(fn (array $model): string => mb_strtolower($model['name']), $models);
        if (count(array_unique($normalizedNames)) !== count($normalizedNames)) {
            throw ValidationException::withMessages([
                'models' => 'Nama model harga tidak boleh duplikat.',
            ]);
        }

        $existingModels = Setting::priceListModels();
        $existingById = [];
        foreach ($existingModels as $model) {
            $existingById[$model['id']] = $model;
        }

        $submittedIds = array_column($models, 'id');
        $removedIds = array_diff(array_keys($existingById), $submittedIds);
        $removedKeys = array_map(fn (string $id): string => 'model_'.$id, $removedIds);

        if ($removedKeys !== [] && Product::query()->whereIn('pos_price_item_key', $removedKeys)->exists()) {
            throw ValidationException::withMessages([
                'models' => 'Model yang sudah dipakai oleh stok tidak dapat dihapus. Ubah pemetaan stok terlebih dahulu.',
            ]);
        }

        $changedKeys = [];
        foreach ($models as $model) {
            $existingModel = $existingById[$model['id']] ?? null;
            if ($existingModel !== null && $existingModel['price'] !== $model['price']) {
                $changedKeys[] = 'model_'.$model['id'];
            }
        }

        DB::transaction(function () use ($models, $changedKeys, $posPricing): void {
            Setting::put('pricelist_model_items', json_encode($models, JSON_THROW_ON_ERROR));

            if ($changedKeys === []) {
                return;
            }

            $variantIds = Variant::query()
                ->whereHas('product', fn ($query) => $query->whereIn('pos_price_item_key', $changedKeys))
                ->pluck('id');
            $manualPrices = $posPricing->manualPrices();

            foreach ($variantIds as $variantId) {
                unset($manualPrices[(int) $variantId]);
            }

            Setting::put('pos_manual_prices', json_encode($manualPrices, JSON_THROW_ON_ERROR));
        });

        return back()->with('ok', 'Model Denim/Jaket berhasil disimpan. Harga yang belum diatur tidak akan tampil di kasir.');
    }

    public function savePriceList(Request $request, PosPricing $posPricing): RedirectResponse
    {
        $priceList = Setting::printedPriceList();
        $priceRule = ['required', 'string', 'max:100', 'regex:/\A(?=.*Rp\s*[0-9])[\p{L}\d.,+\/\s-]+\z/ui'];
        $rules = [];

        foreach ($priceList['sections'] as $sectionIndex => $section) {
            foreach ($section['items'] as $itemIndex => $item) {
                $rules["price_list.sections.{$sectionIndex}.items.{$itemIndex}.price"] = $priceRule;
            }

            if (isset($section['addon'])) {
                $rules["price_list.sections.{$sectionIndex}.addon.price"] = $priceRule;
            }
        }

        $data = $request->validate($rules);
        $submittedSections = $data['price_list']['sections'];
        $priceOverrides = ['sections' => []];
        $changedProductNames = [];
        $changedPriceItemKeys = [];

        foreach ($priceList['sections'] as $sectionIndex => $section) {
            $sectionOverrides = ['items' => []];

            foreach ($section['items'] as $itemIndex => $item) {
                $price = trim($submittedSections[$sectionIndex]['items'][$itemIndex]['price']);
                $sectionOverrides['items'][$item['name']] = $price;

                if ($price !== $item['price']) {
                    $changedProductNames[] = $item['name'];
                    $changedPriceItemKeys[] = PosPricing::priceItemKey($section['title'], $item['name']);
                }
            }

            if (isset($section['addon'])) {
                $price = trim($submittedSections[$sectionIndex]['addon']['price']);
                $sectionOverrides['addon'] = $price;

                if ($price !== $section['addon']['price']) {
                    $changedProductNames[] = $section['addon']['name'];
                    $changedPriceItemKeys[] = PosPricing::priceItemKey($section['title'], $section['addon']['name']);
                }
            }

            $priceOverrides['sections'][$section['title']] = $sectionOverrides;
        }

        $changedProductNames = array_values(array_unique($changedProductNames));
        $changedPriceItemKeys = array_values(array_unique($changedPriceItemKeys));

        DB::transaction(function () use ($priceOverrides, $changedProductNames, $changedPriceItemKeys, $posPricing): void {
            Setting::put('pricelist_prices', json_encode($priceOverrides, JSON_THROW_ON_ERROR));

            if ($changedProductNames === [] && $changedPriceItemKeys === []) {
                return;
            }

            $variantIds = Variant::query()
                ->whereHas('product', fn ($query) => $query
                    ->whereIn('name', $changedProductNames)
                    ->orWhereIn('pos_price_item_key', $changedPriceItemKeys))
                ->pluck('id');
            $manualPrices = $posPricing->manualPrices();

            foreach ($variantIds as $variantId) {
                unset($manualPrices[(int) $variantId]);
            }

            Setting::put('pos_manual_prices', json_encode($manualPrices, JSON_THROW_ON_ERROR));
        });

        $message = 'Daftar harga disimpan dan harga POS diperbarui.';
        if ($changedProductNames !== []) {
            $message .= ' Harga manual untuk item yang berubah dikosongkan; isi ulang jika masih berharga ganda.';
        }

        return back()->with('ok', $message);
    }

    public function saveManualPosPrices(Request $request, PosPricing $posPricing): RedirectResponse
    {
        $data = $request->validate([
            'manual_prices' => 'present|array|max:5000',
            'manual_prices.*' => 'nullable|integer|min:1|max:4294967295',
        ]);
        $variantIds = array_keys($data['manual_prices']);

        foreach ($variantIds as $variantId) {
            if (! ctype_digit((string) $variantId) || (int) $variantId < 1) {
                throw ValidationException::withMessages([
                    'manual_prices' => 'Varian untuk harga manual tidak valid.',
                ]);
            }
        }

        $variants = Variant::with('product')->whereIn('id', $variantIds)->get()->keyBy('id');
        $manualPrices = [];

        foreach ($data['manual_prices'] as $variantId => $price) {
            $variant = $variants->get((int) $variantId);
            if (! $variant || ! $posPricing->needsManualPrice($variant->product)) {
                throw ValidationException::withMessages([
                    "manual_prices.{$variantId}" => 'Harga manual hanya bisa disimpan untuk barang yang cocok persis dengan item berharga ganda di daftar harga.',
                ]);
            }

            if ($price !== null) {
                $manualPrices[(string) $variant->id] = (int) $price;
            }
        }

        Setting::put('pos_manual_prices', json_encode($manualPrices, JSON_THROW_ON_ERROR));

        return back()->with('ok', 'Harga POS manual berhasil disimpan.');
    }

    public function saveCustomOrderPricing(Request $request): RedirectResponse
    {
        $sizes = implode(',', Setting::CUSTOM_ORDER_SIZES);
        foreach (['jersey_categories', 'shirt_categories'] as $categoryField) {
            $categories = $request->input("prices.$categoryField", []);

            if (! is_array($categories)) {
                continue;
            }

            foreach (array_keys($categories) as $categoryId) {
                if (! is_string($categoryId) || ! preg_match('/\A[a-z][a-z0-9_-]{0,63}\z/', $categoryId)) {
                    throw ValidationException::withMessages([
                        "prices.$categoryField" => 'Kode kategori tidak valid. Muat ulang halaman lalu coba kembali.',
                    ]);
                }
            }
        }

        $rules = [
            'prices' => 'required|array:jersey_categories,shirt_categories,jersey,jersey_addons,baju,bahan_pelanggan,dtf',
            'prices.jersey_categories' => 'required|array|min:1|max:50',
            'prices.jersey_categories.*' => 'required|string|max:80',
            'prices.shirt_categories' => 'sometimes|array|min:1|max:50',
            'prices.shirt_categories.*' => 'required|string|max:80',
            'prices.jersey' => 'required|array|min:1|max:50',
            'prices.jersey.*' => 'required|array:japan,china',
            'prices.jersey.*.japan' => 'required|array:'.$sizes,
            'prices.jersey.*.japan.*' => 'nullable|integer|min:0',
            'prices.jersey.*.china' => 'required|array:'.$sizes,
            'prices.jersey.*.china.*' => 'nullable|integer|min:0',
            'prices.jersey_addons' => 'required|array:embos,embos_timbul,stabilo',
            'prices.jersey_addons.embos' => 'present|nullable|integer|min:0',
            'prices.jersey_addons.embos_timbul' => 'present|nullable|integer|min:0',
            'prices.jersey_addons.stabilo' => 'present|nullable|integer|min:0',
            'prices.baju' => 'sometimes|array|min:1|max:50',
            'prices.baju.*' => 'required_with:prices.baju|array:'.$sizes,
            'prices.baju.*.*' => 'nullable|integer|min:0',
            'prices.bahan_pelanggan' => 'required|array:press,no_press',
            'prices.bahan_pelanggan.press' => 'nullable|integer|min:0',
            'prices.bahan_pelanggan.no_press' => 'nullable|integer|min:0',
            'prices.dtf' => 'required|array:Meter,Lembar,Pcs',
            'prices.dtf.*' => 'nullable|integer|min:0',
        ];

        $data = $request->validate($rules);
        $prices = array_replace(Setting::customOrderPricing(), $data['prices']);

        foreach ([
            'jersey_categories' => 'jersey',
            'shirt_categories' => 'baju',
        ] as $categoryField => $priceField) {
            $categoryIds = array_keys($prices[$categoryField]);
            $priceCategoryIds = array_keys($prices[$priceField]);
            if (array_diff($categoryIds, $priceCategoryIds) !== [] || array_diff($priceCategoryIds, $categoryIds) !== []) {
                throw ValidationException::withMessages([
                    "prices.$priceField" => 'Setiap kategori harus memiliki daftar harga yang sesuai.',
                ]);
            }

            $names = array_map(fn ($name) => mb_strtolower(trim($name)), array_values($prices[$categoryField]));
            if (count($names) !== count(array_unique($names))) {
                throw ValidationException::withMessages([
                    "prices.$categoryField" => 'Nama kategori tidak boleh duplikat.',
                ]);
            }

            $prices[$categoryField] = array_map('trim', $prices[$categoryField]);
        }

        foreach (['jersey', 'jersey_addons', 'baju', 'bahan_pelanggan', 'dtf'] as $priceField) {
            array_walk_recursive($prices[$priceField], function (&$price): void {
                $price = $price === null ? null : (int) $price;
            });
        }

        Setting::put('custom_order_pricing', json_encode($prices, JSON_THROW_ON_ERROR));

        return back()->with('ok', 'Daftar harga pesanan custom berhasil disimpan.');
    }

    public function payment()
    {
        return view('settings.payment', ['pay' => Setting::payment()]);
    }

    public function savePayment(Request $r)
    {
        $d = $r->validate([
            'bank_name' => 'nullable|string|max:60', 'bank_account' => 'nullable|string|max:40', 'bank_holder' => 'nullable|string|max:80',
            'qris_image' => 'nullable|image|max:4096', 'remove_qris' => 'nullable|boolean', 'transfer_unique_code' => 'nullable|boolean',
        ]);
        foreach (['bank_name', 'bank_account', 'bank_holder'] as $k) {
            Setting::put($k, trim($d[$k] ?? ''));
        }
        Setting::put('transfer_unique_code', $r->boolean('transfer_unique_code') ? '1' : '0');

        $old = Setting::val('qris_image');
        if ($r->hasFile('qris_image')) {
            $file = $r->file('qris_image');

            // Ekstensi selalu ditentukan sendiri: kalau ekstensi PHP "fileinfo" mati, store() menghasilkan
            // file tanpa ekstensi dan gambar tidak bisa ditampilkan.
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
            $ext = strtolower($file->getClientOriginalExtension());
            if (! in_array($ext, $allowed, true)) {
                $ext = strtolower((string) $file->guessExtension());
            }
            if (! in_array($ext, $allowed, true)) {
                $ext = 'png';
            }

            $path = $file->storeAs('settings', Str::random(40).'.'.$ext, 'public');   // file tidak diubah agar QR tetap terbaca
            if ($old) {
                Storage::disk('public')->delete($old);
            }
            Setting::put('qris_image', $path);
        } elseif ($r->boolean('remove_qris') && $old) {
            Storage::disk('public')->delete($old);
            Setting::put('qris_image', '');
        }

        return back()->with('ok', 'Pengaturan pembayaran disimpan.');
    }
}
