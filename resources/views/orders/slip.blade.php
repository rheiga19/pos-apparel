<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>{{ $order->invoice }}</title>
<style>
  @page { size: 80mm auto; margin: 0; }
  body { width: 72mm; margin: 0 auto; padding: 4mm 0; font: 12px/1.35 'Courier New', monospace; color: #000; }
  .c { text-align: center; } .r { text-align: right; }
  hr { border: 0; border-top: 1px dashed #000; margin: 6px 0; }
  table { width: 100%; border-collapse: collapse; }
  @media print { .noprint { display: none } }
</style></head>
<body>
  @include('partials.receipt-logo')
  <div class="c"><b style="font-size:16px">{{ \App\Support\Brand::shop() }}</b><br>{{ env('SHOP_ADDRESS') }}<br>{{ env('SHOP_PHONE') }}<br><b>BUKTI PESANAN {{ $order->print_type }}</b></div>
  <hr>
  {{ $order->invoice }}<br>{{ $order->created_at->format('d/m/Y H:i') }} | {{ $order->cashier->name }}<br>
  Pelanggan: {{ $order->customer_name }}<br>
  @if($order->deadline)Estimasi: {{ $order->deadline->format('d/m/Y') }}<br>@endif
  <hr>
  {{ $order->product }}<br>
  @foreach(($order->items ?? []) as $item)
    @if(($item['type'] ?? null) === 'jersey' && !empty($item['jersey_addons']))
      Tambahan per pcs:
      @foreach($item['jersey_addons'] as $addon)
        {{ $addon['label'] }} (+{{ number_format($addon['price'], 0, ',', '.') }})@if(!$loop->last), @endif
      @endforeach
      <br>
    @endif
  @endforeach
  @foreach($order->sizes as $s => $q){{ $s }}:{{ $q }} @endforeach<br>
  {{ $order->qty }} pcs x {{ number_format($order->price_per_pcs, 0, ',', '.') }}
  <hr>
  <table>
    @if($order->discount)<tr><td>Diskon</td><td class="r">-{{ number_format($order->discount, 0, ',', '.') }}</td></tr>@endif
    <tr><td><b>TOTAL</b></td><td class="r"><b>{{ number_format($order->total, 0, ',', '.') }}</b></td></tr>
    @foreach($order->payments as $p)<tr><td>{{ strtoupper($p->type) }} {{ $p->created_at->format('d/m') }}</td><td class="r">{{ number_format($p->amount, 0, ',', '.') }}</td></tr>@endforeach
    <tr><td><b>SISA</b></td><td class="r"><b>{{ number_format($order->remaining, 0, ',', '.') }}</b></td></tr>
  </table>
  <hr>
  <div class="c">{{ $order->is_paid ? 'LUNAS' : 'Belum lunas, harap lunasi saat pengambilan' }}<br>Simpan struk ini untuk pengambilan barang</div>
  <p class="c noprint"><button onclick="window.print()">Cetak ulang</button></p>

  {{-- Auto-print hanya kalau dibuka langsung dengan ?auto=1 (cadangan tab baru) --}}
  @if(request()->boolean('auto'))
    <script>window.addEventListener('load', () => window.print());</script>
  @endif
</body></html>