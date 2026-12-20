<x-app-layout>
<x-slot name="header">Detail Belanja</x-slot>
@php
    $badge = ['draft' => 'background:#FEF3C7;color:#92400E', 'validated' => 'background:#DCFCE7;color:#15803D', 'cancelled' => 'background:#E5E5E5;color:#555'];
    $short = ['jual' => 'Display', 'polos' => 'Polos', 'sablon' => 'Sudah disablon'];
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
@endphp
<div class="max-w-4xl mx-auto p-4 lg:p-6 space-y-4">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <a href="{{ route('purchases.index') }}" class="text-sm underline">&larr; Daftar belanja</a>
      <h1 class="text-2xl font-bold mt-1">Belanja {{ $purchase->supplier }}</h1>
      <p class="text-sm text-neutral-600">{{ $purchase->date->format('d/m/Y') }} &middot; dicatat oleh {{ $purchase->creator->name ?? '-' }}@if($purchase->note) &middot; {{ $purchase->note }}@endif</p>
    </div>
    <span class="px-3 py-1 rounded-full text-sm font-semibold" style="{{ $badge[$purchase->status] ?? '' }}">{{ \App\Models\Purchase::STATUS[$purchase->status] ?? $purchase->status }}</span>
  </div>

  @if($purchase->is_draft)
    <div class="rounded-xl border px-4 py-2 text-sm" style="background:#FFFBEB;border-color:#FCD34D">Cek barang yang datang. Ubah jumlah diterima kalau berbeda dari yang dipesan, lalu klik Validasi. Stok baru bertambah setelah divalidasi.</div>
  @endif

  <form method="POST" action="{{ route('purchases.validate', $purchase) }}" class="bg-white border rounded-2xl overflow-hidden">
    @csrf
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead><tr class="text-left"><th class="px-4 py-2">Barang</th><th>Dipesan</th><th>Diterima</th><th>Harga beli</th><th class="text-right pr-4">Jumlah</th></tr></thead>
        <tbody>
          @foreach($purchase->items as $it)
            @php $got = $it->qty_received ?? $it->qty; @endphp
            <tr class="border-t">
              <td class="px-4 py-2">
                <div class="font-medium">{{ $it->variant->label }}</div>
                <div class="text-xs text-neutral-500">{{ $short[$it->variant->product->kind] ?? '' }}</div>
              </td>
              <td>{{ $it->qty }}</td>
              <td>
                @if($purchase->is_draft)
                  <input type="number" min="0" name="received[{{ $it->id }}]" value="{{ $it->qty }}" class="w-20 rounded-lg border-neutral-300 py-1 text-sm">
                @else
                  {{ $got }}
                @endif
              </td>
              <td>{{ $rp($it->buy_price) }}</td>
              <td class="text-right pr-4">{{ $rp(($purchase->is_draft ? $it->qty : $got) * $it->buy_price) }}</td>
            </tr>
          @endforeach
        </tbody>
        <tfoot><tr class="border-t"><td colspan="4" class="px-4 py-2 font-semibold text-right">Total</td><td class="text-right pr-4 font-semibold">{{ $rp($purchase->total) }}</td></tr></tfoot>
      </table>
    </div>
    @if($purchase->is_draft)
      <div class="border-t p-4 flex flex-wrap items-center gap-3">
        <button class="px-5 py-2.5 rounded-xl bg-[#14213D] text-white font-medium">Validasi dan masukkan ke Stok Barang</button>
        <span class="text-xs text-neutral-500">Setelah divalidasi tidak bisa diubah.</span>
      </div>
    @endif
  </form>

  @if($purchase->is_draft)
    <form method="POST" action="{{ route('purchases.cancel', $purchase) }}" onsubmit="return confirm('Batalkan catatan belanja ini? Stok tidak akan berubah.')">
      @csrf
      <button class="text-sm text-neutral-500 underline">Batalkan catatan ini</button>
    </form>
  @elseif($purchase->status === 'validated')
    <p class="text-sm text-neutral-600">Divalidasi oleh {{ $purchase->validator->name ?? '-' }}@if($purchase->validated_at) pada {{ $purchase->validated_at->format('d/m/Y H:i') }}@endif. Stok sudah masuk ke Stok Barang.</p>
  @endif
</div>
</x-app-layout>
