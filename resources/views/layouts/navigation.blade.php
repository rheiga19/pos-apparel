@php
    $u = auth()->user();
    $links = [['pos.index', 'Kasir', 'pos.*'], ['orders.index', 'Pesanan Custom', 'orders.*']];
    if ($u->isAdmin()) {
        $links[] = ['stock.index', 'Stok', 'stock.*'];
        $links[] = ['purchases.index', 'Belanja', 'purchases.*'];
        $links[] = ['reports.index', 'Laporan', 'reports.*'];
    }
    if ($u->isSuper()) $links[] = ['users.index', 'Pengguna', 'users.*'];
@endphp
<nav x-data="{ open: false }" class="bg-[#14213D] text-white">
  <div class="max-w-7xl mx-auto px-4 flex items-center justify-between h-14">
    <div class="flex items-center gap-6">
      <a href="{{ route('pos.index') }}" class="font-bold tracking-wide text-lg">{{ config('app.name') }}</a>
      <div class="hidden md:flex gap-1">
        @foreach($links as [$route, $label, $pattern])
          <a href="{{ route($route) }}" class="px-3 py-1.5 rounded-md text-sm {{ request()->routeIs($pattern) ? 'bg-[#E4572E]' : 'hover:bg-white/10' }}">{{ $label }}</a>
        @endforeach
      </div>
    </div>
    <div class="hidden md:flex items-center gap-3 text-sm">
      <span class="opacity-80">{{ $u->name }} ({{ $u->role }})</span>
      <form method="POST" action="{{ route('logout') }}">@csrf
        <button class="px-3 py-1.5 rounded-md border border-white/30 hover:bg-white/10">Keluar</button>
      </form>
    </div>
    <button @click="open=!open" class="md:hidden px-2 py-1 border border-white/30 rounded">Menu</button>
  </div>
  <div x-show="open" x-cloak class="md:hidden px-4 pb-3 space-y-1">
    @foreach($links as [$route, $label, $pattern])
      <a href="{{ route($route) }}" class="block px-3 py-2 rounded-md text-sm {{ request()->routeIs($pattern) ? 'bg-[#E4572E]' : 'bg-white/5' }}">{{ $label }}</a>
    @endforeach
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full text-left px-3 py-2 text-sm bg-white/5 rounded-md">Keluar ({{ $u->name }})</button></form>
  </div>
</nav>
@if(session('ok'))
  <div class="max-w-7xl mx-auto px-4 mt-3"><div class="rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-2 text-sm">{{ session('ok') }}</div></div>
@endif
@if($errors->any())
  <div class="max-w-7xl mx-auto px-4 mt-3"><div class="rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-2 text-sm">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
@endif
