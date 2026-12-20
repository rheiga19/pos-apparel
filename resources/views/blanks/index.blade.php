<x-app-layout>
<x-slot name="header">Stok Polos</x-slot>
@php $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.'); @endphp
<div class="max-w-5xl mx-auto p-4 lg:p-6 space-y-5">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <h1 class="text-2xl font-bold">Stok polos (bahan cetak)</h1>
      <p class="text-sm text-neutral-600">Baju polos untuk pesanan custom DTF/sablon. Stok bertambah lewat menu Belanja dan berkurang saat pesanan custom memakai bahan ini.</p>
    </div>
    <a href="{{ route('purchases.create') }}" class="px-4 py-2 rounded-xl bg-[#E4572E] text-white text-sm font-medium">Belanja polos</a>
  </div>

  <datalist id="polos-names">@foreach($names as $n)<option value="{{ $n }}">@endforeach</datalist>

  @forelse($blanks as $name => $rows)
    <section class="bg-white border rounded-2xl overflow-hidden">
      <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2 border-b">
        <div class="font-semibold">{{ $name }}</div>
        <div class="text-sm text-neutral-500">Total {{ $rows->sum('stock') }} pcs, nilai {{ $rp($rows->sum(fn ($b) => $b->stock * $b->buy_price)) }}</div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead><tr class="text-left"><th class="px-4 py-2">Ukuran</th><th>Stok</th><th>Harga beli rata-rata</th><th>Nilai stok</th><th>Koreksi stok</th><th></th></tr></thead>
          <tbody>
            @foreach($rows as $b)
              <tr class="border-t">
                <td class="px-4 py-2 font-semibold">{{ $b->size }}</td>
                <td><span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $b->stock <= 5 ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700' }}">{{ $b->stock }}</span></td>
                <td>{{ $rp($b->buy_price) }}</td>
                <td>{{ $rp($b->stock * $b->buy_price) }}</td>
                <td><input form="b{{ $b->id }}" type="number" min="0" name="stock" value="{{ $b->stock }}" class="w-24 rounded-lg border-neutral-300 py-1 text-sm"></td>
                <td class="pr-4 whitespace-nowrap">
                  <form id="b{{ $b->id }}" method="POST" action="{{ route('blanks.update', $b) }}" class="inline">@csrf @method('PUT')<button class="text-[#E4572E] hover:underline font-medium">Simpan</button></form>
                  @if($b->stock == 0 && ! isset($used[$b->id]))
                    <form method="POST" action="{{ route('blanks.destroy', $b) }}" class="inline ml-3" onsubmit="return confirm('Hapus baris ukuran ini?')">@csrf @method('DELETE')<button class="text-neutral-500 hover:underline">Hapus</button></form>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <details class="border-t px-4 py-2 text-sm">
        <summary class="cursor-pointer text-neutral-600">Ubah nama / gabungkan dengan polos lain</summary>
        <form method="POST" action="{{ route('blanks.rename') }}" class="mt-2 flex flex-wrap items-end gap-2">@csrf @method('PUT')
          <input type="hidden" name="old" value="{{ $name }}">
          <label>Nama baru<input name="new" list="polos-names" value="{{ $name }}" required class="block w-72 rounded-lg border-neutral-300 py-1"></label>
          <button class="px-3 py-1.5 rounded-lg bg-[#14213D] text-white">Simpan nama</button>
        </form>
        <p class="text-xs text-neutral-500 mt-1">Kalau nama baru sudah ada di daftar, stok per ukurannya digabung. Berguna untuk merapikan data dobel akibat salah ketik.</p>
      </details>
    </section>
  @empty
    <div class="bg-white border rounded-2xl p-6 text-neutral-500">Belum ada stok polos. Catat lewat menu Belanja, bagian "Polos untuk dicetak".</div>
  @endforelse
</div>
</x-app-layout>
