<x-app-layout>
<x-slot name="header">Kas Harian</x-slot>
@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $methods = \App\Models\Sale::METHODS;
    $badge = ['paid' => 'background:#DCFCE7;color:#15803D', 'pending' => 'background:#FEF3C7;color:#92400E', 'void' => 'background:#E5E5E5;color:#555'];
@endphp
<div class="max-w-6xl mx-auto p-4 lg:p-6 space-y-5">
  <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <h1 class="text-2xl font-bold">Kas harian</h1>
      <p class="text-sm text-neutral-600">Cocokkan tunai dengan isi laci, QRIS dan transfer dengan aplikasi merchant atau mutasi rekening.</p>
    </div>
    <form method="GET" class="flex items-end gap-2 text-sm">
      <label>Tanggal<input type="date" name="date" value="{{ $day->toDateString() }}" onchange="this.form.submit()" class="block rounded-lg border-neutral-300"></label>
    </form>
  </div>

  @if($pendingCount)
    <div class="rounded-xl border px-4 py-2 text-sm" style="background:#FFFBEB;border-color:#FCD34D">{{ $pendingCount }} transaksi pada hari ini masih menunggu pembayaran. <a href="{{ route('pos.pending') }}" class="underline font-medium">Buka daftar</a></div>
  @endif

  {{-- Rekap per metode --}}
  <div class="bg-white border rounded-2xl overflow-x-auto">
    <table class="w-full text-sm">
      <thead><tr class="text-left"><th class="px-4 py-2">Metode</th><th>Penjualan toko</th><th>Pembayaran pesanan custom</th><th class="text-right pr-4">Total uang masuk</th></tr></thead>
      <tbody>
        @php $grand = 0; @endphp
        @foreach($methods as $k => $label)
          @php $sum = $shop[$k]['total'] + $custom[$k]['total']; $grand += $sum; @endphp
          <tr class="border-t align-top">
            <td class="px-4 py-2 font-semibold">{{ $label }}</td>
            <td>{{ $rp($shop[$k]['total']) }} <span class="text-xs text-neutral-500">({{ $shop[$k]['count'] }} transaksi)</span>
              @if($k === 'transfer' && $shop[$k]['codes'])
                <div class="text-xs text-neutral-500">Di mutasi seharusnya masuk {{ $rp($shop[$k]['received']) }} (termasuk kode unik {{ $rp($shop[$k]['codes']) }})</div>
              @endif
            </td>
            <td>{{ $rp($custom[$k]['total']) }} <span class="text-xs text-neutral-500">({{ $custom[$k]['count'] }} pembayaran)</span></td>
            <td class="text-right pr-4 font-semibold">{{ $rp($sum) }}</td>
          </tr>
        @endforeach
        <tr class="border-t"><td class="px-4 py-2 font-bold" colspan="3">Total semua metode</td><td class="text-right pr-4 font-bold">{{ $rp($grand) }}</td></tr>
      </tbody>
    </table>
  </div>
  <p class="text-xs text-neutral-500">Tunai di laci = tunai penjualan toko + tunai pesanan custom (belum dikurangi modal kas awal). Transaksi menunggu dan dibatalkan tidak dihitung.</p>

  {{-- Transaksi toko --}}
  <section class="bg-white border rounded-2xl overflow-x-auto">
    <h2 class="px-4 py-2 font-medium border-b">Transaksi kasir</h2>
    <table class="w-full text-sm">
      <thead><tr class="text-left"><th class="px-4 py-2">Jam</th><th>Invoice</th><th>Kasir</th><th>Metode</th><th>Ref</th><th class="text-right">Nominal</th><th>Status</th><th class="pr-4"></th></tr></thead>
      <tbody>
        @forelse($sales as $s)
          <tr class="border-t align-top">
            <td class="px-4 py-2">{{ $s->created_at->format('H:i') }}</td>
            <td>{{ $s->invoice }}</td>
            <td>{{ $s->cashier->name ?? '-' }}</td>
            <td>{{ $methods[$s->method] ?? $s->method }}</td>
            <td>{{ $s->ref ?: '-' }}</td>
            <td class="text-right">{{ $rp($s->pay_amount ?? $s->total) }}</td>
            <td>
              <span class="px-2 py-0.5 rounded-full text-xs font-semibold" style="{{ $badge[$s->status] ?? '' }}">{{ \App\Models\Sale::STATUS[$s->status] ?? $s->status }}</span>
              @if($s->status === 'void' && $s->void_reason)<div class="text-xs text-neutral-500 mt-0.5">{{ $s->void_reason }}</div>@endif
            </td>
            <td class="pr-4 text-right whitespace-nowrap">
              <a href="{{ route('pos.receipt', $s) }}" target="_blank" class="underline text-neutral-600">Struk</a>
              @if($s->status === 'paid')
                <details class="inline-block ml-3 text-left">
                  <summary class="cursor-pointer underline text-[#E4572E] inline">Batalkan</summary>
                  <form method="POST" action="{{ route('sales.void', $s) }}" class="mt-2 flex gap-2 items-end" onsubmit="return confirm('Batalkan transaksi ini? Stok dikembalikan.')">@csrf
                    <input name="reason" required minlength="3" maxlength="200" placeholder="Alasan pembatalan" class="rounded-lg border-neutral-300 py-1 text-sm w-48">
                    <button class="px-3 py-1 rounded-lg bg-[#14213D] text-white text-sm">Batalkan</button>
                  </form>
                </details>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="8" class="px-4 py-6 text-neutral-500">Belum ada transaksi pada tanggal ini.</td></tr>
        @endforelse
      </tbody>
    </table>
  </section>

  {{-- Pembayaran pesanan custom --}}
  <section class="bg-white border rounded-2xl overflow-x-auto">
    <h2 class="px-4 py-2 font-medium border-b">Pembayaran pesanan custom (DP dan pelunasan)</h2>
    <table class="w-full text-sm">
      <thead><tr class="text-left"><th class="px-4 py-2">Jam</th><th>Pesanan</th><th>Pelanggan</th><th>Jenis</th><th>Metode</th><th>Ref</th><th class="text-right pr-4">Jumlah</th></tr></thead>
      <tbody>
        @forelse($orderPays as $p)
          <tr class="border-t">
            <td class="px-4 py-2">{{ $p->created_at->format('H:i') }}</td>
            <td>@if($p->order)<a href="{{ route('orders.show', $p->order) }}" class="underline">{{ $p->order->invoice }}</a>@endif</td>
            <td>{{ $p->order->customer_name ?? '-' }}</td>
            <td>{{ strtoupper($p->type) }}</td>
            <td>{{ $methods[$p->method] ?? $p->method }}</td>
            <td>{{ $p->reference ?: '-' }}</td>
            <td class="text-right pr-4">{{ $rp($p->amount) }}</td>
          </tr>
        @empty
          <tr><td colspan="7" class="px-4 py-6 text-neutral-500">Belum ada pembayaran pesanan custom pada tanggal ini.</td></tr>
        @endforelse
      </tbody>
    </table>
  </section>
</div>
</x-app-layout>
