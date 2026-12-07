<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Variant;
use App\Support\PosPricing;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    // Stok Barang: dilihat semua role. Kasir hanya melihat (tanpa harga beli dan tanpa pengelolaan).
    public function index(Request $r, PosPricing $pricing)
    {
        $products = Product::with(['category', 'variants'])
            ->when($r->kind, fn ($q) => $q->where('kind', $r->kind))
            ->when($r->category, fn ($q) => $q->where('category_id', $r->category))
            ->when($r->q, fn ($q) => $q->where('name', 'like', '%'.$r->q.'%'))
            ->orderBy('name')->get();

        $totals = Variant::join('products', 'products.id', '=', 'variants.product_id')
            ->groupBy('products.kind')->selectRaw('products.kind k, SUM(variants.stock) s')->pluck('s', 'k');
        $posAvailability = $products->mapWithKeys(fn (Product $product) => [
            $product->id => $product->variants->contains(fn (Variant $variant) => $pricing->priceFor($product, $variant) !== null),
        ]);

        return view('stock.index', [
            'groups' => $products->groupBy(fn ($p) => $p->category->name)->sortKeys(),
            'all' => Category::orderBy('name')->get(),
            'kinds' => Product::KINDS,
            'totals' => $totals,
            'posAvailability' => $posAvailability,
            'priceListOptions' => $pricing->priceListOptions(),
            'canEdit' => $r->user()->isAdmin(),
        ]);
    }

    // Produk baru: tiap kombinasi warna dan ukuran punya harga beli dan stok sendiri.
    public function store(Request $r, PosPricing $pricing)
    {
        $d = $r->validate([
            'category' => 'required|string|max:60',
            'name' => 'required|string|max:120',
            'kind' => 'required|in:jual,polos,sablon',
            'pos_price_item_key' => 'required_if:kind,jual,polos|nullable|string|max:64',
            'image' => 'nullable|image|max:8192',
            'variants' => 'required|array|min:1',
            'variants.*.size' => 'required|string|max:20',
            'variants.*.color' => 'nullable|string|max:40',
            'variants.*.buy_price' => 'required|integer|min:0',
            'variants.*.stock' => 'nullable|integer|min:0',
        ]);
        $this->validatePriceListItem($d['kind'], $d['pos_price_item_key'] ?? null, $pricing);
        $seen = [];
        foreach ($d['variants'] as $v) {
            $key = mb_strtolower(trim($v['size'])).'|'.mb_strtolower(trim($v['color'] ?? ''));
            abort_if(isset($seen[$key]), 422, 'Ada kombinasi ukuran dan warna yang sama dua kali: '.$v['size'].' '.($v['color'] ?? ''));
            $seen[$key] = true;
        }

        DB::transaction(function () use ($d, $r) {
            $cat = Category::firstOrCreate(['name' => trim($d['category'])]);
            $p = Product::create([
                'category_id' => $cat->id, 'name' => $d['name'], 'kind' => $d['kind'],
                'active' => $d['kind'] === 'jual' && $r->boolean('active', true),
                'pos_price_item_key' => in_array($d['kind'], ['jual', 'polos'], true) ? $d['pos_price_item_key'] : null,
                'image' => $r->hasFile('image') ? $this->saveImage($r->file('image')) : null,
            ]);
            foreach ($d['variants'] as $v) {
                $this->makeVariant($p, $v);
            }
        });

        return back()->with('ok', 'Produk ditambahkan ke Stok Barang');
    }

    public function updateProduct(Request $r, Product $product, PosPricing $pricing)
    {
        $d = $r->validate([
            'name' => 'required|string|max:120', 'kind' => 'required|in:jual,polos,sablon',
            'pos_price_item_key' => 'required_if:kind,jual,polos|nullable|string|max:64',
            'image' => 'nullable|image|max:8192', 'remove_image' => 'nullable|boolean', 'active' => 'nullable|boolean',
        ]);
        $this->validatePriceListItem($d['kind'], $d['pos_price_item_key'] ?? null, $pricing);
        $data = [
            'name' => $d['name'],
            'kind' => $d['kind'],
            'active' => $d['kind'] === 'jual' && $r->boolean('active'),
            'pos_price_item_key' => in_array($d['kind'], ['jual', 'polos'], true) ? $d['pos_price_item_key'] : null,
        ];
        if ($r->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $data['image'] = $this->saveImage($r->file('image'));
        } elseif ($r->boolean('remove_image') && $product->image) {
            Storage::disk('public')->delete($product->image);
            $data['image'] = null;
        }
        $product->update($data);

        return back()->with('ok', 'Produk diperbarui');
    }

    public function storeVariant(Request $r, Product $product)
    {
        // Bisa banyak warna dan ukuran sekaligus. Kombinasi yang sudah ada dilewati, bukan error.
        $d = $r->validate([
            'variants' => 'required|array|min:1',
            'variants.*.size' => 'required|string|max:20',
            'variants.*.color' => 'nullable|string|max:40',
            'variants.*.buy_price' => 'required|integer|min:0',
            'variants.*.stock' => 'nullable|integer|min:0',
        ]);

        $added = 0;
        $skipped = [];
        DB::transaction(function () use ($d, $product, &$added, &$skipped) {
            $seen = [];
            foreach ($d['variants'] as $v) {
                $color = $v['color'] ?? '';
                $key = mb_strtolower(trim($v['size'])).'|'.mb_strtolower(trim($color));
                if (isset($seen[$key]) || Variant::exists3($product->id, $v['size'], $color)) {
                    $skipped[] = trim($color.' '.$v['size']);

                    continue;
                }
                $seen[$key] = true;
                $this->makeVariant($product, $v);
                $added++;
            }
        });

        $msg = $added.' varian ditambahkan';
        if ($skipped) {
            $msg .= '. Dilewati karena sudah ada: '.implode(', ', $skipped);
        }

        return back()->with($added ? 'ok' : 'error', $msg);
    }

    // Ubah stok minimum dan koreksi stok (stok opname).
    public function updateVariant(Request $r, Variant $variant)
    {
        $variant->update($r->validate([
            'min_stock' => 'required|integer|min:0', 'stock' => 'required|integer|min:0',
        ]));

        return back()->with('ok', 'Varian diperbarui');
    }

    // Hapus satu varian (warna + ukuran). Gagal dengan pesan jika sudah dipakai di transaksi/belanja.
    public function destroyVariant(Variant $variant)
    {
        try {
            $variant->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'Varian tidak bisa dihapus karena sudah dipakai di transaksi atau belanja. Set stoknya ke 0 saja.');
        }

        return back()->with('ok', 'Varian dihapus');
    }

    // Hapus satu barang beserta semua variannya dan fotonya.
    public function destroyProduct(Product $product)
    {
        try {
            DB::transaction(function () use ($product) {
                $product->variants()->delete();
                $product->delete();
            });
        } catch (QueryException $e) {
            return back()->with('error', 'Barang tidak bisa dihapus karena sudah dipakai di transaksi atau belanja. Sembunyikan dari kasir saja.');
        }
        // Foto dihapus setelah transaksi database berhasil
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        return back()->with('ok', 'Barang dihapus');
    }

    // Halaman cetak label barcode (SKU) untuk ditempel di baju.
    public function labels(Request $r)
    {
        $variants = Variant::with('product.category')
            ->whereHas('product', fn ($q) => $q
                ->when($r->category, fn ($q) => $q->where('category_id', $r->category))
                ->when($r->product, fn ($q) => $q->where('id', $r->product)))
            ->orderBy('product_id')->orderBy('id')->get();

        $labels = collect();
        foreach ($variants as $v) {
            $n = $r->mode === 'stock' ? $v->stock : max((int) $r->input('copies', 1), 1);
            for ($i = 0; $i < min($n, 200); $i++) {
                $labels->push($v);
            }
        }

        return view('stock.labels', [
            'labels' => $labels, 'all' => Category::orderBy('name')->get(), 'products' => Product::orderBy('name')->get(),
        ]);
    }

    private function makeVariant(Product $p, array $v): Variant
    {
        $variant = $p->variants()->create([
            'size' => Variant::normSize($v['size']), 'color' => Variant::normColor($v['color'] ?? ''),
            'sku' => (string) Str::uuid(),
            'stock' => $v['stock'] ?? 0, 'buy_price' => $v['buy_price'],
        ]);
        $variant->update(['sku' => sprintf('OD%05d', $variant->id)]);   // SKU pendek untuk barcode

        return $variant;
    }

    private function validatePriceListItem(string $kind, ?string $priceItemKey, PosPricing $pricing): void
    {
        if (! in_array($kind, ['jual', 'polos'], true)) {
            return;
        }

        $validKeys = array_column($pricing->priceListOptions(), 'key');
        if ($priceItemKey === null || ! in_array($priceItemKey, $validKeys, true)) {
            throw ValidationException::withMessages([
                'pos_price_item_key' => 'Pilih item harga yang tersedia di Daftar Harga sebelum menyimpan stok Display atau Polos.',
            ]);
        }
    }

    // Perkecil foto (maks 700 px) supaya kasir tetap cepat, dan luruskan orientasi foto HP.
    private function saveImage($file): string
    {
        $name = 'products/'.Str::uuid().'.jpg';
        if (function_exists('imagecreatefromstring') && ($src = @imagecreatefromstring(file_get_contents($file->getRealPath())))) {
            if (function_exists('exif_read_data') && function_exists('imagerotate')) {
                $o = @exif_read_data($file->getRealPath())['Orientation'] ?? 1;
                $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
                if ($angle && ($rot = imagerotate($src, $angle, 0))) {
                    $src = $rot;
                }
            }
            $w = imagesx($src);
            $h = imagesy($src);
            $scale = min(1, 700 / max($w, $h));
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            ob_start();
            imagejpeg($dst, null, 82);
            $data = ob_get_clean();
            Storage::disk('public')->put($name, $data);

            return $name;
        }

        return $file->store('products', 'public');
    }
}
