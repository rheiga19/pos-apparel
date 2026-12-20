<x-app-layout>
<x-slot name="header">Laporan</x-slot>
@php
  $rp = fn($n) => 'Rp '.number_format($n, 0, ',', '.');
  $pct = fn($a, $b) => $b > 0 ? number_format($a / $b * 100, 1, ',', '.').'%' : '-';
  $growthFmt = fn($g) => $g === null ? '-' : (($g >= 0 ? '+' : '').number_format($g, 1, ',', '.').'%');
  $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

  $catC   = collect($byCategory);
  $varC   = collect($byVariant);
  $dailyC = collect($daily);

  $catQty = $catC->sum('qty');
  $catRev = $catC->sum('revenue');
  $catCogs = $catC->sum('cogs');
  $varQty = $varC->sum('qty');
  $varProfit = $varC->sum('profit');

  // ---- Data harian dinormalkan. Kalau query harian punya kolom "cogs", modal dan laba per periode ikut tampil ----
  $hasCogs = $dailyC->isNotEmpty() && $dailyC->every(fn($d) => isset($d->cogs));
  $rowsN = $dailyC->map(fn($d) => [
    'date' => \Carbon\Carbon::parse($d->d),
    'trx'  => (int) $d->trx,
    'rev'  => (float) $d->revenue,
    'cogs' => $hasCogs ? (float) $d->cogs : null,
  ]);

  // ---- Agregasi: harian, mingguan (Senin-Minggu), bulanan, tahunan ----
  $aggregate = function (callable $keyFn, callable $labelFn) use ($rowsN, $hasCogs) {
    $out = $rowsN->groupBy(fn($r) => $keyFn($r['date']))->sortKeys()->map(function ($g) use ($labelFn, $hasCogs) {
      $rev = $g->sum('rev'); $trx = $g->sum('trx'); $cogs = $hasCogs ? $g->sum('cogs') : null;
      return [
        'label' => $labelFn($g->first()['date']), 'days' => $g->count(), 'trx' => $trx, 'rev' => $rev,
        'avg' => $trx > 0 ? $rev / $trx : 0, 'cogs' => $cogs, 'profit' => $hasCogs ? $rev - $cogs : null,
      ];
    })->values();
    $prev = null;
    return $out->map(function ($r) use (&$prev) {
      $r['growth'] = ($prev !== null && $prev > 0) ? ($r['rev'] - $prev) / $prev * 100 : null;
      $prev = $r['rev'];
      return $r;
    });
  };

  $periods = [
    'daily'   => ['Harian',   $aggregate(fn($d) => $d->toDateString(), fn($d) => $d->format('d/m/Y'))],
    'weekly'  => ['Mingguan', $aggregate(fn($d) => $d->copy()->startOfWeek()->toDateString(), fn($d) => $d->copy()->startOfWeek()->format('d/m').' - '.$d->copy()->endOfWeek()->format('d/m/Y'))],
    'monthly' => ['Bulanan',  $aggregate(fn($d) => $d->format('Y-m'), fn($d) => $bulan[$d->month - 1].' '.$d->year)],
    'yearly'  => ['Tahunan',  $aggregate(fn($d) => $d->format('Y'), fn($d) => (string) $d->year)],
  ];

  $days = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
  $defaultP = $days > 730 ? 'yearly' : ($days > 180 ? 'monthly' : ($days > 45 ? 'weekly' : 'daily'));

  // ---- Ringkasan angka ----
  $dayTrx = $rowsN->sum('trx');
  $dayRev = $rowsN->sum('rev');
  $activeDays = $rowsN->count();
  $bestDay = $rowsN->sortByDesc('rev')->first();

  // ---- Pilihan rentang cepat ----
  $t = now()->startOfDay();
  $presets = [
    'Hari ini'   => [$t->copy(), $t->copy()],
    '7 hari'     => [$t->copy()->subDays(6), $t->copy()],
    '30 hari'    => [$t->copy()->subDays(29), $t->copy()],
    'Bulan ini'  => [$t->copy()->startOfMonth(), $t->copy()],
    'Bulan lalu' => [$t->copy()->subMonthNoOverflow()->startOfMonth(), $t->copy()->subMonthNoOverflow()->endOfMonth()],
    'Tahun ini'  => [$t->copy()->startOfYear(), $t->copy()],
    'Tahun lalu' => [$t->copy()->subYear()->startOfYear(), $t->copy()->subYear()->endOfYear()],
  ];

  $cards = [
    ['group' => 'Penjualan display', 'color' => '#14213D', 'items' => [
      ['Omzet display', $revenue], ['Modal barang terjual', $cogs], ['Laba kotor', $gross],
    ]],
    ['group' => 'Belanja stok', 'color' => '#E4572E', 'items' => [
      ['Belanja display (siap jual)', $spentDisplay], ['Belanja polos (bahan cetak)', $spentBlank],
    ]],
    ['group' => 'Pesanan custom', 'color' => '#059669', 'items' => [
      ['Modal polos terpakai (custom)', $blankUsed], ['Uang masuk pesanan custom', $customIncome], ['Tagihan custom belum lunas', $customOutstanding],
    ]],
  ];

  // ---- Buka buku / tutup buku (nilai persediaan) ----
  // Variabel opsional dari controller: $openDisplay, $openBlank, $closeDisplay, $closeBlank, $customCount, $customRevenue
  $openDisplay  = $openDisplay ?? 0;
  $openBlank    = $openBlank ?? 0;
  $calcCloseDisplay = $openDisplay + $spentDisplay - $cogs;
  $calcCloseBlank   = $openBlank + $spentBlank - $blankUsed;
  $hasPhysical  = isset($closeDisplay) && isset($closeBlank);
  $closeDisplay = $closeDisplay ?? $calcCloseDisplay;
  $closeBlank   = $closeBlank ?? $calcCloseBlank;

  $book = [
    ['l' => 'Buka buku (stok awal periode)',             'a' => $openDisplay,  'b' => $openBlank,  'c' => $openDisplay + $openBlank,   't' => 'rp'],
    ['l' => '+ Belanja stok',                            'a' => $spentDisplay, 'b' => $spentBlank, 'c' => $spentDisplay + $spentBlank, 't' => 'rp'],
    ['l' => '- Modal terjual (display) / polos terpakai', 'a' => $cogs,         'b' => $blankUsed,   'c' => $cogs + $blankUsed,          't' => 'rp'],
    ['l' => 'Tutup buku (stok akhir periode)',           'a' => $closeDisplay, 'b' => $closeBlank, 'c' => $closeDisplay + $closeBlank, 't' => 'rp'],
  ];
  if ($hasPhysical) {
    $book[] = ['l' => 'Selisih dengan hitungan sistem', 'a' => $closeDisplay - $calcCloseDisplay, 'b' => $closeBlank - $calcCloseBlank, 'c' => ($closeDisplay - $calcCloseDisplay) + ($closeBlank - $calcCloseBlank), 't' => 'rp'];
  }

  // ---- Penjualan display vs custom ----
  $customCount   = $customCount ?? 0;
  $customRevenue = $customRevenue ?? ($customIncome + $customOutstanding);
  $customProfit  = $customRevenue - $blankUsed;
  $totRev        = $revenue + $customRevenue;
  $totCogs       = $cogs + $blankUsed;
  $totProfit     = $gross + $customProfit;
  $mg = fn($p, $r) => $r > 0 ? $p / $r : null;

  $split = [
    ['l' => 'Jumlah transaksi / pesanan', 'a' => $dayTrx,  'b' => $customCount,   'c' => $dayTrx + $customCount, 't' => 'int'],
    ['l' => 'Omzet / nilai penjualan',    'a' => $revenue, 'b' => $customRevenue,  'c' => $totRev,    't' => 'rp'],
    ['l' => 'Modal',                      'a' => $cogs,    'b' => $blankUsed,      'c' => $totCogs,   't' => 'rp'],
    ['l' => 'Laba kotor',                 'a' => $gross,   'b' => $customProfit,   'c' => $totProfit, 't' => 'rp'],
    ['l' => 'Margin',                     'a' => $mg($gross, $revenue), 'b' => $mg($customProfit, $customRevenue), 'c' => $mg($totProfit, $totRev), 't' => 'pct'],
    ['l' => 'Porsi omzet',                'a' => $mg($revenue, $totRev), 'b' => $mg($customRevenue, $totRev), 'c' => $totRev > 0 ? 1 : null, 't' => 'pct'],
    ['l' => 'Uang sudah masuk',           'a' => $revenue, 'b' => $customIncome,   'c' => $revenue + $customIncome, 't' => 'rp'],
    ['l' => 'Belum lunas',                'a' => 0,        'b' => $customOutstanding, 'c' => $customOutstanding,    't' => 'rp'],
  ];

  $fmtRow = fn($v, $t) => $v === null ? '-' : ($t === 'int' ? number_format($v, 0, ',', '.') : ($t === 'pct' ? number_format($v * 100, 1, ',', '.').'%' : $rp($v)));

  // ---- Data untuk grafik, Excel, dan PDF ----
  $periodsOut = [];
  foreach ($periods as $k => [$title, $rows]) { $periodsOut[$k] = ['title' => $title, 'rows' => $rows->all()]; }
  $report = [
    'shop' => \App\Support\Brand::shop(),
    'from' => $from->format('d/m/Y'), 'to' => $to->format('d/m/Y'),
    'fromIso' => $from->toDateString(), 'toIso' => $to->toDateString(),
    'hasCogs' => $hasCogs, 'defaultPeriod' => $defaultP,
    'hasPhysical' => $hasPhysical, 'book' => $book, 'split' => $split,
    'summary' => collect($cards)->flatMap(fn($g) => collect($g['items'])->map(fn($i) => [$g['group'], $i[0], (float) $i[1]]))->values()->all(),
    'periods' => $periodsOut,
    'categories' => $catC->map(fn($c) => ['name' => (string) $c->name, 'qty' => (int) $c->qty, 'revenue' => (float) $c->revenue, 'cogs' => (float) $c->cogs, 'profit' => (float) ($c->revenue - $c->cogs)])->values()->all(),
    'variants' => $varC->map(fn($v) => ['name' => (string) $v->name, 'size' => (string) ($v->size ?? ''), 'qty' => (int) $v->qty, 'avg_sell' => (float) $v->avg_sell, 'avg_buy' => (float) $v->avg_buy, 'diff' => (float) ($v->avg_sell - $v->avg_buy), 'profit' => (float) $v->profit])->values()->all(),
  ];
