<x-app-layout>
<x-slot name="header">{{ $order->invoice }}</x-slot>
<script src="{{ asset('js/printer.js') }}?v={{ filemtime(public_path('js/printer.js')) }}"></script>
<div class="max-w-5xl mx-auto p-4 grid md:grid-cols-[1fr_340px] gap-4">
  <section class="bg-white border rounded-xl p-4 space-y-3">
    <div class="flex items-start justify-between">
      <div><h1 class="text-xl font-semibold">{{ $order->invoice }}</h1>
        <div class="text-sm text-neutral-500">{{ $order->created_at->format('d/m/Y H:i') }} oleh {{ $order->cashier->name }}</div></div>
      <span class="px-3 py-1 rounded text-sm font-semibold {{ $order->is_paid ? 'bg-emerald-600 text-white' : 'bg-[#E4572E] text-white' }}">{{ $order->is_paid ? 'LUNAS' : 'BELUM LUNAS' }}</span>
    </div>
    <dl class="grid grid-cols-2 gap-2 text-sm">
  <div><dt class="text-neutral-500">Pelanggan</dt><dd>{{ $order->customer_name }} {{ $order->customer_phone ? '('.$order->customer_phone.')' : '' }}</dd></div>
  <div><dt class="text-neutral-500">Estimasi selesai</dt><dd>{{ $order->deadline?->format('d/m/Y') ?? '-' }}</dd></div>
  @if($order->print_size || $order->print_position)
    <div class="col-span-2"><dt class="text-neutral-500">Ukuran / posisi cetak</dt><dd>{{ $order->print_size }} {{ $order->print_position }}</dd></div>
  @endif

  @if(!empty($order->items))
    {{-- Pesanan baru: daftar item --}}
    <div class="col-span-2">
      <dt class="text-neutral-500 mb-1">Rincian pesanan</dt>
      <dd class="space-y-2">
        @foreach($order->items as $it)
          @php
            $typeLabel = ['jersey' => 'Jersey', 'baju' => 'Baju + cetak', 'bahan_pelanggan' => 'Bahan dari pelanggan', 'dtf' => 'DTF saja'][$it['type']] ?? $it['type'];
            $unit = $it['type'] === 'dtf' ? ($it['unit'] ?? 'pcs') : 'pcs';
          @endphp
          <div class="rounded-lg border p-2">
            <div class="flex justify-between gap-2">
              <b>{{ $it['name'] }}</b>
              <span>Rp {{ number_format($it['subtotal'], 0, ',', '.') }}</span>
            </div>
            <div class="text-xs text-neutral-500">
              {{ $it['type'] === 'jersey' ? ($it['jersey_category_label'] ?? 'Jersey') : ($it['type'] === 'baju' && !empty($it['shirt_category_label']) ? 'Kaos · '.$it['shirt_category_label'] : $typeLabel) }} &middot; {{ $it['print_type'] }}
              @if($it['type'] === 'jersey' && !empty($it['jersey_machine'])) &middot; Mesin {{ $it['jersey_machine'] === 'japan' ? 'Jepang' : 'Cina' }} @endif
              @if($it['type'] === 'bahan_pelanggan') &middot; {{ ($it['press'] ?? true) ? 'sablon + press' : 'sablon saja' }} @endif
            </div>
            @if($it['type'] === 'jersey' && !empty($it['jersey_addons']))
              <div class="text-xs text-neutral-600">
                Tambahan per pcs:
                @foreach($it['jersey_addons'] as $addon)
                  {{ $addon['label'] }} (+Rp {{ number_format($addon['price'], 0, ',', '.') }})@if(!$loop->last), @endif
                @endforeach
              </div>
            @endif
            @if(!empty($it['price_groups']) && in_array($it['type'], ['jersey', 'baju']))
              @foreach($it['price_groups'] as $g)
                <div>{{ implode(', ', $g['sizes']) }}: {{ $g['qty'] }} pcs x Rp {{ number_format($g['price'], 0, ',', '.') }}</div>
              @endforeach
            @else
              <div>{{ $it['qty'] }} {{ $unit }} x Rp {{ number_format($it['price'], 0, ',', '.') }}</div>
            @endif
            @if(in_array($it['type'], ['jersey', 'baju']))
              <div class="text-xs text-neutral-600">@foreach(($it['sizes'] ?? []) as $s => $q){{ $s }}: {{ $q }}@if(!$loop->last), @endif @endforeach</div>
            @endif
            @if($it['type'] === 'baju' && !empty($it['blank_name']))
              <div class="text-xs text-neutral-600">Bahan polos: {{ $it['blank_name'] }}@if(auth()->user()->isAdmin()) (modal Rp {{ number_format($it['material_cost'] ?? 0, 0, ',', '.') }})@endif</div>
            @endif
            @if($it['type'] === 'jersey' && !empty($it['players']))
              <details class="mt-1 text-xs">
                <summary class="cursor-pointer underline">Lihat {{ count($it['players']) }} pemain</summary>
                <ol class="list-decimal ml-5 mt-1">
                  @foreach($it['players'] as $p)<li>{{ $p['name'] ?: '-' }} &middot; {{ $p['number'] ?: '-' }} &middot; {{ $p['size'] }}</li>@endforeach
                </ol>
              </details>
            @endif
          </div>
        @endforeach
      </dd>
    </div>
  @else
    {{-- Pesanan lama (sebelum fitur beberapa item) --}}
    <div><dt class="text-neutral-500">Produk</dt><dd>{{ $order->product }}</dd></div>
    <div><dt class="text-neutral-500">Cetak</dt><dd>{{ $order->print_type }}</dd></div>
    <div class="col-span-2"><dt class="text-neutral-500">Rincian ukuran</dt><dd>@foreach(($order->sizes ?? []) as $s => $q){{ $s }}: {{ $q }}@if(!$loop->last), @endif @endforeach (total {{ $order->qty }} {{ $order->unit ?: 'pcs' }})</dd></div>
    @if($order->order_kind === 'dtf_saja')
      <div class="col-span-2"><dt class="text-neutral-500">Jenis pesanan</dt><dd>DTF saja (tanpa baju), jumlah {{ $order->qty }} {{ $order->unit }}</dd></div>
    @elseif($order->order_kind === 'bahan_pelanggan')
      <div class="col-span-2"><dt class="text-neutral-500">Jenis pesanan</dt><dd>{{ $order->blank_name ?: 'Bahan dari pelanggan' }}</dd></div>
    @elseif($order->blank_name)
      <div class="col-span-2"><dt class="text-neutral-500">Bahan polos</dt><dd>{{ $order->blank_name }}@if(auth()->user()->isAdmin()) (modal bahan Rp {{ number_format($order->material_cost, 0, ',', '.') }})@endif</dd></div>
    @endif
  @endif

  @if($order->note)<div class="col-span-2"><dt class="text-neutral-500">Catatan</dt><dd>{{ $order->note }}</dd></div>@endif
  @if($order->design_file)<div class="col-span-2"><dt class="text-neutral-500">File desain</dt><dd><a class="underline" target="_blank" href="{{ asset('storage/'.$order->design_file) }}">Buka file desain</a></dd></div>@endif
