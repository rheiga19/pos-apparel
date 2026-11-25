<?php

namespace App\Http\Controllers;

use App\Models\{Purchase, Variant};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function index(Request $r)
    {
        return view('purchases.index', [
            'purchases' => Purchase::withCount('items')
                ->when($r->status, fn ($q) => $q->where('status', $r->status))
                ->latest('date')->latest('id')->paginate(20)->withQueryString(),
            'pending' => Purchase::where('status', 'draft')->count(),
        ]);
    }

    public function create()
    {
        return view('purchases.create', [
            'variants' => Variant::with('product')->get()
                ->sortBy(fn ($v) => $v->product->kind.'|'.mb_strtolower($v->label))->values(),
        ]);
    }

    //stok nga sampai validasi
    public function store(Request $r)
    {
        $d = $r->validate([
            'supplier' => 'required|string|max:120', 'date' => 'required|date', 'note' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.variant_id' => 'required|exists:variants,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.buy_price' => 'required|integer|min:0',
        ]);

        $po = DB::transaction(function () use ($d) {
            $po = Purchase::create([
                'supplier' => $d['supplier'], 'date' => $d['date'], 'note' => $d['note'] ?? null,
                'user_id' => auth()->id(), 'status' => 'draft',
                'total' => collect($d['items'])->sum(fn ($i) => $i['qty'] * $i['buy_price']),
            ]);
            foreach ($d['items'] as $i) $po->items()->create($i);
            return $po;
        });

        return redirect()->route('purchases.show', $po)
            ->with('ok', 'Catatan belanja tersimpan. Stok belum bertambah sampai Anda memvalidasinya.');
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['items.variant.product', 'creator', 'validator']);
        return view('purchases.show', compact('purchase'));
    }

    // Cek barang yang datang (jumlah diterima boleh diubah), lalu masukkan ke Stok Barang.
    public function validatePurchase(Request $r, Purchase $purchase)
    {
        $d = $r->validate(['received' => 'nullable|array', 'received.*' => 'nullable|integer|min:0']);

        DB::transaction(function () use ($purchase, $d) {
            $po = Purchase::lockForUpdate()->find($purchase->id);
            abort_if($po->status !== 'draft', 422, 'Catatan ini sudah divalidasi atau dibatalkan.');

            $total = 0;
            foreach ($po->items()->get() as $item) {
                $got = isset($d['received'][$item->id]) ? (int) $d['received'][$item->id] : $item->qty;
                $item->update(['qty_received' => $got]);
                $total += $got * $item->buy_price;
                if ($got > 0) {
                    $v = Variant::lockForUpdate()->find($item->variant_id);
                    $cost = (int) round(($v->stock * $v->buy_price + $got * $item->buy_price) / ($v->stock + $got));
                    $v->update(['buy_price' => $cost, 'stock' => $v->stock + $got]);
                }
            }
            $po->update(['status' => 'validated', 'validated_at' => now(), 'validated_by' => auth()->id(), 'total' => $total]);
        });

        return redirect()->route('purchases.show', $purchase)->with('ok', 'Belanja divalidasi. Stok sudah masuk ke Stok Barang.');
    }

    public function cancel(Purchase $purchase)
    {
        abort_if($purchase->status !== 'draft', 422, 'Hanya catatan yang belum divalidasi yang bisa dibatalkan.');
        $purchase->update(['status' => 'cancelled']);
        return redirect()->route('purchases.index')->with('ok', 'Catatan belanja dibatalkan. Stok tidak berubah.');
    }
}
