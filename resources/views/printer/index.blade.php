<x-app-layout>
<x-slot name="header">Pengaturan Printer</x-slot>
<script src="{{ asset('js/printer.js') }}?v={{ filemtime(public_path('js/printer.js')) }}"></script>
<div x-data="printerPage()" x-init="init()" class="max-w-3xl mx-auto p-4 lg:p-6 space-y-5">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <h1 class="text-2xl font-bold">Pengaturan printer struk</h1>
      <p class="text-sm text-neutral-600">Printer kecil 58 mm (CPPrint). Hubungkan dan tes di sini sebelum mulai kasir.</p>
    </div>
    <span class="px-3 py-1 rounded-full text-sm font-medium" :class="ready ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700'" x-text="statusText"></span>
  </div>

  <p x-show="error" x-text="error" class="rounded-xl bg-red-50 border border-red-200 text-red-800 px-4 py-2 text-sm"></p>

  {{-- 1. Cara sambung --}}
  <section class="bg-white border rounded-2xl p-4 space-y-3">
    <h2 class="font-semibold">1. Cara sambung printer</h2>
    <div class="grid gap-3">
      <label class="border rounded-xl p-3 cursor-pointer" :style="mode==='rawbt' ? 'border-color:#E4572E;background:#FFF8F5' : ''">
        <input type="radio" value="rawbt" x-model="mode" @change="saveMode()" class="mr-1">
        <span class="font-medium">Tablet / HP Android + printer Bluetooth (RawBT)</span>
        <span class="ml-1 text-[11px] px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">disarankan untuk tablet kasir</span>
        <p class="text-xs text-neutral-600 mt-1">Printer dipasangkan ke tablet lewat Bluetooth. Aplikasi RawBT di tablet meneruskan struk ke printer. Tidak butuh HTTPS.</p>
      </label>
      <label class="border rounded-xl p-3 cursor-pointer" :style="mode==='serial' ? 'border-color:#E4572E;background:#FFF8F5' : ''">
        <input type="radio" value="serial" x-model="mode" @change="saveMode()" class="mr-1">
        <span class="font-medium">Komputer Windows: Bluetooth / COM (langsung)</span>
        <p class="text-xs text-neutral-600 mt-1">Untuk komputer dengan Chrome atau Edge, dibuka lewat localhost atau HTTPS.</p>
      </label>
      <label class="border rounded-xl p-3 cursor-pointer" :style="mode==='windows' ? 'border-color:#E4572E;background:#FFF8F5' : ''">
        <input type="radio" value="windows" x-model="mode" @change="saveMode()" class="mr-1">
        <span class="font-medium">Komputer Windows: printer USB (driver Windows)</span>
        <p class="text-xs text-neutral-600 mt-1">Printer terpasang di Windows sebagai printer default. Buka kasir lewat buka-kasir.bat supaya cetak otomatis.</p>
      </label>
    </div>
    <div class="flex flex-wrap gap-3 text-sm">
      <label>Ukuran kertas
        <select x-model.number="width" @change="saveWidth()" class="block rounded-lg border-neutral-300">
          <option value="32">58 mm (printer kecil)</option><option value="48">80 mm</option>
        </select></label>
      <label x-show="mode==='serial'">Kecepatan (baud)
        <select x-model.number="baud" @change="saveBaud()" class="block rounded-lg border-neutral-300">
          <option value="9600">9600 (umum)</option><option value="19200">19200</option><option value="38400">38400</option><option value="115200">115200</option>
        </select></label>
    </div>
  </section>

  {{-- 2. Hubungkan --}}
  <section class="bg-white border rounded-2xl p-4 space-y-3">
    <h2 class="font-semibold">2. Hubungkan printer</h2>

    <template x-if="mode==='rawbt'">
      <ol class="list-decimal ml-5 text-sm text-neutral-700 space-y-1.5">
        <li>Di tablet, pasang aplikasi <b>RawBT</b> dari Google Play Store.</li>
        <li>Nyalakan printer CPPrint. Di tablet buka <b>Pengaturan, Bluetooth</b>, lalu pasangkan (pairing) printer. Kode biasanya 0000 atau 1234.</li>
        <li>Buka aplikasi <b>RawBT</b>, pilih printer CPPrint, atur kertas 58 mm, lalu coba tes cetak dari dalam RawBT sampai struk keluar.</li>
        <li>Kembali ke aplikasi kasir (Chrome) dan lanjut ke langkah 3. Kalau Chrome menanyakan izin membuka RawBT, pilih izinkan.</li>
      </ol>
    </template>

    <template x-if="mode==='serial'">
      <div class="space-y-3">
        <p x-show="!serialOk" class="text-sm text-red-700">Browser ini tidak mendukung koneksi langsung (perlu Chrome atau Edge di komputer, dibuka lewat localhost atau HTTPS). Di tablet pilih mode RawBT.</p>
        <p x-show="serialOk && !secure" class="text-sm text-amber-700">Halaman ini dibuka tanpa HTTPS, jadi koneksi langsung biasanya tidak berfungsi. Pakai mode RawBT di tablet.</p>
        <ol class="list-decimal ml-5 text-sm text-neutral-700 space-y-1">
          <li>Pasangkan printer di Windows (Settings, Bluetooth &amp; devices).</li>
          <li>Klik tombol di bawah, lalu pilih port printer (biasanya "Standard Serial over Bluetooth link (COMx)"). Kalau ada dua port, coba yang satunya jika gagal.</li>
        </ol>
        <div class="flex flex-wrap items-center gap-3">
          <button @click="connect()" :disabled="!serialOk" class="px-4 py-2 rounded-xl bg-[#14213D] text-white text-sm font-medium disabled:opacity-40" x-text="printerOk ? 'Ganti printer' : 'Hubungkan printer'"></button>
          <span class="text-sm" :class="printerOk ? 'text-emerald-700' : 'text-neutral-500'" x-text="printerOk ? 'Terhubung' : 'Belum terhubung'"></span>
        </div>
      </div>
    </template>

    <template x-if="mode==='windows'">
      <ol class="list-decimal ml-5 text-sm text-neutral-700 space-y-1">
        <li>Colok printer ke komputer dan pasang driver sampai muncul di Windows.</li>
        <li>Jadikan printer ini sebagai printer default.</li>
        <li>Buka kasir lewat <b>buka-kasir.bat</b> supaya struk keluar otomatis tanpa dialog print.</li>
      </ol>
    </template>
  </section>

  {{-- 3. Tes --}}
  <section class="bg-white border rounded-2xl p-4 space-y-3">
    <h2 class="font-semibold">3. Tes cetak</h2>
    <div class="flex flex-wrap items-center gap-3">
      <button @click="test()" :disabled="mode==='serial' && !printerOk" class="px-4 py-2 rounded-xl bg-[#E4572E] text-white text-sm font-medium disabled:opacity-40">Tes cetak</button>
      <span class="text-sm text-neutral-500" x-show="mode==='serial' && !printerOk">Hubungkan printer dulu.</span>
    </div>
    <div x-show="asking" class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-sm">
      <div class="font-medium mb-2">Apakah struk tes keluar dari printer?</div>
      <div class="flex gap-2">
        <button @click="answer(true)" class="px-4 py-1.5 rounded-lg bg-emerald-600 text-white">Ya, sudah keluar</button>
        <button @click="answer(false)" class="px-4 py-1.5 rounded-lg border bg-white">Belum keluar</button>
      </div>
    </div>
    <div x-show="mode==='rawbt'" class="text-sm">
      <a :href="rawbtLink" class="inline-block px-4 py-2 rounded-xl border bg-white font-medium">Cara manual: ketuk di sini untuk mengirim struk tes ke RawBT</a>
      <p class="text-xs text-neutral-500 mt-1">Kalau link ini berhasil mencetak tetapi tombol Tes cetak tidak, kabari saya.</p>
    </div>
    <p x-show="mode==='rawbt'" class="text-xs text-neutral-500">Mode RawBT: saat Tes cetak ditekan, tablet bisa membuka RawBT sebentar lalu kembali. Kalau tidak terjadi apa-apa, pastikan RawBT sudah terpasang dan dibuka sekali.</p>
    <p class="text-xs text-neutral-500">Tes berlaku untuk hari ini. Besok kasir perlu tes lagi sebelum transaksi.</p>
  </section>

  <div class="flex items-center justify-between">
    <a href="{{ route('pos.index') }}" class="px-4 py-2 rounded-xl border bg-white text-sm font-medium">Ke halaman kasir</a>
    <p class="text-xs text-neutral-500">Pengaturan tersimpan di browser perangkat ini.</p>
  </div>
