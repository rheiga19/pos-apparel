<x-app-layout>
<x-slot name="header">{{ $list['title'] }}</x-slot>
<style>
  @media print {
    aside, header, .noprint { display: none !important; }
    main { padding-left: 0 !important; }
    body { background: #fff !important; }
    .pl-card { break-inside: avoid; box-shadow: none !important; }
    .pl-price-input { border: 0 !important; padding: 0 !important; background: transparent !important; font-weight: 700; color: #000 !important; }
    .pl-price-save { display: none !important; }
  }
  .pl-price { font-weight: 700; white-space: nowrap; }
</style>

<div class="max-w-5xl mx-auto p-4 lg:p-6 space-y-5" x-data="priceListEditor(@js([
    'pricing' => old('prices', $customPricing),
    'sizes' => \App\Models\Setting::CUSTOM_ORDER_SIZES,
    'canEditPricing' => $canEditPricing,
    'models' => $models,
    'modelCategories' => $modelCategories,
]))">
  <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <h1 class="text-2xl font-bold">{{ $list['title'] }}</h1>
      <p class="text-sm text-neutral-600">Barang Display dan bahan polos memakai harga dari daftar ini. Untuk stok Polos, pilih harga dasar tanpa sablon. Pesanan Baju + cetak memakai harga bahan tersebut lalu menambahkan biaya sablon + press dari daftar yang sama. Jersey memakai tarif khusus kategori, ukuran, dan mesin, dengan biaya tambahan bahan/finishing yang bisa diatur di bawah.</p>
    </div>
    <button type="button" onclick="window.print()" class="noprint px-4 py-2 rounded-xl border bg-white text-sm font-medium">Cetak daftar harga</button>
  </div>

  @if(session('ok'))<div class="noprint rounded-xl bg-green-50 p-3 text-sm text-green-800">{{ session('ok') }}</div>@endif
  @if($errors->any())
    <div class="noprint rounded-xl bg-red-50 p-3 text-sm text-red-800">
      <div class="font-semibold">Periksa kembali harga yang dimasukkan.</div>
      <ul class="list-disc ml-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  @if($canEditPricing)
    <form method="POST" action="{{ route('pricelist.models.save') }}" class="bg-white border rounded-2xl p-4 space-y-4">
      @csrf
  @endif
  <section class="bg-white border rounded-2xl p-4 space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h2 class="font-semibold text-lg">Daftar model Denim dan Jaket</h2>
        <p class="text-sm text-neutral-600">Tambahkan model dan atur harga jual per pcs. Model yang belum memiliki harga tetap bisa dipetakan ke stok, tetapi tidak akan muncul di kasir sampai harganya diisi.</p>
      </div>
      @if($canEditPricing)
        <div class="noprint flex flex-wrap gap-2">
          <button type="button" @click="addModel('denim')" :disabled="models.length >= 100" class="rounded-lg border px-3 py-2 text-sm font-medium disabled:opacity-50">+ Model Denim</button>
          <button type="button" @click="addModel('jaket')" :disabled="models.length >= 100" class="rounded-lg border px-3 py-2 text-sm font-medium disabled:opacity-50">+ Model Jaket</button>
        </div>
      @endif
    </div>

    <div class="space-y-2">
      <template x-for="(model, index) in models" :key="model.id">
        <div class="grid grid-cols-1 sm:grid-cols-[1fr_1.5fr_1fr_auto] items-end gap-3 rounded-xl border p-3">
          @if($canEditPricing)
            <input type="hidden" :name="`models[${index}][id]`" :value="model.id">
            <label class="text-xs text-neutral-600">Kategori
              <select :name="`models[${index}][category]`" x-model="model.category" required class="w-full rounded border-neutral-300 text-sm">
                @foreach($modelCategories as $categoryId => $categoryName)
                  <option value="{{ $categoryId }}">{{ $categoryName }}</option>
                @endforeach
              </select>
            </label>
            <label class="text-xs text-neutral-600">Nama model
              <input type="text" :name="`models[${index}][name]`" x-model="model.name" maxlength="80" required class="w-full rounded border-neutral-300 text-sm">
            </label>
            <label class="text-xs text-neutral-600">Harga jual / pcs
              <input type="number" :name="`models[${index}][price]`" x-model="model.price" min="1" max="4294967295" step="1000" placeholder="Belum diatur" class="pl-price-input w-full rounded border-neutral-300 text-sm">
            </label>
            <button type="button" @click="removeModel(index)" class="noprint rounded-lg border px-3 py-2 text-sm text-red-700">Hapus</button>
          @else
            <div class="text-xs text-neutral-500" x-text="modelCategories[model.category]"></div>
            <div class="font-medium" x-text="model.name"></div>
            <div class="pl-price text-right" x-text="formatPrice(model.price)"></div>
          @endif
        </div>
      </template>
    </div>

    @if($canEditPricing)
      <button class="pl-price-save rounded-xl bg-[#14213D] px-5 py-2 text-sm font-medium text-white">Simpan model dan harga</button>
    @endif
  </section>
  @if($canEditPricing)
    </form>
  @endif

  @php $inputPrices = old('prices', $customPricing); @endphp
  @if($canEditPricing)
    <form method="POST" action="{{ route('pricelist.custom-orders.save') }}" class="noprint bg-white border rounded-2xl p-4 space-y-5">
      @csrf
  @endif
  <section class="bg-white border rounded-2xl p-4 space-y-4">
    <div>
      <h2 class="font-semibold text-lg">Tarif custom khusus</h2>
      <p class="text-sm text-neutral-600">Harga Baju + cetak memakai harga dasar bahan polos ditambah biaya sablon + press di bagian Daftar Harga barang. Tarif di bawah ini hanya untuk Jersey, bahan pelanggan, dan DTF saja.</p>
    </div>

    <div class="space-y-3">
      <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h3 class="font-medium">Jersey — harga per kategori, mesin, dan ukuran</h3>
          <p class="text-xs text-neutral-600">Tambahkan atau ubah kategori sendiri. Setiap kategori memiliki tarif terpisah untuk Mesin Jepang dan Mesin Cina. Tarif jersey lama menjadi nilai awal kategori bawaan jika sebelumnya sudah diatur.</p>
        </div>
        @if($canEditPricing)
          <button type="button" @click="addCategory()" :disabled="Object.keys(jerseyCategories).length >= 50" class="rounded-lg border px-3 py-2 text-sm font-medium disabled:opacity-50">+ Tambah kategori jersey</button>
        @endif
      </div>
      <div class="space-y-2">
        <template x-for="(categoryName, categoryId) in jerseyCategories" :key="categoryId">
          <div class="rounded-xl border p-3 space-y-3">
            <div class="flex flex-wrap items-end gap-2">
              <template x-if="canEditPricing">
                <label class="block flex-1 text-xs text-neutral-600">Nama kategori jersey
                  <input type="text" maxlength="80" required :name="`prices[jersey_categories][${categoryId}]`" x-model="jerseyCategories[categoryId]" class="w-full rounded border-neutral-300 text-sm">
                </label>
              </template>
              <template x-if="!canEditPricing">
                <div class="flex-1 font-medium" x-text="categoryName"></div>
              </template>
              @if($canEditPricing)
                <button type="button" @click="removeCategory(categoryId)" :disabled="Object.keys(jerseyCategories).length <= 1" class="rounded-lg border px-3 py-2 text-sm text-red-700 disabled:opacity-50">Hapus</button>
              @endif
            </div>
            <details class="rounded-lg bg-neutral-50 p-3">
              <summary class="cursor-pointer text-sm font-medium">Atur harga kategori ini</summary>
              <div class="grid md:grid-cols-2 gap-3 mt-3">
                <template x-for="machine in machines" :key="machine.v">
                  <div class="rounded-xl border bg-white p-3">
                    <h4 class="mb-2 font-medium" x-text="machine.t"></h4>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                      <template x-for="size in sizeList" :key="size">
                        <label class="text-xs text-neutral-600"><span x-text="size"></span>
                          <template x-if="canEditPricing">
                            <input type="number" min="0" step="1000" :name="`prices[jersey][${categoryId}][${machine.v}][${size}]`" x-model.number="jerseyPrices[categoryId][machine.v][size]" placeholder="Rp" class="w-full rounded border-neutral-300 text-sm">
                          </template>
                          <template x-if="!canEditPricing">
                            <span class="block font-semibold text-neutral-900" x-text="formatPrice(jerseyPrices[categoryId][machine.v][size])"></span>
                          </template>
                        </label>
                      </template>
                    </div>
                  </div>
                </template>
              </div>
            </details>
          </div>
        </template>
      </div>
      <div class="rounded-xl border bg-neutral-50 p-3 space-y-3">
        <div>
          <h4 class="font-medium">Tambahan jersey per kaos</h4>
          <p class="text-xs text-neutral-600">Tambahan ini berlaku sama untuk Mesin Jepang maupun Cina. Pilih salah satu jenis embos; Mesin Stabilo dapat ditambahkan bersamaan.</p>
        </div>
        <div class="grid sm:grid-cols-3 gap-3">
          @foreach(\App\Models\Setting::CUSTOM_ORDER_JERSEY_ADDONS as $addonKey => $addon)
            <label class="text-xs text-neutral-600">{{ $addon['label'] }} / pcs
              @if($canEditPricing)
                <input type="number" min="0" step="1000" name="prices[jersey_addons][{{ $addonKey }}]" value="{{ $inputPrices['jersey_addons'][$addonKey] ?? '' }}" placeholder="Rp" class="w-full rounded border-neutral-300 text-sm">
              @else
                <span class="block font-semibold text-neutral-900">{{ $customPricing['jersey_addons'][$addonKey] === null ? 'Belum diatur' : 'Rp '.number_format($customPricing['jersey_addons'][$addonKey], 0, ',', '.') }}</span>
              @endif
            </label>
          @endforeach
        </div>
      </div>
    </div>

    <div class="grid md:grid-cols-2 gap-4">
      <div>
        <h3 class="font-medium mb-2">Bahan pelanggan — harga per pcs</h3>
        <div class="grid grid-cols-2 gap-2">
          @foreach(['press' => 'Sablon + press', 'no_press' => 'Sablon saja'] as $service => $serviceLabel)
            <label class="text-xs text-neutral-600">{{ $serviceLabel }}
              @if($canEditPricing)
                <input type="number" min="0" step="1000" name="prices[bahan_pelanggan][{{ $service }}]" value="{{ $inputPrices['bahan_pelanggan'][$service] ?? '' }}" placeholder="Rp" class="w-full rounded border-neutral-300 text-sm">
              @else
                <span class="block font-semibold text-neutral-900">{{ $customPricing['bahan_pelanggan'][$service] === null ? 'Belum diatur' : 'Rp '.number_format($customPricing['bahan_pelanggan'][$service], 0, ',', '.') }}</span>
              @endif
            </label>
          @endforeach
        </div>
      </div>
      <div>
        <h3 class="font-medium mb-2">DTF saja — harga per satuan</h3>
        <div class="grid grid-cols-3 gap-2">
          @foreach(['Meter' => 'Meter', 'Lembar' => 'Lembar', 'Pcs' => 'Pcs'] as $unit => $unitLabel)
            <label class="text-xs text-neutral-600">{{ $unitLabel }}
              @if($canEditPricing)
                <input type="number" min="0" step="1000" name="prices[dtf][{{ $unit }}]" value="{{ $inputPrices['dtf'][$unit] ?? '' }}" placeholder="Rp" class="w-full rounded border-neutral-300 text-sm">
              @else
                <span class="block font-semibold text-neutral-900">{{ $customPricing['dtf'][$unit] === null ? 'Belum diatur' : 'Rp '.number_format($customPricing['dtf'][$unit], 0, ',', '.') }}</span>
              @endif
            </label>
          @endforeach
        </div>
      </div>
    </div>

    @if($canEditPricing)
      <button class="px-5 py-2 rounded-xl bg-[#14213D] text-white text-sm font-medium">Simpan tarif pesanan custom</button>
    @endif
  </section>
  @if($canEditPricing)
    </form>
  @endif

  @if($canEditPricing)
    <form method="POST" action="{{ route('pricelist.pos-manual-prices.save') }}" class="noprint">
      @csrf
  @endif
  <section class="bg-white border rounded-2xl p-4 space-y-3">
    <div>
      <h2 class="font-semibold text-lg">Harga manual per varian untuk item dengan nominal ganda</h2>
      <p class="text-sm text-neutral-600">Masukkan harga akhir per ukuran/warna. Harga Display dipakai POS; harga bahan Polos dipakai pesanan custom. Kosongkan jika belum diputuskan; item belum dapat dijual atau dipesan.</p>
    </div>
    @if($manualVariants->isEmpty())
      <p class="rounded-xl bg-neutral-50 p-3 text-sm text-neutral-600">Belum ada varian stok yang memakai item pricelist dengan harga ganda. Pilih item pricelist saat menambah atau mengubah barang, lalu isi harga manual per varian di sini.</p>
    @else
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead><tr class="border-b text-left text-neutral-500"><th class="py-2 pr-3">Nama barang</th><th class="pr-3">Varian</th><th class="pr-3">Harga POS final</th></tr></thead>
          <tbody>
            @foreach($manualVariants as $variant)
              <tr class="border-b last:border-0">
                <td class="py-2 pr-3 font-medium">{{ $variant->product->name }}</td>
                <td class="pr-3">{{ $variant->size }}{{ $variant->color ? ' / '.$variant->color : '' }}</td>
                <td>
                  @if($canEditPricing)
                    <label class="sr-only" for="manual-price-{{ $variant->id }}">Harga {{ $variant->product->name }} {{ $variant->size }}</label>
                    <input id="manual-price-{{ $variant->id }}" type="number" min="1" step="1000" name="manual_prices[{{ $variant->id }}]" value="{{ old('manual_prices.'.$variant->id, $manualPrices[$variant->id] ?? '') }}" placeholder="Belum diatur" class="w-40 rounded-lg border-neutral-300 text-sm">
                  @else
                    <span class="font-semibold">{{ isset($manualPrices[$variant->id]) ? 'Rp '.number_format($manualPrices[$variant->id], 0, ',', '.') : 'Belum diatur' }}</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
    @if($canEditPricing && $manualVariants->isNotEmpty())
      <button class="rounded-xl bg-[#14213D] px-5 py-2 text-sm font-medium text-white">Simpan harga POS manual</button>
    @endif
  </section>
  @if($canEditPricing)
    </form>
  @endif

  <input type="search" x-model="q" placeholder="Cari: polo, 24s, topi, DTF ..." class="noprint w-full rounded-xl border-neutral-300">

  <div class="rounded-2xl border p-4 text-sm space-y-1" style="background:#FFFBEB;border-color:#FCD34D">
    <div class="font-semibold">Cara membaca</div>
    <ul class="list-disc ml-5 text-neutral-700">
      @foreach($list['info'] as $line)<li>{{ $line }}</li>@endforeach
    </ul>
  </div>

  @if($canEditPricing)
    <form method="POST" action="{{ route('pricelist.prices.save') }}">
      @csrf
  @endif
  <div class="space-y-3">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h2 class="font-semibold text-lg">Daftar harga barang</h2>
        <p class="text-sm text-neutral-600">Ubah harga di kolom lalu simpan. Contoh: <span class="font-medium">Rp 70.000 / pcs</span>. Setelah disimpan, harga yang terbaca POS ikut diperbarui. Untuk harga ganda, masukkan harga akhir lagi di bagian harga manual.</p>
      </div>
      @if($canEditPricing)
        <button class="pl-price-save rounded-xl bg-[#14213D] px-5 py-2 text-sm font-medium text-white">Simpan perubahan harga</button>
      @endif
    </div>
  <div class="grid md:grid-cols-2 gap-4">
    @foreach($list['sections'] as $sectionIndex => $sec)
      @php
          $text = strtolower($sec['title'].' '.collect($sec['items'])->pluck('name')->implode(' ').' '.($sec['addon']['name'] ?? ''));
      @endphp
      <section x-show="show(@js($text))" class="pl-card bg-white border rounded-2xl overflow-hidden">
        <h2 class="px-4 py-2.5 font-semibold border-b" style="background:#14213D;color:#fff">{{ $sec['title'] }}</h2>
        <div>
          @foreach($sec['items'] as $itemIndex => $it)
            <div class="px-4 py-2.5 flex items-start justify-between gap-3 border-b last:border-0" x-show="show(@js(strtolower($it['name'])))">
              <div>
                <div class="font-medium">{{ $it['name'] }}</div>
                @if(!empty($it['note']))<div class="text-xs text-neutral-500">{{ $it['note'] }}</div>@endif
              </div>
              @if($canEditPricing)
                <label class="sr-only" for="price-{{ $sectionIndex }}-{{ $itemIndex }}">Harga {{ $it['name'] }}</label>
                <input id="price-{{ $sectionIndex }}-{{ $itemIndex }}" type="text" required maxlength="100" name="price_list[sections][{{ $sectionIndex }}][items][{{ $itemIndex }}][price]" value="{{ old('price_list.sections.'.$sectionIndex.'.items.'.$itemIndex.'.price', $it['price']) }}" class="pl-price-input w-36 shrink-0 rounded-lg border-neutral-300 text-right text-sm font-semibold sm:w-48">
              @else
                <div class="pl-price text-right">{{ $it['price'] }}</div>
              @endif
            </div>
          @endforeach
          @if(!empty($sec['addon']))
            <div class="px-4 py-2.5 flex items-start justify-between gap-3" style="background:#FFF4F0">
              <div>
                <div class="text-xs font-semibold uppercase tracking-wide" style="color:#E4572E">Tambahan sablon</div>
                <div class="font-medium">{{ $sec['addon']['name'] }}</div>
                @if(!empty($sec['addon']['note']))<div class="text-xs text-neutral-500">{{ $sec['addon']['note'] }}</div>@endif
              </div>
              @if($canEditPricing)
                <label class="sr-only" for="price-{{ $sectionIndex }}-addon">Harga {{ $sec['addon']['name'] }}</label>
                <input id="price-{{ $sectionIndex }}-addon" type="text" required maxlength="100" name="price_list[sections][{{ $sectionIndex }}][addon][price]" value="{{ old('price_list.sections.'.$sectionIndex.'.addon.price', $sec['addon']['price']) }}" class="pl-price-input w-36 shrink-0 rounded-lg border-neutral-300 text-right text-sm font-semibold sm:w-48">
              @else
                <div class="pl-price text-right">{{ $sec['addon']['price'] }}</div>
              @endif
            </div>
          @endif
          @foreach($sec['notes'] ?? [] as $n)
            <div class="px-4 py-2 text-sm border-t" style="background:#F5F5F0">{{ $n }}</div>
          @endforeach
        </div>
      </section>
    @endforeach
  </div>
  </div>
  @if($canEditPricing)
    </form>
  @endif
