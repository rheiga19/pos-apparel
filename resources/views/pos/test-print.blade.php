<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Tes cetak</title>
<style>
  @page { size: {{ request('w') == 58 ? '58mm' : '80mm' }} auto; margin: 0; }
  body { width: {{ request('w') == 58 ? '50mm' : '72mm' }}; margin: 0 auto; padding: 4mm 0; font: 12px/1.35 'Courier New', monospace; color: #000; }
  .c { text-align: center; }
  hr { border: 0; border-top: 1px dashed #000; margin: 6px 0; }
  @media print { .noprint { display: none } }
</style></head>
<body onload="window.print()">
  @include('partials.receipt-logo')
  <div class="c"><b style="font-size:16px">{{ \App\Support\Brand::shop() }}</b><br>TES CETAK PRINTER</div>
  <hr>
  <div class="c">{{ now()->format('d/m/Y H:i') }}<br>Kasir: {{ auth()->user()->name }}</div>
  <hr>
  <div class="c">Jika struk ini keluar,<br>printer siap dipakai.</div>
  <p class="c noprint"><button onclick="window.print()">Cetak ulang</button></p>
</body></html>
