<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  {{-- LOGO IKON TAB: otomatis memakai public/images/logo.* --}}
  @php $fav = \App\Support\Brand::logo(); @endphp
  @if($fav)<link rel="icon" href="{{ asset($fav) }}"><link rel="apple-touch-icon" href="{{ asset($fav) }}">@endif
  <title>{{ config('app.name') }}</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Bricolage+Grotesque:wght@700&display=swap" rel="stylesheet">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <style>
    body { font-family: Inter, ui-sans-serif, system-ui, sans-serif; }
    input:focus { --tw-ring-color:#E4572E !important; border-color:#E4572E !important; }
  </style>
</head>
<body class="min-h-screen bg-[#14213D] flex items-center justify-center p-4">
  <div class="w-full max-w-sm">
    <div class="flex flex-col items-center text-white mb-6 text-center">
      {{-- LOGO HALAMAN LOGIN (latar gelap): pakai public/images/logo-light.png atau logo.png --}}
      @include('partials.logo', ['height' => 64, 'onDark' => true, 'textClass' => 'text-3xl font-bold'])
      <div class="text-sm text-white/60 mt-2">Kasir dan stok toko</div>
    </div>
    <div class="bg-white rounded-2xl p-6 shadow-2xl">{{ $slot }}</div>
  </div>
</body>
</html>
