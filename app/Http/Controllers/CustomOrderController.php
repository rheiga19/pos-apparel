<?php

namespace App\Http\Controllers;

use App\Models\CustomOrder;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Variant;
use App\Support\Brand;
use App\Support\PosPricing;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomOrderController extends Controller
{
    // Ukuran yang boleh dipilih untuk jersey dan baju + cetak (harus sama dengan SIZES di create.blade.php)
    private const JERSEY_SIZES = Setting::CUSTOM_ORDER_SIZES;

    public function index(Request $r)
    {
        $orders = CustomOrder::with('payments')
            ->when($r->status, fn ($q) => $q->where('status', $r->status))
            ->when($r->q, fn ($q) => $q->where(fn ($q) => $q->where('customer_name', 'like', "%{$r->q}%")->orWhere('invoice', 'like', "%{$r->q}%")))
            ->latest()->paginate(20)->withQueryString();

        return view('orders.index', compact('orders'));
    }

    public function create(PosPricing $posPricing): View
    {
        // stok polos per produk, warna, ukuran (untuk tampilan stok tersisa di form)
        $polos = Product::where('kind', 'polos')->with('variants')->orderBy('name')->get()->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'stock' => $p->variants->groupBy(fn ($v) => (string) $v->color)->map(fn ($vs) => $vs->pluck('stock', 'size')),
            'prices' => $p->variants->groupBy(fn ($v) => (string) $v->color)->map(
                fn ($variants) => $variants->mapWithKeys(fn ($variant) => [
                    $variant->size => $posPricing->priceFor($p, $variant),
                ]),
            ),
        ])->values();

        return view('orders.create', [
            'polos' => $polos,
            'pricing' => Setting::customOrderPricing(),
            'jerseyAddonLabels' => array_map(
                fn (array $addon): string => $addon['label'],
                Setting::CUSTOM_ORDER_JERSEY_ADDONS,
            ),
            'bajuPrintFee' => $posPricing->priceListItemPrice(
                PosPricing::CUSTOM_ORDER_PRINT_SECTION,
                PosPricing::CUSTOM_ORDER_PRINT_ITEM,
            ),
        ]);
    }

    public function store(Request $r, PosPricing $posPricing): RedirectResponse
    {
        $pricing = Setting::customOrderPricing();
        $d = $r->validate([
            'customer_name' => 'required|string|max:120', 'customer_phone' => 'nullable|string|max:30',
            // Satu pesanan boleh berisi beberapa item: jersey, baju + cetak, bahan pelanggan, DTF saja
            'items' => 'required|array|min:1|max:20',
            'items.*.type' => 'required|in:jersey,baju,bahan_pelanggan,dtf',
            'items.*.name' => 'nullable|string|max:80',
            'items.*.print_type' => 'nullable|string|max:60',
            'items.*.qty' => 'nullable|integer|min:0',
            'items.*.press' => 'nullable|boolean',
            'items.*.jersey_machine' => 'nullable|in:japan,china',
            'items.*.jersey_category' => 'nullable|in:'.implode(',', array_keys($pricing['jersey_categories'])),
            'items.*.jersey_input_mode' => 'nullable|in:players,sizes',
            'items.*.jersey_emboss' => 'nullable|in:embos,embos_timbul',
            'items.*.jersey_stabilo' => 'nullable|boolean',
            'items.*.unit' => 'nullable|in:Meter,Lembar,Pcs',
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
            'items.*.qty' => 'jumlah item', 'customer_name' => 'nama pelanggan',
        ]);

        $defaultNames = ['jersey' => 'Jersey', 'baju' => 'Kaos', 'bahan_pelanggan' => 'Bahan dari pelanggan', 'dtf' => 'DTF'];
        $sizeOrder = array_flip(self::JERSEY_SIZES);

        // Susun tiap item: hitung jumlah, ukuran, kelompok harga, dan subtotal
        $items = [];
        $subtotal = 0;
        $totalQty = 0;
        $allSizes = [];
        $allPlayers = [];
        foreach (array_values($d['items']) as $i => $it) {
            $no = $i + 1;
            $type = $it['type'];
            $price = 0;
            $players = null;
            $press = null;
            $unit = 'pcs';
            $printType = $it['print_type'] ?? 'DTF';
            $jerseyMachine = null;
            $jerseyCategory = null;
            $jerseyCategoryLabel = null;
            $jerseyInputMode = null;
            $jerseyEmboss = null;
            $jerseyStabilo = false;
            $jerseyAddons = [];
            $sizePrices = [];
            $blankProduct = null;
            $blankColor = '';

            if ($type === 'jersey') {
                $printType = 'Jersey';
                $jerseyCategory = $it['jersey_category'] ?? '';
                if (! array_key_exists($jerseyCategory, $pricing['jersey_categories'])) {
                    throw ValidationException::withMessages(["items.$i.jersey_category" => "Item $no (Jersey): pilih kategori jersey."]);
                }
                $jerseyCategoryLabel = $pricing['jersey_categories'][$jerseyCategory];
                $jerseyMachine = $it['jersey_machine'] ?? '';
                if (! in_array($jerseyMachine, ['japan', 'china'], true)) {
                    throw ValidationException::withMessages(["items.$i.jersey_machine" => "Item $no ($jerseyCategoryLabel): pilih mesin Jepang atau Cina."]);
                }
                $jerseyEmboss = $it['jersey_emboss'] ?? null;
                $jerseyStabilo = filter_var($it['jersey_stabilo'] ?? false, FILTER_VALIDATE_BOOLEAN);
                if ($jerseyEmboss !== null) {
                    $jerseyAddons[] = [
                        'key' => $jerseyEmboss,
                        'label' => Setting::CUSTOM_ORDER_JERSEY_ADDONS[$jerseyEmboss]['label'],
                        'price' => $this->requireConfiguredPrice(
                            $pricing['jersey_addons'][$jerseyEmboss] ?? null,
                            $i,
                            Setting::CUSTOM_ORDER_JERSEY_ADDONS[$jerseyEmboss]['label'],
                        ),
                    ];
                }
                if ($jerseyStabilo) {
                    $jerseyAddons[] = [
                        'key' => 'stabilo',
                        'label' => Setting::CUSTOM_ORDER_JERSEY_ADDONS['stabilo']['label'],
                        'price' => $this->requireConfiguredPrice(
                            $pricing['jersey_addons']['stabilo'] ?? null,
                            $i,
                            Setting::CUSTOM_ORDER_JERSEY_ADDONS['stabilo']['label'],
                        ),
                    ];
                }
                $jerseySurcharge = array_sum(array_column($jerseyAddons, 'price'));
                $jerseyInputMode = $it['jersey_input_mode'] ?? 'players';
                if ($jerseyInputMode === 'sizes') {
                    $sizes = collect($it['sizes'] ?? [])
                        ->filter(fn ($quantity) => (int) $quantity > 0)
                        ->map(fn ($quantity) => (int) $quantity)
                        ->all();
                    if (! $sizes) {
                        throw ValidationException::withMessages(["items.$i.sizes" => "Item $no (Jersey): isi jumlah minimal 1 pcs pada salah satu ukuran."]);
                    }
                } else {
                    $players = collect($it['players'] ?? [])
                        ->map(fn ($player) => [
                            'name' => trim($player['name'] ?? ''),
                            'number' => trim($player['number'] ?? ''),
                            'size' => $player['size'] ?? 'M',
                        ])
                        ->filter(fn ($player) => $player['name'] !== '' || $player['number'] !== '')
                        ->values()
                        ->all();
                    if (! $players) {
                        throw ValidationException::withMessages(["items.$i.players" => "Item $no (Jersey): isi minimal 1 nama atau nomor, atau pilih mode jumlah per ukuran."]);
                    }
                    $sizes = collect($players)->countBy('size')->all();
                }
                foreach ($sizes as $size => $quantity) {
                    $sizePrices[$size] = $this->requireConfiguredPrice(
                        $pricing['jersey'][$jerseyCategory][$jerseyMachine][$size] ?? null,
                        $i,
                        "$jerseyCategoryLabel mesin ".($jerseyMachine === 'japan' ? 'Jepang' : 'Cina')." ukuran $size",
                    ) + $jerseySurcharge;
                }
            } elseif ($type === 'baju') {
                if (empty($it['blank_product_id'])) {
                    throw ValidationException::withMessages(["items.$i.blank_product_id" => "Item $no (Baju + cetak): pilih bahan dari stok polos toko."]);
                }

                $blankProduct = Product::where('kind', 'polos')
                    ->with('variants')
                    ->find($it['blank_product_id']);
                if (! $blankProduct) {
                    throw ValidationException::withMessages(["items.$i.blank_product_id" => "Item $no (Baju + cetak): produk yang dipilih bukan stok polos toko."]);
                }

                $blankColor = Variant::normColor($it['blank_color'] ?? '');
                $sizes = collect($it['sizes'] ?? [])->filter(fn ($q) => (int) $q > 0)->map(fn ($q) => (int) $q)->all();
                if (! $sizes) {
                    throw ValidationException::withMessages(["items.$i.sizes" => "Item $no (Baju + cetak): isi jumlah per ukuran minimal 1 pcs."]);
                }
                $printFee = $this->requireConfiguredPrice(
                    $posPricing->priceListItemPrice(
                        PosPricing::CUSTOM_ORDER_PRINT_SECTION,
                        PosPricing::CUSTOM_ORDER_PRINT_ITEM,
                    ),
                    $i,
                    'biaya sablon + press Baju + cetak',
                );
                foreach ($sizes as $size => $quantity) {
                    $variant = $blankProduct->variants->first(fn (Variant $variant) => mb_strtolower($variant->size) === mb_strtolower((string) $size)
                        && mb_strtolower($variant->color) === mb_strtolower($blankColor));
                    if (! $variant) {
                        throw ValidationException::withMessages(["items.$i.sizes" => "Item $no: stok {$blankProduct->name} warna ".($blankColor ?: 'tanpa warna')." ukuran {$size} belum tersedia."]);
                    }

                    $basePrice = $this->requireConfiguredPrice(
                        $posPricing->priceFor($blankProduct, $variant),
                        $i,
                        "harga bahan {$blankProduct->name} ukuran $size",
                    );
                    $sizePrices[$size] = $basePrice + $printFee;
                }
            } elseif ($type === 'bahan_pelanggan') {
                $q = (int) ($it['qty'] ?? 0);
                if ($q < 1) {
                    throw ValidationException::withMessages(["items.$i.qty" => "Item $no (Bahan pelanggan): isi jumlah minimal 1 pcs."]);
                }
                $sizes = ['Pcs' => $q];
                $press = filter_var($it['press'] ?? true, FILTER_VALIDATE_BOOLEAN);
                $price = $this->requireConfiguredPrice(
                    $pricing['bahan_pelanggan'][$press ? 'press' : 'no_press'],
                    $i,
                    $press ? 'Bahan pelanggan, sablon + press' : 'Bahan pelanggan, sablon saja',
                );
            } else { // dtf
                $printType = 'DTF';
                $unit = strtolower(trim($it['unit'] ?? '')) ?: 'pcs';
                $q = (int) ($it['qty'] ?? 0);
                if ($q < 1) {
                    throw ValidationException::withMessages(["items.$i.qty" => "Item $no (DTF saja): isi jumlah minimal 1."]);
                }
                $sizes = [ucfirst($unit) => $q];
                $price = $this->requireConfiguredPrice($pricing['dtf'][ucfirst($unit)] ?? null, $i, 'DTF per '.strtolower($unit));
            }

            if (in_array($type, ['jersey', 'baju'], true)) {
                uksort($sizes, fn ($a, $b) => ($sizeOrder[$a] ?? 99) <=> ($sizeOrder[$b] ?? 99));
            }

            $groups = [];
            foreach ($sizes as $size => $q) {
                $p = in_array($type, ['jersey', 'baju'], true) ? $sizePrices[$size] : $price;
                $groups[$p] ??= ['price' => $p, 'sizes' => [], 'qty' => 0, 'subtotal' => 0];
                $groups[$p]['sizes'][] = in_array($type, ['jersey', 'baju'], true) ? $size : null;
                $groups[$p]['qty'] += $q;
                $groups[$p]['subtotal'] += $q * $p;
            }
            $groups = array_values(array_map(function ($g) {
                $g['sizes'] = array_values(array_filter($g['sizes']));

                return $g;
            }, $groups));

            $qty = array_sum($sizes);
            $sub = array_sum(array_column($groups, 'subtotal'));
            if ($qty > 0 && in_array($type, ['jersey', 'baju'], true)) {
                $price = (int) round($sub / $qty);
            }
            $subtotal += $sub;
            $totalQty += $qty;
            foreach ($sizes as $k => $q) {
                $allSizes[$k] = ($allSizes[$k] ?? 0) + $q;
            }
            if ($players) {
                $allPlayers = array_merge($allPlayers, $players);
            }

            $items[] = [
                'type' => $type,
                'name' => trim($it['name'] ?? '') ?: ($jerseyCategoryLabel ?? ($type === 'baju' ? $blankProduct?->name : $defaultNames[$type])),
                'print_type' => $printType,
                'jersey_machine' => $jerseyMachine,
                'jersey_category' => $jerseyCategory,
                'jersey_category_label' => $jerseyCategoryLabel,
                'jersey_input_mode' => $jerseyInputMode,
                'jersey_emboss' => $jerseyEmboss,
                'jersey_stabilo' => $jerseyStabilo,
                'jersey_addons' => $jerseyAddons,
                'shirt_category' => null,
                'shirt_category_label' => null,
                'qty' => $qty, 'unit' => $unit, 'press' => $press, 'price' => $price, 'subtotal' => $sub,
                'size_prices' => $sizePrices, 'price_groups' => $groups,
                'sizes' => $sizes, 'players' => $players,
                'blank_product_id' => $type === 'baju' ? $blankProduct?->id : null,
                'blank_color' => $type === 'baju' ? $blankColor : null,
                'blank_name' => null, 'material_cost' => 0,
            ];
        }

        $discount = (int) ($d['discount'] ?? 0);
        $total = max($subtotal - $discount, 0);
        $dp = (int) ($d['dp'] ?? 0);
        if ($dp > $total) {
            throw ValidationException::withMessages(['dp' => 'DP melebihi total.']);
        }
        if ($dp > 0 && ($d['method'] ?? 'cash') !== 'cash' && (! $r->boolean('received') || strlen(trim($d['reference'] ?? '')) < 3)) {
            throw ValidationException::withMessages(['reference' => 'Pembayaran QRIS/transfer: isi referensi (minimal 3 karakter) dan centang bahwa pembayaran sudah masuk.']);
        }

        $order = DB::transaction(function () use ($r, $d, $items, $subtotal, $totalQty, $allSizes, $allPlayers, $discount, $total, $dp) {
            // Stok polos berkurang sesuai jumlah ukuran pada setiap item Baju + cetak.
            $material = 0;
            foreach ($items as $k => $it) {
                if ($it['type'] === 'bahan_pelanggan') {
                    $items[$k]['blank_name'] = 'Bahan dari pelanggan, '.($it['press'] ? 'sablon + press' : 'sablon saja');

                    continue;
                }
                if ($it['type'] !== 'baju' || empty($it['blank_product_id'])) {
                    continue;
                }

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

    public function invoice(CustomOrder $order)
    {
        return $this->pdf($order)->stream("{$order->invoice}.pdf");
    }

    public function download(CustomOrder $order)
    {
        return $this->pdf($order)->download("{$order->invoice}.pdf");
    }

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
                    if ($it['type'] === 'jersey') {
                        $detail = ($it['jersey_category_label'] ?? 'Jersey').($detail !== '' ? ', '.$detail : '');
                        $addons = collect($it['jersey_addons'] ?? [])
                            ->map(fn (array $addon): string => $addon['label'].' +'.number_format($addon['price'], 0, ',', '.'))
                            ->implode(', ');
                        if ($addons !== '') {
                            $detail = $addons.', '.$detail;
                        }

                        if (! empty($it['jersey_machine'])) {
                            $detail = 'Mesin '.($it['jersey_machine'] === 'japan' ? 'Jepang' : 'Cina').', '.$detail;
                        }
                    } elseif ($it['type'] === 'baju' && ! empty($it['shirt_category_label'])) {
                        $detail = 'Kaos '.$it['shirt_category_label'].($detail !== '' ? ', '.$detail : '');
                    }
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
            'shop' => Brand::shop(), 'address' => env('SHOP_ADDRESS'), 'phone' => env('SHOP_PHONE'),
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

    private function requireConfiguredPrice(mixed $price, int $itemIndex, string $description): int
    {
        if ($price === null) {
            $itemNumber = $itemIndex + 1;
            throw ValidationException::withMessages([
                "items.$itemIndex.type" => "Item $itemNumber ($description): harga belum diatur pada Daftar Harga.",
            ]);
        }

        return (int) $price;
    }

    private function pdf(CustomOrder $order)
    {
        return Pdf::loadView('orders.invoice', [
            'order' => $order->load('payments', 'cashier'),
            'payment' => Setting::payment(),
        ])->setPaper('a4');
    }
}
