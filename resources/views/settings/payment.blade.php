<x-app-layout>
<x-slot name="header">Pengaturan Pembayaran</x-slot>
@php
  $qrisUrl = $pay['qris_image_url'] ?? null;
  // Pakai alamat relatif (/storage/...) supaya gambar tetap tampil walau APP_URL di .env
  // berbeda dengan alamat yang dipakai membuka aplikasi (localhost, IP, domain, atau port lain).
  $qrisSrc = $qrisUrl;
  if ($qrisUrl) {
      $path = parse_url($qrisUrl, PHP_URL_PATH);
      if ($path && str_contains($path, '/storage/')) { $qrisSrc = $path; }
  }
@endphp
<div class="max-w-2xl mx-auto p-4 lg:p-6 space-y-5">
  <div>
    <h1 class="text-2xl font-bold">Pengaturan pembayaran</h1>
    <p class="text-sm text-neutral-600">Data QRIS dan rekening tampil di layar kasir. Nomor rekening juga dicantumkan pada invoice yang belum lunas.</p>
  </div>

  @if(session('ok'))<div class="p-3 rounded-xl bg-green-50 text-green-800 text-sm">{{ session('ok') }}</div>@endif
  @if($errors->any())<div class="p-3 rounded-xl bg-red-50 text-red-800 text-sm">{{ $errors->first() }}</div>@endif

  <form method="POST" action="{{ route('settings.payment.save') }}" enctype="multipart/form-data" class="bg-white border rounded-2xl p-4 space-y-6" x-data="{ preview: null }">
    @csrf

    <section class="space-y-2">
      <h2 class="font-semibold">QRIS toko</h2>
      <div class="flex flex-col sm:flex-row items-start gap-4">
        <div class="w-40 h-40 rounded-xl border bg-neutral-50 overflow-hidden flex items-center justify-center text-xs text-neutral-400 text-center shrink-0">
          {{-- Pratinjau file yang baru dipilih --}}
          <img x-show="preview" :src="preview" alt="Pratinjau QRIS" class="w-full h-full object-contain">

          {{-- Gambar yang sudah tersimpan --}}
          <div x-show="!preview" class="w-full h-full flex items-center justify-center">
            @if($qrisSrc)
              <img src="{{ $qrisSrc }}" alt="QRIS" class="w-full h-full object-contain"
                   onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
              <span style="display:none" class="px-2 text-red-600">Gambar tersimpan, tapi tidak bisa dimuat dari<br><span class="break-all">{{ $qrisSrc }}</span></span>
            @else
              <span class="px-2">Belum ada gambar QRIS</span>
            @endif
          </div>
        </div>
        <div class="min-w-0 w-full flex-1 space-y-2 text-sm sm:w-auto">
          <input type="file" name="qris_image" accept="image/*" @change="const f=$event.target.files[0]; preview = f ? URL.createObjectURL(f) : null">
          @if($qrisSrc)<label class="flex items-center gap-2"><input type="checkbox" name="remove_qris" value="1" class="rounded"> Hapus gambar QRIS</label>@endif
          <p class="text-xs text-neutral-500">Unggah gambar QRIS statis toko (unduh dari aplikasi merchant bank atau e-wallet Anda). Pelanggan mengetik nominal sendiri saat membayar.</p>
        </div>
      </div>
    </section>

    <section class="space-y-3">
      <h2 class="font-semibold">Rekening transfer</h2>
      <div class="grid sm:grid-cols-2 gap-3">
        <label class="text-sm">Nama bank<input name="bank_name" value="{{ old('bank_name', $pay['bank_name']) }}" class="w-full rounded-lg border-neutral-300" placeholder="BCA, BRI, Mandiri ..."></label>
        <label class="text-sm">Nomor rekening<input name="bank_account" value="{{ old('bank_account', $pay['bank_account']) }}" class="w-full rounded-lg border-neutral-300"></label>
        <label class="text-sm sm:col-span-2">Atas nama<input name="bank_holder" value="{{ old('bank_holder', $pay['bank_holder']) }}" class="w-full rounded-lg border-neutral-300"></label>
      </div>
    </section>

    <section class="space-y-1">
      <h2 class="font-semibold">Kode unik transfer</h2>
      <input type="hidden" name="transfer_unique_code" value="0">
      <label class="text-sm flex items-start gap-2"><input type="checkbox" name="transfer_unique_code" value="1" class="rounded mt-1" @checked($pay['unique_code'])>
        <span>Tambahkan kode unik 3 digit pada nominal transfer (contoh Rp 185.123), supaya mudah dicocokkan dengan mutasi rekening. Kelebihan kode unik dicatat terpisah di Kas Harian.</span></label>
    </section>

    <button class="px-5 py-2.5 rounded-xl bg-[#14213D] text-white font-medium">Simpan pengaturan</button>
  </form>
</div>
</x-app-layout>