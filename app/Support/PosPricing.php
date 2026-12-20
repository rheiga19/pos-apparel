<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Setting;
use App\Models\Variant;
use UnexpectedValueException;

class PosPricing
{
    public const CUSTOM_ORDER_PRINT_SECTION = 'Layanan custom';

    public const CUSTOM_ORDER_PRINT_ITEM = 'Sablon + press Baju + cetak';

    private ?array $manualPrices = null;

    private ?array $priceList = null;

    public function priceFor(Product $product, Variant $variant): ?int
    {
        if ($this->isJersey($product->name)) {
            return null;
        }

        $entries = $this->entriesFor($product->name, $product->pos_price_item_key);
        if ($entries === []) {
            return null;
        }

        if (count($entries) !== 1) {
            return $this->manualPrices()[$variant->id] ?? null;
        }

        $priceText = (string) ($entries[0]['item']['price'] ?? '');
        if (trim($priceText) === '') {
            return null;
        }

        $price = $this->singlePrice($priceText);
        if ($price === null) {
            return $this->manualPrices()[$variant->id] ?? null;
        }

        return $price + $this->sizeSurcharge($variant->size, $entries[0]['section']);
    }

    public function priceListItemPrice(string $sectionTitle, string $itemName): ?int
    {
        $entries = $this->entriesFor($itemName, self::priceItemKey($sectionTitle, $itemName));

        if (count($entries) !== 1) {
            return null;
        }

        return $this->singlePrice($entries[0]['item']['price'] ?? '');
    }

    public function needsManualPrice(Product $product): bool
    {
        if ($this->isJersey($product->name)) {
            return false;
        }

        $entries = $this->entriesFor($product->name, $product->pos_price_item_key);

        if (count($entries) !== 1) {
            return $entries !== [];
        }

        $priceText = (string) ($entries[0]['item']['price'] ?? '');

        return trim($priceText) !== '' && $this->singlePrice($priceText) === null;
    }

    public function manualPrices(): array
    {
        if ($this->manualPrices !== null) {
            return $this->manualPrices;
        }

        $prices = json_decode((string) Setting::val('pos_manual_prices', '{}'), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($prices)) {
            throw new UnexpectedValueException('Daftar harga POS manual tidak valid.');
        }

        $normalized = [];
        foreach ($prices as $variantId => $price) {
            if (! ctype_digit((string) $variantId) || (int) $variantId < 1 || ! is_int($price) || $price < 1) {
                throw new UnexpectedValueException('Harga POS manual harus berupa nominal positif per varian.');
            }

            $normalized[(int) $variantId] = $price;
        }

        return $this->manualPrices = $normalized;
    }

    public function priceListOptions(): array
    {
        $options = [];

        foreach ($this->priceList()['sections'] as $section) {
            $items = $section['items'] ?? [];
            if (isset($section['addon'])) {
                $items[] = $section['addon'];
            }

            foreach ($items as $item) {
                if (($item['stock_selectable'] ?? true) === false) {
                    continue;
                }

                if ($this->isJersey($item['name'] ?? '')) {
                    continue;
                }

                $options[] = [
                    'key' => self::priceItemKey($section['title'], $item['name']),
                    'name' => $item['name'],
                    'section' => $section['title'],
                    'price' => $item['price'],
                ];
            }
        }

        foreach ($this->modelPriceEntries() as $entry) {
            $options[] = [
                'key' => $entry['item']['key'],
                'name' => $entry['item']['name'],
                'section' => $entry['section']['title'],
                'price' => $entry['item']['price'] ?? 'Belum diatur',
            ];
        }

        return $options;
    }

    public static function priceItemKey(string $sectionTitle, string $itemName): string
    {
        return 'list_'.sha1($sectionTitle."\0".$itemName);
    }

    private function entriesFor(string $productName, ?string $priceItemKey = null): array
    {
        $entries = [];

        foreach ($this->priceList()['sections'] as $section) {
            $items = $section['items'] ?? [];
            if (isset($section['addon'])) {
                $items[] = $section['addon'];
            }

            foreach ($items as $item) {
                $matches = $priceItemKey === null
                    ? ($item['name'] ?? null) === $productName
                    : self::priceItemKey($section['title'], $item['name']) === $priceItemKey;

                if ($matches) {
                    $entries[] = ['item' => $item, 'section' => $section];
                }
            }
        }

        foreach ($this->modelPriceEntries() as $entry) {
            $matches = $priceItemKey === null
                ? $entry['item']['name'] === $productName
                : $entry['item']['key'] === $priceItemKey;

            if ($matches) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    private function modelPriceEntries(): array
    {
        $entries = [];

        foreach (Setting::priceListModels() as $model) {
            $entries[] = [
                'item' => [
                    'key' => 'model_'.$model['id'],
                    'name' => $model['name'],
                    'price' => $model['price'] === null
                        ? null
                        : 'Rp '.number_format($model['price'], 0, ',', '.').' / pcs',
                ],
                'section' => [
                    'title' => Setting::PRICE_LIST_MODEL_CATEGORIES[$model['category']],
                    'notes' => [],
                ],
            ];
        }

        return $entries;
    }

    private function priceList(): array
    {
        return $this->priceList ??= Setting::printedPriceList();
    }

    private function singlePrice(string $priceText): ?int
    {
        if (str_contains(mb_strtolower($priceText), 'mulai dari')) {
            return null;
        }

        preg_match_all('/Rp\s*([0-9]+(?:[.,][0-9]{3})*)/iu', $priceText, $matches, PREG_OFFSET_CAPTURE);
        if (count($matches[1]) !== 1) {
            return null;
        }

        $rawPrice = $matches[1][0][0];
        $remainingPriceText = substr($priceText, $matches[1][0][1] + strlen($rawPrice));
        $nextCharacter = substr($remainingPriceText, 0, 1);
        if ($nextCharacter !== '' && ! preg_match('/[\s\/+]/u', $nextCharacter)) {
            return null;
        }
        if (preg_match('/\/\s*(?:Rp\s*)?[0-9]/iu', $remainingPriceText)) {
            return null;
        }

        $price = (int) str_replace(['.', ','], '', $rawPrice);

        return $price > 0 ? $price : null;
    }

    private function sizeSurcharge(string $size, array $section): int
    {
        if (! preg_match('/^(?:XXL|[2-9]XL)$/i', trim($size))) {
            return 0;
        }

        foreach ($section['notes'] ?? [] as $note) {
            if (preg_match('/ukuran lebih dari xl:\s*tambah\s*Rp\s*([0-9.]+)/iu', $note, $matches)) {
                return (int) str_replace('.', '', $matches[1]);
            }
        }

        return 0;
    }

    private function isJersey(string $productName): bool
    {
        return str_contains(mb_strtolower($productName), 'jersey');
    }
}
