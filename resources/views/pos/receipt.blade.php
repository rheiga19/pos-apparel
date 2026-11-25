<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>{{ $sale->invoice }}</title>
<style>
  @page { size: {{ request('w') == 58 ? '58mm' : '80mm' }} auto; margin: 0; }
  body { width: {{ request('w') == 58 ? '50mm' : '72mm' }}; margin: 0 auto; padding: 4mm 0; font: 12px/1.35 'Courier New', monospace; color: #000; }
  .c { text-align: center; } .r { text-align: right; }
  hr { border: 0; border-top: 1px dashed #000; margin: 6px 0; }
  table { width: 100%; border-collapse: collapse; }
  @media print { .noprint { display: none } }
</style></head>
<body onload="window.print()">
  @include('partials.receipt-logo')
  <div class="c"><b style="font-size:16px">{{ \App\Support\Brand::shop() }}</b><br>{{ env('SHOP_ADDRESS') }}<br>{{ env('SHOP_PHONE') }}</div>
  <hr>
  {{ $sale->invoice }}<br>{{ $sale->created_at->format('d/m/Y H:i') }} | {{ $sale->cashier->name }}
  <hr>
  <table>
    @foreach($sale->items as $i)
      <tr><td colspan="2">{{ $i->variant->product->name }} ({{ $i->variant->size }}{{ $i->variant->color ? ' '.$i->variant->color : '' }})</td></tr>
      <tr><td>{{ $i->qty }} x {{ number_format($i->sell_price, 0, ',', '.') }}</td><td class="r">{{ number_format($i->qty * $i->sell_price, 0, ',', '.') }}</td></tr>
    @endforeach
  </table>
  <hr>
  <table>
    <tr><td>Subtotal</td><td class="r">{{ number_format($sale->subtotal, 0, ',', '.') }}</td></tr>
    @if($sale->discount)<tr><td>Diskon</td><td class="r">-{{ number_format($sale->discount, 0, ',', '.') }}</td></tr>@endif
    <tr><td><b>TOTAL</b></td><td class="r"><b>{{ number_format($sale->total, 0, ',', '.') }}</b></td></tr>
    <tr><td>Bayar ({{ $sale->method }})</td><td class="r">{{ number_format($sale->paid, 0, ',', '.') }}</td></tr>
    @if($sale->ref)<tr><td colspan="2">Ref: {{ $sale->ref }}</td></tr>@endif
    <tr><td>Kembali</td><td class="r">{{ number_format($sale->paid - $sale->total, 0, ',', '.') }}</td></tr>
  </table>
  <hr>
  <div class="c">Terima kasih sudah belanja di {{ \App\Support\Brand::shop() }}</div>
  <p class="c noprint"><button onclick="window.print()">Cetak ulang</button></p>
</body></html>