</dl>
    <div class="border-t pt-3 text-sm space-y-1">
      <div class="flex justify-between"><span>Total</span><b>Rp {{ number_format($order->total, 0, ',', '.') }}</b></div>
      <div class="flex justify-between"><span>Dibayar</span><span>Rp {{ number_format($order->paid, 0, ',', '.') }}</span></div>
      <div class="flex justify-between"><span>Sisa tagihan</span><b>Rp {{ number_format($order->remaining, 0, ',', '.') }}</b></div>
    </div>
    <div class="border-t pt-3">
      <div class="text-sm font-medium mb-1">Riwayat pembayaran</div>
      @forelse($order->payments as $p)
        <div class="text-sm flex justify-between"><span>{{ $p->created_at->format('d/m/Y') }} {{ strtoupper($p->type) }} ({{ $p->method }}{{ $p->reference ? ', ref '.$p->reference : '' }})</span><span>Rp {{ number_format($p->amount, 0, ',', '.') }}</span></div>
      @empty <div class="text-sm text-neutral-500">Belum ada pembayaran.</div> @endforelse
    </div>
  </section>

  <aside class="space-y-4">
    <div class="bg-white border rounded-xl p-4 space-y-2">
      <div class="font-medium text-sm">Cetak</div>
      <a href="{{ route('orders.invoice', $order) }}" target="_blank" class="block text-center px-4 py-2 rounded-lg bg-[#14213D] text-white text-sm">Cetak invoice A4 (PDF)</a>
      <a href="{{ route('orders.download', $order) }}" class="block text-center px-4 py-2 rounded-lg border text-sm">Unduh PDF</a>
      <button type="button" id="btnSlip" onclick="printSlip()" class="block w-full text-center px-4 py-2 rounded-lg border text-sm disabled:opacity-60">Cetak struk thermal</button>
      <p id="slipMsg" class="text-xs text-[#E4572E] hidden"></p>
    </div>
    <form method="POST" action="{{ route('orders.status', $order) }}" class="bg-white border rounded-xl p-4 space-y-2">@csrf @method('PATCH')
      <div class="font-medium text-sm">Status pesanan</div>
      <select name="status" class="w-full rounded border-neutral-300 text-sm">
        @foreach(['baru','desain','produksi','selesai','diambil'] as $s)<option value="{{ $s }}" @selected($order->status===$s)>{{ ucfirst($s) }}</option>@endforeach
      </select>
      <button class="w-full px-4 py-2 rounded-lg border text-sm">Perbarui status</button>
    </form>
    @if(! $order->is_paid)
    @php $pay = \App\Models\Setting::payment(); @endphp
    <form method="POST" action="{{ route('orders.pay', $order) }}" class="bg-white border rounded-xl p-4 space-y-2" x-data="{ method: 'cash' }">@csrf
      <div class="font-medium text-sm">Terima pembayaran</div>
      <input type="number" name="amount" min="1" max="{{ $order->remaining }}" value="{{ $order->remaining }}" class="w-full rounded border-neutral-300 text-sm">
      <select name="method" x-model="method" class="w-full rounded border-neutral-300 text-sm"><option value="cash">Tunai</option><option value="qris">QRIS</option><option value="transfer">Transfer</option></select>
      <div x-show="method==='qris'" class="text-center">
        @if($pay['qris_image_url'])<img src="{{ $pay['qris_image_url'] }}" alt="QRIS" class="mx-auto w-40 rounded-lg border">@else<p class="text-xs text-red-600">Gambar QRIS belum diatur.</p>@endif
      </div>
      <div x-show="method==='transfer'" class="text-center text-sm">
        <div class="font-semibold">{{ $pay['bank_name'] ?: 'Rekening belum diatur' }}</div>
        <div class="font-bold">{{ $pay['bank_account'] }}</div>
        <div class="text-neutral-600">{{ $pay['bank_holder'] ? 'a.n. '.$pay['bank_holder'] : '' }}</div>
      </div>
      <div x-show="method !== 'cash'" class="space-y-2">
        <input name="reference" maxlength="40" placeholder="Referensi (4 digit terakhir)" class="w-full rounded border-neutral-300 text-sm">
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="received" value="1" class="rounded mt-1"><span>Sudah cek: pembayaran sudah masuk.</span></label>
      </div>
      <button class="w-full px-4 py-2 rounded-lg bg-[#E4572E] text-white text-sm">Catat pembayaran</button>
    </form>
    @endif
  </aside>
