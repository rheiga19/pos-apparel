<?php

namespace App\Http\Controllers;

use App\Models\{Blank, PurchaseBlankItem};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BlankController extends Controller
{
    private array $order = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '2XL', '3XL', 'All Size'];

    public function index()
    {
        $blanks = Blank::orderBy('name')->get()->groupBy('name')->map(
            fn ($g) => $g->sortBy(fn ($b) => ($i = array_search($b->size, $this->order)) === false ? 99 : $i)->values()
        );
        return view('blanks.index', [
            'blanks' => $blanks,
            'used' => PurchaseBlankItem::pluck('blank_id')->unique()->flip(),   // id polos yang punya riwayat belanja
            'names' => $blanks->keys(),
        ]);
    }

    // Stok polos per ukuran untuk satu nama (dipakai form pesanan custom)
    public function stock(Request $r)
    {
        return Blank::whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $r->name))])->pluck('stock', 'size');
    }

    // Koreksi stok (stok opname, misalnya ada polos yang rusak atau salah cetak)
    public function update(Request $r, Blank $blank)
    {
        $blank->update($r->validate(['stock' => 'required|integer|min:0']));
        return back()->with('ok', 'Stok polos dikoreksi');
    }

    // Ubah nama. Kalau nama baru sudah ada, stoknya digabung (untuk merapikan data dobel/salah ketik).
    public function rename(Request $r)
    {
        $d = $r->validate(['old' => 'required|string|max:120', 'new' => 'required|string|max:120']);
        $new = trim(preg_replace('/\s+/', ' ', $d['new']));
        $rows = Blank::whereRaw('LOWER(name) = ?', [mb_strtolower(trim($d['old']))])->get();
        abort_if($rows->isEmpty(), 404);

        DB::transaction(function () use ($rows, $new) {
            foreach ($rows as $row) {
                $target = Blank::lookup($new, $row->size, true);
                if ($target && $target->id !== $row->id) {
                    $stock = $target->stock + $row->stock;
                    $cost = $stock > 0
                        ? (int) round(($target->stock * $target->buy_price + $row->stock * $row->buy_price) / $stock)
                        : $target->buy_price;
                    $target->update(['stock' => $stock, 'buy_price' => $cost]);
                    PurchaseBlankItem::where('blank_id', $row->id)->update(['blank_id' => $target->id]);
                    $row->delete();
                } else {
                    $row->update(['name' => $new]);
                }
            }
        });
        return back()->with('ok', 'Nama polos diubah / digabung');
    }

    // Hapus baris yang salah buat (hanya kalau stok 0 dan belum punya riwayat belanja)
    public function destroy(Blank $blank)
    {
        abort_if($blank->stock > 0, 422, 'Stok masih ada. Koreksi stok ke 0 dulu.');
        abort_if(PurchaseBlankItem::where('blank_id', $blank->id)->exists(), 422, 'Sudah punya riwayat belanja. Pakai "Ubah nama / gabungkan" saja.');
        $blank->delete();
        return back()->with('ok', 'Baris polos dihapus');
    }
}
