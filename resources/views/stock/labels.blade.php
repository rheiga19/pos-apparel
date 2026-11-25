<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Label barcode</title>
<style>
  body { font-family: Arial, sans-serif; margin: 12px; color: #000; }
  .bar { display:flex; flex-wrap:wrap; gap:8px; align-items:end; margin-bottom:12px; font-size:13px; }
  .bar select, .bar input { padding:4px; }
  .grid { display:flex; flex-wrap:wrap; gap:4mm; }
  .label { width:48mm; height:28mm; border:1px dashed #999; padding:1.5mm 2mm; box-sizing:border-box; text-align:center; overflow:hidden; page-break-inside:avoid; }
  .label .n { font-size:9px; font-weight:bold; line-height:1.15; max-height:2.3em; overflow:hidden; }
  .label .p { font-size:11px; font-weight:bold; }
  .label svg { width:100%; height:11mm; }
  .label .s { font-size:8px; }
  @page { margin: 6mm; }
  @media print { .bar { display:none } .label { border:0 } body { margin:0 } }
</style></head>
<body>
<form method="GET" class="bar">
  <label>Kategori<br><select name="category"><option value="">Semua</option>@foreach($all as $c)<option value="{{ $c->id }}" @selected(request('category')==$c->id)>{{ $c->name }}</option>@endforeach</select></label>
  <label>Produk<br><select name="product"><option value="">Semua</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected(request('product')==$p->id)>{{ $p->name }}</option>@endforeach</select></label>
  <label>Jumlah label<br><select name="mode"><option value="one" @selected(request('mode')!=='stock')>Sama banyak per ukuran</option><option value="stock" @selected(request('mode')==='stock')>Sebanyak stok</option></select></label>
  <label>Per ukuran<br><input type="number" name="copies" min="1" max="200" value="{{ request('copies', 1) }}" style="width:70px"></label>
  <button>Tampilkan</button>
  <button type="button" onclick="window.print()">Cetak</button>
  <a href="{{ route('stock.index') }}">Kembali</a>
  <span style="color:#666">{{ $labels->count() }} label. Ukuran label 48 x 28 mm, sesuaikan dengan kertas stiker Anda.</span>
</form>
<div class="grid">
  @foreach($labels as $v)
    <div class="label">
      <div class="n">{{ $v->product->name }}{{ $v->color ? ' / '.$v->color : '' }} / {{ $v->size }}</div>
      <svg class="barcode" jsbarcode-value="{{ $v->sku }}" jsbarcode-format="CODE128" jsbarcode-displayvalue="false" jsbarcode-margin="0" jsbarcode-height="40"></svg>
      <div class="s">{{ $v->sku }}</div>
      <div class="p">Rp {{ number_format($v->sell_price, 0, ',', '.') }}</div>
    </div>
  @endforeach
</div>
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>JsBarcode('.barcode').init();</script>
</body></html>
