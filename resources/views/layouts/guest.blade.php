<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  @php $fav = \App\Support\Brand::logo(); @endphp
  @if($fav)<link rel="icon" href="{{ asset($fav) }}"><link rel="apple-touch-icon" href="{{ asset($fav) }}">@endif
  <title>{{ config('app.name') }}</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="stylesheet" href="{{ asset('vendor/stisla/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/stisla/css/font-awesome.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/stisla/css/components.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/stisla/css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/stisla/css/custom-app.css') }}?v={{ filemtime(public_path('vendor/stisla/css/custom-app.css')) }}">
  <style>
    body { background:#f4f6f9; }
    .login-brand { margin:40px 0; text-align:center; }
    .login-brand img { max-height:64px; }
    .card-primary { border-top:2px solid #14213D; }
    .btn-primary { background:#14213D; border-color:#14213D; }
    .btn-primary:hover, .btn-primary:focus { background:#20345d; border-color:#20345d; }
    [x-cloak] { display:none !important; }
  </style>
</head>
<body>
  <div id="app">
    <section class="section">
      <div class="container mt-5">
        <div class="row">
          <div class="col-12 col-sm-8 offset-sm-2 col-md-6 offset-md-3 col-lg-6 offset-lg-3 col-xl-4 offset-xl-4">
            <div class="login-brand">
              @include('partials.logo', ['height' => 64, 'onDark' => false, 'textClass' => 'h4 font-weight-bold d-block mt-3'])
            </div>
            <div class="card card-primary">
              <div class="card-body">
                {{ $slot }}
              </div>
            </div>
            <div class="simple-footer text-center text-muted mt-3">
              <span>&copy; {{ date('Y') }} {{ \App\Support\Brand::shop() }}</span>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
  <script src="{{ asset('vendor/stisla/js/jquery.min.js') }}"></script>
  <script src="{{ asset('vendor/stisla/js/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('vendor/stisla/js/scripts.js') }}?v={{ filemtime(public_path('vendor/stisla/js/scripts.js')) }}"></script>
</body>
</html>
