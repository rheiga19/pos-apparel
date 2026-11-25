/* Pengaturan dan pencetakan struk (Web Serial / ESC-POS, RawBT Android, atau printer Windows) */
(function () {
  const LS = window.localStorage;
  const today = () => new Date().toDateString();
  const supported = () => 'serial' in navigator;
  let port = null, onDisc = null, lastError = '';
  const logoCache = {};

  // Buka satu port. Mengembalikan true kalau berhasil atau sudah terbuka.
  async function openPort(p) {
    try { await p.open({ baudRate: P.config().baud }); return true; }
    catch (e) {
      if (e.name === 'InvalidStateError') return true;   // sudah terbuka
      lastError = e.name === 'NetworkError'
        ? 'port sedang dipakai aplikasi atau tab lain, atau printer mati'
        : e.name === 'NotFoundError' ? 'printer tidak ditemukan' : (e.message || e.name);
      return false;
    }
  }

  // Tulis semua byte ke printer (dipecah per 512 byte)
  async function writeAll(bytes) {
    const w = port.writable.getWriter();
    try {
      for (let i = 0; i < bytes.length; i += 512) await w.write(bytes.slice(i, i + 512));
    } finally { w.releaseLock(); }
  }

  const sameInfo = (a, b) => !!a && !!b
    && a.usbVendorId === b.usbVendorId && a.usbProductId === b.usbProductId
    && a.bluetoothServiceClassId === b.bluetoothServiceClassId;
  const savedInfo = () => { try { return JSON.parse(LS.getItem('pport') || 'null'); } catch (e) { return null; } };
  const saveInfo = p => { try { LS.setItem('pport', JSON.stringify(p.getInfo())); } catch (e) {} };

  const isAndroid = () => /Android/i.test(navigator.userAgent);

  const P = {
    serialSupported: supported,
    lastError: () => lastError,
    // Tablet/HP Android: pakai RawBT. Komputer: koneksi langsung kalau didukung, selain itu printer Windows.
    defaultMode() { return isAndroid() ? 'rawbt' : (supported() ? 'serial' : 'windows'); },
    config() {
      return {
        mode: LS.getItem('pmode') || P.defaultMode(),
        width: +LS.getItem('pw') || 32,        // 32 = kertas 58 mm, 48 = 80 mm
        baud: +LS.getItem('baud') || 9600,
      };
    },
    setConfig(c) {
      if (c.mode) LS.setItem('pmode', c.mode);
      if (c.width) LS.setItem('pw', c.width);
      if (c.baud) LS.setItem('baud', c.baud);
    },
    // tes printer (opsional, hanya untuk menu Printer)
    tested(kind) { return LS.getItem('pt_' + kind) === today(); },
    setTested(kind, ok) { ok ? LS.setItem('pt_' + kind, today()) : LS.removeItem('pt_' + kind); },
    isOpen() { return !!(port && port.readable && port.writable); },
    onDisconnect(cb) { onDisc = cb; },

    // Sambung otomatis ke printer yang sudah pernah diizinkan (tanpa jendela pilih).
    // Printer yang terakhir dipilih dicoba lebih dulu, lalu port lain yang sudah diizinkan.
    async autoConnect() {
      if (!supported()) return false;
      lastError = '';
      const ports = await navigator.serial.getPorts();
      if (!ports.length) { lastError = 'printer belum dipilih di browser ini'; return false; }
      const saved = savedInfo();
      ports.sort((a, b) => (sameInfo(saved, b.getInfo()) ? 1 : 0) - (sameInfo(saved, a.getInfo()) ? 1 : 0));
      for (const p of ports) {
        if (await openPort(p)) { port = p; return true; }
      }
      return false;
    },
    // Buka jendela pilih printer (harus dipanggil dari klik tombol)
    async connect() {
      lastError = '';
      if (port) { try { await port.close(); } catch (e) {} }
      const p = await navigator.serial.requestPort();
      P.setTested('serial', false);
      if (!(await openPort(p))) throw new Error('Port printer tidak bisa dibuka: ' + (lastError || 'coba port yang satunya'));
      port = p;
      saveInfo(p);
      return true;
    },
    async reopen() {
      if (!port) return false;
      try { await port.close(); } catch (e) {}
      return openPort(port);
    },
    // Pastikan printer terbuka tanpa jendela pilih: pakai yang ada, buka ulang, atau sambung otomatis
    async ensureOpen() {
      if (!supported()) return false;
      if (P.isOpen()) return true;
      if (port && (await P.reopen()) && P.isOpen()) return true;
      return (await P.autoConnect()) && P.isOpen();
    },

    // ---- ANTREAN struk yang gagal tercetak (tersimpan di browser, aman walau halaman di-refresh) ----
    queueGet() { try { return JSON.parse(LS.getItem('pq') || '[]'); } catch (e) { return []; } },
    queueAdd(d) {
      const c = Object.assign({}, d); delete c.logoBits;
      const q = P.queueGet().filter(x => x.invoice !== c.invoice);
      q.push(c);
      LS.setItem('pq', JSON.stringify(q.slice(-30)));
    },
    queueRemove(invoice) { LS.setItem('pq', JSON.stringify(P.queueGet().filter(x => x.invoice !== invoice))); },

    // ---- LOGO: gambar diubah jadi bitmap hitam-putih (1 bit per piksel) untuk ESC/POS ----
    async logoBitmap(url, W) {
      const key = url + '|' + W;
      if (logoCache[key]) return logoCache[key];

      const img = await new Promise((res, rej) => {
        const i = new Image();
        i.onload = () => res(i);
        i.onerror = () => rej(new Error('Logo gagal dimuat'));
        i.src = url;
      });

      const maxW = W === 32 ? 256 : 320;   // lebar maksimum logo (piksel)
      const maxH = 120;                    // tinggi maksimum logo (piksel)
      const nw = img.naturalWidth || 200, nh = img.naturalHeight || 100;
      const scale = Math.min(maxW / nw, maxH / nh);
      const w = Math.max(8, Math.floor((nw * scale) / 8) * 8);   // lebar harus kelipatan 8
      const h = Math.max(1, Math.round(nh * scale));

      const cv = document.createElement('canvas');
      cv.width = w; cv.height = h;
      const ctx = cv.getContext('2d');
      ctx.fillStyle = '#fff';               // latar putih supaya logo transparan tidak jadi hitam
      ctx.fillRect(0, 0, w, h);
      ctx.drawImage(img, 0, 0, w, h);
      const px = ctx.getImageData(0, 0, w, h).data;

      const bpr = w / 8;                    // byte per baris
      const data = new Uint8Array(bpr * h);
      for (let y = 0; y < h; y++) {
        for (let x = 0; x < w; x++) {
          const i = (y * w + x) * 4;
          const lum = 0.299 * px[i] + 0.587 * px[i + 1] + 0.114 * px[i + 2];
          if (lum < 160) data[y * bpr + (x >> 3)] |= 0x80 >> (x & 7);
        }
      }
      return (logoCache[key] = { bpr, h, data });
    },
    // Memuat logo ke data struk. Kalau gagal, struk tetap dicetak tanpa logo.
    async attachLogo(d) {
      if (!d || !d.logo || d.logoBits) return;
      try { d.logoBits = await P.logoBitmap(d.logo, P.config().width); } catch (e) {}
    },

    // Cetak lewat koneksi serial. Kalau koneksi putus: sambung ulang dan coba sekali lagi.
    async print(d) {
      await P.attachLogo(d);
      const bytes = P.escpos(d, P.config().width);

      if (!P.isOpen() && !(await P.ensureOpen())) {
        throw new Error('Printer tidak terhubung' + (lastError ? ' (' + lastError + ')' : ''));
      }
      try {
        await writeAll(bytes);
      } catch (e) {
        // koneksi putus di tengah jalan: tutup, buka ulang, ulangi sekali
        if (!(await P.reopen())) throw new Error('Koneksi printer terputus');
        try { await writeAll(bytes); }
        catch (e2) { throw new Error('Koneksi printer terputus'); }
      }
    },
    // Printer Windows: struk dibuka di iframe tersembunyi lalu langsung print
    // (tanpa dialog kalau Chrome/Edge dibuka lewat buka-kasir.bat)
    printViaBrowser(url) {
      const f = document.createElement('iframe');
      f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
      f.src = url + (url.includes('?') ? '&' : '?') + 'w=' + (P.config().width === 32 ? 58 : 80);
      document.body.appendChild(f);
      setTimeout(() => f.remove(), 60000);
    },
    // Android + printer Bluetooth: kirim struk (ESC/POS) ke aplikasi RawBT lewat intent.
    // PENTING: scheme dan package harus huruf kecil semua (nama package Android peka huruf besar/kecil).
    rawbtUrl(d) {
      const bytes = P.escpos(d, P.config().width);
      let bin = '';
      bytes.forEach(b => { bin += String.fromCharCode(b); });
      return 'intent:base64,' + btoa(bin) + '#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;end;';
    },
    async printRawBT(d) {
      await P.attachLogo(d);
      window.location.href = P.rawbtUrl(d);
    },
    sampleReceipt() {
      return { shop: window.SHOP_NAME || 'Toko', address: 'TES CETAK PRINTER', phone: '', invoice: 'TEST-0001',
        date: new Date().toLocaleString('id-ID'), cashier: '-', logo: window.SHOP_LOGO || null,
        items: [{ name: 'Kaos Contoh', size: 'L', qty: 1, price: 85000 }],
        subtotal: 85000, discount: 0, total: 85000, paid: 100000, change: 15000, method: 'cash' };
    },
    escpos(d, W) {
      const enc = new TextEncoder(), out = [], n = x => Number(x).toLocaleString('id-ID');
      const raw = (...b) => out.push(new Uint8Array(b)), txt = s => out.push(enc.encode(s + '\n'));
      const line = (l, r) => { l = String(l); r = String(r); txt(l.slice(0, Math.max(W - r.length - 1, 1)) + ' '.repeat(Math.max(W - l.length - r.length, 1)) + r); };
      raw(0x1B, 0x40);

      // Logo (di tengah). Dikirim per 128 baris supaya aman di printer kecil.
      if (d.logoBits) {
        const lb = d.logoBits;
        raw(0x1B, 0x61, 1);
        for (let y = 0; y < lb.h; y += 128) {
          const rows = Math.min(128, lb.h - y);
          raw(0x1D, 0x76, 0x30, 0x00, lb.bpr & 255, lb.bpr >> 8, rows & 255, rows >> 8);
          out.push(lb.data.slice(y * lb.bpr, (y + rows) * lb.bpr));
        }
        txt('');
      }

      raw(0x1B, 0x61, 1); raw(0x1B, 0x45, 1); txt(d.shop); raw(0x1B, 0x45, 0);
      if (d.address) txt(d.address); if (d.phone) txt(d.phone);
      raw(0x1B, 0x61, 0); txt('-'.repeat(W));

      // Judul khusus pesanan custom
      if (d.title) {
        raw(0x1B, 0x61, 1); raw(0x1B, 0x45, 1); txt(d.title); raw(0x1B, 0x45, 0); raw(0x1B, 0x61, 0);
        txt('-'.repeat(W));
      }

      txt(d.invoice); txt(d.date + '  ' + d.cashier);
      if (d.customer) txt('Pelanggan: ' + d.customer);
      if (d.deadline) txt('Estimasi : ' + d.deadline);
      txt('-'.repeat(W));

      d.items.forEach(i => { txt(i.name + ' (' + i.size + ')'); line(i.qty + ' x ' + n(i.price), n(i.qty * i.price)); });
      txt('-'.repeat(W));
      line('Subtotal', n(d.subtotal));
      if (d.discount) line('Diskon', '-' + n(d.discount));
      raw(0x1B, 0x45, 1); line('TOTAL', n(d.total)); raw(0x1B, 0x45, 0);

      if (d.payments) {
        // Pesanan custom: rincian DP/cicilan dan sisa tagihan
        d.payments.forEach(p => line(p.label, n(p.amount)));
        raw(0x1B, 0x45, 1); line('SISA', n(d.remaining)); raw(0x1B, 0x45, 0);
      } else {
        line('Bayar (' + d.method + ')', n(d.paid)); line('Kembali', n(d.change));
        if (d.ref) txt('Ref: ' + d.ref);
      }
      txt('-'.repeat(W));

      raw(0x1B, 0x61, 1);
      if (d.title) {
        if (d.footer) txt(d.footer);
        txt('Simpan struk ini untuk');
        txt('pengambilan barang');
      } else {
        txt('Terima kasih sudah belanja'); txt('di ' + d.shop);
      }
      raw(0x1B, 0x64, 4);
      // pemotong kertas dilewati: printer kecil biasanya tanpa auto cutter
      const all = new Uint8Array(out.reduce((s, a) => s + a.length, 0)); let o = 0;
      out.forEach(a => { all.set(a, o); o += a.length; });
      return all;
    },
  };

  if (supported()) navigator.serial.addEventListener('disconnect', e => { if (onDisc) onDisc(e); });
  window.NSPrinter = P;
})();