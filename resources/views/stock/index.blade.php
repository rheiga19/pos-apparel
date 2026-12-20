<x-app-layout>
<x-slot name="header">Stok Barang</x-slot>
@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $order = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '2XL', '3XL', 'All Size'];
    $sizeKey = fn ($s) => str_pad((string) (($i = array_search($s, $order)) === false ? 99 : $i), 2, '0', STR_PAD_LEFT).'|'.$s;
    $badge = ['jual' => 'background:#14213D;color:#fff', 'polos' => 'background:#FEF3C7;color:#92400E', 'sablon' => 'background:#EDE9FE;color:#5B21B6'];
    $short = ['jual' => 'Display', 'polos' => 'Polos', 'sablon' => 'Sudah disablon'];
    $cur = request('kind');
    $keep = fn ($kind) => array_filter(['kind' => $kind, 'category' => request('category'), 'q' => request('q')]);

    // Alasan barang belum tampil di kasir (null = seharusnya tampil)
    $kasirWhy = function ($p) use ($posAvailability) {
        if ($p->kind !== 'jual') return 'Jenis stok bukan Display';
        if (! $p->active) return 'Kotak "Tampil di kasir" belum dicentang';
        if ($p->variants->isEmpty()) return 'Belum ada warna dan ukuran';
        if (! ($posAvailability[$p->id] ?? false)) return 'Harga belum cocok atau belum diatur manual';
        if ($p->variants->sum('stock') <= 0) return 'Stok habis semua';
        return null;
    };