</div>

<script>
function priceListEditor(init) {
  const pricing = init.pricing;

  return {
    q: '',
    canEditPricing: init.canEditPricing,
    sizeList: init.sizes,
    models: init.models,
    modelCategories: init.modelCategories,
    jerseyCategories: pricing.jersey_categories,
    jerseyPrices: pricing.jersey,
    machines: [{ v: 'japan', t: 'Mesin Jepang' }, { v: 'china', t: 'Mesin Cina' }],
    show(t) { return !this.q || t.includes(this.q.toLowerCase().trim()); },
    formatPrice(price) {
      return price === null || price === undefined || price === '' ? 'Belum diatur' : 'Rp ' + Number(price).toLocaleString('id-ID');
    },
    newModelId() {
      let id;
      do {
        id = Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 10);
      } while (this.models.some(model => model.id === id));
      return id;
    },
    addModel(category) {
      if (this.models.length >= 100) return;
      this.models.push({ id: this.newModelId(), category, name: '', price: null });
    },
    removeModel(index) {
      this.models.splice(index, 1);
    },
    newCategoryId(categories) {
      let id;
      do {
        id = 'custom_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 8);
      } while (Object.prototype.hasOwnProperty.call(categories, id));
      return id;
    },
    emptySizePrices() { return Object.fromEntries(this.sizeList.map(size => [size, null])); },
    addCategory() {
      const categories = this.jerseyCategories;
      if (Object.keys(categories).length >= 50) return;

      const id = this.newCategoryId(categories);
      categories[id] = '';
      this.jerseyPrices[id] = { japan: this.emptySizePrices(), china: this.emptySizePrices() };
    },
    removeCategory(id) {
      const categories = this.jerseyCategories;
      if (Object.keys(categories).length <= 1) return;

      delete categories[id];
      delete this.jerseyPrices[id];
    },
  };
}
</script>
</x-app-layout>
