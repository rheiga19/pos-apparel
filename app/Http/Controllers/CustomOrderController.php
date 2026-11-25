<?php

namespace App\Http\Controllers;

use App\Models\{CustomOrder, Product, Variant};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CustomOrderController extends Controller
{
    // Ukuran yang boleh dipilih untuk jersey dan baju + cetak (harus sama dengan SIZES di create.blade.php)
    private const JERSEY_SIZES = ['YXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'];

    public function index(Request $r)
    {
        $orders = CustomOrder::with('payments')
            ->when($r->status, fn ($q) => $q->where('status', $r->status))
            ->when($r->q, fn ($q) => $q->where(fn ($q) => $q->where('customer_name', 'like', "%{$r->q}%")->orWhere('invoice', 'like', "%{$r->q}%")))
            ->latest()->paginate(20)->withQueryString();
        return view('orders.index', compact('orders'));
    }

    public function create()
    {
        // stok polos per produk, warna, ukuran (untuk tampilan stok tersisa di form)
        $polos = Product::where('kind', 'polos')->with('variants')->orderBy('name')->get()->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'stock' => $p->variants->groupBy(fn ($v) => (string) $v->color)->map(fn ($vs) => $vs->pluck('stock', 'size')),
        ])->values();
        return view('orders.create', compact('polos'));
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'customer_name' => 'required|string|max:120', 'customer_phone' => 'nullable|string|max:30',
            // Satu pesanan boleh berisi beberapa item: jersey, baju + cetak, bahan pelanggan, DTF saja
            'items' => 'required|array|min:1|max:20',
            'items.*.type' => 'required|in:jersey,baju,bahan_pelanggan,dtf',
            'items.*.name' => 'nullable|string|max:80',
            'items.*.print_type' => 'nullable|string|max:60',
            'items.*.qty' => 'nullable|integer|min:0',
            'items.*.unit' => 'nullable|string|max:20',
            'items.*.press' => 'nullable|boolean',
            'items.*.price' => 'required|integer|min:0',
            'items.*.size_prices' => 'nullable|array',
            'items.*.size_prices.*' => 'nullable|integer|min:0',
            'items.*.sizes' => 'nullable|array',
            'items.*.sizes.*' => 'nullable|integer|min:0',
            'items.*.players' => 'nullable|array|max:300',
            'items.*.players.*.name' => 'nullable|string|max:40',
            'items.*.players.*.number' => 'nullable|string|max:6',
            'items.*.players.*.size' => 'nullable|string|in:'.implode(',', self::JERSEY_SIZES),
            'items.*.blank_product_id' => 'nullable|exists:products,id',
            'items.*.blank_color' => 'nullable|string|max:40',
            'print_size' => 'nullable|string|max:60', 'print_position' => 'nullable|string|max:60',
            'discount' => 'nullable|integer|min:0',
            'deadline' => 'nullable|date', 'design' => 'nullable|file|mimes:png,jpg,jpeg,pdf,svg,ai,psd|max:20480',
            'dp' => 'nullable|integer|min:0', 'method' => 'nullable|in:cash,qris,transfer', 'note' => 'nullable|string',
            'reference' => 'nullable|string|max:40', 'received' => 'nullable|boolean',
        ], [], [
            'items.*.price' => 'harga item', 'items.*.qty' => 'jumlah item', 'customer_name' => 'nama pelanggan',
        ]);

        $defaultNames = ['jersey' => 'Jersey', 'baju' => 'Kaos', 'bahan_pelanggan' => 'Bahan dari pelanggan', 'dtf' => 'DTF'];
        $sizeOrder = array_flip(self::JERSEY_SIZES);

        // Susun tiap item: hitung jumlah, ukuran, kelompok harga, dan subtotal
        $items = [];
        $subtotal = 0; $totalQty = 0; $allSizes = []; $allPlayers = [];
        foreach (array_values($d['items']) as $i => $it) {
            $no = $i + 1;
            $type = $it['type'];
            $price = (int) $it['price'];
            $players = null; $press = null; $unit = 'pcs'; $printType = $it['print_type'] ?? 'DTF';
            $sizePrices = [];

            if ($type === 'jersey') {
                $printType = 'Jersey';
                $players = collect($it['players'] ?? [])
                    ->map(fn ($p) => ['name' => trim($p['name'] ?? ''), 'number' => trim($p['number'] ?? ''), 'size' => $p['size'] ?? 'M'])
                    ->filter(fn ($p) => $p['name'] !== '' || $p['number'] !== '')->values()->all();
                if (! $players) throw ValidationException::withMessages(["items.$i.players" => "Item $no (Jersey): isi minimal 1 pemain."]);
                $sizes = collect($players)->countBy('size')->all();
            } elseif ($type === 'baju') {
                $sizes = collect($it['sizes'] ?? [])->filter(fn ($q) => (int) $q > 0)->map(fn ($q) => (int) $q)->all();
                if (! $sizes) throw ValidationException::withMessages(["items.$i.sizes" => "Item $no (Baju + cetak): isi jumlah per ukuran minimal 1 pcs."]);
            } elseif ($type === 'bahan_pelanggan') {
                $q = (int) ($it['qty'] ?? 0);
                if ($q < 1) throw ValidationException::withMessages(["items.$i.qty" => "Item $no (Bahan pelanggan): isi jumlah minimal 1 pcs."]);
                $sizes = ['Pcs' => $q];
                $press = filter_var($it['press'] ?? true, FILTER_VALIDATE_BOOLEAN);
            } else { // dtf
                $printType = 'DTF';
                $unit = strtolower(trim($it['unit'] ?? '')) ?: 'pcs';
                $q = (int) ($it['qty'] ?? 0);
                if ($q < 1) throw ValidationException::withMessages(["items.$i.qty" => "Item $no (DTF saja): isi jumlah minimal 1."]);
                $sizes = [ucfirst($unit) => $q];
            }

            // Harga beda per ukuran (hanya jersey dan baju + cetak). Ukuran tanpa harga khusus memakai harga dasar.
            if (in_array($type, ['jersey', 'baju'], true)) {
                uksort($sizes, fn ($a, $b) => ($sizeOrder[$a] ?? 99) <=> ($sizeOrder[$b] ?? 99));
                $sizePrices = collect($it['size_prices'] ?? [])
                    ->filter(fn ($v) => $v !== null && $v !== '')->map(fn ($v) => (int) $v)->all();
            }

            // Kelompokkan ukuran yang harganya sama
            $groups = [];
            foreach ($sizes as $size => $q) {
                $p = in_array($type, ['jersey', 'baju'], true) ? ($sizePrices[$size] ?? $price) : $price;
                $groups[$p] ??= ['price' => $p, 'sizes' => [], 'qty' => 0, 'subtotal' => 0];
                $groups[$p]['sizes'][] = in_array($type, ['jersey', 'baju'], true) ? $size : null;
                $groups[$p]['qty'] += $q;
                $groups[$p]['subtotal'] += $q * $p;
            }
            $groups = array_values(array_map(function ($g) { $g['sizes'] = array_values(array_filter($g['sizes'])); return $g; }, $groups));

            $qty = array_sum($sizes);
            $sub = array_sum(array_column($groups, 'subtotal'));
            $subtotal += $sub; $totalQty += $qty;
            foreach ($sizes as $k => $q) $allSizes[$k] = ($allSizes[$k] ?? 0) + $q;
            if ($players) $allPlayers = array_merge($allPlayers, $players);

            $items[] = [
                'type' => $type, 'name' => trim($it['name'] ?? '') ?: $defaultNames[$type], 'print_type' => $printType,
                'qty' => $qty, 'unit' => $unit, 'press' => $press, 'price' => $price, 'subtotal' => $sub,
                'size_prices' => $sizePrices, 'price_groups' => $groups,
                'sizes' => $sizes, 'players' => $players,
                'blank_product_id' => $type === 'baju' ? ($it['blank_product_id'] ?? null) : null,
                'blank_color' => $type === 'baju' ? ($it['blank_color'] ?? null) : null,
                'blank_name' => null, 'material_cost' => 0,
            ];
        }

        $discount = (int) ($d['discount'] ?? 0);
        $total = max($subtotal - $discount, 0);
        $dp = (int) ($d['dp'] ?? 0);
        if ($dp > $total) throw ValidationException::withMessages(['dp' => 'DP melebihi total.']);
        if ($dp > 0 && ($d['method'] ?? 'cash') !== 'cash' && (! $r->boolean('received') || strlen(trim($d['reference'] ?? '')) < 3)) {
            throw ValidationException::withMessages(['reference' => 'Pembayaran QRIS/transfer: isi referensi (minimal 3 karakter) dan centang bahwa pembayaran sudah masuk.']);
        }

        $order = DB::transaction(function () use ($r, $d, $items, $subtotal, $totalQty, $allSizes, $allPlayers, $discount, $total, $dp) {
            // Stok polos berkurang hanya untuk item "Baju + cetak" yang memilih stok polos
            $material = 0;
            foreach ($items as $k => $it) {
                if ($it['type'] === 'bahan_pelanggan') {
                    $items[$k]['blank_name'] = 'Bahan dari pelanggan, '.($it['press'] ? 'sablon + press' : 'sablon saja');
                    continue;
                }
                if ($it['type'] !== 'baju' || empty($it['blank_product_id'])) continue;

                $prod = Product::where('kind', 'polos')->findOrFail($it['blank_product_id']);
                $color = Variant::normColor($it['blank_color'] ?? '');
                $label = $prod->name.($color !== '' ? ' / '.$color : '');
                $cost = 0;
                foreach ($it['sizes'] as $size => $q) {
                    $v = Variant::where('product_id', $prod->id)
                        ->whereRaw('LOWER(color) = ?', [mb_strtolower($color)])
                        ->whereRaw('LOWER(size) = ?', [mb_strtolower($size)])
                        ->lockForUpdate()->first();
                    abort_if(! $v, 422, 'Item '.($k + 1).": stok polos {$label} ukuran {$size} belum ada. Tambahkan dulu di Stok Barang.");
                    abort_if($v->stock < $q, 422, 'Item '.($k + 1).": stok polos {$label} ukuran {$size} kurang (sisa {$v->stock}, dibutuhkan {$q}).");
                    $v->decrement('stock', $q);
                    $cost += $q * $v->buy_price;
                }
                $items[$k]['blank_color'] = $color;
                $items[$k]['blank_name'] = $label;
                $items[$k]['material_cost'] = $cost;
                $material += $cost;
            }

            // Kolom ringkasan (dipakai daftar pesanan, invoice, dan laporan)
            $types = array_values(array_unique(array_column($items, 'type')));
            $kindMap = ['jersey' => 'lengkap', 'baju' => 'lengkap', 'bahan_pelanggan' => 'bahan_pelanggan', 'dtf' => 'dtf_saja'];
            $orderKind = count($types) === 1 ? $kindMap[$types[0]] : 'campuran';
            $printTypes = array_values(array_unique(array_column($items, 'print_type')));
            $orderPrint = count($printTypes) === 1 ? $printTypes[0] : 'Campuran';
            $single = count($items) === 1 ? $items[0] : null;

            // Nomor urut diambil dari nomor tertinggi hari ini (aman walau ada pesanan yang dihapus)
            $last = CustomOrder::whereDate('created_at', today())->pluck('invoice')
                ->map(fn ($i) => (int) substr($i, strrpos($i, '-') + 1))
                ->max() ?? 0;
            $count = $last + 1;

            $order = CustomOrder::create([
                'invoice' => 'OD-'.$this->printCode($orderPrint).'-'.now()->format('ymd').'-'.str_pad($count, 2, '0', STR_PAD_LEFT),
                'order_kind' => $orderKind, 'unit' => $single && $single['type'] === 'dtf' ? $single['unit'] : 'pcs',
                'user_id' => auth()->id(), 'customer_name' => $d['customer_name'], 'customer_phone' => $d['customer_phone'] ?? null,
                'product' => mb_substr(collect($items)->pluck('name')->implode(', '), 0, 120),
                'print_type' => $orderPrint,
                'print_size' => $d['print_size'] ?? null, 'print_position' => $d['print_position'] ?? null,
                'sizes' => $allSizes, 'players' => $allPlayers ?: null, 'items' => $items,
                'qty' => $totalQty, 'price_per_pcs' => $totalQty > 0 ? (int) round($subtotal / $totalQty) : 0,
                'discount' => $discount, 'total' => $total,
                'blank_name' => $single['blank_name'] ?? null, 'material_cost' => $material,
                'blank_product_id' => $single['blank_product_id'] ?? null, 'blank_color' => $single['blank_color'] ?? null,
                'deadline' => $d['deadline'] ?? null, 'note' => $d['note'] ?? null,
                'design_file' => $r->hasFile('design') ? $r->file('design')->store('designs', 'public') : null,
            ]);
            if ($dp > 0) {
                $order->payments()->create([
                    'user_id' => auth()->id(), 'amount' => $dp,
                    'type' => $dp >= $total ? 'pelunasan' : 'dp', 'method' => $d['method'] ?? 'cash',
                    'reference' => ($d['method'] ?? 'cash') !== 'cash' ? trim($d['reference'] ?? '') : null,
                ]);
            }
            return $order;
        });

        return redirect()->route('orders.show', $order)->with('ok', 'Pesanan dibuat');
    }

    public function show(CustomOrder $order)
    {
        return view('orders.show', ['order' => $order->load('payments', 'cashier')]);
    }

    public function pay(Request $r, CustomOrder $order)
    {
        $order->load('payments');
        abort_if($order->remaining < 1, 422, 'Pesanan sudah lunas');
        $d = $r->validate([
            'amount' => 'required|integer|min:1|max:'.$order->remaining, 'method' => 'required|in:cash,qris,transfer',
            'reference' => 'nullable|string|max:40', 'received' => 'nullable|boolean',
        ]);
        abort_if($d['method'] !== 'cash' && (! $r->boolean('received') || strlen(trim($d['reference'] ?? '')) < 3),
            422, 'Pembayaran QRIS/transfer: isi referensi (minimal 3 karakter) dan centang bahwa pembayaran sudah masuk.');
        $order->payments()->create([
            'amount' => $d['amount'], 'method' => $d['method'], 'user_id' => auth()->id(),
            'reference' => $d['method'] !== 'cash' ? trim($d['reference']) : null,
            'type' => $d['amount'] >= $order->remaining ? 'pelunasan' : 'cicilan',
        ]);
        return back()->with('ok', 'Pembayaran dicatat');
    }

    public function status(Request $r, CustomOrder $order)
    {
        $s = $r->validate(['status' => 'required|in:baru,desain,produksi,selesai,diambil'])['status'];
        abort_if($s === 'diambil' && ! $order->load('payments')->is_paid, 422, 'Lunasi dulu sebelum barang diambil');
        $order->update(['status' => $s]);
        return back()->with('ok', 'Status diperbarui');
    }

    // Hapus pesanan yang salah input (admin & super admin)
    public function destroy(CustomOrder $order)
    {
        $invoice = $order->invoice;
        $designFile = $order->design_file;

        try {
            DB::transaction(function () use ($order) {
                // Kembalikan stok polos yang dipakai. Pesanan baru: per item. Pesanan lama: dari kolom blank_*.
                $restore = [];
                if (! empty($order->items)) {
                    foreach ($order->items as $it) {
                        if (! empty($it['blank_product_id'])) {
                            $restore[] = [$it['blank_product_id'], (string) ($it['blank_color'] ?? ''), $it['sizes'] ?? []];
                        }
                    }
                } elseif ($order->blank_product_id) {
                    $restore[] = [$order->blank_product_id, (string) $order->blank_color, $order->sizes ?? []];
                }
                foreach ($restore as [$pid, $color, $sizes]) {
                    foreach ($sizes as $size => $qty) {
                        Variant::where('product_id', $pid)
                            ->whereRaw('LOWER(color) = ?', [mb_strtolower($color)])
                            ->whereRaw('LOWER(size) = ?', [mb_strtolower((string) $size)])
                            ->lockForUpdate()->first()
                            ?->increment('stock', (int) $qty);
                    }
                }

                $order->payments()->delete();
                $order->delete();
            });
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('orders.index')->with('error', "Pesanan {$invoice} gagal dihapus.");
        }

        // File desain dihapus setelah transaksi berhasil
        if ($designFile) {
            Storage::disk('public')->delete($designFile);
        }

        return redirect()->route('orders.index')->with('ok', "Pesanan {$invoice} berhasil dihapus.");
    }

    public function invoice(CustomOrder $order) { return $this->pdf($order)->stream("{$order->invoice}.pdf"); }
    public function download(CustomOrder $order) { return $this->pdf($order)->download("{$order->invoice}.pdf"); }

    public function slip(CustomOrder $order)
    {
        return view('orders.slip', ['order' => $order->load('payments', 'cashier')]);
    }

    // Data struk pesanan (JSON) untuk dicetak langsung lewat NSPrinter
    public function slipData(CustomOrder $order)
    {
        $order->load('payments', 'cashier');
        $lastPay = $order->payments->last();

        if (! empty($order->items)) {
            // Pesanan baru: satu baris struk per kelompok harga di tiap item
            $lines = [];
            foreach ($order->items as $it) {
                $groups = $it['price_groups'] ?? [['price' => $it['price'], 'sizes' => [], 'qty' => $it['qty']]];
                foreach ($groups as $g) {
                    $detail = match ($it['type']) {
                        'bahan_pelanggan' => (($it['press'] ?? true) ? 'sablon+press' : 'sablon saja').', bahan pelanggan',
                        'dtf' => $it['unit'] ?? 'pcs',
                        default => collect($it['sizes'] ?? [])
                            ->only($g['sizes'] ?: array_keys($it['sizes'] ?? []))
                            ->map(fn ($q, $s) => "{$s}:{$q}")->implode(' '),
                    };
                    $lines[] = ['name' => $it['name'], 'size' => $detail, 'qty' => $g['qty'], 'price' => $g['price']];
                }
            }
            $subtotal = collect($order->items)->sum('subtotal');
        } else {
            // Pesanan lama (sebelum fitur beberapa item)
            $sizes = collect($order->sizes ?? [])->map(fn ($q, $s) => "{$s}:{$q}")->implode(' ');
            $lines = [[
                'name' => $order->product.match ($order->order_kind) {
                    'bahan_pelanggan' => str_contains((string) $order->blank_name, 'saja') ? ' (sablon saja, bahan pelanggan)' : ' (sablon + press, bahan pelanggan)',
                    'dtf_saja' => ' (DTF saja)',
                    default => '',
                },
                'size' => $order->order_kind === 'dtf_saja' ? ($order->unit ?: 'pcs') : $sizes,
                'qty' => $order->qty, 'price' => $order->price_per_pcs,
            ]];
            $subtotal = $order->qty * $order->price_per_pcs;
        }

        return response()->json([
            'shop' => \App\Support\Brand::shop(), 'address' => env('SHOP_ADDRESS'), 'phone' => env('SHOP_PHONE'),
            'logo' => $this->logoUrl(),
            'invoice' => $order->invoice, 'date' => $order->created_at->format('d/m/Y H:i'), 'cashier' => $order->cashier->name,
            'items' => $lines,
            'subtotal' => $subtotal,
            'discount' => $order->discount,
            'total' => $order->total,
            'paid' => $order->paid,
            'change' => 0,
            'method' => $lastPay->method ?? 'cash',
            'ref' => $lastPay->reference ?? null,

            // Khusus pesanan custom
            'title' => 'BUKTI PESANAN '.strtoupper($order->print_type),
            'customer' => $order->customer_name,
            'deadline' => $order->deadline?->format('d/m/Y'),
            'payments' => $order->payments->map(fn ($p) => [
                'label' => strtoupper($p->type).' '.$p->created_at->format('d/m'), 'amount' => $p->amount,
            ])->values(),
            'remaining' => $order->remaining,
            'is_paid' => (bool) $order->is_paid,
            'footer' => $order->is_paid ? 'LUNAS' : 'Belum lunas, harap lunasi saat pengambilan',
        ]);
    }

    // URL logo toko: file public/images/logo.png (atau .jpg/.svg, dll.).
    // Pakai alamat relatif supaya tidak bentrok dengan APP_URL (canvas butuh asal yang sama).
    private function logoUrl(): ?string
    {
        $f = glob(public_path('images/logo.*'));
        return $f ? '/images/'.basename($f[0]).'?v='.filemtime($f[0]) : null;
    }

    // Kode singkat jenis cetak untuk nomor invoice (OD-JSY-261118-01, dst.)
    private function printCode(string $type): string
    {
        return [
            'DTF' => 'DTF',
            'Sablon Plastisol' => 'PLS',
            'Sablon Rubber' => 'RBR',
            'Polyflex' => 'PLF',
            'Jersey' => 'JSY',
            'Campuran' => 'MIX',
        ][$type] ?? strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $type), 0, 3));
    }

    private function pdf(CustomOrder $order)
    {
        return Pdf::loadView('orders.invoice', ['order' => $order->load('payments', 'cashier')])->setPaper('a4');
    }
}