</div>

<script>
function printerPage() {
  return {
    mode:'rawbt', width:32, baud:9600, serialOk:false, secure:false, printerOk:false,
    testedSerial:false, testedWindows:false, testedRawbt:false, asking:false, error:'', rawbtLink:'#',

    get ready() {
      if (this.mode==='serial') return this.printerOk && this.testedSerial;
      if (this.mode==='rawbt') return this.testedRawbt;
      return this.testedWindows;
    },
    get statusText() {
      if (this.mode==='serial') {
        if (!this.serialOk) return 'Browser tidak mendukung';
        if (!this.printerOk) return 'Belum terhubung';
        return this.testedSerial ? 'Terhubung dan siap' : 'Terhubung, belum dites';
      }
      if (this.mode==='rawbt') return this.testedRawbt ? 'Siap (RawBT)' : 'Belum dites';
      return this.testedWindows ? 'Siap (printer Windows)' : 'Belum dites';
    },

    async init() {
      const c = NSPrinter.config();
      this.mode = c.mode; this.width = c.width; this.baud = c.baud;
      this.serialOk = NSPrinter.serialSupported();
      this.secure = window.isSecureContext;
      if (this.mode==='serial' && !this.serialOk) this.mode = NSPrinter.defaultMode();
      this.testedSerial = NSPrinter.tested('serial');
      this.testedWindows = NSPrinter.tested('windows');
      this.testedRawbt = NSPrinter.tested('rawbt');
      this.rawbtLink = NSPrinter.rawbtUrl(NSPrinter.sampleReceipt());
      NSPrinter.onDisconnect(() => { this.printerOk = false; });
      if (this.serialOk && this.mode==='serial') this.printerOk = await NSPrinter.autoConnect();
    },
    saveMode() { NSPrinter.setConfig({mode:this.mode}); this.error=''; this.asking=false; },
    saveWidth() { NSPrinter.setConfig({width:this.width}); this.rawbtLink = NSPrinter.rawbtUrl(NSPrinter.sampleReceipt()); },
    async saveBaud() { NSPrinter.setConfig({baud:this.baud}); if (this.printerOk) this.printerOk = await NSPrinter.reopen(); },
    async connect() {
      this.error=''; this.asking=false;
      try { await NSPrinter.connect(); this.printerOk = true; this.testedSerial = false; }
      catch (e) { if (e.name !== 'NotFoundError') this.error = e.message; }
    },
    async test() {
      this.error=''; this.asking=false;
      if (this.mode==='serial') {
        try { await NSPrinter.print(NSPrinter.sampleReceipt()); }
        catch (e) { this.error = 'Printer gagal mencetak: ' + e.message; this.printerOk = false; return; }
        setTimeout(() => this.asking = true, 1200);
      } else if (this.mode==='rawbt') {
        setTimeout(() => this.asking = true, 2500);   // pertanyaan muncul saat kembali dari RawBT
        NSPrinter.printRawBT(NSPrinter.sampleReceipt());
      } else {
        NSPrinter.printViaBrowser(`{{ route('pos.test') }}`);
        setTimeout(() => this.asking = true, 2500);
      }
    },
    answer(ok) {
      this.asking = false;
      NSPrinter.setTested(this.mode, ok);
      if (this.mode==='serial') this.testedSerial = ok; else if (this.mode==='rawbt') this.testedRawbt = ok; else this.testedWindows = ok;
      if (!ok) this.error = 'Tes belum berhasil. Pastikan printer menyala, ada kertas, dan terhubung (di RawBT untuk tablet), lalu coba lagi.';
    },
  };
}
</script>
</x-app-layout>
