<x-app-layout>
<x-slot name="header">Menunggu Pembayaran</x-slot>
<script src="{{ asset('js/printer.js') }}?v={{ filemtime(public_path('js/printer.js')) }}"></script>
@php $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.'); @endphp
<div x-data="pendingPage()" class="max-w-3xl mx-auto p-4 lg:p-6 space-y-4">
  <div>
    <a href="{{ route('pos.index') }}" class="text-sm underline">&larr; Kembali ke kasir</a>
    <h1 class="text-2xl font-bold mt-1">Menunggu pembayaran</h1>
    <p class="text-sm text-neutral-600">Transaksi QRIS atau transfer yang uangnya belum dikonfirmasi. Stok barangnya sedang ditahan. Konfirmasi setelah uang masuk di aplikasi merchant atau mutasi, atau batalkan kalau tidak jadi.</p>
  </div>

  <p x-show="msg" x-text="msg" class="rounded-xl border px-4 py-2 text-sm" :class="msgOk ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800'"></p>

  @forelse($sales as $s)
    <div x-show="!done.includes({{ $s->id }})" class="bg-white border rounded-2xl p-4 space-y-3">
      <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
          <div class="font-semibold">{{ $s->invoice }}</div>
          <div class="text-xs text-neutral-500">{{ $s->created_at->format('d/m/Y H:i') }} &middot; kasir {{ $s->cashier->name ?? '-' }} &middot; {{ \App\Models\Sale::METHODS[$s->method] ?? $s->method }}</div>
        </div>
        <div class="text-right">
          <div class="text-xl font-bold">{{ $rp($s->pay_amount ?? $s->total) }}</div>
          @if($s->unique_code)<div class="text-xs text-neutral-500">termasuk kode unik {{ $s->unique_code }}</div>@endif
        </div>
      </div>
      <ul class="text-sm text-neutral-700 list-disc ml-5">
        @foreach($s->items as $i)<li>{{ $i->variant->label }} x {{ $i->qty }}</li>@endforeach
      </ul>
      <div class="flex flex-wrap items-end gap-2">
        <label class="text-sm">Referensi (4 digit terakhir)
          <input x-model="refs[{{ $s->id }}]" inputmode="numeric" maxlength="12" class="block w-40 rounded-lg border-neutral-300 py-1.5" placeholder="contoh 4821"></label>
        <button type="button" @click="confirmPay({{ $s->id }}, '{{ route('pos.confirm', $s) }}')" :disabled="busy" class="px-4 py-2 rounded-xl bg-[#E4572E] text-white text-sm font-semibold disabled:opacity-40">Uang sudah masuk: konfirmasi dan cetak struk</button>
        <form method="POST" action="{{ route('pos.cancelPending', $s) }}" onsubmit="return confirm('Batalkan transaksi ini? Stok dikembalikan.')">@csrf
          <button class="px-4 py-2 rounded-xl border text-sm">Batalkan</button>
        </form>
      </div>
    </div>
  @empty
    <div class="bg-white border rounded-2xl p-6 text-neutral-500">Tidak ada transaksi yang menunggu pembayaran.</div>
  @endforelse
</div>

<script>
function pendingPage() {
  return {
    refs: {}, done: [], msg: '', msgOk: true, busy: false,
    async printReceipt(d) {
      const c = NSPrinter.config();
      const mode = (c.mode === 'serial' && !NSPrinter.serialSupported()) ? NSPrinter.defaultMode() : c.mode;
      if (mode === 'serial') { if (!NSPrinter.isOpen()) await NSPrinter.autoConnect(); await NSPrinter.print(d.data); }
      else if (mode === 'rawbt') NSPrinter.printRawBT(d.data);
      else NSPrinter.printViaBrowser(d.receipt);
    },
    async confirmPay(id, url) {
      const ref = (this.refs[id] || '').trim();
      this.msg = ''; this.msgOk = true;
      if (ref.length < 3) { this.msg = 'Isi referensi pembayaran dulu (minimal 3 karakter).'; this.msgOk = false; return; }
      this.busy = true;
      const r = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: JSON.stringify({ ref })
      });
      const d = await r.json(); this.busy = false;
      if (!r.ok) { this.msg = d.message || 'Konfirmasi gagal.'; this.msgOk = false; return; }
      this.done.push(id);
      this.msg = 'Pembayaran dikonfirmasi.'; this.msgOk = true;
      try { await this.printReceipt(d); }
      catch (e) { this.msg = 'Pembayaran dikonfirmasi, tetapi struk gagal tercetak (' + e.message + '). Cetak ulang dari menu Kas Harian atau buka halaman struk.'; this.msgOk = false; }
    }
  };
}
</script>
</x-app-layout>
