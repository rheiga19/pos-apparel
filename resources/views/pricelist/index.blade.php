<x-app-layout>
<style>
  @media print {
    aside, header, .noprint { display: none !important; }
    main { padding-left: 0 !important; }
    body { background: #fff !important; }
    .pl-card { break-inside: avoid; box-shadow: none !important; }
  }
  .pl-price { font-weight: 700; white-space: nowrap; }
</style>

<div class="max-w-5xl mx-auto p-4 lg:p-6 space-y-5" x-data="{ q: '', show(t) { return !this.q || t.includes(this.q.toLowerCase().trim()); } }">
  <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <h1 class="text-2xl font-bold">{{ $list['title'] }}</h1>
      <p class="text-sm text-neutral-600">Acuan harga untuk kasir. Cari nama barang di kolom di bawah.</p>
    </div>
    <button type="button" onclick="window.print()" class="noprint px-4 py-2 rounded-xl border bg-white text-sm font-medium">Cetak daftar harga</button>
  </div>

  <input type="search" x-model="q" placeholder="Cari: polo, 24s, topi, DTF ..." class="noprint w-full rounded-xl border-neutral-300">

  <div class="rounded-2xl border p-4 text-sm space-y-1" style="background:#FFFBEB;border-color:#FCD34D">
    <div class="font-semibold">Cara membaca</div>
    <ul class="list-disc ml-5 text-neutral-700">
      @foreach($list['info'] as $line)<li>{{ $line }}</li>@endforeach
    </ul>
  </div>

  <div class="grid md:grid-cols-2 gap-4">
    @foreach($list['sections'] as $sec)
      @php
          $text = strtolower($sec['title'].' '.collect($sec['items'])->pluck('name')->implode(' ').' '.($sec['addon']['name'] ?? ''));
      @endphp
      <section x-show="show(@js($text))" class="pl-card bg-white border rounded-2xl overflow-hidden">
        <h2 class="px-4 py-2.5 font-semibold border-b" style="background:#14213D;color:#fff">{{ $sec['title'] }}</h2>
        <div>
          @foreach($sec['items'] as $it)
            <div class="px-4 py-2.5 flex items-start justify-between gap-3 border-b last:border-0" x-show="show(@js(strtolower($it['name'])))">
              <div>
                <div class="font-medium">{{ $it['name'] }}</div>
                @if(!empty($it['note']))<div class="text-xs text-neutral-500">{{ $it['note'] }}</div>@endif
              </div>
              <div class="pl-price text-right">{{ $it['price'] }}</div>
            </div>
          @endforeach
          @if(!empty($sec['addon']))
            <div class="px-4 py-2.5 flex items-start justify-between gap-3" style="background:#FFF4F0">
              <div>
                <div class="text-xs font-semibold uppercase tracking-wide" style="color:#E4572E">Tambahan sablon</div>
                <div class="font-medium">{{ $sec['addon']['name'] }}</div>
                @if(!empty($sec['addon']['note']))<div class="text-xs text-neutral-500">{{ $sec['addon']['note'] }}</div>@endif
              </div>
              <div class="pl-price text-right">{{ $sec['addon']['price'] }}</div>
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
</x-app-layout>
