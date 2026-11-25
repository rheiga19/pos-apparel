@php
    $u = auth()->user();
    $ic = [
        'pos' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h3"/>',
        'orders' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/>',
        'stock' => '<path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7M12 11v10"/>',
        'buy' => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M3 4h2l2.5 11h11L21 7H6"/>',
        'report' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'printer' => '<path d="M7 9V3h10v6"/><rect x="4" y="9" width="16" height="8" rx="1.5"/><rect x="7" y="14" width="10" height="7"/>',
        'cash' => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/>',
        'tag' => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><path d="M7 7h.01"/>',
        'users' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
    ];
    $links = [['pos.index', 'Kasir', 'pos.*', 'pos'], ['stock.index', 'Stok Barang', 'stock.*', 'stock'], ['pricelist.index', 'Daftar Harga', 'pricelist.*', 'tag'], ['orders.index', 'Pesanan Custom', 'orders.*', 'orders'], ['printer.index', 'Printer', 'printer.*', 'printer']];
    if ($u->isAdmin()) {
        $links[] = ['purchases.index', 'Belanja', 'purchases.*', 'buy'];
        $links[] = ['reports.index', 'Laporan', 'reports.*', 'report'];
        $links[] = ['cash.index', 'Kas Harian', 'cash.*', 'cash'];
        $links[] = ['settings.payment', 'Pembayaran', 'settings.*', 'buy'];
    }
    if ($u->isSuper()) $links[] = ['users.index', 'Pengguna', 'users.*', 'users'];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  {{-- LOGO IKON TAB / LAYAR UTAMA TABLET: otomatis memakai public/images/logo.* (lihat app/Support/Brand.php) --}}
  @php $fav = \App\Support\Brand::logo(); @endphp
  @if($fav)<link rel="icon" href="{{ asset($fav) }}"><link rel="apple-touch-icon" href="{{ asset($fav) }}">@endif
  <script>window.SHOP_NAME = @js(\App\Support\Brand::shop());</script>
  <title>{{ config('app.name') }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Bricolage+Grotesque:wght@600;700&display=swap" rel="stylesheet">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <style>
    :root { --ink:#14213D; --accent:#E4572E; --paper:#F4F2EC; --line:#E7E3DA; }
    body { font-family: Inter, ui-sans-serif, system-ui, 'Segoe UI', sans-serif; background: var(--paper); color: var(--ink); }
    .brand { font-family: 'Bricolage Grotesque', Inter, sans-serif; }
    [x-cloak] { display: none !important; }
    input:focus, select:focus, textarea:focus { --tw-ring-color: var(--accent) !important; border-color: var(--accent) !important; }
    main .border { border-color: var(--line); }
    main .rounded-xl.border, main .rounded-2xl.border { box-shadow: 0 1px 2px rgba(20,33,61,.05); }
    main table thead th { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #7a7f8c; font-weight: 600; background: #FBFAF7; }
    main table tbody tr:hover { background: #FBFAF7; }
    main h1 { font-family: 'Bricolage Grotesque', Inter, sans-serif; letter-spacing: -.01em; }
  </style>
</head>
<body class="antialiased" x-data="{ nav:false }">

  {{-- Sidebar desktop --}}
  <aside class="hidden lg:flex fixed inset-y-0 left-0 w-64 flex-col bg-[#14213D] text-white">
    <div class="px-5 h-16 flex items-center gap-2 border-b border-white/10" style="min-width:0">
      {{-- LOGO MENU SAMPING (latar gelap): pakai public/images/logo-light.png atau logo.png --}}
      @include('partials.logo', ['height' => 34, 'onDark' => true, 'textClass' => 'brand font-bold tracking-tight text-base'])
    </div>
    <nav class="flex-1 p-3 space-y-1 overflow-y-auto">
      @foreach($links as [$route, $label, $pattern, $icon])
        <a href="{{ route($route) }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium {{ request()->routeIs($pattern) ? 'bg-[#E4572E] text-white shadow' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
          <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $ic[$icon] !!}</svg>{{ $label }}
        </a>
      @endforeach
    </nav>
    <div class="p-3 border-t border-white/10">
      <div class="px-3 py-2 text-sm"><div class="font-medium">{{ $u->name }}</div><div class="text-xs text-white/60 capitalize">{{ $u->role }}</div></div>
      <a href="{{ route('profile.edit') }}" class="block px-3 py-1.5 text-xs text-white/60 hover:text-white">Profil dan password</a>
      <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full text-left px-3 py-1.5 text-xs text-white/60 hover:text-white">Keluar</button></form>
    </div>
  </aside>

  {{-- Bar atas mobile --}}
  <header class="lg:hidden sticky top-0 z-40 bg-[#14213D] text-white flex items-center justify-between px-4 h-14">
    {{-- LOGO BAR ATAS (HP/tablet): sama dengan logo menu samping --}}
    <div class="flex items-center gap-2" style="min-width:0">@include('partials.logo', ['height' => 28, 'onDark' => true, 'textClass' => 'brand font-bold text-base'])</div>
    <button @click="nav=!nav" class="px-3 py-1.5 rounded-lg border border-white/30 text-sm">Menu</button>
  </header>
  <div x-show="nav" x-cloak @click.outside="nav=false" class="lg:hidden fixed top-14 inset-x-0 z-40 bg-[#14213D] text-white p-3 space-y-1 shadow-xl">
    @foreach($links as [$route, $label, $pattern, $icon])
      <a href="{{ route($route) }}" class="block px-3 py-2.5 rounded-xl text-sm {{ request()->routeIs($pattern) ? 'bg-[#E4572E]' : 'bg-white/5' }}">{{ $label }}</a>
    @endforeach
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full text-left px-3 py-2.5 rounded-xl text-sm bg-white/5">Keluar ({{ $u->name }})</button></form>
  </div>

  <main class="lg:pl-64 min-h-screen">
    @if(session('ok'))
      <div class="max-w-7xl mx-auto px-4 pt-4"><div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-2 text-sm">{{ session('ok') }}</div></div>
    @endif
    @if($errors->any())
      <div class="max-w-7xl mx-auto px-4 pt-4"><div class="rounded-xl bg-red-50 border border-red-200 text-red-800 px-4 py-2 text-sm">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
    @endif
    {{ $slot }}
  </main>
</body>
</html>
