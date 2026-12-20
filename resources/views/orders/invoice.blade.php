<!doctype html>
<html lang="id"><head><meta charset="utf-8">
<style>
  @page { margin: 32px 36px; }
  body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #14213D; }
  h1 { font-size: 22px; margin: 0; letter-spacing: 1px; }
  table { width: 100%; border-collapse: collapse; }
  .muted { color: #6b7280; }
  .head td { vertical-align: top; }
  .items { table-layout: fixed; }
  .items th { background: #14213D; color: #fff; text-align: left; padding: 7px 8px; font-size: 10px; }
  .items th.right { text-align: right; }
  .items td { padding: 5px 8px; vertical-align: top; }
  .items tbody { border-bottom: 1px solid #cbd5e1; }
  .items .ihead td { background: #f3f4f6; padding-top: 7px; padding-bottom: 7px; }
  .items .grp td { padding-top: 3px; padding-bottom: 3px; color: #374151; }
  .items .sub td { border-top: 1px solid #e5e7eb; font-weight: bold; }
  .right { text-align: right; }
  .small { font-size: 9px; }
  .players { width: 100%; }
  .players td { padding: 1px 6px 1px 0; font-size: 9px; border: 0; }
  .box { border: 1px solid #e5e7eb; padding: 8px 10px; }
  .badge { display: inline-block; padding: 3px 10px; font-weight: bold; font-size: 10px; color: #fff; }
  .lunas { background: #2A9D8F; } .belum { background: #E4572E; }
</style></head>
<body>
@php
  $rp = fn($n) => 'Rp '.number_format($n, 0, ',', '.');
  $hasItems = !empty($order->items);
  $typeLabels = ['jersey' => 'Jersey', 'baju' => 'Baju + cetak', 'bahan_pelanggan' => 'Bahan dari pelanggan', 'dtf' => 'DTF saja'];
  $subtotal = $hasItems ? collect($order->items)->sum('subtotal') : ($order->qty * $order->price_per_pcs);

  $detailCetak = $hasItems
    ? array_filter([$order->print_size, $order->print_position])
    : array_filter([$order->print_type, $order->print_size, $order->print_position]);
@endphp

<table class="head"><tr>
  <td>
    {{-- LOGO INVOICE: otomatis memakai public/images/logo.png atau logo.jpg (SVG/WEBP tidak didukung PDF).
         Kalau logo sudah memuat nama toko, hapus baris <h1> di bawah. --}}
    @php $logoUri = \App\Support\Brand::logoDataUri(); @endphp
    @if($logoUri)<img src="{{ $logoUri }}" style="height:46px;margin-bottom:4px"><br>@endif
    <h1>{{ \App\Support\Brand::shop() }}</h1><div class="muted">{{ env('SHOP_ADDRESS') }}<br>{{ env('SHOP_PHONE') }}</div></td>
  <td class="right">
    <div style="font-size:16px;font-weight:bold">INVOICE</div>
    <div>{{ $order->invoice }}</div>
    <div class="muted">Tanggal: {{ $order->created_at->format('d/m/Y H:i') }}</div>
    @if($order->deadline)<div class="muted">Estimasi selesai: {{ $order->deadline->format('d/m/Y') }}</div>@endif
    <div style="margin-top:6px"><span class="badge {{ $order->is_paid ? 'lunas' : 'belum' }}">{{ $order->is_paid ? 'LUNAS' : 'BELUM LUNAS' }}</span></div>
  </td>
</tr></table>
<br>
<table><tr>
  <td class="box" style="width:50%"><b>Pelanggan</b><br>{{ $order->customer_name }}<br>{{ $order->customer_phone }}</td>
  <td style="width:10px"></td>
  <td class="box"><b>Detail cetak</b><br>{{ count($detailCetak) ? implode(' / ', $detailCetak) : ($hasItems ? 'Sesuai rincian tiap item' : '-') }}<br>Status pesanan: {{ ucfirst($order->status) }}</td>
</tr></table>
<br>

<table class="items">
  <thead><tr>
    <th style="width:4%">No</th>
    <th>Deskripsi</th>
    <th class="right" style="width:13%">Qty</th>
    <th class="right" style="width:18%">Harga</th>
    <th class="right" style="width:18%">Jumlah</th>
  </tr></thead>

  @if($hasItems)
    {{-- Pesanan baru: tiap item punya blok sendiri --}}
    @foreach($order->items as $it)
      @php
        $type = $it['type'] ?? '';
        $unit = $type === 'dtf' ? ($it['unit'] ?? 'pcs') : 'pcs';
        $groups = (!empty($it['price_groups']) && in_array($type, ['jersey', 'baju'])) ? $it['price_groups'] : [];
        $sizes = $it['sizes'] ?? [];
        $players = ($type === 'jersey' && !empty($it['players'])) ? array_values($it['players']) : [];
      @endphp
      <tbody>
        <tr class="ihead">
          <td>{{ $loop->iteration }}</td>
          <td>
            <b>{{ $it['name'] ?? '-' }}</b><br>
            <span class="muted">
              {{ $type === 'jersey' ? ($it['jersey_category_label'] ?? 'Jersey') : ($type === 'baju' && !empty($it['shirt_category_label']) ? 'Kaos · '.$it['shirt_category_label'] : ($typeLabels[$type] ?? $type)) }}@if(!empty($it['print_type'])) &middot; {{ $it['print_type'] }}@endif
              @if($type === 'jersey' && !empty($it['jersey_machine'])) &middot; Mesin {{ $it['jersey_machine'] === 'japan' ? 'Jepang' : 'Cina' }}@endif
              @if($type === 'bahan_pelanggan') &middot; {{ ($it['press'] ?? true) ? 'sablon + press' : 'sablon saja' }}@endif
            </span>
            @if($type === 'jersey' && !empty($it['jersey_addons']))
              <br><span class="muted">Tambahan per pcs:
                @foreach($it['jersey_addons'] as $addon)
                  {{ $addon['label'] }} (+{{ $rp($addon['price']) }})@if(!$loop->last), @endif
                @endforeach
              </span>
            @endif
            @if(in_array($type, ['jersey', 'baju']) && !empty($sizes))
              <br><span class="muted">Ukuran: @foreach($sizes as $s => $q){{ $s }}: {{ $q }}@if(!$loop->last), @endif @endforeach</span>
            @endif
            @if($type === 'baju' && !empty($it['blank_name']))
              <br><span class="muted">Bahan polos: {{ $it['blank_name'] }}</span>
            @endif
          </td>
          @if(count($groups))
            <td class="right">{{ $it['qty'] }} {{ $unit }}</td>
            <td></td>
            <td class="right"><b>{{ $rp($it['subtotal']) }}</b></td>
          @else
            <td class="right">{{ $it['qty'] }} {{ $unit }}</td>
            <td class="right">{{ $rp($it['price']) }}</td>
            <td class="right"><b>{{ $rp($it['subtotal']) }}</b></td>
          @endif
        </tr>

        @foreach($groups as $g)
          <tr class="grp">
            <td></td>
            <td style="padding-left:18px">Ukuran {{ implode(', ', $g['sizes']) }}</td>
            <td class="right">{{ $g['qty'] }} pcs</td>
            <td class="right">{{ $rp($g['price']) }}</td>
            <td class="right">{{ $rp($g['qty'] * $g['price']) }}</td>
          </tr>
        @endforeach

        @if(count($players))
          @php $half = (int) ceil(count($players) / 2); @endphp
          <tr>
            <td></td>
            <td colspan="4">
              <div class="muted small" style="margin-bottom:2px">Daftar pemain ({{ count($players) }})</div>
              <table class="players">
                @for($i = 0; $i < $half; $i++)
                  <tr>
                    @foreach([$i, $i + $half] as $idx)
                      @if(isset($players[$idx]))
                        @php $p = $players[$idx]; @endphp
                        <td style="width:50%">{{ $idx + 1 }}. {{ $p['name'] ?: '-' }} &middot; {{ $p['number'] ?: '-' }} &middot; {{ $p['size'] ?? '-' }}</td>
                      @else
                        <td style="width:50%"></td>
                      @endif
                    @endforeach
                  </tr>
                @endfor
              </table>
            </td>
          </tr>
        @endif
      </tbody>
    @endforeach
  @else
    {{-- Pesanan lama (sebelum fitur beberapa item) --}}
    <tbody>
      <tr class="ihead">
        <td>1</td>
        <td>
          <b>{{ $order->product }}</b><br>
          <span class="muted">Cetak {{ $order->print_type }}</span>
          @if(!empty($order->sizes))
            <br><span class="muted">Ukuran: @foreach($order->sizes as $s => $q){{ $s }}: {{ $q }}@if(!$loop->last), @endif @endforeach</span>
          @endif
        </td>
        <td class="right">{{ $order->qty }} {{ $order->unit ?: 'pcs' }}</td>
        <td class="right">{{ $rp($order->price_per_pcs) }}</td>
        <td class="right"><b>{{ $rp($order->qty * $order->price_per_pcs) }}</b></td>
      </tr>
    </tbody>
  @endif
</table>

<table style="margin-top:10px"><tr>
  <td style="width:55%; vertical-align:top">
    @if($order->note)<b>Catatan</b><br><span class="muted">{{ $order->note }}</span><br><br>@endif
    <b>Riwayat pembayaran</b>
    <table>
      @forelse($order->payments as $p)
        <tr><td>{{ $p->created_at->format('d/m/Y') }} {{ strtoupper($p->type) }} ({{ $p->method }})</td><td class="right">{{ $rp($p->amount) }}</td></tr>
      @empty
        <tr><td class="muted">Belum ada pembayaran</td><td></td></tr>
      @endforelse
    </table>
    @if(!$order->is_paid && !empty($payment['bank_account']))
      <br>
      <div class="box">
        <b>Pembayaran transfer</b><br>
        @if($payment['bank_name'])Bank: {{ $payment['bank_name'] }}<br>@endif
        No. rekening: <b>{{ $payment['bank_account'] }}</b><br>
        @if($payment['bank_holder'])Atas nama: {{ $payment['bank_holder'] }}@endif
      </div>
    @endif
  </td>
  <td style="width:5%"></td>
  <td style="vertical-align:top">
    <table>
      <tr><td>Subtotal</td><td class="right">{{ $rp($subtotal) }}</td></tr>
      @if($order->discount)<tr><td>Diskon</td><td class="right">- {{ $rp($order->discount) }}</td></tr>@endif
      <tr><td><b>Total</b></td><td class="right"><b>{{ $rp($order->total) }}</b></td></tr>
      <tr><td>Dibayar</td><td class="right">{{ $rp($order->paid) }}</td></tr>
      <tr><td><b>Sisa tagihan</b></td><td class="right"><b>{{ $rp($order->remaining) }}</b></td></tr>
    </table>
  </td>
</tr></table>
<br><br>
<table><tr>
  <td class="muted" style="width:60%">Desain yang sudah disetujui tidak dapat diubah saat produksi. Barang diambil setelah pelunasan. Simpan invoice ini sebagai bukti.</td>
  <td class="right">Kasir<br><br><br>{{ $order->cashier->name }}</td>
</tr></table>
</body></html>