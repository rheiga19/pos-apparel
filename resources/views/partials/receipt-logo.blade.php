{{-- LOGO STRUK (printer lewat browser/Windows): otomatis memakai public/images/logo.png.
     Untuk printer thermal, logo hitam-putih dengan kontras tinggi hasilnya paling bagus.
     LOGO untuk struk ESC/POS (RawBT/Bluetooth) belum aktif: lihat catatan "LOGO" di public/js/printer.js. --}}
@php $rl = \App\Support\Brand::logo(); @endphp
@if($rl)<div class="c"><img src="{{ asset($rl) }}" alt="" style="max-width:44mm;max-height:18mm;filter:grayscale(1) contrast(1.6)"></div>@endif
