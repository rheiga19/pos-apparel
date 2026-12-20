<x-app-layout>
<x-slot name="header">Pesanan Custom Baru</x-slot>
@php $pay = \App\Models\Setting::payment(); @endphp
<div class="max-w-3xl mx-auto p-4" x-data="orderForm(@js([
    'items' => old('items', []),
    'discount' => (int) old('discount', 0),
    'dp' => (int) old('dp', 0),
    'method' => (string) old('method', 'cash'),
    'polos' => $polos,
    'pricing' => $pricing,
    'jerseyAddonLabels' => $jerseyAddonLabels,
    'bajuPrintFee' => $bajuPrintFee,
]))">
  <h1 class="text-xl font-semibold mb-4">Pesanan custom baru</h1>

  @if($errors->any())
    <div class="mb-3 p-3 rounded-xl bg-red-50 text-red-800 text-sm">{{ $errors->first() }}</div>
  @endif

  <form method="POST" action="{{ route('orders.store') }}" enctype="multipart/form-data" class="space-y-4">@csrf

    {{-- Pelanggan --}}
    <div class="bg-white border rounded-xl p-4 grid md:grid-cols-2 gap-3">
      <label class="text-sm">Nama pelanggan / tim<input name="customer_name" value="{{ old('customer_name') }}" required class="w-full rounded border-neutral-300"></label>
      <label class="text-sm">No. WhatsApp<input name="customer_phone" value="{{ old('customer_phone') }}" inputmode="tel" class="w-full rounded border-neutral-300"></label>
    </div>

    {{-- Item pesanan --}}
    <template x-for="(it, idx) in items" :key="it._k">
      <div class="bg-white border rounded-xl p-4 space-y-3">
        <div class="flex items-center justify-between gap-2">
          <div class="text-sm font-semibold" x-text="'Item ' + (idx + 1)"></div>
          <div class="flex items-center gap-3 text-sm">
            <span class="text-neutral-600" x-text="rp(sub(it))"></span>
            <button type="button" x-show="items.length > 1" @click="removeItem(idx)" class="text-red-600">Hapus</button>
          </div>
        </div>

        <input type="hidden" :name="`items[${idx}][type]`" :value="it.type">

        {{-- Pilih jenis item --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
          <template x-for="t in types" :key="t.v">
            <button type="button" @click="setType(it, t.v)"
                    :class="it.type === t.v ? 'border-[#14213D] bg-[#14213D] text-white' : 'bg-white hover:border-[#E4572E]'"
                    class="text-left rounded-xl border px-3 py-2 transition">
              <div class="text-sm font-medium" x-text="t.t"></div>
              <div class="text-xs opacity-80" x-text="t.d"></div>
            </button>
          </template>
        </div>

        {{-- Nama item + jenis cetak --}}
        <div class="grid sm:grid-cols-2 gap-3">
          <label class="text-sm">Nama item
            <input :name="`items[${idx}][name]`" x-model="it.name" :placeholder="ph(it)" class="w-full rounded border-neutral-300"></label>

          <template x-if="it.type === 'baju' || it.type === 'bahan_pelanggan'">
            <label class="text-sm">Jenis cetak
              <select :name="`items[${idx}][print_type]`" x-model="it.print_type" class="w-full rounded border-neutral-300">
                <option>DTF</option><option>Sablon Plastisol</option><option>Sablon Rubber</option><option>Polyflex</option>
              </select></label>
          </template>
          <template x-if="it.type === 'jersey' || it.type === 'dtf'">
            <input type="hidden" :name="`items[${idx}][print_type]`" :value="it.type === 'jersey' ? 'Jersey' : 'DTF'">
          </template>
        </div>

        {{-- JERSEY: daftar pemain --}}
        <template x-if="it.type === 'jersey'">
          <div class="rounded-xl border p-3 space-y-2" style="background:#FAFAF7">
            <label class="block text-sm">Kategori jersey
              <select :name="`items[${idx}][jersey_category]`" x-model="it.jersey_category" class="w-full rounded border-neutral-300">
                <template x-for="category in jerseyCategories" :key="category.v">
                  <option :value="category.v" x-text="category.t"></option>
                </template>
              </select>
              <span class="mt-1 block text-xs text-neutral-500">Tarif mengikuti kategori, ukuran, dan mesin yang dipilih.</span>
            </label>
            <input type="hidden" :name="`items[${idx}][jersey_input_mode]`" :value="it.jersey_input_mode">
            <div class="grid grid-cols-2 gap-2">
              <button type="button" @click="it.jersey_input_mode = 'players'"
                      :class="it.jersey_input_mode === 'players' ? 'border-[#14213D] bg-[#14213D] text-white' : 'bg-white'"
                      class="rounded-lg border px-3 py-2 text-sm font-medium">
                Daftar nama / nomor
              </button>
              <button type="button" @click="it.jersey_input_mode = 'sizes'"
                      :class="it.jersey_input_mode === 'sizes' ? 'border-[#14213D] bg-[#14213D] text-white' : 'bg-white'"
                      class="rounded-lg border px-3 py-2 text-sm font-medium">
                Jumlah per ukuran
              </button>
            </div>
            <label class="block text-sm">Mesin jersey
              <select :name="`items[${idx}][jersey_machine]`" x-model="it.jersey_machine" class="w-full rounded border-neutral-300">
                <option value="japan">Mesin Jepang</option>
                <option value="china">Mesin Cina</option>
              </select>
              <span class="mt-1 block text-xs text-neutral-500">Harga per ukuran otomatis mengikuti kategori, mesin, dan Daftar Harga.</span>
            </label>
            <div class="grid sm:grid-cols-2 gap-3">
              <label class="block text-sm">Tambahan bahan
                <select :name="`items[${idx}][jersey_emboss]`" x-model="it.jersey_emboss" class="w-full rounded border-neutral-300">
                  <option value="">Tanpa embos</option>
                  <template x-for="option in jerseyEmbossOptions" :key="option.v">
                    <option :value="option.v" x-text="jerseyAddonPriceLabel(option.v)"></option>
                  </template>
                </select>
                <span class="mt-1 block text-xs text-neutral-500">Embos dan Embos Timbul adalah pilihan salah satu.</span>
              </label>
              <label class="flex items-start gap-2 rounded-lg border bg-white p-3 text-sm">
                <input type="checkbox" :name="`items[${idx}][jersey_stabilo]`" value="1" x-model="it.jersey_stabilo" class="mt-1 rounded border-neutral-300">
                <span>
                  <span class="block font-medium" x-text="jerseyAddonPriceLabel('stabilo')"></span>
                  <span class="block text-xs text-neutral-500">Tambahan ini sama untuk mesin Jepang maupun Cina.</span>
                </span>
              </label>
            </div>

            <template x-if="it.jersey_input_mode === 'players'">
              <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                  <span class="font-medium">Daftar nama / nomor</span>
                  <span><b x-text="itemQty(it)"></b> pcs <span class="text-neutral-500" x-show="recap(it)" x-text="'(' + recap(it) + ')'"></span></span>
                </div>
                <details class="rounded-lg bg-white border px-3 py-2 text-sm">
                  <summary class="cursor-pointer font-medium">Tempel daftar dari WhatsApp / Excel</summary>
                  <p class="text-xs text-neutral-500 mt-2">Satu pemain per baris, contoh: <b>BUDI 10 L</b> atau <b>10 BUDI SANTOSO XL</b>. Ukuran yang tidak ditulis memakai ukuran terakhir.</p>
                  <textarea x-model="it.paste" rows="5" placeholder="BUDI 10 L&#10;ANDI 7 XL&#10;DIMAS 9 M" class="w-full rounded border-neutral-300 text-sm mt-2"></textarea>
                  <button type="button" @click="importPaste(it)" class="mt-2 px-3 py-1.5 rounded-lg bg-[#14213D] text-white">Masukkan ke daftar</button>
                </details>

                <div class="hidden sm:grid grid-cols-[2rem_1fr_5rem_6rem_2rem] gap-2 text-xs text-neutral-500 px-1">
                  <span>No</span><span>Nama punggung</span><span>Nomor (opsional)</span><span>Ukuran</span><span></span>
                </div>
                <template x-for="(p, j) in it.players" :key="j">
                  <div class="grid grid-cols-[2rem_1fr_5rem_6rem_2rem] gap-2 items-center">
                    <span class="text-xs text-neutral-500 text-center" x-text="j + 1"></span>
                    <input :id="`pn-${it._k}-${j}`" :name="`items[${idx}][players][${j}][name]`" x-model="p.name" @keydown.enter.prevent="nextRow(it, j)" placeholder="Nama (opsional)" class="w-full rounded border-neutral-300 py-1 text-sm">
                    <input :name="`items[${idx}][players][${j}][number]`" x-model="p.number" @keydown.enter.prevent="nextRow(it, j)" placeholder="Opsional" inputmode="numeric" class="w-full rounded border-neutral-300 py-1 text-sm text-center">
                    <select :name="`items[${idx}][players][${j}][size]`" x-model="p.size" @keydown.enter.prevent="nextRow(it, j)" class="w-full rounded border-neutral-300 py-1 text-sm">
                      <template x-for="s in sizeList" :key="s"><option :value="s" x-text="s"></option></template>
                    </select>
                    <button type="button" @click="removePlayer(it, j)" class="text-red-600 text-lg leading-none" title="Hapus">&times;</button>
                  </div>
                </template>
                <div class="flex flex-wrap items-center gap-3 text-sm">
                  <button type="button" @click="addPlayers(it, 1)" class="px-3 py-1.5 rounded-lg bg-[#14213D] text-white">+ Tambah pemain</button>
                  <button type="button" @click="addPlayers(it, 5)" class="px-3 py-1.5 rounded-lg border bg-white">+ 5 baris</button>
                  <span class="text-xs text-neutral-500">Nomor punggung boleh dikosongkan.</span>
                </div>
              </div>
            </template>

            <template x-if="it.jersey_input_mode === 'sizes'">
              <div class="rounded-lg border bg-white p-3 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                  <span class="font-medium">Jumlah jersey per ukuran</span>
                  <span><b x-text="itemQty(it)"></b> pcs <span class="text-neutral-500" x-show="recap(it)" x-text="'(' + recap(it) + ')'"></span></span>
                </div>
                <div class="grid grid-cols-4 md:grid-cols-8 gap-2">
                  <template x-for="s in sizeList" :key="s">
                    <label class="text-center text-sm"><span x-text="s"></span>
                      <input type="number" min="0" :name="`items[${idx}][sizes][${s}]`" x-model.number="it.sizes[s]" class="w-full rounded border-neutral-300 text-center">
                    </label>
                  </template>
                </div>
                <p class="text-xs text-neutral-500">Gunakan mode ini jika jersey tidak memerlukan daftar nama atau nomor punggung.</p>
              </div>
            </template>
          </div>
        </template>

        {{-- BAJU + CETAK: harga dari stok polos yang dipilih --}}
        <template x-if="it.type === 'baju'">
          <div class="space-y-2">
            <label class="block text-sm">Bahan dari stok toko
              <select :name="`items[${idx}][blank_product_id]`" x-model="it.pid" @change="setPolos(it)" required class="w-full rounded border-neutral-300">
                <option value="">Pilih bahan polos</option>
                @foreach($polos as $pl)<option value="{{ $pl['id'] }}">{{ $pl['name'] }}</option>@endforeach
              </select>
              <span class="mt-1 block text-xs text-neutral-500">
                Harga total = harga bahan stok + sablon dan press.
                @if($bajuPrintFee !== null)
                  Biaya cetak saat ini Rp {{ number_format($bajuPrintFee, 0, ',', '.') }} per kaos.
                @else
                  Biaya cetak belum diatur di Daftar Harga.
                @endif
              </span>
              @if($polos->isEmpty())
                <span class="mt-1 block text-xs font-medium text-red-700">Belum ada stok Polos. Tambahkan bahan di <a href="{{ route('stock.index') }}" class="underline">Stok Barang</a> terlebih dahulu.</span>
              @endif
            </label>
            <label class="block text-sm" x-show="prodOf(it) && colorsOf(it).length > 0">Warna
              <select :name="`items[${idx}][blank_color]`" x-model="it.color" :required="needsColor(it)" class="w-full rounded border-neutral-300">
                <template x-if="!colorsOf(it).includes('')"><option value="">Pilih warna</option></template>
                <template x-for="c in colorsOf(it)" :key="c"><option :value="c" x-text="c === '' ? 'Tanpa warna' : c"></option></template>
              </select>
            </label>
            <div class="text-sm">Jumlah per ukuran <span class="text-neutral-500" x-text="'(' + itemQty(it) + ' pcs)'"></span></div>
            <div class="grid grid-cols-4 md:grid-cols-8 gap-2">
              <template x-for="s in sizeList" :key="s">
                <label class="text-center text-sm"><span x-text="s"></span>
                  <input type="number" min="0" :name="`items[${idx}][sizes][${s}]`" x-model.number="it.sizes[s]" class="w-full rounded border-neutral-300 text-center">
                  <span class="block" style="font-size:11px"
                        :style="(+it.sizes[s] || 0) > (stockOf(it)[s] || 0) ? 'color:#dc2626;font-weight:600' : 'color:#737373'"
                        x-text="prodOf(it) ? 'polos: ' + (stockOf(it)[s] || 0) : ''"></span></label>
              </template>
            </div>
          </div>
        </template>

        {{-- BAHAN PELANGGAN: layanan + jumlah --}}
        <template x-if="it.type === 'bahan_pelanggan'">
          <div class="space-y-2">
            <input type="hidden" :name="`items[${idx}][press]`" :value="it.press ? 1 : 0">
            <div class="grid grid-cols-2 gap-2">
              <button type="button" @click="it.press = true" :class="it.press ? 'border-[#E4572E] bg-orange-50 font-semibold' : 'bg-white'" class="rounded-xl border px-3 py-2 text-sm text-left">
                Sablon + press<span class="block text-xs font-normal text-neutral-500">Dicetak lalu di-press di toko</span>
              </button>
              <button type="button" @click="it.press = false" :class="!it.press ? 'border-[#E4572E] bg-orange-50 font-semibold' : 'bg-white'" class="rounded-xl border px-3 py-2 text-sm text-left">
                Sablon saja<span class="block text-xs font-normal text-neutral-500">Tanpa press</span>
              </button>
            </div>
            <label class="text-sm block">Jumlah (pcs)
              <input type="number" min="1" :name="`items[${idx}][qty]`" x-model.number="it.qty" class="w-full rounded border-neutral-300"></label>
            <p class="text-xs text-neutral-500">Bahan dibawa pelanggan, stok toko tidak berkurang.</p>
          </div>
        </template>

        {{-- DTF SAJA: jumlah + satuan --}}
        <template x-if="it.type === 'dtf'">
          <div class="grid grid-cols-2 gap-3">
            <label class="text-sm">Jumlah
              <input type="number" min="1" :name="`items[${idx}][qty]`" x-model.number="it.qty" class="w-full rounded border-neutral-300"></label>
            <label class="text-sm">Satuan
              <select :name="`items[${idx}][unit]`" x-model="it.unit" class="w-full rounded border-neutral-300">
                <option value="Meter">Meter</option><option value="Lembar">Lembar</option><option value="Pcs">Pcs</option>
              </select></label>
          </div>
        </template>

        {{-- Harga --}}
        <div class="rounded-xl border p-3 text-sm" style="background:#FAFAF7">
          <div class="font-medium">Harga dari Daftar Harga</div>
          <div x-show="it.type === 'jersey' && jerseyAddonSummary(it)" class="mt-1 text-xs text-neutral-600">
            Tambahan per kaos: <span x-text="jerseyAddonSummary(it)"></span>
          </div>
          <div x-show="it.type === 'baju'" class="mt-1 text-xs text-neutral-600">
            Biaya sablon + press <b x-text="bajuPrintFee === null ? 'Belum diatur' : rp(bajuPrintFee)"></b> per kaos, ditambahkan ke harga bahan stok.
          </div>
          <template x-if="hasSizes(it)">
            <div class="mt-1 space-y-1">
              <template x-for="g in groupsOf(it)" :key="g.price">
                <div class="flex justify-between gap-2 text-neutral-700">
                  <span x-text="g.sizes.join(', ') + ' · ' + g.qty + ' pcs'"></span>
                  <span class="font-medium" x-text="rp(g.price) + ' / pcs'"></span>
                </div>
              </template>
            </div>
          </template>
          <div x-show="!hasSizes(it)" class="mt-1 flex justify-between gap-2 text-neutral-700">
            <span x-text="'Harga per ' + unitLabel(it)"></span>
            <span class="font-medium" x-text="priceFor(it) === null || priceFor(it) === undefined ? 'Belum diatur' : rp(priceFor(it))"></span>
          </div>
          <p x-show="priceMissing(it)" class="mt-2 text-xs font-medium text-red-700">
            <template x-if="it.type === 'baju'">
              <span>Harga stok ini belum tersedia. Periksa pemetaan bahan di <a href="{{ route('stock.index') }}" class="underline">Stok Barang</a> dan nominal di <a href="{{ route('pricelist.index') }}" class="underline">Daftar Harga</a>.</span>
            </template>
            <template x-if="it.type !== 'baju'">
              <span>Harga belum diatur. <a href="{{ route('pricelist.index') }}" class="underline">Lihat Daftar Harga</a> atau minta admin melengkapinya.</span>
            </template>
          </p>
        </div>
      </div>
    </template>

    <button type="button" @click="addItem()" class="w-full rounded-xl border-2 border-dashed py-3 text-sm font-medium text-neutral-600 hover:border-[#E4572E] hover:text-[#E4572E]">
      + Tambah item lain (jersey, DTF, bahan pelanggan)
    </button>

    {{-- Pembayaran --}}
    <div class="bg-white border rounded-xl p-4 space-y-3">
      <div class="grid md:grid-cols-3 gap-3">
        <label class="text-sm">Diskon manual (Rp)<input type="number" min="0" step="1000" name="discount" x-model.number="discount" placeholder="Contoh: 10000" class="w-full rounded border-neutral-300"><span class="text-xs text-neutral-500">Masukkan nominal potongan, misalnya Rp 10.000.</span></label>
        <label class="text-sm">DP dibayar sekarang (Rp)<input type="number" min="0" name="dp" x-model.number="dp" class="w-full rounded border-neutral-300"></label>
        <label class="text-sm">Metode bayar
          <select name="method" x-model="method" class="w-full rounded border-neutral-300"><option value="cash">Tunai</option><option value="qris">QRIS</option><option value="transfer">Transfer</option></select></label>
      </div>
      <div x-show="method !== 'cash' && dp > 0" class="rounded-xl border p-3 space-y-2 text-sm" style="background:#FAFAF7">
        <div x-show="method==='qris'" class="text-center">
          @if($pay['qris_image_url'])<img src="{{ $pay['qris_image_url'] }}" alt="QRIS" class="mx-auto w-48 rounded-lg border"><p class="text-xs text-neutral-500 mt-1">Pelanggan mengetik nominal DP sendiri.</p>
          @else<p class="text-red-600">Gambar QRIS belum diatur (menu Pembayaran).</p>@endif
        </div>
        <div x-show="method==='transfer'" class="text-center">
          <div class="font-semibold">{{ $pay['bank_name'] ?: 'Rekening belum diatur (menu Pembayaran)' }}</div>
          <div class="text-lg font-bold">{{ $pay['bank_account'] }}</div>
          <div class="text-neutral-600">{{ $pay['bank_holder'] ? 'a.n. '.$pay['bank_holder'] : '' }}</div>
        </div>
        <label class="block">Referensi pembayaran (4 digit terakhir)<input name="reference" value="{{ old('reference') }}" maxlength="40" class="w-full rounded border-neutral-300"></label>
        <label class="flex items-start gap-2"><input type="checkbox" name="received" value="1" class="rounded mt-1"><span>Saya sudah cek: pembayaran sudah masuk.</span></label>
      </div>
    </div>

    {{-- Detail tambahan --}}
    <details class="bg-white border rounded-xl p-4" @if($errors->any()) open @endif>
      <summary class="cursor-pointer text-sm font-medium">Detail tambahan (opsional): estimasi selesai, file desain, ukuran &amp; posisi cetak, catatan</summary>
      <div class="mt-3 space-y-3">
        <div class="grid md:grid-cols-3 gap-3">
          <label class="text-sm">Estimasi selesai<input type="date" name="deadline" value="{{ old('deadline') }}" class="w-full rounded border-neutral-300"></label>
          <label class="text-sm">Ukuran cetak<input name="print_size" placeholder="A3, A4, dada kecil" value="{{ old('print_size') }}" class="w-full rounded border-neutral-300"></label>
          <label class="text-sm">Posisi cetak<input name="print_position" placeholder="Depan, belakang, lengan" value="{{ old('print_position') }}" class="w-full rounded border-neutral-300"></label>
        </div>
        <label class="block text-sm">File desain (png, jpg, pdf, svg, ai, psd, maks 20 MB)<input type="file" name="design" class="w-full text-sm"></label>
        <label class="block text-sm">Catatan<textarea name="note" rows="2" class="w-full rounded border-neutral-300">{{ old('note') }}</textarea></label>
      </div>
    </details>

    {{-- Total selalu terlihat --}}
    <div class="sticky bottom-0 -mx-4 px-4 py-3 bg-white border-t flex items-center justify-between gap-3">
      <div class="text-sm">
        <span x-text="items.length"></span> item, total <b x-text="rp(total)"></b>, sisa <b x-text="rp(Math.max(total - (dp || 0), 0))"></b>
      </div>
      <button class="px-5 py-2 rounded-lg bg-[#14213D] text-white">Simpan pesanan</button>
    </div>
  </form>
</div>

<script>
function orderForm(init) {
  let seq = 0;
  // Daftar ukuran (urutan tampil). Ubah di sini dan di JERSEY_SIZES pada CustomOrderController kalau mau menambah ukuran.
  const SIZES = ['YXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'];
  const PRINTS = ['DTF', 'Sablon Plastisol', 'Sablon Rubber', 'Polyflex'];
  const zero = () => Object.fromEntries(SIZES.map(s => [s, 0]));

  // Buat satu item, boleh diisi ulang dari data lama (setelah validasi gagal)
  const mk = (type, src) => {
    src = src || {};
    const it = {
      _k: ++seq, type: type || src.type || 'baju', name: src.name || '',
      print_type: PRINTS.includes(src.print_type) ? src.print_type : 'DTF',
      jersey_machine: src.jersey_machine || 'japan',
      jersey_category: src.jersey_category || Object.keys(init.pricing.jersey_categories)[0],
      jersey_input_mode: ['players', 'sizes'].includes(src.jersey_input_mode) ? src.jersey_input_mode : 'players',
      jersey_emboss: ['embos', 'embos_timbul'].includes(src.jersey_emboss) ? src.jersey_emboss : '',
      jersey_stabilo: src.jersey_stabilo === true || String(src.jersey_stabilo) === '1',
      qty: src.qty === undefined ? '' : src.qty, unit: src.unit || 'Meter',
      press: src.press === undefined ? true : (String(src.press) === '1' || src.press === true),
      sizes: Object.assign(zero(), src.sizes || {}),
      players: (src.players && Object.values(src.players).length) ? Object.values(src.players).map(p => ({ name: p.name || '', number: p.number || '', size: p.size || 'M' })) : [{ name: '', number: '', size: 'M' }],
      pid: src.blank_product_id ? String(src.blank_product_id) : '', color: src.blank_color || '', paste: '',
    };
    return it;
  };

  const start = Object.values(init.items || {});
  return {
    items: start.length ? start.map(s => mk(s.type, s)) : [mk('baju')],
    discount: init.discount, dp: init.dp, method: init.method, polos: init.polos, pricing: init.pricing,
    jerseyAddonLabels: init.jerseyAddonLabels,
    jerseyEmbossOptions: [
      { v: 'embos', t: init.jerseyAddonLabels.embos },
      { v: 'embos_timbul', t: init.jerseyAddonLabels.embos_timbul },
    ],
    bajuPrintFee: init.bajuPrintFee,
    jerseyCategories: Object.entries(init.pricing.jersey_categories).map(([v, t]) => ({ v, t })),
    sizeList: SIZES,
    types: [
      { v: 'jersey', t: 'Jersey', d: 'Daftar pemain' },
      { v: 'baju', t: 'Baju + cetak', d: 'Bahan dari toko' },
      { v: 'bahan_pelanggan', t: 'Bahan pelanggan', d: 'Sablon / press' },
      { v: 'dtf', t: 'DTF saja', d: 'Tanpa baju' },
    ],

    rp: n => 'Rp ' + Number(n || 0).toLocaleString('id-ID'),
    jerseyAddonPriceLabel(key) {
      const price = this.pricing.jersey_addons[key];
      return price === null || price === undefined
        ? this.jerseyAddonLabels[key] + ' (belum diatur)'
        : this.jerseyAddonLabels[key] + ' (+' + this.rp(price) + ' / pcs)';
    },
    jerseyAddonSummary(it) {
      const selected = [];
      if (it.jersey_emboss) selected.push(this.jerseyAddonPriceLabel(it.jersey_emboss));
      if (it.jersey_stabilo) selected.push(this.jerseyAddonPriceLabel('stabilo'));
      return selected.join(', ');
    },
    jerseyAddonTotal(it) {
      const selected = [];
      if (it.jersey_emboss) selected.push(it.jersey_emboss);
      if (it.jersey_stabilo) selected.push('stabilo');

      let total = 0;
      for (const key of selected) {
        const price = this.pricing.jersey_addons[key];
        if (price === null || price === undefined || price === '') return null;
        total += Number(price);
      }
      return total;
    },
    ph(it) {
      if (it.type === 'baju') {
        return 'Nama item (boleh kosong, memakai nama stok)';
      }
      return { jersey: 'Nama tim / jersey (boleh kosong)', bahan_pelanggan: 'Kaos, jaket, tote bag', dtf: 'DTF (boleh kosong)' }[it.type];
    },
    unitLabel(it) { return it.type === 'dtf' ? it.unit.toLowerCase() : 'pcs'; },
    hasSizes(it) { return it.type === 'jersey' || it.type === 'baju'; },

    addItem() { this.items.push(mk('jersey')); this.$nextTick(() => window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' })); },
    removeItem(i) { this.items.splice(i, 1); },
    setType(it, t) {
      it.type = t;
      if (t !== 'baju') { it.pid = ''; it.color = ''; }
    },
    // Jersey dapat memakai daftar pemain atau jumlah langsung per ukuran.
    cntSize(it, s) {
      if (it.type === 'jersey' && it.jersey_input_mode === 'sizes') return +it.sizes[s] || 0;
      if (it.type === 'jersey') return it.players.filter(p => p.size === s && ((p.name || '').trim() || (p.number || '').trim())).length;
      if (it.type === 'baju') return +it.sizes[s] || 0;
      return 0;
    },
    priceFor(it, size = null) {
      if (it.type === 'jersey') {
        const categoryPricing = this.pricing.jersey[it.jersey_category] || {};
        const basePrice = (categoryPricing[it.jersey_machine] || {})[size || 'M'];
        const addonTotal = this.jerseyAddonTotal(it);
        return basePrice === null || basePrice === undefined || addonTotal === null
          ? null
          : Number(basePrice) + addonTotal;
      }
      if (it.type === 'baju') {
        const product = this.prodOf(it);
        const basePrice = product ? (product.prices[it.color] || {})[size || 'M'] : null;
        return basePrice === null || basePrice === undefined || this.bajuPrintFee === null
          ? null
          : Number(basePrice) + Number(this.bajuPrintFee);
      }
      if (it.type === 'bahan_pelanggan') return this.pricing.bahan_pelanggan[it.press ? 'press' : 'no_press'];
      const unit = { meter: 'Meter', lembar: 'Lembar', pcs: 'Pcs' }[String(it.unit || 'Meter').toLowerCase()];
      return this.pricing.dtf[unit];
    },
    priceOf(it, size) { return Number(this.priceFor(it, size) ?? 0); },
    priceMissing(it) {
      if (!this.itemQty(it)) return false;
      if (this.hasSizes(it)) {
        const sizes = SIZES.filter(size => this.cntSize(it, size) > 0);
        return sizes.some(size => this.priceFor(it, size) === null || this.priceFor(it, size) === undefined);
      }
      return this.priceFor(it) === null || this.priceFor(it) === undefined;
    },
    // Kelompok harga: ukuran dengan harga sama digabung
    groupsOf(it) {
      const g = {};
      SIZES.forEach(s => {
        const q = this.cntSize(it, s);
        if (!q) return;
        const configuredPrice = this.priceFor(it, s);
        if (configuredPrice === null || configuredPrice === undefined) return;
        const p = Number(configuredPrice);
        g[p] = g[p] || { price: p, sizes: [], qty: 0 };
        g[p].sizes.push(s); g[p].qty += q;
      });
      return Object.values(g);
    },

    itemQty(it) {
      if (this.hasSizes(it)) return SIZES.reduce((a, s) => a + this.cntSize(it, s), 0);
      return +it.qty || 0;
    },
    sub(it) {
      if (this.hasSizes(it)) return SIZES.reduce((a, s) => a + this.cntSize(it, s) * this.priceOf(it, s), 0);
      return this.itemQty(it) * this.priceOf(it);
    },
    get subtotal() { return this.items.reduce((a, it) => a + this.sub(it), 0); },
    get total() { return Math.max(this.subtotal - (this.discount || 0), 0); },
    recap(it) { return SIZES.filter(s => this.cntSize(it, s) > 0).map(s => s + ' x' + this.cntSize(it, s)).join(', '); },

    // Stok polos (khusus item Baju + cetak)
    prodOf(it) { return it.type !== 'baju' ? null : (this.polos.find(p => String(p.id) === String(it.pid)) || null); },
    colorsOf(it) { const p = this.prodOf(it); return p ? Object.keys(p.stock) : []; },
    stockOf(it) { const p = this.prodOf(it); return (p && p.stock[it.color]) || {}; },
    needsColor(it) {
      const colors = this.colorsOf(it);
      return colors.length > 1 && !colors.includes('');
    },
    setPolos(it) {
      it.color = '';
      const colors = this.colorsOf(it);
      const namedColors = colors.filter(color => color !== '');
      if (namedColors.length === 1) it.color = namedColors[0];
      else if (colors.length === 1) it.color = colors[0];
    },

    // Daftar pemain
    lastSize(it) { return it.players.length ? (it.players[it.players.length - 1].size || 'M') : 'M'; },
    addPlayers(it, n) { const sz = this.lastSize(it); for (let i = 0; i < n; i++) it.players.push({ name: '', number: '', size: sz }); },
    removePlayer(it, j) { it.players.splice(j, 1); if (!it.players.length) this.addPlayers(it, 1); },
    nextRow(it, j) {
      if (j === it.players.length - 1) this.addPlayers(it, 1);
      this.$nextTick(() => { const el = document.getElementById(`pn-${it._k}-${j + 1}`); if (el) el.focus(); });
    },
    // Tempel daftar: "BUDI 10 L", "10 BUDI SANTOSO XL", dipisah spasi, koma, atau tab
    importPaste(it) {
      const alias = { '2XL': 'XXL', 'XXXL': '3XL' };
      let size = this.lastSize(it);
      const out = [];
      it.paste.split(/\r?\n/).map(l => l.trim()).filter(Boolean).forEach(line => {
        const tokens = line.split(/[\t,;]+|\s+/).filter(Boolean);
        let number = '', rowSize = null;
        const name = [];
        tokens.forEach(t => {
          const u = (alias[t.toUpperCase()] || t.toUpperCase());
          if (rowSize === null && SIZES.includes(u)) rowSize = u;
          else if (number === '' && /^\d{1,3}$/.test(t)) number = t;
          else name.push(t);
        });
        if (rowSize) size = rowSize;
        out.push({ name: name.join(' '), number, size });
      });
      if (!out.length) return;
      const empty = it.players.every(p => !p.name && !p.number);
      it.players = empty ? out : it.players.concat(out);
      it.paste = '';
    },
  };
}
</script>
</x-app-layout>