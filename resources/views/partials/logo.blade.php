{{-- ============================== LOGO APLIKASI ==============================
  LOGO: taruh file logo Anda di  public/images/logo.png  (png/svg/jpg/webp).
  Untuk latar GELAP (menu samping dan halaman login) boleh tambah  public/images/logo-light.png  (versi putih/terang).
  Kalau file belum ada, tampil ikon printer + nama toko. Tidak perlu mengubah kode di sini.
  Parameter: height (tinggi px), onDark (true = pakai logo-light), textClass (gaya nama saat belum ada logo).
================================================================================ --}}
@php
    $h = $height ?? 36;
    $logoFile = \App\Support\Brand::logo($onDark ?? false);
@endphp
@if($logoFile)
  <img src="{{ asset($logoFile) }}" alt="{{ \App\Support\Brand::name() }}" style="height:{{ $h }}px;width:auto;max-width:100%;object-fit:contain">
@else
  <span style="display:inline-flex;align-items:center;gap:.5rem;min-width:0">
    <svg viewBox="0 0 24 24" style="width:{{ round($h * 0.7) }}px;height:{{ round($h * 0.7) }}px;color:#E4572E;flex:none" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 9V3h10v6"/><rect x="4" y="9" width="16" height="8" rx="1.5"/><rect x="7" y="14" width="10" height="7"/></svg>
    <span class="{{ $textClass ?? 'brand font-bold' }}" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ \App\Support\Brand::name() }}</span>
  </span>
@endif
