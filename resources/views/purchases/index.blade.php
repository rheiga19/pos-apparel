<x-app-layout>
<x-slot name="header">Belanja</x-slot>
@php
    $badge = ['draft' => 'background:#FEF3C7;color:#92400E', 'validated' => 'background:#DCFCE7;color:#15803D', 'cancelled' => 'background:#E5E5E5;color:#555'];
    $cur = request('status');
@endphp
<div class="max-w-7xl mx-auto p-4 lg:p-6 space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <h1 class="text-2xl font-bold">Belanja</h1>
      <p class="text-sm text-neutral-600">Belanja adalah catatan. Stok baru bertambah setelah catatan divalidasi (dicek benar).</p>
    </div>
    <a href="{{ route('purchases.create') }}" class="px-4 py-2 rounded-xl bg-[#E4572E] text-white text-sm font-medium">Catat belanja baru</a>
  </div>

  @if($pending)
    <div class="rounded-xl border px-4 py-2 text-sm" style="background:#FFFBEB;border-color:#FCD34D">{{ $pending }} catatan belanja menunggu validasi. Stoknya belum masuk ke Stok Barang.</div>
  @endif

  <div class="flex flex-wrap gap-2">
    <a href="{{ route('purchases.index') }}" class="px-4 py-1.5 rounded-full border text-sm font-medium {{ $cur ? 'bg-white' : 'bg-[#14213D] text-white border-[#14213D]' }}">Semua</a>
    @foreach(\App\Models\Purchase::STATUS as $k => $label)
      <a href="{{ route('purchases.index', ['status' => $k]) }}" class="px-4 py-1.5 rounded-full border text-sm font-medium {{ $cur === $k ? 'bg-[#14213D] text-white border-[#14213D]' : 'bg-white' }}">{{ $label }}</a>
    @endforeach
  </div>

  <div class="bg-white border rounded-2xl overflow-x-auto">
    <table class="w-full text-sm">
      <thead><tr class="text-left"><th class="px-4 py-2">Tanggal</th><th>Supplier</th><th>Baris</th><th>Status</th><th class="text-right">Total</th><th class="pr-4"></th></tr></thead>
      <tbody>
        @forelse($purchases as $p)
          <tr class="border-t">
            <td class="px-4 py-2">{{ $p->date->format('d/m/Y') }}</td>
            <td>{{ $p->supplier }}</td>
            <td>{{ $p->items_count }}</td>
            <td><span class="px-2.5 py-0.5 rounded-full text-xs font-semibold" style="{{ $badge[$p->status] ?? '' }}">{{ \App\Models\Purchase::STATUS[$p->status] ?? $p->status }}</span></td>
            <td class="text-right">Rp {{ number_format($p->total, 0, ',', '.') }}</td>
            <td class="pr-4 text-right"><a href="{{ route('purchases.show', $p) }}" class="underline text-[#E4572E] font-medium">{{ $p->status === 'draft' ? 'Cek dan validasi' : 'Lihat' }}</a></td>
          </tr>
        @empty
          <tr><td colspan="6" class="px-4 py-6 text-neutral-500">Belum ada catatan belanja.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div>{{ $purchases->links() }}</div>
</div>
</x-app-layout>