@endphp

<style>
  @media print {
    .no-print { display: none !important; }
    body { background: #fff !important; }
  }
</style>

<div class="max-w-7xl mx-auto p-4 space-y-6">
  {{-- Header + ekspor --}}
  <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <h1 class="text-xl font-semibold">Laporan penjualan dan belanja</h1>
      <div class="text-sm text-neutral-500">Periode {{ $from->format('d/m/Y') }} s/d {{ $to->format('d/m/Y') }} ({{ $days }} hari)</div>
    </div>
    <div class="flex flex-wrap gap-2 no-print">
      <button type="button" onclick="exportExcel()" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-medium">Unduh Excel</button>
      <button type="button" onclick="exportPdf()" class="px-4 py-2 rounded-lg bg-[#14213D] text-white text-sm font-medium">Unduh PDF</button>
      <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg border bg-white text-sm font-medium">Cetak</button>
    </div>
  </div>

  {{-- Filter tanggal + rentang cepat --}}
  <div class="bg-white border rounded-xl p-3 space-y-3 no-print">
    <div class="flex flex-wrap gap-2">
      @foreach($presets as $label => [$a, $b])
        @php $active = $from->toDateString() === $a->toDateString() && $to->toDateString() === $b->toDateString(); @endphp
        <a href="{{ request()->url() }}?{{ http_build_query(['from' => $a->toDateString(), 'to' => $b->toDateString()]) }}"
           class="px-3 py-1 rounded-full border text-sm {{ $active ? 'bg-[#14213D] text-white border-[#14213D]' : 'bg-white hover:bg-neutral-50' }}">{{ $label }}</a>
      @endforeach
    </div>
    <form method="GET" class="flex flex-wrap items-end gap-2 text-sm">
      <label>Dari<input type="date" name="from" value="{{ $from->toDateString() }}" class="block rounded border-neutral-300"></label>
      <label>Sampai<input type="date" name="to" value="{{ $to->toDateString() }}" class="block rounded border-neutral-300"></label>
      <button class="px-4 py-2 rounded-lg bg-[#14213D] text-white">Tampilkan</button>
    </form>
  </div>

  {{-- Kartu ringkasan, dikelompokkan --}}
  <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
    @foreach($cards as $grp)
      <div class="bg-white border rounded-xl p-4" style="border-top:4px solid {{ $grp['color'] }}">
        <div class="text-xs font-semibold uppercase tracking-wide text-neutral-500 mb-2">{{ $grp['group'] }}</div>
        <div class="space-y-2">
          @foreach($grp['items'] as [$l, $v])
            <div class="flex items-baseline justify-between gap-3">
              <span class="text-sm text-neutral-600">{{ $l }}</span>
              <span class="font-semibold tabular-nums {{ $l === 'Laba kotor' ? ($v >= 0 ? 'text-emerald-700' : 'text-red-600') : '' }}">{{ $rp($v) }}</span>
            </div>
          @endforeach
        </div>
      </div>
    @endforeach
  </div>
  <p class="text-xs text-neutral-500">Laba kotor = omzet display dikurangi modal barang yang terjual. Belanja stok adalah uang keluar untuk membeli stok pada periode yang sama, bisa lebih besar dari modal karena sebagian stok masih di rak.</p>

  {{-- Penjualan display vs custom --}}
  <section class="bg-white border rounded-xl overflow-hidden">
    <h2 class="px-4 py-3 font-medium border-b">Penjualan display dan custom</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-neutral-50 text-xs uppercase tracking-wide text-neutral-500">
          <tr>
            <th class="px-4 py-2 text-left">Keterangan</th>
            <th class="px-4 py-2 text-right">Display</th>
            <th class="px-4 py-2 text-right">Custom</th>
            <th class="px-4 py-2 text-right">Total</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          @foreach($split as $r)
            <tr class="hover:bg-neutral-50 {{ $r['l'] === 'Laba kotor' ? 'font-semibold' : '' }}">
              <td class="px-4 py-2">{{ $r['l'] }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ $fmtRow($r['a'], $r['t']) }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ $fmtRow($r['b'], $r['t']) }}</td>
              <td class="px-4 py-2 text-right tabular-nums font-medium">{{ $fmtRow($r['c'], $r['t']) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <p class="px-4 py-2 text-xs text-neutral-500 border-t">Modal custom hanya mencakup polos terpakai. Biaya cetak, tinta, atau ongkos lain belum dihitung kecuali sudah masuk ke modal polos.</p>
  </section>

  {{-- Buka buku dan tutup buku --}}
  <section class="bg-white border rounded-xl overflow-hidden">
    <h2 class="px-4 py-3 font-medium border-b">Buka buku dan tutup buku (nilai stok)</h2>
    <div class="px-4 pt-3 text-xs text-neutral-500">Buka buku per {{ $from->format('d/m/Y') }}, tutup buku per {{ $to->format('d/m/Y') }}</div>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-neutral-50 text-xs uppercase tracking-wide text-neutral-500">
          <tr>
            <th class="px-4 py-2 text-left">Keterangan</th>
            <th class="px-4 py-2 text-right">Stok display</th>
            <th class="px-4 py-2 text-right">Stok polos</th>
            <th class="px-4 py-2 text-right">Total</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          @foreach($book as $r)
            @php $bold = str_starts_with($r['l'], 'Buka buku') || str_starts_with($r['l'], 'Tutup buku'); @endphp
            <tr class="{{ $bold ? 'bg-neutral-50 font-semibold' : '' }}">
              <td class="px-4 py-2">{{ $r['l'] }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ $fmtRow($r['a'], 'rp') }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ $fmtRow($r['b'], 'rp') }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ $fmtRow($r['c'], 'rp') }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <p class="px-4 py-2 text-xs text-neutral-500 border-t">Tutup buku = buka buku + belanja stok - modal terjual atau terpakai.@if(! $hasPhysical) Nilai tutup buku masih hitungan sistem, belum dibandingkan dengan stok fisik.@endif</p>
  </section>

  {{-- Indikator cepat --}}
  <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
    <div class="bg-white border rounded-xl p-4"><div class="text-xs text-neutral-500">Jumlah transaksi</div><div class="font-semibold text-lg mt-1 tabular-nums">{{ number_format($dayTrx, 0, ',', '.') }}</div></div>
    <div class="bg-white border rounded-xl p-4"><div class="text-xs text-neutral-500">Rata-rata per transaksi</div><div class="font-semibold text-lg mt-1 tabular-nums">{{ $dayTrx > 0 ? $rp($dayRev / $dayTrx) : '-' }}</div></div>
    <div class="bg-white border rounded-xl p-4"><div class="text-xs text-neutral-500">Rata-rata omzet per hari ada penjualan</div><div class="font-semibold text-lg mt-1 tabular-nums">{{ $activeDays > 0 ? $rp($dayRev / $activeDays) : '-' }}</div></div>
    <div class="bg-white border rounded-xl p-4"><div class="text-xs text-neutral-500">Hari terbaik</div><div class="font-semibold text-lg mt-1 tabular-nums">{{ $bestDay ? $rp($bestDay['rev']) : '-' }}</div>@if($bestDay)<div class="text-xs text-neutral-500">{{ $bestDay['date']->format('d/m/Y') }} &middot; {{ $bestDay['trx'] }} transaksi</div>@endif</div>
  </div>

  {{-- Tren per periode: harian / mingguan / bulanan / tahunan --}}
  <section class="bg-white border rounded-xl overflow-hidden" x-data="{ p: '{{ $defaultP }}' }">
    <div class="px-4 py-3 border-b flex flex-wrap items-center justify-between gap-2">
      <h2 class="font-medium">Tren penjualan</h2>
      <div class="flex flex-wrap gap-2 no-print">
        @foreach($periods as $k => [$title, $rows])
          <button type="button" @click="p = '{{ $k }}'; renderPeriod('{{ $k }}')"
                  :class="p === '{{ $k }}' ? 'bg-[#14213D] text-white border-[#14213D]' : 'bg-white'"
                  class="px-4 py-1.5 rounded-full border text-sm font-medium">{{ $title }} <span class="opacity-70">({{ $rows->count() }})</span></button>
        @endforeach
      </div>
    </div>

    @if($dailyC->isEmpty())
      <div class="text-sm text-neutral-500 py-10 text-center">Belum ada data pada periode ini.</div>
    @else
      <div class="p-4"><div style="position:relative;height:320px"><canvas id="chPeriod"></canvas></div></div>

      @foreach($periods as $k => [$title, $rows])
        @php
          $tRev = $rows->sum('rev'); $tTrx = $rows->sum('trx'); $tDays = $rows->sum('days');
          $tCogs = $hasCogs ? $rows->sum('cogs') : null;
        @endphp
        <div class="overflow-auto border-t" style="max-height:28rem" x-show="p === '{{ $k }}'">
          <table class="w-full text-sm">
            <thead class="bg-neutral-50 text-xs uppercase tracking-wide text-neutral-500">
              <tr>
                <th class="px-4 py-2 text-left sticky top-0 bg-neutral-50">{{ $title === 'Harian' ? 'Tanggal' : 'Periode' }}</th>
                @if($k !== 'daily')<th class="px-4 py-2 text-right sticky top-0 bg-neutral-50">Hari ada penjualan</th>@endif
                <th class="px-4 py-2 text-right sticky top-0 bg-neutral-50">Transaksi</th>
                <th class="px-4 py-2 text-right sticky top-0 bg-neutral-50">Omzet</th>
                <th class="px-4 py-2 text-right sticky top-0 bg-neutral-50">Rata-rata per transaksi</th>
                <th class="px-4 py-2 text-right sticky top-0 bg-neutral-50">Pertumbuhan</th>
                @if($hasCogs)
                  <th class="px-4 py-2 text-right sticky top-0 bg-neutral-50">Modal</th>
                  <th class="px-4 py-2 text-right sticky top-0 bg-neutral-50">Laba</th>
                  <th class="px-4 py-2 text-right sticky top-0 bg-neutral-50">Margin</th>
                @endif
              </tr>
            </thead>
            <tbody class="divide-y">
              @foreach($rows as $r)
                <tr class="hover:bg-neutral-50">
                  <td class="px-4 py-2 font-medium whitespace-nowrap">{{ $r['label'] }}</td>
                  @if($k !== 'daily')<td class="px-4 py-2 text-right tabular-nums">{{ $r['days'] }}</td>@endif
                  <td class="px-4 py-2 text-right tabular-nums">{{ number_format($r['trx'], 0, ',', '.') }}</td>
                  <td class="px-4 py-2 text-right tabular-nums font-medium">{{ $rp($r['rev']) }}</td>
                  <td class="px-4 py-2 text-right tabular-nums text-neutral-600">{{ $r['trx'] > 0 ? $rp($r['avg']) : '-' }}</td>
                  <td class="px-4 py-2 text-right tabular-nums {{ $r['growth'] === null ? 'text-neutral-400' : ($r['growth'] >= 0 ? 'text-emerald-700' : 'text-red-600') }}">{{ $growthFmt($r['growth']) }}</td>
                  @if($hasCogs)
                    <td class="px-4 py-2 text-right tabular-nums">{{ $rp($r['cogs']) }}</td>
                    <td class="px-4 py-2 text-right tabular-nums font-medium {{ $r['profit'] >= 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ $rp($r['profit']) }}</td>
                    <td class="px-4 py-2 text-right tabular-nums text-neutral-600">{{ $pct($r['profit'], $r['rev']) }}</td>
                  @endif
                </tr>
              @endforeach
            </tbody>
            <tfoot class="bg-neutral-50 font-semibold border-t-2">
              <tr>
                <td class="px-4 py-2">Total</td>
                @if($k !== 'daily')<td class="px-4 py-2 text-right tabular-nums">{{ $tDays }}</td>@endif
                <td class="px-4 py-2 text-right tabular-nums">{{ number_format($tTrx, 0, ',', '.') }}</td>
                <td class="px-4 py-2 text-right tabular-nums">{{ $rp($tRev) }}</td>
                <td class="px-4 py-2 text-right tabular-nums">{{ $tTrx > 0 ? $rp($tRev / $tTrx) : '-' }}</td>
                <td></td>
                @if($hasCogs)
                  <td class="px-4 py-2 text-right tabular-nums">{{ $rp($tCogs) }}</td>
                  <td class="px-4 py-2 text-right tabular-nums {{ ($tRev - $tCogs) >= 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ $rp($tRev - $tCogs) }}</td>
                  <td class="px-4 py-2 text-right tabular-nums">{{ $pct($tRev - $tCogs, $tRev) }}</td>
                @endif
              </tr>
            </tfoot>
          </table>
        </div>
      @endforeach
      <p class="px-4 py-2 text-xs text-neutral-500 border-t">Minggu dihitung Senin sampai Minggu. Hari tanpa penjualan tidak muncul. Pertumbuhan dibandingkan dengan periode sebelumnya yang ada penjualannya.@if(! $hasCogs) Modal dan laba per periode muncul otomatis kalau query harian di controller menyertakan kolom <code>cogs</code>.@endif</p>
    @endif
  </section>

  {{-- Grafik kategori --}}
  <div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(320px,1fr))">
    <section class="bg-white border rounded-xl p-4">
      <h2 class="font-medium mb-3">Omzet, modal, dan laba per kategori</h2>
      @if($catC->isEmpty())
        <div class="text-sm text-neutral-500 py-8 text-center">Belum ada penjualan.</div>
      @else
        <div style="position:relative;height:300px"><canvas id="chCat"></canvas></div>
      @endif
    </section>
    <section class="bg-white border rounded-xl p-4">
      <h2 class="font-medium mb-3">Porsi omzet per kategori</h2>
      @if($catC->isEmpty())
        <div class="text-sm text-neutral-500 py-8 text-center">Belum ada penjualan.</div>
      @else
        <div style="position:relative;height:300px"><canvas id="chShare"></canvas></div>
      @endif
    </section>
  </div>

  {{-- Grafik produk berdasarkan laba --}}
  <section class="bg-white border rounded-xl p-4">
    <h2 class="font-medium mb-3">10 produk dan ukuran dengan laba tertinggi</h2>
    @if($varC->isEmpty())
      <div class="text-sm text-neutral-500 py-8 text-center">Belum ada data.</div>
    @else
      <div style="position:relative;height:340px"><canvas id="chTop"></canvas></div>
    @endif
  </section>

  {{-- Tabel per kategori --}}
  <section class="bg-white border rounded-xl overflow-hidden">
    <h2 class="px-4 py-3 font-medium border-b">Per kategori</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-neutral-50 text-xs uppercase tracking-wide text-neutral-500">
          <tr>
            <th class="px-4 py-2 text-left">Kategori</th>
            <th class="px-4 py-2 text-right">Terjual</th>
            <th class="px-4 py-2 text-right">Omzet</th>
            <th class="px-4 py-2 text-right">Modal</th>
            <th class="px-4 py-2 text-right">Laba</th>
            <th class="px-4 py-2 text-right">Margin</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          @forelse($catC as $c)
            @php $laba = $c->revenue - $c->cogs; @endphp
            <tr class="hover:bg-neutral-50">
              <td class="px-4 py-2 font-medium">{{ $c->name }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ number_format($c->qty, 0, ',', '.') }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ $rp($c->revenue) }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ $rp($c->cogs) }}</td>
              <td class="px-4 py-2 text-right tabular-nums font-medium {{ $laba >= 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ $rp($laba) }}</td>
              <td class="px-4 py-2 text-right tabular-nums text-neutral-600">{{ $pct($laba, $c->revenue) }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="px-4 py-6 text-center text-neutral-500">Belum ada penjualan pada periode ini.</td></tr>
          @endforelse
        </tbody>
        @if($catC->isNotEmpty())
          @php $catLaba = $catRev - $catCogs; @endphp
          <tfoot class="bg-neutral-50 font-semibold border-t-2">
            <tr>
              <td class="px-4 py-2">Total</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ number_format($catQty, 0, ',', '.') }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ $rp($catRev) }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ $rp($catCogs) }}</td>
              <td class="px-4 py-2 text-right tabular-nums {{ $catLaba >= 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ $rp($catLaba) }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ $pct($catLaba, $catRev) }}</td>
            </tr>
          </tfoot>
        @endif
      </table>
    </div>
  </section>

  {{-- Tabel per produk dan ukuran (bisa dicari) --}}
  <section class="bg-white border rounded-xl overflow-hidden" x-data="{ q: '' }">
    <div class="px-4 py-3 border-b flex flex-wrap items-center justify-between gap-2">
      <h2 class="font-medium">Harga jual dibanding harga belanja per produk dan ukuran</h2>
      <input type="search" x-model="q" placeholder="Cari produk atau ukuran..." class="rounded border-neutral-300 text-sm w-56 no-print">
    </div>
    <div class="overflow-auto" style="max-height:30rem">
      <table class="w-full text-sm">
        <thead class="bg-neutral-50 text-xs uppercase tracking-wide text-neutral-500">
          <tr>
            <th class="px-4 py-2 text-left sticky top-0 bg-neutral-50">Produk</th>
            <th class="px-4 py-2 text-left sticky top-0 bg-neutral-50">Ukuran</th>
            <th class="px-4 py-2 text-right sticky top-0 bg-neutral-50">Terjual</th>
            <th class="px-4 py-2 text-right sticky top-0 bg-neutral-50">Harga jual rata-rata</th>
            <th class="px-4 py-2 text-right sticky top-0 bg-neutral-50">Harga beli rata-rata</th>
            <th class="px-4 py-2 text-right sticky top-0 bg-neutral-50">Selisih per pcs</th>
            <th class="px-4 py-2 text-right sticky top-0 bg-neutral-50">Laba</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          @forelse($varC as $v)
            @php $diff = $v->avg_sell - $v->avg_buy; @endphp
            <tr class="hover:bg-neutral-50"
                data-t="{{ strtolower(trim($v->name.' '.$v->size)) }}"
                x-show="!q || $el.dataset.t.includes(q.toLowerCase())">
              <td class="px-4 py-2 font-medium">{{ $v->name }}</td>
              <td class="px-4 py-2"><span class="inline-block px-2 py-0.5 rounded bg-neutral-100 text-xs">{{ $v->size ?: '-' }}</span></td>
              <td class="px-4 py-2 text-right tabular-nums">{{ number_format($v->qty, 0, ',', '.') }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ $rp($v->avg_sell) }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ $rp($v->avg_buy) }}</td>
              <td class="px-4 py-2 text-right tabular-nums {{ $diff >= 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ $rp($diff) }}</td>
              <td class="px-4 py-2 text-right tabular-nums font-semibold {{ $v->profit >= 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ $rp($v->profit) }}</td>
            </tr>
          @empty
            <tr><td colspan="7" class="px-4 py-6 text-center text-neutral-500">Belum ada data.</td></tr>
          @endforelse
        </tbody>
        @if($varC->isNotEmpty())
          <tfoot class="bg-neutral-50 font-semibold border-t-2">
            <tr>
              <td class="px-4 py-2" colspan="2">Total (semua baris)</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ number_format($varQty, 0, ',', '.') }}</td>
              <td colspan="3"></td>
              <td class="px-4 py-2 text-right tabular-nums {{ $varProfit >= 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ $rp($varProfit) }}</td>
            </tr>
          </tfoot>
        @endif
      </table>
    </div>
  </section>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
