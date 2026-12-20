<x-app-layout>
<x-slot name="header">Kasir</x-slot>
<script src="{{ asset('js/printer.js') }}?v={{ filemtime(public_path('js/printer.js')) }}"></script>
<style>
  .pos-wrap { display:grid; gap:1.25rem; grid-template-columns:minmax(0,1fr); padding:1rem; max-width:1680px; margin:0 auto; }
  .pos-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; margin-bottom:1.25rem; }
  .pos-heading h1 { margin:0; font-size:1.75rem; line-height:1.1; color:#14213D; }
  .pos-eyebrow { margin-bottom:.35rem; color:#E4572E; font-size:.68rem; font-weight:700; letter-spacing:.14em; }
  .pos-search { min-height:3.25rem; border-color:#dedbd4; box-shadow:0 3px 12px rgba(20,33,61,.045); }
  .pos-grid { display:grid; gap:1rem; grid-template-columns:repeat(auto-fill,minmax(155px,1fr)); align-items:stretch; }
  .pos-card { background:#fff; border:1px solid #e8e5de; border-radius:1.1rem; overflow:hidden; display:flex; flex-direction:column; box-shadow:0 3px 12px rgba(20,33,61,.045); transition:transform .18s ease, box-shadow .18s ease, border-color .18s ease; }
  .pos-card:hover { transform:translateY(-2px); border-color:#d6d1c7; box-shadow:0 10px 24px rgba(20,33,61,.09); }
  .pos-img { position:relative; flex:none; height:176px; overflow:hidden; background:linear-gradient(145deg,#f8f7f3,#eeece6); }
  .pos-img img { display:block; width:100%; height:100%; padding:12px; object-fit:contain; max-width:none; }
  .ph { display:flex; align-items:center; justify-content:center; color:#fff; font-weight:700; }
  .pos-img .ph { width:100%; height:100%; }
  .pos-body { padding:.85rem; display:flex; flex-direction:column; flex:1; }
  .pos-sizes { position:relative; z-index:1; display:grid; gap:.45rem; grid-template-columns:repeat(auto-fit,minmax(58px,1fr)); margin-top:.55rem; }
  .pos-sizes button { min-height:76px; background:#fff; }
  .pos-sizes button:not(:disabled):hover { box-shadow:0 3px 9px rgba(228,87,46,.12); }
  .pos-thumb { flex:none; width:44px; height:44px; overflow:hidden; border-radius:.5rem; background:#f1f1ee; }
  .pos-thumb img { display:block; width:44px; height:44px; object-fit:cover; max-width:none; }
  .pos-thumb .ph { width:44px; height:44px; }
  .pos-cart { border-color:#e8e5de; box-shadow:0 8px 26px rgba(20,33,61,.07); }
  @media (min-width:640px){ .pos-wrap{ padding:1.5rem; } .pos-grid{ grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); } }
  @media (min-width:1100px){ .pos-wrap{ grid-template-columns:minmax(0,1fr) 390px; gap:1.5rem; padding:2rem; } .pos-cart{ position:sticky; top:1.5rem; } }
  @media (max-width:480px){ .pos-heading{ align-items:flex-start; flex-direction:column; gap:.4rem; } .pos-img{ height:150px; } .pos-body{ padding:.7rem; } }
</style>
<div x-data="pos()" x-init="init()" class="pos-wrap">

  <section class="min-w-0">
    <div class="pos-heading">
      <div>
        <p class="pos-eyebrow">PENJUALAN TOKO</p>
        <h1 class="brand">Kasir</h1>
        <p class="mt-1 text-sm text-neutral-500">Pilih produk dan ukuran untuk memulai transaksi.</p>
      </div>
      <span class="rounded-full border border-[#E7E3DA] bg-white px-3 py-1.5 text-xs font-medium text-neutral-600" x-text="products.length+' produk'"></span>
    </div>

    {{-- Cari / scan --}}
    <div class="flex gap-2 mb-3">
      <div class="relative flex-1">
        <svg viewBox="0 0 24 24" class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <input x-ref="q" x-model="q" @input.debounce.300ms="load()" @keydown.enter.prevent="onEnter()" autofocus autocomplete="off"
               placeholder="Cari nama produk atau scan barcode..." class="pos-search w-full pl-10 py-3 rounded-xl bg-white">
      </div>
      <button @click="startCam()" class="px-4 rounded-xl bg-[#14213D] text-white text-sm font-semibold whitespace-nowrap shadow-sm transition hover:bg-[#20345d]">Scan kamera</button>
    </div>

    {{-- Kategori --}}
    <div class="flex gap-2 mb-3 overflow-x-auto pb-1">
      <button @click="cat='';load()" :class="cat==='' ? 'bg-[#14213D] text-white border-[#14213D]' : 'bg-white'" class="px-4 py-1.5 rounded-full border text-sm font-medium">Semua</button>
      @foreach($categories as $c)
        <button @click="cat={{ $c->id }};load()" :class="cat==={{ $c->id }} ? 'bg-[#14213D] text-white border-[#14213D]' : 'bg-white'" class="px-4 py-1.5 rounded-full border text-sm font-medium whitespace-nowrap">{{ $c->name }}</button>
      @endforeach
    </div>

    {{-- Status printer (pengaturan ada di menu Printer) --}}
    <div class="rounded-2xl border p-3 mb-4 text-sm flex flex-wrap items-center justify-between gap-2" :style="ready ? 'background:#fff' : 'background:#FFF4F0;border-color:#E4572E'">
      <div class="flex items-center gap-2">
        <span class="font-semibold">Printer struk</span>
        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium" :class="ready ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700'" x-text="statusText"></span>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="{{ route('pos.pending') }}" class="px-3 py-1 rounded-full border bg-white">Menunggu pembayaran{{ $pending ? ' ('.$pending.')' : '' }}</a>
        <button x-show="mode==='serial' && serialOk && !printerOk" @click="reconnect()" :disabled="busy" class="px-3 py-1 rounded-full bg-[#E4572E] text-white disabled:opacity-40">Sambungkan ulang</button>
        <button @click="openRecent()" class="px-3 py-1 rounded-full border bg-white">Riwayat struk</button>
        <button x-show="lastReceipt" @click="reprint()" class="px-3 py-1 rounded-full border bg-white">Cetak ulang struk terakhir</button>
        <a href="{{ route('printer.index') }}" class="px-3 py-1 rounded-full bg-[#14213D] text-white" x-text="ready ? 'Pengaturan printer' : 'Hubungkan printer'"></a>
      </div>
    </div>

    {{-- Antrean struk yang gagal tercetak --}}
    <div x-show="queue.length" x-cloak class="rounded-2xl border p-3 mb-4 text-sm flex flex-wrap items-center justify-between gap-2" style="background:#FFF4F0;border-color:#E4572E">
      <div><b x-text="queue.length"></b> struk belum tercetak: <span class="text-neutral-600" x-text="queue.map(q => q.invoice).join(', ')"></span></div>
      <button @click="printQueue()" :disabled="busy" class="px-3 py-1 rounded-full bg-[#E4572E] text-white text-xs disabled:opacity-40">Cetak antrean</button>
    </div>

    {{-- Pesan printer/cetak tampil di sini juga supaya terlihat tanpa menggulir ke keranjang --}}
    <p x-show="error" x-text="error" class="mb-3 text-sm text-[#E4572E]"></p>
    <p x-show="notice" x-text="notice" class="mb-3 text-sm text-emerald-700"></p>

    <p x-show="!products.length" class="text-sm text-neutral-500">Produk tidak ditemukan, belum dipilihkan item Daftar Harga, atau harga ganda belum diatur. Periksa Stok Barang dan Daftar Harga.</p>

    {{-- Katalog dengan foto --}}
    <div class="pos-grid">
      <template x-for="p in products" :key="p.id">
        <div class="pos-card">
          <div class="pos-img">
            <template x-if="p.image"><img :src="p.image" :alt="p.name" loading="lazy" decoding="async" x-on:error="p.image=null"></template>
            <template x-if="!p.image"><div class="ph" style="font-size:2.25rem" :style="'background:'+tone(p.name)" x-text="initials(p.name)"></div></template>
            <span class="absolute top-2 left-2 text-[11px] px-2.5 py-1 rounded-full bg-white/95 shadow-sm font-semibold text-[#14213D]" x-text="p.category"></span>
          </div>
          <div class="pos-body">
            <div class="font-semibold leading-snug text-[#14213D]" x-text="p.name"></div>
            <div class="text-xs text-neutral-500 mb-2" x-text="range(p)"></div>
            <div class="pos-sizes">
              <template x-for="v in p.variants" :key="v.id">
                <button @click="add({id:v.id,name:p.name,size:v.size,color:v.color,price:v.price,stock:v.stock,image:p.image})" :disabled="v.stock<1"
                        class="rounded-xl border px-1.5 py-1.5 text-center transition hover:border-[#E4572E] hover:bg-orange-50 disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent disabled:hover:border-neutral-200">
                  <div class="font-bold text-sm" x-text="v.size"></div>
                  <div class="leading-tight text-neutral-500" style="font-size:10px" x-text="v.color"></div>
                  <div class="text-[11px] leading-tight font-medium" x-text="rpShort(v.price)"></div>
                  <div class="text-[10px]" :class="v.service ? 'text-[#14213D]' : (v.stock<4 ? 'text-[#E4572E]' : 'text-[#2A9D8F]')" x-text="v.service ? 'Jasa' : (v.stock<1 ? 'Habis' : 'Stok '+v.stock)"></div>
                </button>
              </template>
            </div>
          </div>
        </div>
      </template>
    </div>
  </section>

  {{-- Keranjang --}}
  <aside class="pos-cart bg-white rounded-2xl border p-4 h-fit">
    <div class="flex items-center justify-between mb-3">
      <h2 class="font-semibold text-lg brand">Keranjang</h2>
      <span class="text-xs px-2 py-0.5 rounded-full bg-neutral-100" x-text="count+' pcs'"></span>
    </div>
    <p x-show="!cart.length" class="text-sm text-neutral-500 py-6 text-center">Pilih ukuran produk atau scan barcode untuk mulai transaksi.</p>
    <div class="max-h-[40vh] overflow-y-auto -mx-1 px-1">
      <template x-for="(i,idx) in cart" :key="i.id">
        <div class="flex items-center gap-3 py-2 border-b last:border-0">
          <div class="pos-thumb">
            <template x-if="i.image"><img :src="i.image" :alt="i.name" x-on:error="i.image=null"></template>
            <template x-if="!i.image"><div class="ph" style="font-size:.75rem" :style="'background:'+tone(i.name)" x-text="initials(i.name)"></div></template>
          </div>
          <div class="flex-1 min-w-0 text-sm">
            <div class="truncate font-medium" x-text="i.name"></div>
            <div class="text-neutral-500 text-xs"><span class="font-semibold text-[#14213D]" x-text="'Ukuran '+i.size+(i.color ? ', '+i.color : '')"></span> &middot; <span x-text="rp(i.price)"></span></div>
          </div>
          <div class="flex items-center gap-1.5">
            <button @click="dec(idx)" class="w-7 h-7 rounded-lg border">-</button>
            <span class="w-5 text-center text-sm" x-text="i.qty"></span>
            <button @click="inc(idx)" class="w-7 h-7 rounded-lg border">+</button>
          </div>
        </div>
      </template>
    </div>

    <div class="mt-4 space-y-2 text-sm">
      <div class="flex justify-between"><span class="text-neutral-500">Subtotal</span><span x-text="rp(subtotal)"></span></div>
      <label class="flex justify-between items-center text-neutral-500">Diskon
        <input type="number" min="0" x-model.number="discount" class="w-32 text-right rounded-lg border-neutral-300 py-1 text-[#14213D]"></label>
      <div class="flex justify-between items-baseline border-t pt-2"><span class="font-semibold">Total</span><span class="text-2xl font-bold" x-text="rp(total)"></span></div>

      <div class="grid grid-cols-3 gap-2 pt-1">
        <template x-for="m in [['cash','Tunai'],['qris','QRIS'],['transfer','Transfer']]" :key="m[0]">
          <button @click="method=m[0]" :class="method===m[0] ? 'bg-[#14213D] text-white border-[#14213D]' : 'bg-white'" class="py-2 rounded-xl border text-sm font-medium" x-text="m[1]"></button>
        </template>
      </div>
      <input type="number" min="0" x-show="method==='cash'" x-model.number="paid" placeholder="Uang diterima" class="w-full rounded-xl border-neutral-300 py-2.5">
      <div class="flex flex-wrap gap-2" x-show="method==='cash' && total>0">
        <template x-for="(q,k) in quick" :key="q">
          <button @click="paid=q" class="px-3 py-1 rounded-full border text-xs bg-white hover:border-[#E4572E]" x-text="k===0 ? 'Uang pas' : rpShort(q)"></button>
        </template>
      </div>
      <div x-show="method==='cash'" class="flex justify-between"><span class="text-neutral-500">Kembalian</span><span class="font-semibold" x-text="rp(Math.max(paid-total,0))"></span></div>
    </div>

    <button @click="startPay()" :disabled="!ready || !cart.length || (method==='cash' && paid<total) || busy" class="mt-4 w-full py-3.5 rounded-xl bg-[#E4572E] text-white font-semibold text-base shadow disabled:opacity-40 disabled:shadow-none" x-text="ready ? (method==='cash' ? 'Bayar dan cetak struk' : (method==='qris' ? 'Terima pembayaran QRIS' : 'Terima pembayaran transfer')) : 'Hubungkan printer dulu'"></button>
    <button x-show="cart.length" @click="cart=[];discount=0;paid=0" class="mt-2 w-full py-2 rounded-xl text-sm text-neutral-500 hover:text-[#E4572E]">Kosongkan keranjang</button>
  </aside>

  {{-- Pembayaran QRIS / transfer: uang dicek manual oleh kasir --}}
  <div x-show="payOpen" x-cloak class="fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl p-5 w-full max-w-md overflow-y-auto space-y-3" style="max-height:92vh">
      <div class="flex items-center justify-between">
        <div class="font-semibold text-lg" x-text="method==='qris' ? 'Pembayaran QRIS' : 'Pembayaran transfer'"></div>
        <button type="button" @click="payOpen=false" class="text-neutral-500 text-sm">Tutup</button>
      </div>
      <div class="text-center">
        <div class="text-sm text-neutral-500" x-text="(method==='transfer' && code>0) ? 'Transfer tepat sebesar' : 'Total yang harus dibayar'"></div>
        <div class="text-4xl font-bold" x-text="rp(transferAmount)"></div>
        <p x-show="method==='transfer' && code>0" class="text-xs text-neutral-500 mt-1" x-text="'Termasuk kode unik '+code+' supaya mudah dicocokkan di mutasi. Total belanja '+rp(total)+'.'"></p>
      </div>
      <template x-if="method==='qris'">
        <div class="text-center">
          <template x-if="pay.qris_image_url"><img :src="pay.qris_image_url" alt="QRIS" class="mx-auto w-64 max-w-full rounded-lg border"></template>
          <template x-if="!pay.qris_image_url"><p class="text-sm text-red-600">Gambar QRIS belum diatur. Admin: buka menu Pembayaran.</p></template>
          <p class="text-xs text-neutral-500 mt-1">Minta pelanggan mengetik nominal di atas sendiri.</p>
        </div>
      </template>
      <template x-if="method==='transfer'">
        <div class="rounded-xl bg-neutral-50 border p-3 text-sm text-center">
          <div class="font-semibold" x-text="pay.bank_name || 'Rekening belum diatur (menu Pembayaran)'"></div>
          <div class="text-xl font-bold tracking-wide" x-text="pay.bank_account"></div>
          <div class="text-neutral-600" x-text="pay.bank_holder ? 'a.n. '+pay.bank_holder : ''"></div>
        </div>
      </template>
      <div class="border-t pt-3 space-y-2">
        <label class="text-sm block">Referensi pembayaran (4 digit terakhir)
          <input x-model="ref" inputmode="numeric" maxlength="12" class="w-full rounded-lg border-neutral-300" placeholder="contoh 4821"></label>
        <label class="text-sm flex items-start gap-2"><input type="checkbox" x-model="received" class="rounded mt-1"><span>Saya sudah cek di aplikasi merchant atau mutasi: pembayaran sudah masuk.</span></label>
        <p x-show="payError" x-text="payError" class="text-sm text-[#E4572E]"></p>
        <button type="button" @click="confirmPay()" :disabled="!received || ref.trim().length < 3 || busy" class="w-full py-3 rounded-xl bg-[#E4572E] text-white font-semibold disabled:opacity-40">Konfirmasi dan cetak struk</button>
        <button type="button" @click="holdPay()" :disabled="busy" class="w-full py-2 rounded-xl border text-sm">Belum masuk: simpan sebagai menunggu pembayaran</button>
      </div>
    </div>
  </div>

  {{-- Riwayat struk hari ini: cetak ulang transaksi mana pun --}}
  <div x-show="recentOpen" x-cloak class="fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl p-5 w-full max-w-md overflow-y-auto space-y-3" style="max-height:92vh">
      <div class="flex items-center justify-between">
        <div class="font-semibold text-lg">Riwayat struk hari ini</div>
        <button type="button" @click="recentOpen=false" class="text-neutral-500 text-sm">Tutup</button>
      </div>
      <p x-show="error" x-text="error" class="text-sm text-[#E4572E]"></p>
      <p x-show="recentLoading" class="text-sm text-neutral-500">Memuat...</p>
      <p x-show="!recentLoading && !recent.length" class="text-sm text-neutral-500">Belum ada transaksi lunas hari ini.</p>
      <template x-for="s in recent" :key="s.id">
        <div class="flex items-center justify-between gap-2 border-b py-2 text-sm">
          <div class="min-w-0">
            <div class="font-medium truncate" x-text="s.invoice"></div>
            <div class="text-xs text-neutral-500" x-text="s.time + ' | ' + s.cashier + ' | ' + s.method.toUpperCase()"></div>
          </div>
          <div class="text-right shrink-0">
            <div class="font-semibold" x-text="rp(s.total)"></div>
            <button type="button" @click="reprintSale(s.id)" :disabled="busy" class="mt-1 px-3 py-1 rounded-full border text-xs disabled:opacity-40">Cetak ulang</button>
          </div>
        </div>
      </template>
    </div>
  </div>

  {{-- Kamera scan --}}
  <div x-show="cam" x-cloak class="fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl p-4 w-full max-w-md">
      <div class="font-semibold mb-2">Arahkan kamera ke barcode</div>
      <div id="reader" class="w-full"></div>
      <p x-show="error" x-text="error" class="mt-2 text-sm text-[#E4572E]"></p>
      <button @click="stopCam()" class="mt-3 w-full py-2 rounded-xl border">Tutup kamera</button>
    </div>
  </div>
</div>

<script>
function pos() {
  let scanner = null;
  const REQUIRE_PRINTER = {{ env('POS_REQUIRE_PRINTER', true) ? 'true' : 'false' }};
  return {
    q:'', cat:'', products:[], cart:[], discount:0, paid:0, method:'cash', error:'', busy:false,
    cam:false, last:'', lastAt:0,
    payOpen:false, ref:'', received:false, code:0, payError:'', notice:'', pay: @js($pay),
    mode:'serial', serialOk:false, printerOk:false, lastReceipt:null,
    queue:[], recentOpen:false, recent:[], recentLoading:false,

    rp: n => 'Rp ' + Number(n||0).toLocaleString('id-ID'),
    rpShort: n => { n=Number(n||0); return n>=1000 ? (n/1000).toLocaleString('id-ID',{maximumFractionDigits:1})+'rb' : String(n) },
    range(p) { const ps=p.variants.map(v=>v.price), a=Math.min(...ps), b=Math.max(...ps); return a===b ? this.rp(a) : this.rp(a)+' - '+this.rp(b) },
    initials: n => (n||'?').split(/\s+/).slice(0,2).map(w=>w[0]).join('').toUpperCase(),
    tone(n) { let h=0; for (const c of (n||'')) h=(h*31+c.charCodeAt(0))%360; return `hsl(${h} 38% 42%)` },
    get subtotal() { return this.cart.reduce((s,i)=>s+i.price*i.qty,0) },
    get count() { return this.cart.reduce((s,i)=>s+i.qty,0) },
    get total() { return Math.max(this.subtotal - (this.discount||0), 0) },
    get transferAmount() { return this.total + (this.method==='transfer' ? this.code : 0); },
    get quick() {
      const t=this.total; if (t<=0) return [];
      return [...new Set([t, Math.ceil(t/50000)*50000, Math.ceil(t/100000)*100000, Math.ceil(t/100000)*100000+100000])].filter(x=>x>=t).slice(0,4);
    },

    // status printer: cukup terhubung, tidak perlu tes cetak lagi
    get ready() {
      if (!REQUIRE_PRINTER) return true;
      if (this.mode==='serial') return this.printerOk;
      return true;
    },
    get statusText() {
      if (this.mode==='serial') {
        if (!this.serialOk) return 'Browser tidak mendukung';
        return this.printerOk ? 'Terhubung dan siap' : 'Belum terhubung';
      }
      if (this.mode==='rawbt') return 'Siap (RawBT)';
      return 'Siap (printer Windows)';
    },

    async init() {
      await this.load();
      const c = NSPrinter.config();
      this.serialOk = NSPrinter.serialSupported();
      this.mode = (c.mode==='serial' && !this.serialOk) ? NSPrinter.defaultMode() : c.mode;
      NSPrinter.onDisconnect(() => { this.printerOk = false; });
      if (this.mode==='serial' && this.serialOk) this.printerOk = await NSPrinter.autoConnect();
      this.refreshQueue();
    },
    async load() {
      try {
        const r = await fetch(`{{ route('pos.search') }}?q=${encodeURIComponent(this.q)}&category=${this.cat}`, {headers:{'Accept':'application/json'}});
        if (!r.ok) { this.products = []; this.error = 'Daftar produk gagal dimuat (kode ' + r.status + '). Beritahu admin.'; return; }
        const d = await r.json();
        this.products = Array.isArray(d) ? d : (d.data || []);
      } catch (e) {
        this.products = [];
        this.error = 'Daftar produk gagal dimuat: ' + (e.message || e);
      }
    },

    add(p) {
      if (!this.ready) { this.error = 'Hubungkan printer di menu Printer dulu sebelum transaksi.'; return; }
      this.error = ''; this.notice = '';
      const f = this.cart.find(i=>i.id===p.id);
      if (f) { if (f.qty < p.stock) f.qty++; else this.error = 'Stok '+p.name+' ukuran '+p.size+' hanya '+p.stock; }
      else this.cart.push({id:p.id, name:p.name, size:p.size, color:p.color||'', price:p.price, stock:p.stock, image:p.image||null, qty:1});
    },
    inc(i) { const c=this.cart[i]; if (c.qty < c.stock) c.qty++ },
    dec(i) { this.cart[i].qty--; if (this.cart[i].qty<1) this.cart.splice(i,1) },

    async onEnter() {
      const code = this.q.trim(); if (!code) return;
      if (await this.scanCode(code, true)) { this.q=''; this.load(); }
    },
    async scanCode(code, silent=false) {
      const r = await fetch(`{{ route('pos.scan') }}?code=${encodeURIComponent(code)}`, {headers:{'Accept':'application/json'}});
      const d = await r.json();
      if (!r.ok) { if (!silent || r.status===422) this.error = d.message; return false; }
      this.add(d); this.beep(); return true;
    },
    beep() {
      try { const c=new (window.AudioContext||window.webkitAudioContext)(), o=c.createOscillator();
        o.frequency.value=880; o.connect(c.destination); o.start(); setTimeout(()=>{o.stop();c.close()},90); } catch(e) {}
    },
    async loadLib() {
      if (window.Html5Qrcode) return;
      await new Promise((res,rej)=>{ const s=document.createElement('script');
        s.src='https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js'; s.onload=res; s.onerror=rej; document.head.appendChild(s); });
    },
    async startCam() {
      this.error=''; this.cam=true; await this.$nextTick();
      try {
        await this.loadLib();
        scanner = new Html5Qrcode('reader');
        await scanner.start({facingMode:'environment'}, {fps:10, qrbox:{width:260,height:140}}, txt => {
          const t=Date.now(); if (txt===this.last && t-this.lastAt<2000) return;
          this.last=txt; this.lastAt=t; this.scanCode(txt);
        });
      } catch(e) { this.error='Kamera tidak bisa dibuka: '+(e.message||e); }
    },
    async stopCam() { try { await scanner?.stop(); scanner?.clear(); } catch(e) {} scanner=null; this.cam=false; this.$refs.q.focus(); },

    // ---- cetak struk ----
    refreshQueue() { this.queue = NSPrinter.queueGet(); },

    // Transaksi sudah tersimpan sebelum struk dicetak. Kalau cetak gagal, struk masuk antrean.
    async printReceipt(d) {
      if (this.mode==='serial') {
        try {
          await NSPrinter.print(d.data);
          this.printerOk = true;
          NSPrinter.queueRemove(d.data.invoice);
          this.refreshQueue();
          return true;
        } catch(e) {
          this.printerOk = false;
          NSPrinter.queueAdd(d.data);
          this.refreshQueue();
          this.error = 'Transaksi sudah tersimpan, tetapi struk belum tercetak ('+e.message+'). Struk masuk antrean: klik "Sambungkan ulang" lalu pilih printer.';
          return false;
        }
      }
      if (this.mode==='rawbt') { await NSPrinter.printRawBT(d.data); return true; }
      NSPrinter.printViaBrowser(d.receipt); return true;
    },

    // Pastikan printer tersambung. Kalau belum ada izin atau port salah, buka jendela pilih printer.
    // Harus dipanggil dari klik tombol (syarat browser untuk jendela pilih printer).
    async connectPrinter() {
      let ok = await NSPrinter.ensureOpen();
      if (!ok) {
        try { ok = await NSPrinter.connect(); }
        catch (e) { if (e.name !== 'NotFoundError') this.error = 'Gagal menyambung printer: ' + (e.message || e); }   // NotFoundError = dibatalkan
      }
      this.printerOk = !!ok && NSPrinter.isOpen();
      return this.printerOk;
    },

    // Cetak ulang struk terakhir
    async reprint() {
      if (!this.lastReceipt) return;
      this.error = '';
      this.busy = true;
      if (this.mode==='serial' && !NSPrinter.isOpen()) await this.connectPrinter();
      const ok = await this.printReceipt(this.lastReceipt);
      this.busy = false;
      if (ok) this.error = '';
    },

    // Sambungkan ulang printer tanpa pindah halaman; kalau ada antrean, langsung dicetak
    async reconnect() {
      this.error = ''; this.notice = '';
      this.busy = true;
      const ok = await this.connectPrinter();
      this.busy = false;
      if (!ok) {
        if (!this.error) this.error = 'Belum bisa tersambung ('+(NSPrinter.lastError() || 'cek printer menyala dan kabel/Bluetooth terpasang')+'). Tutup tab lain yang memakai printer, lalu coba lagi.';
        return;
      }
      if (this.queue.length) await this.printQueue();
      else this.notice = 'Printer tersambung.';
    },

    // Cetak semua struk di antrean
    async printQueue() {
      this.error = ''; this.notice = '';
      this.busy = true;
      if (!NSPrinter.isOpen()) await this.connectPrinter();
      if (!this.printerOk) {
        this.busy = false;
        if (!this.error) this.error = 'Printer belum tersambung ('+(NSPrinter.lastError() || 'cek printer dan kabel/Bluetooth')+'). Klik "Sambungkan ulang".';
        return;
      }
      for (const data of [...this.queue]) {
        try {
          await NSPrinter.print(data);
          NSPrinter.queueRemove(data.invoice);
        } catch(e) {
          this.printerOk = false;
          this.error = 'Gagal mencetak '+data.invoice+' ('+e.message+'). Sisa struk tetap di antrean.';
          break;
        }
      }
      this.refreshQueue();
      this.busy = false;
      if (!this.queue.length) this.notice = 'Semua struk antrean sudah tercetak.';
    },

    // Riwayat struk hari ini
    async openRecent() {
      this.error = ''; this.recentOpen = true; this.recentLoading = true;
      try {
        const r = await fetch(`{{ route('pos.recent') }}`, {headers:{'Accept':'application/json'}});
        this.recent = r.ok ? await r.json() : [];
      } catch(e) { this.recent = []; }
      this.recentLoading = false;
    },
    async reprintSale(id) {
      this.error = ''; this.busy = true;
      try {
        const r = await fetch(`{{ url('/pos/sales') }}/${id}/receipt-data`, {headers:{'Accept':'application/json'}});
        const d = await r.json();
        if (!r.ok) { this.error = d.message || 'Struk gagal dimuat'; return; }
        if (this.mode==='serial' && !NSPrinter.isOpen()) await this.connectPrinter();
        const ok = await this.printReceipt(d);
        if (ok) this.recentOpen = false;
      } finally { this.busy = false; }
    },

    // QRIS / transfer: layar pembayaran dibuka dulu, uang dicek manual oleh kasir
    startPay() {
      if (this.method === 'cash') return this.checkout();
      this.ref = ''; this.received = false; this.payError = '';
      this.code = (this.method === 'transfer' && this.pay.unique_code) ? Math.floor(Math.random() * 900) + 100 : 0;
      this.payOpen = true;
    },
    confirmPay() { return this.checkout({ confirmed: true }); },
    holdPay() { return this.checkout({ confirmed: false }); },

    async checkout(opts = {}) {
      if (!this.ready) { this.error='Hubungkan printer di menu Printer dulu sebelum transaksi.'; return; }
      this.error=''; this.payError=''; this.busy=true;
      const cash = this.method === 'cash';
      const r = await fetch(`{{ route('pos.checkout') }}`, {
        method:'POST',
        headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body: JSON.stringify({
          items:this.cart.map(i=>({id:i.id,qty:i.qty})), discount:this.discount||0,
          paid: cash ? this.paid : 0, method:this.method,
          confirmed: cash ? true : !!opts.confirmed,
          ref: (!cash && opts.confirmed) ? this.ref.trim() : null,
          unique_code: cash ? 0 : this.code
        })
      });
      const d = await r.json(); this.busy=false;
      if (!r.ok) { const m = d.message || 'Transaksi gagal'; if (this.payOpen) this.payError = m; else this.error = m; return; }
      this.payOpen=false;
      this.cart=[]; this.discount=0; this.paid=0; this.ref=''; this.received=false; this.code=0;
      if (d.status === 'pending') {
        this.notice = 'Transaksi disimpan sebagai menunggu pembayaran. Konfirmasi di "Menunggu pembayaran" setelah uang masuk.';
        this.load(); return;
      }
      this.notice = '';
      // pembayaran sukses: struk langsung dicetak otomatis
      this.lastReceipt = d;
      await this.printReceipt(d);
      this.load(); this.$refs.q.focus();
    }
  }
}
</script>
</x-app-layout>