<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const CUSTOM_ORDER_SIZES = ['YXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'];

    public const PRICE_LIST_MODEL_CATEGORIES = [
        'denim' => 'Denim',
        'jaket' => 'Jaket',
    ];

    public const CUSTOM_ORDER_JERSEY_CATEGORIES = [
        'pendek' => 'Jersey Pendek',
        'atasan_saja' => 'Jersey Atasan Saja',
        'panjang' => 'Jersey Panjang',
        'set_panjang' => 'Jersey 1 Set Panjang',
        'panjang_premium_jaring' => 'Jersey Panjang Pola Premium (Samping Jaring)',
        'panjang_hoodie' => 'Jersey Panjang Hoodie',
        'panjang_spandek' => 'Jersey Panjang (Bahan Spandek)',
        'pendek_spandek' => 'Jersey Pendek (Bahan Spandek)',
        'pendek_polo' => 'Jersey Pendek Polo',
        'panjang_polo' => 'Jersey Panjang Polo',
        'panjang_hoodie_resleting_dada' => 'Jersey Panjang Hoodie Resleting Dada',
        'futsal_1_stel' => 'Jersey Futsal (1 Stel)',
    ];

    public const CUSTOM_ORDER_SHIRT_CATEGORIES = [
        'cotton_combed_20s' => 'Cotton Combed 20s',
        'cotton_combed_24s' => 'Cotton Combed 24s',
        'cotton_combed_30s' => 'Cotton Combed 30s',
    ];

    public const CUSTOM_ORDER_JERSEY_ADDONS = [
        'embos' => ['label' => 'Bahan Embos', 'default_price' => 10000],
        'embos_timbul' => ['label' => 'Embos Timbul', 'default_price' => 20000],
        'stabilo' => ['label' => 'Mesin Stabilo', 'default_price' => 10000],
    ];

    protected $guarded = [];

    public static function val(string $key, $default = null)
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }

    public static function priceListModels(): array
    {
        $stored = static::val('pricelist_model_items');

        if ($stored === null) {
            return [
                ['id' => 'denim', 'category' => 'denim', 'name' => 'Denim', 'price' => null],
                ['id' => 'jaket', 'category' => 'jaket', 'name' => 'Jaket', 'price' => null],
            ];
        }

        $models = json_decode($stored, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($models)) {
            throw new \UnexpectedValueException('Daftar model harga Denim dan Jaket tidak valid.');
        }

        $normalized = [];
        $ids = [];

        foreach ($models as $model) {
            if (
                ! is_array($model)
                || ! is_string($model['id'] ?? null)
                || ! preg_match('/\A[a-z0-9_-]{1,54}\z/', $model['id'])
                || ! is_string($model['category'] ?? null)
                || ! array_key_exists($model['category'], self::PRICE_LIST_MODEL_CATEGORIES)
                || ! is_string($model['name'] ?? null)
                || trim($model['name']) === ''
            ) {
                throw new \UnexpectedValueException('Data model harga Denim dan Jaket tidak valid.');
            }

            $price = $model['price'] ?? null;
            if ($price !== null && (! is_int($price) || $price < 1)) {
                throw new \UnexpectedValueException('Harga model Denim dan Jaket harus berupa nominal positif.');
            }

            if (in_array($model['id'], $ids, true)) {
                throw new \UnexpectedValueException('ID model harga Denim dan Jaket tidak boleh duplikat.');
            }

            $ids[] = $model['id'];
            $normalized[] = [
                'id' => $model['id'],
                'category' => $model['category'],
                'name' => trim($model['name']),
                'price' => $price,
            ];
        }

        return $normalized;
    }

    public static function printedPriceList(): array
    {
        $priceList = config('pricelist');
        $stored = static::val('pricelist_prices');

        if ($stored === null) {
            return $priceList;
        }

        $overrides = json_decode($stored, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($overrides) || ! is_array($overrides['sections'] ?? null)) {
            throw new \UnexpectedValueException('Daftar harga barang tidak valid.');
        }

        foreach ($priceList['sections'] as $sectionIndex => $section) {
            $sectionOverrides = $overrides['sections'][$section['title']] ?? [];
            if (! is_array($sectionOverrides)) {
                throw new \UnexpectedValueException('Harga pada bagian daftar harga tidak valid.');
            }

            $itemOverrides = $sectionOverrides['items'] ?? [];
            if (! is_array($itemOverrides)) {
                throw new \UnexpectedValueException('Harga item daftar harga tidak valid.');
            }

            foreach ($section['items'] as $itemIndex => $item) {
                $price = $itemOverrides[$item['name']] ?? null;
                if ($price !== null) {
                    if (! is_string($price)) {
                        throw new \UnexpectedValueException('Format harga item daftar harga tidak valid.');
                    }

                    $priceList['sections'][$sectionIndex]['items'][$itemIndex]['price'] = $price;
                }
            }

            $addonPrice = $sectionOverrides['addon'] ?? null;
            if ($addonPrice !== null) {
                if (! isset($section['addon']) || ! is_string($addonPrice)) {
                    throw new \UnexpectedValueException('Format harga tambahan daftar harga tidak valid.');
                }

                $priceList['sections'][$sectionIndex]['addon']['price'] = $addonPrice;
            }
        }

        return $priceList;
    }

    public static function customOrderPricingDefaults(): array
    {
        $jersey = [];
        $shirt = [];

        foreach (array_keys(self::CUSTOM_ORDER_JERSEY_CATEGORIES) as $category) {
            $jersey[$category] = [
                'japan' => array_fill_keys(self::CUSTOM_ORDER_SIZES, null),
                'china' => array_fill_keys(self::CUSTOM_ORDER_SIZES, null),
            ];
        }

        foreach (array_keys(self::CUSTOM_ORDER_SHIRT_CATEGORIES) as $category) {
            $shirt[$category] = array_fill_keys(self::CUSTOM_ORDER_SIZES, null);
        }

        return [
            'jersey_categories' => self::CUSTOM_ORDER_JERSEY_CATEGORIES,
            'shirt_categories' => self::CUSTOM_ORDER_SHIRT_CATEGORIES,
            'jersey' => $jersey,
            'jersey_addons' => array_map(
                fn (array $addon): int => $addon['default_price'],
                self::CUSTOM_ORDER_JERSEY_ADDONS,
            ),
            'baju' => $shirt,
            'bahan_pelanggan' => ['press' => null, 'no_press' => null],
            'dtf' => ['Meter' => null, 'Lembar' => null, 'Pcs' => null],
        ];
    }

    public static function customOrderPricing(): array
    {
        $stored = static::val('custom_order_pricing');

        if ($stored === null) {
            return static::customOrderPricingDefaults();
        }

        $pricing = json_decode($stored, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($pricing)) {
            throw new \UnexpectedValueException('Daftar harga pesanan custom tidak valid.');
        }

        $defaults = static::customOrderPricingDefaults();
        $jerseyCategories = self::normalizeCustomOrderCategories(
            $pricing['jersey_categories'] ?? self::CUSTOM_ORDER_JERSEY_CATEGORIES,
        );
        $shirtCategories = self::normalizeCustomOrderCategories(
            $pricing['shirt_categories'] ?? self::CUSTOM_ORDER_SHIRT_CATEGORIES,
        );
        $storedJerseyPrices = $pricing['jersey'] ?? [];
        $storedShirtPrices = $pricing['baju'] ?? [];
        $storedJerseyAddons = $pricing['jersey_addons'] ?? [];

        if (! is_array($storedJerseyPrices) || ! is_array($storedShirtPrices) || ! is_array($storedJerseyAddons)) {
            throw new \UnexpectedValueException('Daftar harga jersey atau kaos tidak valid.');
        }

        $legacyJerseyPrices = [];

        foreach (['japan', 'china'] as $machine) {
            if (isset($storedJerseyPrices[$machine]) && is_array($storedJerseyPrices[$machine])) {
                $legacySizes = array_intersect(self::CUSTOM_ORDER_SIZES, array_keys($storedJerseyPrices[$machine]));

                if ($legacySizes !== []) {
                    $legacyJerseyPrices[$machine] = $storedJerseyPrices[$machine];
                    unset($storedJerseyPrices[$machine]);
                }
            }
        }

        $legacyShirtPrices = [];
        $legacySizes = array_intersect(self::CUSTOM_ORDER_SIZES, array_keys($storedShirtPrices));
        if ($legacySizes !== []) {
            $legacyShirtPrices = $storedShirtPrices;
            $storedShirtPrices = [];
        }

        $jerseyPrices = [];
        foreach ($jerseyCategories as $category => $label) {
            $categoryPrices = $storedJerseyPrices[$category] ?? [];
            if (! is_array($categoryPrices)) {
                throw new \UnexpectedValueException("Tarif kategori jersey {$label} tidak valid.");
            }

            foreach (['japan', 'china'] as $machine) {
                $machinePrices = $categoryPrices[$machine] ?? [];
                $jerseyPrices[$category][$machine] = self::normalizeCustomOrderPriceTable($machinePrices);

                foreach (self::CUSTOM_ORDER_SIZES as $size) {
                    if ($jerseyPrices[$category][$machine][$size] === null) {
                        $jerseyPrices[$category][$machine][$size] = $legacyJerseyPrices[$machine][$size] ?? null;
                    }
                }
            }
        }

        $shirtPrices = [];
        foreach ($shirtCategories as $category => $label) {
            $shirtPrices[$category] = self::normalizeCustomOrderPriceTable($storedShirtPrices[$category] ?? []);

            foreach (self::CUSTOM_ORDER_SIZES as $size) {
                if ($shirtPrices[$category][$size] === null) {
                    $shirtPrices[$category][$size] = $legacyShirtPrices[$size] ?? null;
                }
            }
        }

        return [
            'jersey_categories' => $jerseyCategories,
            'shirt_categories' => $shirtCategories,
            'jersey' => $jerseyPrices,
            'jersey_addons' => array_replace($defaults['jersey_addons'], $storedJerseyAddons),
            'baju' => $shirtPrices,
            'bahan_pelanggan' => array_replace($defaults['bahan_pelanggan'], $pricing['bahan_pelanggan'] ?? []),
            'dtf' => array_replace($defaults['dtf'], $pricing['dtf'] ?? []),
        ];
    }

    private static function normalizeCustomOrderCategories(mixed $categories): array
    {
        if (! is_array($categories) || $categories === []) {
            throw new \UnexpectedValueException('Kategori pesanan custom tidak valid.');
        }

        $normalized = [];
        $names = [];

        foreach ($categories as $id => $name) {
            if (! is_string($id) || ! preg_match('/\A[a-z][a-z0-9_-]{0,63}\z/', $id) || ! is_string($name) || trim($name) === '') {
                throw new \UnexpectedValueException('Nama atau kode kategori pesanan custom tidak valid.');
            }

            $normalizedName = trim($name);
            $normalizedKey = mb_strtolower($normalizedName);
            if (in_array($normalizedKey, $names, true)) {
                throw new \UnexpectedValueException('Nama kategori pesanan custom tidak boleh duplikat.');
            }

            $normalized[$id] = $normalizedName;
            $names[] = $normalizedKey;
        }

        return $normalized;
    }

    private static function normalizeCustomOrderPriceTable(mixed $prices): array
    {
        if (! is_array($prices)) {
            throw new \UnexpectedValueException('Rincian tarif pesanan custom tidak valid.');
        }

        return array_replace(
            array_fill_keys(self::CUSTOM_ORDER_SIZES, null),
            array_intersect_key($prices, array_flip(self::CUSTOM_ORDER_SIZES)),
        );
    }

    // Data pembayaran toko untuk ditampilkan di kasir (QRIS, rekening)
    public static function payment(): array
    {
        try {
            $img = static::val('qris_image');

            return [
                'qris_image_url' => $img ? asset('storage/'.$img) : null,
                'bank_name' => (string) static::val('bank_name', ''),
                'bank_account' => (string) static::val('bank_account', ''),
                'bank_holder' => (string) static::val('bank_holder', ''),
                'unique_code' => static::val('transfer_unique_code', '1') === '1',
            ];
        } catch (\Throwable $e) {
            return ['qris_image_url' => null, 'bank_name' => '', 'bank_account' => '', 'bank_holder' => '', 'unique_code' => false];
        }
    }
}
