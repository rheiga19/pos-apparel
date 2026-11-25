<?php

namespace App\Http\Controllers;

use App\Models\{OrderPayment, Sale, Variant};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashController extends Controller
{
    // Kas harian: rekap uang masuk per metode dan daftar transaksi hari itu
    public function index(Request $r)
    {
        $day = $r->date('date') ?? now();
        $from = $day->copy()->startOfDay();
        $to = $day->copy()->endOfDay();

        $sales = Sale::with('cashier')->whereBetween('created_at', [$from, $to])->orderBy('created_at')->get();
        $paid = $sales->where('status', 'paid');

        $shop = [];
        foreach (Sale::METHODS as $k => $label) {
            $g = $paid->where('method', $k);
            $shop[$k] = [
                'count' => $g->count(),
                'total' => $g->sum('total'),
                'received' => $g->sum(fn ($s) => $s->pay_amount ?? $s->total),   // nominal yang masuk ke rekening/merchant
                'codes' => $g->sum('unique_code'),
            ];
        }

        $orderPays = OrderPayment::with('order')->whereBetween('created_at', [$from, $to])->orderBy('created_at')->get();
        $custom = [];
        foreach (Sale::METHODS as $k => $label) {
            $g = $orderPays->where('method', $k);
            $custom[$k] = ['count' => $g->count(), 'total' => $g->sum('amount')];
        }

        return view('cash.index', [
            'day' => $day, 'sales' => $sales, 'shop' => $shop, 'custom' => $custom, 'orderPays' => $orderPays,
            'pendingCount' => $sales->where('status', 'pending')->count(),
        ]);
    }

    // Batalkan transaksi yang sudah lunas (salah input/retur). Stok kembali, tercatat alasan dan siapa.
    public function void(Request $r, Sale $sale)
    {
        $d = $r->validate(['reason' => 'required|string|min:3|max:200']);
        DB::transaction(function () use ($sale, $d) {
            $s = Sale::lockForUpdate()->with('items')->find($sale->id);
            abort_if($s->status !== 'paid', 422, 'Hanya transaksi lunas yang bisa dibatalkan lewat sini.');
            foreach ($s->items as $it) {
                Variant::lockForUpdate()->find($it->variant_id)->increment('stock', $it->qty);
            }
            $s->update(['status' => 'void', 'voided_at' => now(), 'voided_by' => auth()->id(), 'void_reason' => $d['reason']]);
        });
        return back()->with('ok', 'Transaksi dibatalkan dan stok dikembalikan. Pengembalian uang ke pelanggan dilakukan manual.');
    }
}
