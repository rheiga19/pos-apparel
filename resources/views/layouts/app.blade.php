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
@php
    $pageTitle = [
        'pos.index' => 'Kasir',
        'pos.pending' => 'Menunggu Pembayaran',
        'stock.index' => 'Stok Barang',
        'stock.labels' => 'Label Barcode',
        'pricelist.index' => 'Daftar Harga',
        'orders.index' => 'Pesanan Custom',
        'orders.create' => 'Pesanan Custom Baru',
        'orders.show' => 'Detail Pesanan',
        'printer.index' => 'Pengaturan Printer',
        'purchases.index' => 'Belanja',
        'purchases.create' => 'Catat Belanja',
        'purchases.show' => 'Detail Belanja',
        'reports.index' => 'Laporan',
        'cash.index' => 'Kas Harian',
        'settings.payment' => 'Pengaturan Pembayaran',
        'users.index' => 'Pengguna',
        'users.create' => 'Tambah Pengguna',
        'users.edit' => 'Ubah Pengguna',
        'profile.edit' => 'Profil',
        'dashboard' => 'Dashboard',
    ];
    $resolvedPageTitle = 'Dashboard';
    foreach ($pageTitle as $routeName => $title) {
        if (request()->routeIs($routeName)) {
            $resolvedPageTitle = $title;
            break;
        }
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  @php $fav = \App\Support\Brand::logo(); @endphp
  @if($fav)<link rel="icon" href="{{ asset($fav) }}"><link rel="apple-touch-icon" href="{{ asset($fav) }}">@endif
  <script>window.SHOP_NAME = @js(\App\Support\Brand::shop());</script>
  <title>{{ isset($header) ? strip_tags($header->toHtml()) . ' - ' : '' }}{{ config('app.name') }}</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="stylesheet" href="{{ asset('vendor/stisla/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/stisla/css/font-awesome.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/stisla/css/components.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/stisla/css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/stisla/css/custom-app.css') }}?v={{ filemtime(public_path('vendor/stisla/css/custom-app.css')) }}">
  <style>
    :root { --ink:#14213D; --accent:#E4572E; --paper:#F4F2EC; --line:#E7E3DA; }
    body { background:#f4f6f9; color:var(--ink); }
    .navbar-bg, .main-sidebar .sidebar-menu li.active a { background:var(--ink); }
    .main-sidebar .sidebar-menu li a { color:#596c7e; }
    .main-sidebar .sidebar-menu li.active a { color:#fff; background:var(--ink); }
    .main-sidebar .sidebar-menu li a:hover { color:var(--accent); }
    .main-sidebar .sidebar-brand a { color:var(--ink); }
    .main-content { min-height:100vh; }
    .section-header h1 { color:var(--ink); }
    [x-cloak] { display:none !important; }
    .stisla-user-name { max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  </style>
  @stack('styles')
</head>
<body>
  <div id="app">
    <div class="main-wrapper">
      <div class="navbar-bg"></div>
      <nav class="navbar navbar-expand-lg main-navbar">
        <form class="form-inline mr-auto">
          <ul class="navbar-nav mr-3">
            <li><a href="#" data-toggle="sidebar" class="nav-link nav-link-lg collapse-btn"><i class="fa fa-bars"></i></a></li>
          </ul>
        </form>
        <ul class="navbar-nav navbar-right">
          <li class="dropdown">
            <a href="#" data-toggle="dropdown" class="nav-link dropdown-toggle nav-link-lg nav-link-user">
              <span class="user-avatar mr-1">{{ strtoupper(substr($u->name, 0, 1)) }}</span>
              <div class="d-sm-none d-lg-inline-block stisla-user-name">{{ $u->name }}</div>
            </a>
            <div class="dropdown-menu dropdown-menu-right">
              <a href="{{ route('profile.edit') }}" class="dropdown-item has-icon"><i class="fa fa-user"></i> Profil dan password</a>
              <div class="dropdown-divider"></div>
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="dropdown-item has-icon text-danger"><i class="fa fa-sign-out"></i> Keluar</button>
              </form>
            </div>
          </li>
        </ul>
      </nav>

      <div class="main-sidebar sidebar-style-2">
        <aside id="sidebar-wrapper">
          <div class="sidebar-brand">
            <a href="{{ route('pos.index') }}">
              @include('partials.logo', ['height' => 52, 'onDark' => false, 'textClass' => 'font-weight-bold'])
            </a>
          </div>
          <div class="sidebar-brand sidebar-brand-sm">
            <a href="{{ route('pos.index') }}">{{ strtoupper(substr(\App\Support\Brand::shop(), 0, 2)) }}</a>
          </div>
          <ul class="sidebar-menu">
            <li class="menu-header">Navigasi</li>
            @foreach($links as [$route, $label, $pattern, $icon])
              @php
                $icons = ['pos'=>'cart-plus','orders'=>'clipboard','stock'=>'archive','buy'=>'shopping-cart','report'=>'bar-chart','printer'=>'print','cash'=>'money','tag'=>'tag','users'=>'users'];
              @endphp
              <li class="{{ request()->routeIs($pattern) ? 'active' : '' }}">
                <a class="nav-link" href="{{ route($route) }}"><i class="fa fa-{{ $icons[$icon] ?? 'circle-o' }}"></i><span>{{ $label }}</span></a>
              </li>
            @endforeach
          </ul>
        </aside>
      </div>

      <div class="main-content">
        <section class="section">
          <div class="section-header"><h1>{!! isset($header) ? $header->toHtml() : e($resolvedPageTitle) !!}</h1></div>
          @if(session('ok'))
            <div class="alert alert-success alert-has-icon">
              <div class="alert-icon"><i class="fa fa-check-circle"></i></div>
              <div class="alert-body"><div class="alert-title">Berhasil</div>{{ session('ok') }}</div>
            </div>
          @endif
          @if(session('error'))
            <div class="alert alert-danger alert-has-icon">
              <div class="alert-icon"><i class="fa fa-exclamation-circle"></i></div>
              <div class="alert-body"><div class="alert-title">Gagal</div>{{ session('error') }}</div>
            </div>
          @endif
          @if($errors->any())
            <div class="alert alert-danger alert-has-icon">
              <div class="alert-icon"><i class="fa fa-exclamation-circle"></i></div>
              <div class="alert-body">
                <div class="alert-title">Periksa kembali</div>
                @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
              </div>
            </div>
          @endif
          {{ $slot }}
        </section>
      </div>
    </div>
  </div>
  <script src="{{ asset('vendor/stisla/js/jquery.min.js') }}"></script>
  <script src="{{ asset('vendor/stisla/js/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('vendor/stisla/js/jquery.nicescroll.min.js') }}"></script>
  <script src="{{ asset('vendor/stisla/js/scripts.js') }}?v={{ filemtime(public_path('vendor/stisla/js/scripts.js')) }}"></script>
  <script src="{{ asset('vendor/stisla/js/custom.js') }}"></script>
  @stack('scripts')
</body>
</html>
