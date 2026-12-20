<x-app-layout>
<x-slot name="header">Pesanan Custom</x-slot>
@php $badge = ['baru'=>'bg-neutral-100 text-neutral-700','desain'=>'bg-amber-100 text-amber-800','produksi'=>'bg-sky-100 text-sky-800','selesai'=>'bg-emerald-100 text-emerald-800','diambil'=>'bg-neutral-800 text-white']; @endphp
<div class="max-w-7xl mx-auto p-4">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <h1 class="text-xl font-semibold">Pesanan custom (DTF / sablon)</h1>
    <a href="{{ route('orders.create') }}" class="px-4 py-2 rounded-lg bg-[#E4572E] text-white text-sm">Pesanan baru</a>
  </div>

  @if(session('success'))
    <div class="mb-3 px-4 py-2 rounded bg-emerald-50 text-emerald-800 text-sm border border-emerald-200">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="mb-3 px-4 py-2 rounded bg-red-50 text-red-800 text-sm border border-red-200">{{ session('error') }}</div>
  @endif

  <form method="GET" class="flex flex-col sm:flex-row gap-2 mb-3 text-sm">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama pelanggan atau nomor invoice" class="flex-1 min-w-0 rounded border-neutral-300">
    <select name="status" class="rounded border-neutral-300" onchange="this.form.submit()">
      <option value="">Semua status</option>
      @foreach(['baru','desain','produksi','selesai','diambil'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>@endforeach
    </select>
    <button class="px-4 rounded bg-[#14213D] text-white">Cari</button>
  </form>

  <div class="bg-white border rounded-xl overflow-x-auto">
    <table class="w-full text-sm">
      <thead>
        <tr class="text-left text-neutral-500">
          <th class="px-4 py-2">Invoice</th><th>Pelanggan</th><th>Produk</th><th>Qty</th><th>Total</th><th>Sisa</th><th>Deadline</th><th>Status</th>
          <th class="px-4 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse($orders as $o)
          <tr class="border-t hover:bg-neutral-50">
            <td class="px-4 py-2"><a href="{{ route('orders.show', $o) }}" class="underline">{{ $o->invoice }}</a></td>
            <td>{{ $o->customer_name }}</td><td>{{ $o->product }}</td><td>{{ $o->qty }}</td>
            <td>Rp {{ number_format($o->total, 0, ',', '.') }}</td>
            <td class="{{ $o->remaining ? 'text-[#E4572E]' : 'text-emerald-700' }}">{{ $o->remaining ? 'Rp '.number_format($o->remaining, 0, ',', '.') : 'Lunas' }}</td>
            <td>{{ $o->deadline?->format('d/m/Y') ?? '-' }}</td>
            <td><span class="px-2 py-0.5 rounded {{ $badge[$o->status] ?? 'bg-neutral-100 text-neutral-700' }}">{{ ucfirst($o->status) }}</span></td>
            <td class="px-4 text-right whitespace-nowrap">
              <form method="POST" action="{{ route('orders.destroy', $o) }}" class="inline"
                    onsubmit="return confirm('Hapus pesanan {{ $o->invoice }} atas nama {{ e($o->customer_name) }}? Data yang dihapus tidak bisa dikembalikan.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-3 py-1 rounded border border-red-300 text-red-700 hover:bg-red-50 text-xs">Hapus</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="9" class="px-4 py-6 text-neutral-500">Belum ada pesanan custom.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="mt-3">{{ $orders->links() }}</div>
</div>
</x-app-layout>