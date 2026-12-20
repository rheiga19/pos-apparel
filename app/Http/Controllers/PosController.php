<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Variant;
use App\Support\Brand;
use App\Support\PosPricing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosController extends Controller
{
    // Jenis produk yang tampil di kasir ("jasa" = layanan tanpa stok, misalnya DTF per meter)
    private const KINDS = ['jual', 'jasa'];

    public function index()
    {
        return view('pos.index', [
            'categories' => Category::whereHas('products', fn ($q) => $q->whereIn('kind', self::KINDS))->orderBy('name')->get(),
            'pending' => Sale::where('status', 'pending')->count(),
            'pay' => Setting::payment(),
        ]);
    }

    // Harga tiap varian diambil dari daftar harga, sedangkan stok tetap berasal dari varian.
    // Diambil per produk (bukan per varian) supaya produk baru tidak terpotong oleh batas jumlah baris.
    public function search(Request $r, PosPricing $pricing)
    {
        $order = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '2XL', '3XL', 'All Size'];

        $products = Product::with(['category', 'variants'])
            ->where('active', true)
            ->whereIn('kind', self::KINDS)
            ->whereHas('variants')
            ->when($r->category, fn ($q) => $q->where('category_id', $r->category))
            ->when($r->q, fn ($q) => $q->where(function ($q) use ($r) {
                $q->where('name', 'like', "%{$r->q}%")
                    ->orWhereHas('variants', fn ($v) => $v->where('sku', $r->q));
            }))
            ->orderBy('name')
            ->limit(300)
            ->get();

        return $products->map(function ($p) use ($order, $pricing) {
            $variants = $p->variants
                ->sortBy(fn ($v) => $v->color.'|'.str_pad((string) (($i = array_search($v->size, $order)) === false ? 99 : $i), 2, '0', STR_PAD_LEFT))
                ->values()
                ->map(function ($v) use ($p, $pricing) {
                    $price = $pricing->priceFor($p, $v);
                    if ($price === null) {
                        return null;
                    }

                    return [
                        'id' => $v->id, 'size' => $v->size, 'color' => $v->color, 'sku' => $v->sku,
                        'price' => $price, 'stock' => $v->stock, 'service' => $p->kind === 'jasa',
                    ];
                })
                ->filter()
                ->values();

            if ($variants->isEmpty()) {
                return null;
            }

            return [
                'id' => $p->id, 'name' => $p->name, 'category' => $p->category->name ?? '-', 'image' => $p->image_url,
                'variants' => $variants,
            ];
        })->filter()->values();
    }

    // Dipakai scanner barcode (USB maupun kamera): cocokkan SKU persis.
    public function scan(Request $r, PosPricing $pricing)
    {
        $v = Variant::with('product.category')->where('sku', trim((string) $r->code))
            ->whereHas('product', fn ($q) => $q->whereIn('kind', self::KINDS)->where('active', true))->first();
        if (! $v) {
            return response()->json(['message' => 'Barcode '.$r->code.' tidak ditemukan'], 404);
        }
        if ($v->product->kind !== 'jasa' && $v->stock < 1) {
            return response()->json(['message' => "Stok {$v->label} habis"], 422);
        }
        $price = $pricing->priceFor($v->product, $v);
        if ($price === null) {
            return response()->json(['message' => 'Pilih item harga dari Daftar Harga atau atur harga manual jika nominalnya ganda.'], 422);
        }

        return ['id' => $v->id, 'name' => $v->product->name, 'size' => $v->size, 'color' => $v->color,
            'category' => $v->product->category->name ?? '-', 'image' => $v->product->image_url, 'price' => $price, 'stock' => $v->stock];
    }

    public function checkout(Request $r, PosPricing $pricing)
    {
        $data = $r->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:variants,id',
            'items.*.qty' => 'required|integer|min:1',
            'discount' => 'nullable|integer|min:0',
            'paid' => 'nullable|integer|min:0',
            'method' => 'required|in:cash,qris,transfer',
            'confirmed' => 'nullable|boolean',
            'ref' => 'nullable|string|max:40',
            'unique_code' => 'nullable|integer|min:0|max:999',
        ]);

        $sale = DB::transaction(function () use ($data, $pricing) {
            $subtotal = 0;
            $rows = [];
            foreach ($data['items'] as $it) {
                $v = Variant::with('product')->lockForUpdate()->find($it['id']);
                abort_if(! $v, 422, 'Varian barang tidak ditemukan.');
                abort_if(! in_array($v->product->kind, self::KINDS, true) || ! $v->product->active, 422, 'Barang tidak tersedia di kasir.');
                $price = $pricing->priceFor($v->product, $v);
                abort_if($price === null, 422, 'Pilih item harga dari Daftar Harga atau atur harga manual jika nominalnya ganda.');
                $service = $v->product->kind === 'jasa';
                // Jasa (DTF, sablon bahan pelanggan): tanpa stok, modal 0
                if (! $service) {
                    if ($v->stock < $it['qty']) {
                        abort(422, "Stok {$v->label} tinggal {$v->stock}");
                    }
                    $v->decrement('stock', $it['qty']);
                }
                $subtotal += $price * $it['qty'];
                $rows[] = ['variant_id' => $v->id, 'qty' => $it['qty'], 'sell_price' => $price, 'buy_price' => $service ? 0 : $v->buy_price];
            }
            $discount = min($data['discount'] ?? 0, $subtotal);
            $total = $subtotal - $discount;
            $method = $data['method'];
            $cash = $method === 'cash';
            // Tunai langsung lunas. QRIS/transfer: lunas hanya kalau kasir mengonfirmasi uang sudah masuk, selain itu menunggu.
            $confirmed = $cash ? true : (bool) ($data['confirmed'] ?? false);
            if ($cash) {
                abort_if(($data['paid'] ?? 0) < $total, 422, 'Uang bayar kurang');
            }
            $ref = trim((string) ($data['ref'] ?? ''));
            if (! $cash && $confirmed) {
                abort_if(strlen($ref) < 3, 422, 'Isi referensi pembayaran (minimal 3 karakter, misalnya 4 digit terakhir).');
            }
            $code = ($method === 'transfer' && Setting::val('transfer_unique_code', '1') === '1') ? (int) ($data['unique_code'] ?? 0) : 0;

            $sale = Sale::create([
                'invoice' => 'OD-'.now()->format('ymd-His').'-'.random_int(10, 99),
                'user_id' => auth()->id(), 'subtotal' => $subtotal, 'discount' => $discount,
                'total' => $total, 'paid' => $cash ? $data['paid'] : $total, 'method' => $method,
                'status' => $confirmed ? 'paid' : 'pending',
                'ref' => ($confirmed && ! $cash) ? $ref : null,
                'unique_code' => $code, 'pay_amount' => $cash ? null : $total + $code,
                'confirmed_at' => $confirmed ? now() : null, 'confirmed_by' => $confirmed ? auth()->id() : null,
            ]);
            $sale->items()->createMany($rows);

            return $sale;
        });

        $sale->load('items.variant.product', 'cashier');

        return response()->json([
            'sale_id' => $sale->id, 'status' => $sale->status, 'change' => $sale->paid - $sale->total,
            'receipt' => route('pos.receipt', $sale), 'data' => $this->receiptData($sale),
        ]);
    }

    // Daftar transaksi QRIS/transfer yang belum dikonfirmasi
    public function pending()
    {
        return view('pos.pending', [
            'sales' => Sale::with(['items.variant.product', 'cashier'])->where('status', 'pending')->latest()->get(),
        ]);
    }

    // Uang sudah masuk: konfirmasi, lalu struk dicetak oleh halaman
    public function confirm(Request $r, Sale $sale)
    {
        $d = $r->validate(['ref' => 'required|string|min:3|max:40']);
        DB::transaction(function () use ($sale, $d) {
            $s = Sale::lockForUpdate()->find($sale->id);
            abort_if($s->status !== 'pending', 422, 'Transaksi ini sudah dikonfirmasi atau dibatalkan.');
            $s->update(['status' => 'paid', 'ref' => trim($d['ref']), 'confirmed_at' => now(), 'confirmed_by' => auth()->id()]);
        });
        $sale = Sale::with(['items.variant.product', 'cashier'])->find($sale->id);

        return response()->json([
            'sale_id' => $sale->id, 'status' => 'paid',
            'receipt' => route('pos.receipt', $sale), 'data' => $this->receiptData($sale),
        ]);
    }

    // Batal sebelum dibayar: stok dikembalikan (jasa tidak punya stok)
    public function cancelPending(Sale $sale)
    {
        DB::transaction(function () use ($sale) {
            $s = Sale::lockForUpdate()->with('items')->find($sale->id);
            abort_if($s->status !== 'pending', 422, 'Transaksi ini sudah dikonfirmasi atau dibatalkan.');
            foreach ($s->items as $it) {
                $v = Variant::lockForUpdate()->with('product')->find($it->variant_id);
                if ($v && $v->product->kind !== 'jasa') {
                    $v->increment('stock', $it->qty);
                }
            }
            $s->update(['status' => 'void', 'voided_at' => now(), 'voided_by' => auth()->id(), 'void_reason' => 'Dibatalkan sebelum dibayar']);
        });

        return back()->with('ok', 'Transaksi dibatalkan dan stok dikembalikan.');
    }

    public function receipt(Sale $sale)
    {
        return view('pos.receipt', ['sale' => $sale->load('items.variant.product', 'cashier')]);
    }

    public function testPrint()
    {
        return view('pos.test-print');
    }

    // Daftar transaksi lunas hari ini, untuk cetak ulang struk
    public function recent()
    {
        return Sale::with('cashier')
            ->where('status', 'paid')->whereDate('created_at', today())
            ->latest()->limit(30)->get()
            ->map(fn ($s) => [
                'id' => $s->id, 'invoice' => $s->invoice, 'time' => $s->created_at->format('H:i'),
                'total' => $s->total, 'method' => $s->method, 'cashier' => $s->cashier->name,
            ])->values();
    }

    // Data struk satu transaksi (untuk cetak ulang)
    public function receiptJson(Sale $sale)
    {
        abort_if($sale->status !== 'paid', 422, 'Transaksi ini belum lunas atau sudah dibatalkan.');
        $sale->load('items.variant.product', 'cashier');

        return response()->json(['receipt' => route('pos.receipt', $sale), 'data' => $this->receiptData($sale)]);
    }

    private function receiptData(Sale $sale): array
    {
        return [
            'shop' => Brand::shop(), 'address' => env('SHOP_ADDRESS'), 'phone' => env('SHOP_PHONE'),
            'logo' => $this->logoUrl(),
            'invoice' => $sale->invoice, 'date' => $sale->created_at->format('d/m/Y H:i'), 'cashier' => $sale->cashier->name,
            'items' => $sale->items->map(fn ($i) => ['name' => $i->variant->product->name, 'size' => $i->variant->size.($i->variant->color ? ' '.$i->variant->color : ''), 'qty' => $i->qty, 'price' => $i->sell_price])->values(),
            'subtotal' => $sale->subtotal, 'discount' => $sale->discount, 'total' => $sale->total,
            'paid' => $sale->paid, 'change' => $sale->paid - $sale->total, 'method' => $sale->method, 'ref' => $sale->ref,
        ];
    }

    // URL logo toko: file public/images/logo.png (atau .jpg/.svg, dll.)
    private function logoUrl(): ?string
    {
        $f = glob(public_path('images/logo.*'));

        return $f ? '/images/'.basename($f[0]).'?v='.filemtime($f[0]) : null;
    }
}