<script>
  const R = @js($report);
  const CATS = R.categories;
  const TOP = [...R.variants].sort((a, b) => b.profit - a.profit).slice(0, 10).map(v => ({ label: (v.name + ' ' + v.size).trim(), profit: v.profit }));

  const NAVY = '#14213D', ORANGE = '#E4572E', GREEN = '#059669';
  const PALETTE = ['#14213D', '#E4572E', '#059669', '#F59E0B', '#6366F1', '#0EA5E9', '#DB2777', '#84CC16', '#8B5CF6', '#64748B'];

  const fmtInt = v => new Intl.NumberFormat('id-ID').format(v);
  const fmtRp = v => 'Rp ' + fmtInt(Math.round(v));
  const fmtPct = v => (v * 100).toFixed(1).replace('.', ',') + '%';
  const fmtShort = v => {
    const a = Math.abs(v);
    if (a >= 1e9) return (v / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
    if (a >= 1e6) return (v / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
    if (a >= 1e3) return (v / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' rb';
    return v;
  };
  const rpTooltip = { callbacks: { label: c => ' ' + c.dataset.label + ': ' + fmtRp(c.parsed.y ?? c.parsed.x ?? c.parsed) } };

  Chart.defaults.font.family = 'inherit';
  Chart.defaults.color = '#525252';

  // ---------- Grafik tren per periode ----------
  let periodChart = null;
  let ACTIVE_P = R.defaultPeriod;

  function renderPeriod(p) {
    ACTIVE_P = p;
    const el = document.getElementById('chPeriod');
    if (!el) return;
    const rows = R.periods[p].rows;
    if (periodChart) periodChart.destroy();
    const datasets = [
      { type: 'bar', label: 'Omzet', data: rows.map(r => r.rev), backgroundColor: NAVY, borderRadius: 4, yAxisID: 'y', order: 3 },
    ];
    if (R.hasCogs) datasets.push({ type: 'bar', label: 'Laba', data: rows.map(r => r.profit), backgroundColor: GREEN, borderRadius: 4, yAxisID: 'y', order: 2 });
    datasets.push({ type: 'line', label: 'Transaksi', data: rows.map(r => r.trx), borderColor: ORANGE, backgroundColor: ORANGE, tension: .3, pointRadius: 3, yAxisID: 'y1', order: 1 });

    periodChart = new Chart(el, {
      data: { labels: rows.map(r => r.label), datasets },
      options: {
        responsive: true, maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        scales: {
          y:  { beginAtZero: true, ticks: { callback: fmtShort }, grid: { color: '#eee' } },
          y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 } },
          x:  { grid: { display: false }, ticks: { maxRotation: 60, autoSkip: true } },
        },
        plugins: {
          legend: { position: 'bottom' },
          tooltip: { callbacks: { label: c => ' ' + c.dataset.label + ': ' + (c.dataset.yAxisID === 'y' ? fmtRp(c.parsed.y) : c.parsed.y) } },
        },
      },
    });
  }
  renderPeriod(R.defaultPeriod);

  // ---------- Grafik kategori ----------
  const elCat = document.getElementById('chCat');
  let catChart = null;
  if (elCat && CATS.length) {
    catChart = new Chart(elCat, {
      type: 'bar',
      data: {
        labels: CATS.map(c => c.name),
        datasets: [
          { label: 'Omzet', data: CATS.map(c => c.revenue), backgroundColor: NAVY, borderRadius: 4 },
          { label: 'Modal', data: CATS.map(c => c.cogs), backgroundColor: ORANGE, borderRadius: 4 },
          { label: 'Laba', data: CATS.map(c => c.profit), backgroundColor: GREEN, borderRadius: 4 },
        ],
      },
      options: {
        responsive: true, maintainAspectRatio: false,
        scales: { y: { beginAtZero: true, ticks: { callback: fmtShort }, grid: { color: '#eee' } }, x: { grid: { display: false } } },
        plugins: { legend: { position: 'bottom' }, tooltip: rpTooltip },
      },
    });
  }

  const elShare = document.getElementById('chShare');
  if (elShare && CATS.length) {
    new Chart(elShare, {
      type: 'doughnut',
      data: {
        labels: CATS.map(c => c.name),
        datasets: [{ data: CATS.map(c => c.revenue), backgroundColor: CATS.map((_, i) => PALETTE[i % PALETTE.length]), borderWidth: 2, borderColor: '#fff' }],
      },
      options: {
        responsive: true, maintainAspectRatio: false, cutout: '58%',
        plugins: {
          legend: { position: 'bottom' },
          tooltip: {
            callbacks: {
              label: c => {
                const total = c.dataset.data.reduce((a, b) => a + b, 0);
                const p = total ? (c.parsed / total * 100).toFixed(1).replace('.', ',') : 0;
                return ' ' + c.label + ': ' + fmtRp(c.parsed) + ' (' + p + '%)';
              },
            },
          },
        },
      },
    });
  }

  const elTop = document.getElementById('chTop');
  if (elTop && TOP.length) {
    new Chart(elTop, {
      type: 'bar',
      data: {
        labels: TOP.map(t => t.label),
        datasets: [{ label: 'Laba', data: TOP.map(t => t.profit), backgroundColor: TOP.map(t => t.profit >= 0 ? GREEN : '#DC2626'), borderRadius: 4 }],
      },
      options: {
        indexAxis: 'y', responsive: true, maintainAspectRatio: false,
        scales: { x: { beginAtZero: true, ticks: { callback: fmtShort }, grid: { color: '#eee' } }, y: { grid: { display: false } } },
        plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' Laba: ' + fmtRp(c.parsed.x) } } },
      },
    });
  }

  // ---------- Definisi kolom tabel (dipakai Excel dan PDF) ----------
  // t: text | int | rp | pct | str
  function periodCols(p) {
    const c = [{ h: p === 'daily' ? 'Tanggal' : 'Periode', v: r => r.label, t: 'text' }];
    if (p !== 'daily') c.push({ h: 'Hari ada penjualan', v: r => r.days, t: 'int' });
    c.push(
      { h: 'Transaksi', v: r => r.trx, t: 'int' },
      { h: 'Omzet', v: r => r.rev, t: 'rp' },
      { h: 'Rata-rata per transaksi', v: r => r.avg, t: 'rp' },
      { h: 'Pertumbuhan', v: r => r.growth == null ? null : r.growth / 100, t: 'pct' },
    );
    if (R.hasCogs) c.push(
      { h: 'Modal', v: r => r.cogs, t: 'rp' },
      { h: 'Laba', v: r => r.profit, t: 'rp' },
      { h: 'Margin', v: r => r.rev > 0 ? r.profit / r.rev : null, t: 'pct' },
    );
    return c;
  }
  function periodTotal(p) {
    const rows = R.periods[p].rows;
    const sum = k => rows.reduce((a, r) => a + (r[k] || 0), 0);
    const t = { label: 'Total', days: sum('days'), trx: sum('trx'), rev: sum('rev'), growth: null };
    t.avg = t.trx > 0 ? t.rev / t.trx : 0;
    if (R.hasCogs) { t.cogs = sum('cogs'); t.profit = t.rev - t.cogs; }
    return t;
  }
  const catCols = [
    { h: 'Kategori', v: r => r.name, t: 'text' },
    { h: 'Terjual', v: r => r.qty, t: 'int' },
    { h: 'Omzet', v: r => r.revenue, t: 'rp' },
    { h: 'Modal', v: r => r.cogs, t: 'rp' },
    { h: 'Laba', v: r => r.profit, t: 'rp' },
    { h: 'Margin', v: r => r.revenue > 0 ? r.profit / r.revenue : null, t: 'pct' },
  ];
  const catTotal = () => {
    const s = k => R.categories.reduce((a, r) => a + r[k], 0);
    return { name: 'Total', qty: s('qty'), revenue: s('revenue'), cogs: s('cogs'), profit: s('profit') };
  };
  const varCols = [
    { h: 'Produk', v: r => r.name, t: 'text' },
    { h: 'Ukuran', v: r => r.size || '-', t: 'text' },
    { h: 'Terjual', v: r => r.qty, t: 'int' },
    { h: 'Harga jual rata-rata', v: r => r.avg_sell, t: 'rp' },
    { h: 'Harga beli rata-rata', v: r => r.avg_buy, t: 'rp' },
    { h: 'Selisih per pcs', v: r => r.diff, t: 'rp' },
    { h: 'Laba', v: r => r.profit, t: 'rp' },
  ];
  const varTotal = () => ({ name: 'Total', size: '', qty: R.variants.reduce((a, r) => a + r.qty, 0), avg_sell: null, avg_buy: null, diff: null, profit: R.variants.reduce((a, r) => a + r.profit, 0) });

  const cellText = (v, t) => (v === null || v === undefined || v === '') ? '-' : t === 'int' ? fmtInt(v) : t === 'rp' ? fmtRp(v) : t === 'pct' ? fmtPct(v) : String(v);
  const fileBase = () => 'laporan-penjualan_' + R.fromIso + '_' + R.toIso;

  // ---------- Tabel display vs custom dan buka/tutup buku ----------
  function addMixSheet(wb, name, title, heads, rows) {
    const aoa = [[R.shop + ' - ' + title], ['Periode: ' + R.from + ' s/d ' + R.to], [], ['Keterangan', ...heads], ...rows.map(r => [r.l, r.a, r.b, r.c])];
    const ws = XLSX.utils.aoa_to_sheet(aoa);
    ws['!cols'] = [{ wch: 40 }, { wch: 20 }, { wch: 20 }, { wch: 20 }];
    rows.forEach((r, i) => [1, 2, 3].forEach(c => {
      const cell = ws[XLSX.utils.encode_cell({ r: 4 + i, c })];
      if (cell && cell.t === 'n') cell.z = r.t === 'pct' ? '0.0%' : '#,##0';
    }));
    XLSX.utils.book_append_sheet(wb, ws, name);
  }
  const mixCols = heads => [
    { h: 'Keterangan', v: r => r.l, t: 'text' },
    { h: heads[0], v: r => cellText(r.a, r.t), t: 'str' },
    { h: heads[1], v: r => cellText(r.b, r.t), t: 'str' },
    { h: heads[2], v: r => cellText(r.c, r.t), t: 'str' },
  ];

  // ---------- Ekspor Excel ----------
  function addSheet(wb, name, title, cols, rows, total) {
    const aoa = [
      [R.shop + ' - ' + title],
      ['Periode: ' + R.from + ' s/d ' + R.to],
      [],
      cols.map(c => c.h),
      ...rows.map(r => cols.map(c => { const v = c.v(r); return v === undefined ? null : v; })),
    ];
    if (total) aoa.push(cols.map(c => { const v = c.v(total); return v === undefined ? null : v; }));
    const ws = XLSX.utils.aoa_to_sheet(aoa);
    ws['!cols'] = cols.map(c => ({ wch: c.t === 'text' ? 30 : 18 }));
    for (let r = 4; r < aoa.length; r++) {
      cols.forEach((c, ci) => {
        const cell = ws[XLSX.utils.encode_cell({ r, c: ci })];
        if (cell && cell.t === 'n') cell.z = c.t === 'pct' ? '0.0%' : '#,##0';
      });
    }
    XLSX.utils.book_append_sheet(wb, ws, name);
  }

  function exportExcel() {
    if (typeof XLSX === 'undefined') { alert('Pustaka Excel belum termuat. Periksa koneksi internet lalu muat ulang halaman.'); return; }
    const wb = XLSX.utils.book_new();

    const sum = [[R.shop + ' - Laporan penjualan'], ['Periode: ' + R.from + ' s/d ' + R.to], [], ['Kelompok', 'Keterangan', 'Nilai (Rp)'], ...R.summary];
    const wsSum = XLSX.utils.aoa_to_sheet(sum);
    wsSum['!cols'] = [{ wch: 20 }, { wch: 36 }, { wch: 20 }];
    for (let r = 4; r < sum.length; r++) { const cell = wsSum[XLSX.utils.encode_cell({ r, c: 2 })]; if (cell) cell.z = '#,##0'; }
    XLSX.utils.book_append_sheet(wb, wsSum, 'Ringkasan');

    addMixSheet(wb, 'Buka-tutup buku', 'Buka buku dan tutup buku (nilai stok)', ['Stok display', 'Stok polos', 'Total'], R.book);
    addMixSheet(wb, 'Display vs custom', 'Penjualan display dan custom', ['Display', 'Custom', 'Total'], R.split);

    ['daily', 'weekly', 'monthly', 'yearly'].forEach(p => {
      addSheet(wb, R.periods[p].title, 'Penjualan ' + R.periods[p].title.toLowerCase(), periodCols(p), R.periods[p].rows, R.periods[p].rows.length ? periodTotal(p) : null);
    });
    addSheet(wb, 'Per kategori', 'Penjualan per kategori', catCols, R.categories, R.categories.length ? catTotal() : null);
    addSheet(wb, 'Produk dan ukuran', 'Harga jual dibanding harga beli per produk dan ukuran', varCols, R.variants, R.variants.length ? varTotal() : null);

    XLSX.writeFile(wb, fileBase() + '.xlsx');
  }

  // ---------- Ekspor PDF ----------
  function exportPdf() {
    if (!window.jspdf || !window.jspdf.jsPDF) { alert('Pustaka PDF belum termuat. Periksa koneksi internet lalu muat ulang halaman, atau pakai tombol Cetak.'); return; }
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ unit: 'pt', format: 'a4', orientation: 'portrait' });
    const M = 40, W = doc.internal.pageSize.getWidth() - M * 2;
    let y = 44;

    doc.setFont('helvetica', 'bold'); doc.setFontSize(16); doc.setTextColor(20, 33, 61);
    doc.text(R.shop + ' - Laporan penjualan', M, y); y += 18;
    doc.setFont('helvetica', 'normal'); doc.setFontSize(9); doc.setTextColor(107, 114, 128);
    doc.text('Periode ' + R.from + ' s/d ' + R.to + '  |  Dicetak ' + new Date().toLocaleString('id-ID'), M, y); y += 16;

    const table = (title, cols, rows, total) => {
      if (y > 700) { doc.addPage(); y = 44; }
      doc.setFont('helvetica', 'bold'); doc.setFontSize(11); doc.setTextColor(20, 33, 61);
      doc.text(title, M, y); y += 6;
      const numeric = cols.map((c, i) => c.t !== 'text' ? i : -1).filter(i => i >= 0);
      doc.autoTable({
        startY: y,
        margin: { left: M, right: M },
        head: [cols.map(c => c.h)],
        body: rows.map(r => cols.map(c => cellText(c.v(r), c.t))),
        foot: total ? [cols.map(c => cellText(c.v(total), c.t))] : undefined,
        styles: { fontSize: 8, cellPadding: 3 },
        headStyles: { fillColor: [20, 33, 61], textColor: 255 },
        footStyles: { fillColor: [243, 244, 246], textColor: [20, 33, 61], fontStyle: 'bold' },
        alternateRowStyles: { fillColor: [250, 250, 250] },
        columnStyles: Object.fromEntries(numeric.map(i => [i, { halign: 'right' }])),
        didParseCell: d => { if ((d.section === 'head' || d.section === 'foot') && numeric.includes(d.column.index)) d.cell.styles.halign = 'right'; },
      });
      y = doc.lastAutoTable.finalY + 18;
    };

    // Ringkasan angka
    table('Ringkasan', [
      { h: 'Kelompok', v: r => r[0], t: 'text' },
      { h: 'Keterangan', v: r => r[1], t: 'text' },
      { h: 'Nilai', v: r => r[2], t: 'rp' },
    ], R.summary);

    // Display vs custom, lalu buka/tutup buku
    table('Penjualan display dan custom', mixCols(['Display', 'Custom', 'Total']), R.split);
    table('Buka buku dan tutup buku (nilai stok)', mixCols(['Stok display', 'Stok polos', 'Total']), R.book);

    // Grafik tren periode yang sedang dipilih
    const p = ACTIVE_P;
    if (periodChart && R.periods[p].rows.length) {
      if (y > 560) { doc.addPage(); y = 44; }
      doc.setFont('helvetica', 'bold'); doc.setFontSize(11); doc.setTextColor(20, 33, 61);
      doc.text('Tren penjualan ' + R.periods[p].title.toLowerCase(), M, y); y += 8;
      const cv = periodChart.canvas;
      const h = Math.min(220, W * cv.height / cv.width);
      doc.addImage(periodChart.toBase64Image('image/png', 1), 'PNG', M, y, W, h);
      y += h + 14;
    }

    table('Penjualan ' + R.periods[p].title.toLowerCase(), periodCols(p), R.periods[p].rows, R.periods[p].rows.length ? periodTotal(p) : null);
    if (R.categories.length) table('Per kategori', catCols, R.categories, catTotal());
    if (R.variants.length) table('Harga jual dibanding harga beli per produk dan ukuran', varCols, R.variants, varTotal());

    const n = doc.getNumberOfPages();
    for (let i = 1; i <= n; i++) {
      doc.setPage(i); doc.setFontSize(8); doc.setTextColor(150);
      doc.text('Halaman ' + i + ' dari ' + n, doc.internal.pageSize.getWidth() - M, doc.internal.pageSize.getHeight() - 20, { align: 'right' });
    }
    doc.save(fileBase() + '.pdf');
  }
</script>
</x-app-layout>