<x-app-layout>
<x-slot name="header">Catat Belanja</x-slot>
@php
    $short = ['jual' => 'Display', 'polos' => 'Polos', 'sablon' => 'Sudah disablon'];
    $opts = $variants->map(fn ($v) => [
        'id' => $v->id,
        'label' => ($short[$v->product->kind] ?? $v->product->kind).' · '.$v->label,
        'stock' => $v->stock,
        'buy' => $v->buy_price,
    ])->values();
@endphp
<div class="max-w-4xl mx-auto p-4 lg:p-6" x-data="purchaseForm(@js($opts))">
  <h1 class="text-2xl font-bold mb-1">Catat belanja</h1>
  <p class="text-sm text-neutral-600 mb-4">Ini hanya <b>catatan</b>. Stok belum berubah. Setelah barang datang dan dicek benar, buka catatannya lalu klik <b>Validasi</b> supaya masuk ke Stok Barang.</p>

  <form method="POST" action="{{ route('purchases.store') }}" class="space-y-5">
    @csrf
    <div class="bg-white border rounded-2xl p-4 grid md:grid-cols-3 gap-3">
      <label class="text-sm font-medium">Supplier
        <input name="supplier" value="{{ old('supplier') }}" required class="w-full rounded-lg border-neutral-300 font-normal"></label>
      <label class="text-sm font-medium">Tanggal
        <input type="date" name="date" value="{{ old('date', now()->toDateString()) }}" required class="w-full rounded-lg border-neutral-300 font-normal"></label>
      <label class="text-sm font-medium">Catatan
        <input name="note" value="{{ old('note') }}" class="w-full rounded-lg border-neutral-300 font-normal"></label>
    </div>

    <section class="bg-white border rounded-2xl p-4 space-y-3">
      <div>
        <h2 class="font-semibold">Barang yang dibeli</h2>
        <p class="text-xs text-neutral-500">Pilih barang yang sudah ada di Stok Barang (polos, kemeja, denim, dan lainnya). Barang atau warna/ukuran baru? <a href="{{ route('stock.index') }}" class="underline">Tambahkan dulu di Stok Barang</a> dengan stok awal 0.</p>
      </div>
      <p x-show="!rows.length" class="text-sm text-neutral-500">Belum ada baris. Klik tombol di bawah.</p>
      <template x-for="(r, i) in rows" :key="i">
        <div class="grid grid-cols-12 gap-2 items-end">
          <label class="col-span-12 md:col-span-6 text-sm">Barang (jenis · nama · warna · ukuran)
            <select :name="'items[' + i + '][variant_id]'" x-model="r.variant_id" @change="pick(r)" required class="w-full rounded-lg border-neutral-300">
              <option value="">Pilih barang</option>
              <template x-for="o in opts" :key="o.id">
                <option :value="o.id" x-text="o.label + ' (stok ' + o.stock + ')'"></option>
              </template>
            </select>
          </label>
          <label class="col-span-4 md:col-span-2 text-sm">Qty dipesan
            <input type="number" min="1" :name="'items[' + i + '][qty]'" x-model.number="r.qty" class="w-full rounded-lg border-neutral-300"></label>
          <label class="col-span-6 md:col-span-3 text-sm">Harga beli per pcs
            <input type="number" min="0" :name="'items[' + i + '][buy_price]'" x-model.number="r.buy_price" class="w-full rounded-lg border-neutral-300"></label>
          <button type="button" @click="rows.splice(i, 1)" class="col-span-2 md:col-span-1 pb-2 text-sm text-[#E4572E]">Hapus</button>
        </div>
      </template>
      <button type="button" @click="addRow()" class="text-sm underline">+ Tambah barang</button>
    </section>

    <div class="flex items-center justify-between bg-white border rounded-2xl p-4">
      <div class="font-semibold">Perkiraan total: Rp <span x-text="total.toLocaleString('id-ID')"></span></div>
      <button :disabled="!rows.length" class="px-5 py-2.5 rounded-xl bg-[#14213D] text-white font-medium disabled:opacity-40">Simpan catatan belanja</button>
    </div>
  </form>
</div>

<script>
function purchaseForm(opts) {
  return {
    opts: opts,
    rows: [{ variant_id: '', qty: 1, buy_price: 0 }],
    addRow() { this.rows.push({ variant_id: '', qty: 1, buy_price: 0 }); },
    pick(r) {
      const o = this.opts.find(o => String(o.id) === String(r.variant_id));
      if (o) r.buy_price = o.buy;
    },
    get total() { return this.rows.reduce((s, r) => s + (Number(r.qty) || 0) * (Number(r.buy_price) || 0), 0); }
  };
}
</script>
</x-app-layout>