</div>

<script>
  const SLIP_DATA_URL = @js(route('orders.slipData', $order));
  const SLIP_VIEW_URL = @js(route('orders.slip', $order));

  // Cetak struk pesanan langsung lewat printer yang diatur di menu Printer (sama seperti kasir).
  // Kalau printer belum tersambung, jendela pilih printer dibuka otomatis.
  // Kalau tetap gagal, struk masuk antrean dan bisa dicetak dari halaman kasir.
  async function printSlip() {
    const btn = document.getElementById('btnSlip');
    const msg = document.getElementById('slipMsg');
    const label = btn.textContent;
    msg.classList.add('hidden');
    btn.disabled = true;
    btn.textContent = 'Mencetak...';

    let data = null;
    try {
      const r = await fetch(SLIP_DATA_URL, { headers: { 'Accept': 'application/json' } });
      if (!r.ok) throw new Error('Data struk gagal dimuat');
      data = await r.json();

      const c = NSPrinter.config();
      const mode = (c.mode === 'serial' && !NSPrinter.serialSupported()) ? NSPrinter.defaultMode() : c.mode;

      if (mode === 'serial') {
        let ok = await NSPrinter.ensureOpen();
        if (!ok) {
          try { ok = await NSPrinter.connect(); }                       // jendela pilih printer
          catch (e) { if (e.name === 'NotFoundError') throw new Error('Pemilihan printer dibatalkan'); throw e; }
        }
        if (!ok) throw new Error('Printer belum terhubung' + (NSPrinter.lastError() ? ' (' + NSPrinter.lastError() + ')' : ''));
        await NSPrinter.print(data);
        NSPrinter.queueRemove(data.invoice);
      } else if (mode === 'rawbt') {
        await NSPrinter.printRawBT(data);
      } else {
        printViaFrame(SLIP_VIEW_URL);
      }
    } catch (e) {
      if (data && NSPrinter.config().mode === 'serial') {
        NSPrinter.queueAdd(data);
        msg.textContent = 'Struk gagal dicetak (' + (e.message || e) + '). Struk disimpan di antrean: buka halaman kasir lalu klik "Cetak antrean".';
      } else {
        msg.textContent = 'Struk gagal dicetak: ' + (e.message || e);
      }
      msg.classList.remove('hidden');
    } finally {
      setTimeout(() => { btn.disabled = false; btn.textContent = label; }, 1200);
    }
  }

  // Mode printer Windows: slip dimuat di iframe tersembunyi lalu dicetak
  function printViaFrame(url) {
    const old = document.getElementById('slipFrame');
    if (old) old.remove();
    const f = document.createElement('iframe');
    f.id = 'slipFrame';
    f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
    f.onload = () => {
      try { f.contentWindow.focus(); f.contentWindow.print(); }
      catch (e) { window.open(url + (url.includes('?') ? '&' : '?') + 'auto=1', '_blank'); }
    };
    f.src = url;
    document.body.appendChild(f);
  }
</script>
</x-app-layout>