@endphp
<style>
  .sp { display:inline-block; min-width:2rem; padding:.1rem .5rem; border-radius:999px; font-size:.75rem; font-weight:600; text-align:center; }
  .sp-0 { background:#EEE; color:#999; } .sp-low { background:#FEE2E2; color:#B91C1C; } .sp-ok { background:#DCFCE7; color:#15803D; }
  .kind-chip { display:inline-block; padding:.1rem .6rem; border-radius:999px; font-size:.7rem; font-weight:600; }
  .bulk-bar { position:sticky; bottom:8px; z-index:5; }
</style>

<div class="max-w-7xl mx-auto p-4 lg:p-6 space-y-5">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <h1 class="text-2xl font-bold">Stok barang</h1>
      <p class="text-sm text-neutral-600">
        @if($canEdit) Semua stok ada di sini: display, polos (bahan cetak), dan yang sudah disablon. Belanja masuk ke sini setelah divalidasi.
        @else Daftar ini hanya untuk melihat stok: barang display, polos yang ready (warna dan ukuran), dan yang sudah disablon.
        @endif
        Harga jual mengikuti item yang dipilih dari Daftar Harga saat membuat barang Display.
      </p>
    </div>
    @if($canEdit)
      <a href="{{ route('stock.labels') }}" class="px-3 py-2 rounded-xl border text-sm bg-white font-medium">Cetak label barcode</a>
    @endif
  </div>

  {{-- Pesan sukses / gagal (hapus baris "ok" kalau layout sudah menampilkannya) --}}
  @if(session('ok'))<div class="p-3 rounded-xl bg-green-50 text-green-800 text-sm">{{ session('ok') }}</div>@endif
  @if(session('error'))<div class="p-3 rounded-xl bg-red-50 text-red-800 text-sm">{{ session('error') }}</div>@endif

  {{-- Tab jenis stok --}}
  <div class="flex flex-wrap gap-2">
    <a href="{{ route('stock.index', $keep(null)) }}" class="px-4 py-1.5 rounded-full border text-sm font-medium {{ $cur ? 'bg-white' : 'bg-[#14213D] text-white border-[#14213D]' }}">Semua <span class="opacity-70">({{ $totals->sum() }})</span></a>
    @foreach($kinds as $k => $label)
      <a href="{{ route('stock.index', $keep($k)) }}" class="px-4 py-1.5 rounded-full border text-sm font-medium {{ $cur === $k ? 'bg-[#14213D] text-white border-[#14213D]' : 'bg-white' }}">{{ $label }} <span class="opacity-70">({{ $totals[$k] ?? 0 }})</span></a>
    @endforeach
  </div>

  <form method="GET" class="flex flex-wrap gap-2">
    <input type="hidden" name="kind" value="{{ $cur }}">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama barang" class="rounded-xl border-neutral-300 text-sm w-64">
    <select name="category" onchange="this.form.submit()" class="rounded-xl border-neutral-300 text-sm">
      <option value="">Semua kategori</option>
      @foreach($all as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <button class="px-4 rounded-xl bg-[#14213D] text-white text-sm">Cari</button>
  </form>

  {{-- Tambah produk (admin) --}}
  @if($canEdit)
  <details class="bg-white border rounded-2xl p-4" @if($errors->any()) open @endif x-data="stockForm()" x-init="generate()">
    <summary class="cursor-pointer font-semibold">+ Tambah barang baru</summary>
    <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">@csrf
      <div class="grid md:grid-cols-[150px_1fr] gap-4">
        <label class="block cursor-pointer">
          <div class="aspect-square rounded-xl border-2 border-dashed border-neutral-300 bg-neutral-50 overflow-hidden flex items-center justify-center text-center text-xs text-neutral-500">
            <template x-if="preview"><img :src="preview" class="w-full h-full object-cover"></template>
            <template x-if="!preview"><span class="px-3">Klik untuk pilih foto</span></template>
          </div>
          <input type="file" name="image" accept="image/*" class="hidden" @change="pick($event)">
        </label>
        <div class="grid md:grid-cols-2 gap-3 content-start">
          <label class="text-sm font-medium">Jenis stok
            <select name="kind" x-model="kind" class="w-full rounded-lg border-neutral-300 font-normal">
              @foreach($kinds as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
            </select></label>
          <label class="text-sm font-medium">Kategori
            <input name="category" list="cats" required class="w-full rounded-lg border-neutral-300 font-normal" placeholder="Kaos Polos, Kemeja, Denim, Hoodie ...">
            <datalist id="cats">@foreach($all as $c)<option value="{{ $c->name }}">@endforeach</datalist></label>
          <label class="text-sm font-medium md:col-span-2">Nama barang / desain
            <input name="name" required class="w-full rounded-lg border-neutral-300 font-normal" placeholder="Kaos Polos Cotton 30s, Kemeja Flannel, Denim Slim ..."></label>
          <label class="text-sm font-medium md:col-span-2" x-show="kind==='jual' || kind==='polos'">Harga dari Daftar Harga
            <select name="pos_price_item_key" :required="kind==='jual' || kind==='polos'" class="w-full rounded-lg border-neutral-300 font-normal">
              <option value="">Pilih item harga terlebih dahulu</option>
              @foreach($priceListOptions as $priceItem)
                <option value="{{ $priceItem['key'] }}" @selected(old('pos_price_item_key') === $priceItem['key'])>{{ $priceItem['name'] }} — {{ $priceItem['price'] }} ({{ $priceItem['section'] }})</option>
              @endforeach
            </select>
            <span class="mt-1 block text-xs font-normal text-neutral-500" x-show="kind==='jual'">Harga POS mengikuti pilihan ini. Jika item belum ada, tambahkan ke Daftar Harga terlebih dahulu.</span>
            <span class="mt-1 block text-xs font-normal text-neutral-500" x-show="kind==='polos'">Pilih harga bahan tanpa sablon, misalnya 24s Pendek Polos. Pesanan Baju + cetak otomatis menambahkan biaya sablon + press dari Daftar Harga.</span>
          </label>
          <p class="md:col-span-2 text-xs text-neutral-600" x-text="{jual:'Display: muncul di halaman Kasir dan bisa dijual.', polos:'Polos: bahan untuk pesanan custom. Tidak muncul di Kasir, tapi kasir bisa melihat stoknya.', sablon:'Sudah disablon: stok barang jadi bersablon. Tidak muncul di Kasir, kasir bisa melihat stoknya.'}[kind]"></p>
          {{-- Selalu kirim nilai "active": 1 kalau Display dan dicentang, 0 untuk jenis lain --}}
          <div class="md:col-span-2" x-show="kind==='jual'">
            <label class="text-sm flex items-center gap-2"><input type="checkbox" x-model="showInPos" class="rounded"> Tampil di kasir</label>
            <p class="text-xs text-amber-700 mt-1" x-show="showInPos">Pilih harga akhir dari Daftar Harga; nama barang stok boleh berbeda. Harga dengan nominal ganda tetap perlu diatur manual per varian.</p>
            <p class="text-xs text-amber-700 mt-1" x-show="showInPos && (allStock <= 0)">Stok awal masih 0. Kasir tidak menampilkan barang yang stoknya habis, isi stok di Langkah 2 atau lewat Belanja.</p>
          </div>
          <input type="hidden" name="active" :value="(kind === 'jual' && showInPos) ? 1 : 0">
        </div>
      </div>

      <div class="rounded-xl bg-neutral-50 border p-3 text-sm space-y-3">
        <div class="font-medium">Langkah 1: buat baris warna dan ukuran</div>
        <div class="grid md:grid-cols-2 gap-3">
          <label>Warna (pisahkan dengan koma, kosongkan kalau tanpa warna)
            <input x-model="colors" placeholder="Hitam, Putih, Navy" class="w-full rounded-lg border-neutral-300"></label>
          <div>Ukuran
            <div class="flex flex-wrap gap-3 mt-1">
              <template x-for="s in sizeOpts" :key="s">
                <label class="flex items-center gap-1"><input type="checkbox" :checked="sizesOn.includes(s)" @change="toggleSize(s)" class="rounded"><span x-text="s"></span></label>
              </template>
            </div>
          </div>
        </div>
        <div class="flex flex-wrap items-end gap-2">
          <label>Harga beli<input type="number" min="0" x-model.number="allBuy" class="block w-32 rounded-lg border-neutral-300"></label>
          <label>Stok awal<input type="number" min="0" x-model.number="allStock" class="block w-24 rounded-lg border-neutral-300"></label>
          <button type="button" @click="generate()" class="px-3 py-2 rounded-lg bg-[#14213D] text-white">Buat baris</button>
          <button type="button" @click="fill()" class="px-3 py-2 rounded-lg border bg-white">Terapkan ke semua baris</button>
        </div>
      </div>

      {{-- Langkah 2: isi stok per warna dan ukuran langsung di kotak --}}
      <div class="rounded-xl bg-neutral-50 border p-3 text-sm space-y-2" x-show="rows.length">
        <div class="font-medium">Langkah 2: ketik stok awal langsung di kotak (warna x ukuran)</div>
        <div class="overflow-x-auto">
          <table class="text-sm">
            <thead><tr class="text-left"><th class="pr-3 py-1">Warna / Ukuran</th><template x-for="s in matrixSizes()" :key="s"><th class="px-1 text-center" x-text="s"></th></template></tr></thead>
            <tbody>
              <template x-for="c in matrixColors()" :key="c">
                <tr class="border-t">
                  <td class="pr-3 py-1 font-medium" x-text="c || 'Tanpa warna'"></td>
                  <template x-for="s in matrixSizes()" :key="s">
                    <td class="px-1"><template x-if="cellRow(c, s)"><input type="number" min="0" x-model.number="cellRow(c, s).stock" class="w-16 rounded-lg border-neutral-300 py-1 text-center"></template></td>
                  </template>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </div>

      <details class="text-sm">
        <summary class="cursor-pointer font-medium">Detail baris (atur harga beli per baris, hapus baris)</summary>
        <div class="overflow-x-auto mt-2">
          <table class="w-full text-sm">
            <thead><tr class="text-left"><th class="py-2 px-2">Pakai</th><th class="px-2">Warna</th><th class="px-2">Ukuran</th><th class="px-2">Harga beli</th><th class="px-2">Stok awal</th><th></th></tr></thead>
            <tbody>
              <template x-for="(r,i) in rows" :key="i">
                <tr class="border-t">
                  <td class="py-1 px-2"><input type="checkbox" x-model="r.on" class="rounded"></td>
                  <td class="px-2"><input :name="`variants[${i}][color]`" x-model="r.color" :disabled="!r.on" class="w-28 rounded-lg border-neutral-300 py-1"></td>
                  <td class="px-2"><input :name="`variants[${i}][size]`" x-model="r.size" :disabled="!r.on" class="w-24 rounded-lg border-neutral-300 py-1"></td>
                  <td class="px-2"><input type="number" min="0" :name="`variants[${i}][buy_price]`" x-model.number="r.buy" :disabled="!r.on" class="w-28 rounded-lg border-neutral-300 py-1"></td>
                  <td class="px-2"><input type="number" min="0" :name="`variants[${i}][stock]`" x-model.number="r.stock" :disabled="!r.on" class="w-20 rounded-lg border-neutral-300 py-1"></td>
                  <td><button type="button" @click="rows.splice(i,1)" class="text-[#E4572E] text-xs">Hapus</button></td>
                </tr>
              </template>
            </tbody>
          </table>
          <button type="button" @click="addRow()" class="mt-2 text-sm underline">+ Tambah baris manual</button>
        </div>
      </details>
      <button class="px-5 py-2.5 rounded-xl bg-[#14213D] text-white font-medium">Simpan barang</button>
    </form>
  </details>
  @endif

  {{-- Daftar stok per kategori --}}
  @forelse($groups as $catName => $products)
    <section>
      <h2 class="font-semibold text-lg mb-3">{{ $catName }} <span class="text-xs font-normal px-2 py-0.5 rounded-full bg-white border">{{ $products->count() }} barang</span></h2>
      <div class="space-y-4">
      @foreach($products as $p)
        @php
            $sizes = $p->variants->pluck('size')->unique()->sortBy($sizeKey)->values();
            $colors = $p->variants->map(fn ($v) => (string) $v->color)->unique()->sort()->values();
            $cell = fn ($c, $s) => $p->variants->first(fn ($v) => (string) $v->color === $c && $v->size === $s);
            $why = $kasirWhy($p);
            $matchingPriceItem = collect($priceListOptions)->first(fn ($item) => $item['name'] === $p->name);
            $selectedPriceItemKey = $p->pos_price_item_key ?: ($matchingPriceItem['key'] ?? '');
        @endphp
        <div class="bg-white border rounded-2xl overflow-hidden">
          <div class="flex gap-4 p-4 items-start">
            <div class="w-20 h-20 rounded-xl overflow-hidden bg-neutral-100 shrink-0">
              @if($p->image)<img src="{{ $p->image_url }}" alt="{{ $p->name }}" class="w-full h-full object-cover">
              @else<div class="w-full h-full flex items-center justify-center text-[11px] text-neutral-400 text-center px-1">Belum ada foto</div>@endif
            </div>
            <div class="flex-1 min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <div class="font-semibold text-base">{{ $p->name }}</div>
                <span class="kind-chip" style="{{ $badge[$p->kind] ?? '' }}">{{ $short[$p->kind] ?? $p->kind }}</span>
                @if($canEdit && $p->kind === 'jual')
                  @if($why === null)
                    <span class="kind-chip" style="background:#DCFCE7;color:#15803D">Tampil di kasir</span>
                  @else
                    <span class="kind-chip" style="background:#FEF3C7;color:#92400E">Belum tampil di kasir: {{ $why }}</span>
                  @endif
                @endif
              </div>
              <div class="text-sm text-neutral-500 mt-0.5">Total stok {{ $p->variants->sum('stock') }} pcs</div>

              {{-- Tombol cepat: jadikan Display dan tampilkan di kasir --}}
              @if($canEdit && ($p->kind !== 'jual' || ! $p->active))
                <form method="POST" action="{{ route('products.update', $p) }}" class="mt-2">@csrf @method('PUT')
                  <input type="hidden" name="name" value="{{ $p->name }}">
                  <input type="hidden" name="kind" value="jual">
                  <input type="hidden" name="active" value="1">
                  <button class="px-3 py-1 rounded-lg bg-[#14213D] text-white text-xs font-medium">Tampilkan di kasir</button>
                  @if($p->kind !== 'jual')<span class="text-xs text-neutral-500 ml-1">Jenis akan diubah jadi Display.</span>@endif
                </form>
              @endif
            </div>
          </div>

          {{-- Matriks warna x ukuran (dilihat semua role) --}}
          <div class="overflow-x-auto border-t px-4 py-3">
            <table class="text-sm">
              <thead><tr class="text-left"><th class="pr-4 py-1">Warna / Ukuran</th>@foreach($sizes as $s)<th class="px-2 text-center">{{ $s }}</th>@endforeach<th class="px-2 text-center">Total</th></tr></thead>
              <tbody>
                @foreach($colors as $c)
                  <tr class="border-t">
                    <td class="pr-4 py-1.5 font-medium">{{ $c === '' ? 'Tanpa warna' : $c }}</td>
                    @foreach($sizes as $s)
                      @php $v = $cell($c, $s); @endphp
                      <td class="px-2 text-center">
                        @if($v)<span class="sp {{ $v->stock <= 0 ? 'sp-0' : ($v->stock <= $v->min_stock ? 'sp-low' : 'sp-ok') }}">{{ $v->stock }}</span>@else<span class="text-neutral-300">-</span>@endif
                      </td>
                    @endforeach
                    <td class="px-2 text-center font-semibold">{{ $p->variants->filter(fn ($v) => (string) $v->color === $c)->sum('stock') }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
            <p class="text-[11px] text-neutral-500 mt-2">Hijau = tersedia, merah = hampir habis, abu-abu = habis, "-" = ukuran/warna itu tidak ada.</p>
          </div>

          {{-- Pengelolaan (admin) --}}
          @if($canEdit)
          <details class="border-t px-4 py-3 text-sm" data-pid="{{ $p->id }}">
            <summary class="cursor-pointer font-medium text-[#E4572E]">Kelola barang ini</summary>
            <div class="mt-3 space-y-4">

              {{-- Ubah / hapus banyak varian sekaligus, dikelompokkan per warna --}}
              <div data-bulk data-pid="{{ $p->id }}" data-token="{{ csrf_token() }}"
                   x-data="{ st: { chk: 0, dirty: 0 } }"
                   @input="if ($event.target.name) { bulkEdited($event.target); st = bulkState($root) }"
                   @change="if ($event.target.dataset.role === 'all') bulkToggleGroup($event.target); st = bulkState($root)">
                <div class="overflow-x-auto">
                  <table class="w-full text-sm">
                    <thead><tr class="text-left text-xs text-neutral-500"><th class="py-1 pr-2 w-8"></th><th class="pr-2">Ukuran</th><th class="pr-2">SKU</th><th class="pr-2">Stok (koreksi)</th><th class="pr-2">Harga beli</th><th class="pr-2">Stok min.</th></tr></thead>
                    @foreach($p->variants->groupBy(fn ($v) => (string) $v->color)->sortKeys() as $colorName => $vs)
                      <tbody data-group>
                        <tr class="bg-neutral-100 border-t">
                          <td class="py-1.5 pl-1 pr-2"><input type="checkbox" data-role="all" class="rounded" title="Centang semua ukuran warna ini"></td>
                          <td colspan="3" class="font-semibold">{{ $colorName === '' ? 'Tanpa warna' : $colorName }} <span class="font-normal text-xs text-neutral-500">&middot; {{ $vs->count() }} ukuran &middot; stok {{ $vs->sum('stock') }}</span></td>
                          <td colspan="2" class="text-right pr-2 whitespace-nowrap">
                            <button type="button" @click="bulkRun($root, 'save', $el.closest('tbody'))" class="px-2.5 py-1 rounded-lg bg-[#14213D] text-white text-xs font-medium">Simpan warna</button>
                            <button type="button" @click="bulkRun($root, 'delete', $el.closest('tbody'))" class="px-2.5 py-1 rounded-lg bg-red-600 text-white text-xs font-medium">Hapus warna</button>
                          </td>
                        </tr>
                        @foreach($vs->sortBy(fn ($v) => $sizeKey($v->size)) as $v)
                          <tr class="border-t" data-url="{{ route('variants.update', $v) }}" data-delurl="{{ route('variants.destroy', $v) }}" data-label="{{ trim($v->color.' '.$v->size) }}" data-dirty="0">
                            <td class="py-1 pl-1 pr-2"><input type="checkbox" class="js-chk rounded"></td>
                            <td class="pr-2 font-semibold">{{ $v->size }}</td>
                            <td class="pr-2 text-neutral-500">{{ $v->sku }}</td>
                            <td class="pr-2"><input type="number" min="0" name="stock" value="{{ $v->stock }}" data-orig="{{ $v->stock }}" class="w-20 rounded-lg border-neutral-300 py-1 text-sm"></td>
                            <td class="pr-2">{{ $rp($v->buy_price) }}</td>
                            <td class="pr-2"><input type="number" min="0" name="min_stock" value="{{ $v->min_stock }}" data-orig="{{ $v->min_stock }}" class="w-16 rounded-lg border-neutral-300 py-1 text-sm"></td>
                          </tr>
                        @endforeach
                      </tbody>
                    @endforeach
                  </table>
                </div>

                <div class="bulk-bar mt-2 flex flex-wrap items-center gap-2 rounded-xl border bg-white p-2 shadow-sm">
                  <button type="button" @click="bulkRun($root, 'save', null)" :disabled="st.dirty === 0" class="px-4 py-1.5 rounded-lg bg-[#14213D] text-white font-medium disabled:opacity-40">Simpan yang dicentang (<span x-text="st.dirty"></span>)</button>
                  <button type="button" @click="bulkRun($root, 'delete', null)" :disabled="st.chk === 0" class="px-4 py-1.5 rounded-lg bg-red-600 text-white font-medium disabled:opacity-40">Hapus yang dicentang (<span x-text="st.chk"></span>)</button>
                  <span class="text-xs text-neutral-600" data-msg>Mengubah angka otomatis mencentang barisnya (kuning = belum disimpan). Centang kotak warna untuk memilih semua ukuran warna itu. Harga jual selalu mengikuti Daftar Harga.</span>
                </div>
              </div>

              <p class="text-xs text-neutral-500">Stok biasanya bertambah lewat Belanja yang divalidasi. Kolom "Stok (koreksi)" hanya untuk menyesuaikan hasil hitung stok (stok opname).</p>

              {{-- Tambah warna / ukuran serentak --}}
              <form method="POST" action="{{ route('variants.store', $p) }}" class="rounded-xl bg-neutral-50 border p-3 space-y-3"
                    x-data="variantForm({{ (int) ($p->variants->first()->buy_price ?? 0) }})">@csrf
                <div class="font-medium">Tambah warna / ukuran (bisa banyak sekaligus)</div>
                <div class="grid md:grid-cols-2 gap-3">
                  <label>Warna (pisahkan dengan koma, kosongkan kalau tanpa warna)
                    <input x-model="colors" placeholder="Hitam, Putih, Navy" class="w-full rounded-lg border-neutral-300 py-1">
                    @if($colors->filter()->isNotEmpty())<span class="block text-xs text-neutral-500 mt-1">Sudah ada: {{ $colors->filter()->implode(', ') }}</span>@endif
                  </label>
                  <div>Ukuran
                    <div class="flex flex-wrap gap-3 mt-1">
                      <template x-for="s in sizeOpts" :key="s">
                        <label class="flex items-center gap-1"><input type="checkbox" :checked="sizesOn.includes(s)" @change="toggleSize(s)" class="rounded"><span x-text="s"></span></label>
                      </template>
                    </div>
                  </div>
                </div>
                <div class="flex flex-wrap items-end gap-2">
                  <label>Harga beli<input type="number" min="0" x-model.number="allBuy" class="block w-32 rounded-lg border-neutral-300 py-1"></label>
                  <label>Stok awal<input type="number" min="0" x-model.number="allStock" class="block w-24 rounded-lg border-neutral-300 py-1"></label>
                  <button type="button" @click="generate()" class="px-3 py-1.5 rounded-lg bg-[#14213D] text-white">Buat baris</button>
                  <button type="button" @click="fill()" class="px-3 py-1.5 rounded-lg border bg-white">Terapkan ke semua baris</button>
                </div>

                {{-- Isi stok per warna dan ukuran langsung di kotak --}}
                <div class="overflow-x-auto" x-show="rows.length">
                  <div class="font-medium mb-1">Ketik stok awal langsung di kotak (warna x ukuran)</div>
                  <table class="text-sm">
                    <thead><tr class="text-left"><th class="pr-3 py-1">Warna / Ukuran</th><template x-for="s in matrixSizes()" :key="s"><th class="px-1 text-center" x-text="s"></th></template></tr></thead>
                    <tbody>
                      <template x-for="c in matrixColors()" :key="c">
                        <tr class="border-t">
                          <td class="pr-3 py-1 font-medium" x-text="c || 'Tanpa warna'"></td>
                          <template x-for="s in matrixSizes()" :key="s">
                            <td class="px-1"><template x-if="cellRow(c, s)"><input type="number" min="0" x-model.number="cellRow(c, s).stock" class="w-16 rounded-lg border-neutral-300 py-1 text-center"></template></td>
                          </template>
                        </tr>
                      </template>
                    </tbody>
                  </table>
                </div>

                <details class="text-sm" x-show="rows.length">
                  <summary class="cursor-pointer font-medium">Detail baris (harga per baris, hapus baris)</summary>
                  <div class="overflow-x-auto mt-2">
                    <table class="w-full text-sm">
                    <thead><tr class="text-left"><th class="py-1 px-2">Pakai</th><th class="px-2">Warna</th><th class="px-2">Ukuran</th><th class="px-2">Harga beli</th><th class="px-2">Stok awal</th><th></th></tr></thead>
                      <tbody>
                        <template x-for="(r,i) in rows" :key="i">
                          <tr class="border-t">
                            <td class="py-1 px-2"><input type="checkbox" x-model="r.on" class="rounded"></td>
                            <td class="px-2"><input :name="`variants[${i}][color]`" x-model="r.color" :disabled="!r.on" class="w-28 rounded-lg border-neutral-300 py-1"></td>
                            <td class="px-2"><input :name="`variants[${i}][size]`" x-model="r.size" :disabled="!r.on" class="w-24 rounded-lg border-neutral-300 py-1"></td>
                            <td class="px-2"><input type="number" min="0" :name="`variants[${i}][buy_price]`" x-model.number="r.buy" :disabled="!r.on" class="w-28 rounded-lg border-neutral-300 py-1"></td>
                            <td class="px-2"><input type="number" min="0" :name="`variants[${i}][stock]`" x-model.number="r.stock" :disabled="!r.on" class="w-20 rounded-lg border-neutral-300 py-1"></td>
                            <td><button type="button" @click="rows.splice(i,1)" class="text-[#E4572E] text-xs">Hapus</button></td>
                          </tr>
                        </template>
                      </tbody>
                    </table>
                  </div>
                </details>

                <div class="flex flex-wrap items-center gap-3">
                  <button type="button" @click="addRow()" class="text-sm underline">+ Tambah baris manual</button>
                  <button x-show="rows.length" class="px-4 py-1.5 rounded-lg bg-[#14213D] text-white">Simpan semua baris</button>
                  <span class="text-xs text-neutral-500">Kombinasi warna dan ukuran yang sudah ada akan dilewati.</span>
                </div>
              </form>

              {{-- Ubah data barang: memilih jenis Display otomatis mencentang "Tampil di kasir" --}}
              <form method="POST" action="{{ route('products.update', $p) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3"
                    x-data="{ kind: '{{ $p->kind }}', active: {{ $p->active ? 'true' : 'false' }} }">@csrf @method('PUT')
                <span class="font-medium w-full">Ubah data barang</span>
                <label>Nama<input name="name" value="{{ $p->name }}" required class="block w-64 rounded-lg border-neutral-300 py-1"></label>
                <label>Jenis
                  <select name="kind" x-model="kind" @change="if (kind === 'jual') active = true" class="block rounded-lg border-neutral-300 py-1">
                    @foreach($kinds as $k => $label)<option value="{{ $k }}" @selected($p->kind === $k)>{{ $label }}</option>@endforeach
                  </select></label>
                <label x-show="kind === 'jual' || kind === 'polos'">Harga dari Daftar Harga
                  <select name="pos_price_item_key" :required="kind === 'jual' || kind === 'polos'" class="block max-w-sm rounded-lg border-neutral-300 py-1">
                    <option value="">Pilih item harga</option>
                    @foreach($priceListOptions as $priceItem)
                      <option value="{{ $priceItem['key'] }}" @selected($selectedPriceItemKey === $priceItem['key'])>{{ $priceItem['name'] }} — {{ $priceItem['price'] }} ({{ $priceItem['section'] }})</option>
                    @endforeach
                  </select>
                </label>
                <label>Foto baru<input type="file" name="image" accept="image/*" class="block text-xs"></label>
                @if($p->image)<label class="flex items-center gap-1"><input type="checkbox" name="remove_image" value="1" class="rounded"> Hapus foto</label>@endif
                <label class="flex items-center gap-1" x-show="kind === 'jual'"><input type="checkbox" x-model="active" class="rounded"> Tampil di kasir</label>
                <input type="hidden" name="active" :value="(kind === 'jual' && active) ? 1 : 0">
                <button class="px-3 py-1.5 rounded-lg bg-[#14213D] text-white">Simpan</button>
                <a class="underline" target="_blank" href="{{ route('stock.labels', ['product' => $p->id, 'mode' => 'stock']) }}">Cetak label</a>
              </form>

              {{-- Hapus seluruh barang --}}
              <form method="POST" action="{{ route('products.destroy', $p) }}"
                    onsubmit="return confirm('Hapus {{ addslashes($p->name) }} beserta semua warna dan ukurannya? Tidak bisa dibatalkan.')">
                @csrf @method('DELETE')
                <button class="px-3 py-1.5 rounded-lg bg-red-600 text-white text-sm">Hapus barang ini</button>
              </form>
            </div>
          </details>
          @endif
        </div>
      @endforeach
      </div>
    </section>
  @empty
    <p class="text-neutral-500">Belum ada barang pada tampilan ini.</p>
  @endforelse
</div>

<script>
// ---------- Simpan / hapus banyak varian sekaligus (tanpa perlu ubah controller) ----------
const bulkIsChecked = tr => tr.querySelector('.js-chk').checked;

// Angka berubah: tandai baris (kuning) dan centang otomatis.
function bulkEdited(el) {
  const tr = el.closest('tr[data-url]');
  if (!tr) return;
  const dirty = [...tr.querySelectorAll('input[name]')].some(i => String(i.value) !== String(i.dataset.orig));
  tr.dataset.dirty = dirty ? '1' : '0';
  tr.style.background = dirty ? '#FFFBEB' : '';
  if (dirty) tr.querySelector('.js-chk').checked = true;
}

// Kotak centang di judul warna: pilih / lepas semua ukuran warna itu.
function bulkToggleGroup(box) {
  const on = box.checked;
  box.closest('tbody').querySelectorAll('.js-chk').forEach(c => { c.checked = on; });
}

// Hitung jumlah baris tercentang dan yang berubah; sinkronkan kotak judul warna.
function bulkState(root) {
  root.querySelectorAll('tbody[data-group]').forEach(g => {
    const cs = [...g.querySelectorAll('.js-chk')];
    const on = cs.filter(c => c.checked).length;
    const all = g.querySelector('[data-role="all"]');
    all.checked = cs.length > 0 && on === cs.length;
    all.indeterminate = on > 0 && on < cs.length;
  });
  const rows = [...root.querySelectorAll('tr[data-url]')].filter(bulkIsChecked);
  return { chk: rows.length, dirty: rows.filter(tr => tr.dataset.dirty === '1').length };
}

// action: 'save' atau 'delete'. group: tbody satu warna, atau null untuk semua warna.
async function bulkRun(root, action, group) {
  if (root.dataset.busy) return;
  const msg = root.querySelector('[data-msg]');
  let rows = [...(group || root).querySelectorAll('tr[data-url]')];

  if (action === 'save') {
    // tombol "Simpan warna": semua baris berubah di warna itu; tombol bawah: yang berubah DAN tercentang
    rows = rows.filter(tr => tr.dataset.dirty === '1' && (group || bulkIsChecked(tr)));
    if (!rows.length) { msg.textContent = 'Belum ada angka yang diubah pada baris yang dipilih.'; return; }
  } else {
    let sel = rows.filter(bulkIsChecked);
    if (!sel.length && group) sel = rows;          // "Hapus warna" tanpa centang = seluruh warna itu
    if (!sel.length) { msg.textContent = 'Centang dulu baris yang mau dihapus.'; return; }
    rows = sel;
    const names = rows.map(tr => tr.dataset.label || 'baris').join(', ');
    if (!confirm('Hapus ' + rows.length + ' varian: ' + names + '? Tidak bisa dibatalkan.')) return;
  }

  root.dataset.busy = '1';
  let done = 0; const failed = [];
  for (const tr of rows) {
    const fd = new FormData();
    fd.append('_token', root.dataset.token);
    if (action === 'save') {
      fd.append('_method', 'PUT');
      tr.querySelectorAll('input[name]').forEach(i => fd.append(i.name, i.value));
    } else {
      fd.append('_method', 'DELETE');
    }
    try {
      const r = await fetch(action === 'save' ? tr.dataset.url : tr.dataset.delurl, {
        method: 'POST', body: fd, redirect: 'manual',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (r.ok || r.type === 'opaqueredirect') done++; else throw new Error('gagal');
    } catch (e) { failed.push(tr.dataset.label || 'baris'); }
    msg.textContent = (action === 'save' ? 'Menyimpan ' : 'Menghapus ') + (done + failed.length) + ' dari ' + rows.length + '...';
  }

  if (!failed.length) {
    try { sessionStorage.setItem('stockOpen', root.dataset.pid + '|' + window.scrollY); } catch (e) {}
    location.reload();
  } else {
    msg.textContent = done + ' berhasil. Gagal: ' + failed.join(', ') + '. Periksa lalu coba lagi.';
    delete root.dataset.busy;
  }
}

// Setelah muat ulang, buka lagi barang yang tadi diedit dan kembali ke posisi gulir.
(function () {
  try {
    const s = sessionStorage.getItem('stockOpen');
    if (!s) return;
    sessionStorage.removeItem('stockOpen');
    const [pid, y] = s.split('|');
    const d = document.querySelector('details[data-pid="' + pid + '"]');
    if (d) d.open = true;
    window.scrollTo(0, parseInt(y, 10) || 0);
  } catch (e) {}
})();

// ---------- Form tambah varian / barang ----------
function matrixMethods() {
  return {
    matrixSizes() { return [...new Set(this.rows.map(r => r.size).filter(Boolean))]; },
    matrixColors() { return [...new Set(this.rows.map(r => r.color))]; },
    cellRow(c, s) { return this.rows.find(r => r.color === c && r.size === s); },
  };
}

function variantForm(buy = 0) {
  return {
    ...matrixMethods(),
    colors: '',
    sizeOpts: ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', 'All Size'], sizesOn: [],
    rows: [], allBuy: buy, allStock: 0,
    toggleSize(s) { const i = this.sizesOn.indexOf(s); if (i >= 0) this.sizesOn.splice(i, 1); else this.sizesOn.push(s); },
    generate() {
      const cs = this.colors.split(',').map(c => c.trim()).filter(Boolean);
      const colors = cs.length ? cs : [''];
      const rows = [];
      colors.forEach(c => this.sizeOpts.filter(s => this.sizesOn.includes(s)).forEach(s => rows.push({ color: c, size: s, on: true, buy: this.allBuy, stock: this.allStock || 0 })));
      this.rows = rows;
    },
    fill() { this.rows.forEach(r => { if (this.allBuy) r.buy = this.allBuy; if (this.allStock) r.stock = this.allStock; }); },
    addRow() { this.rows.push({ color: '', size: '', on: true, buy: this.allBuy, stock: this.allStock || 0 }); },
  };
}

function stockForm() {
  return {
    ...matrixMethods(),
    preview: null, kind: 'jual', showInPos: true, colors: '',
    sizeOpts: ['S', 'M', 'L', 'XL', 'XXL', '3XL', 'All Size'], sizesOn: ['S', 'M', 'L', 'XL', 'XXL'],
    rows: [], allBuy: 0, allStock: 0,
    pick(e) { const f = e.target.files[0]; this.preview = f ? URL.createObjectURL(f) : null; },
    toggleSize(s) { const i = this.sizesOn.indexOf(s); if (i >= 0) this.sizesOn.splice(i, 1); else this.sizesOn.push(s); },
    generate() {
      const cs = this.colors.split(',').map(c => c.trim()).filter(Boolean);
      const colors = cs.length ? cs : [''];
      const rows = [];
      colors.forEach(c => this.sizeOpts.filter(s => this.sizesOn.includes(s)).forEach(s => rows.push({ color: c, size: s, on: true, buy: this.allBuy, stock: this.allStock || 0 })));
      this.rows = rows;
    },
    fill() { this.rows.forEach(r => { if (this.allBuy) r.buy = this.allBuy; if (this.allStock) r.stock = this.allStock; }); },
    addRow() { this.rows.push({ color: '', size: '', on: true, buy: this.allBuy, stock: this.allStock || 0 }); },
  };
}
</script>
</x-app-layout>