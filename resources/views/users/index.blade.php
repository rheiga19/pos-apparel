<x-app-layout>
<div class="max-w-4xl mx-auto p-4">
  <div class="flex justify-between items-center mb-4">
    <h1 class="text-xl font-semibold">Pengguna</h1>
    <a href="{{ route('users.create') }}" class="px-4 py-2 rounded-lg bg-[#E4572E] text-white text-sm">Tambah pengguna</a>
  </div>
  <div class="bg-white border rounded-xl overflow-x-auto">
    <table class="w-full text-sm">
      <thead><tr class="text-left text-neutral-500"><th class="px-4 py-2">Nama</th><th>Email</th><th>Role</th><th></th></tr></thead>
      <tbody>
        @foreach($users as $u)
          <tr class="border-t">
            <td class="px-4 py-2">{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->role }}</td>
            <td class="text-right pr-4 space-x-3">
              <a href="{{ route('users.edit', $u) }}" class="underline">Ubah</a>
              @if($u->id !== auth()->id())
                <form method="POST" action="{{ route('users.destroy', $u) }}" class="inline" onsubmit="return confirm('Hapus pengguna ini?')">@csrf @method('DELETE')<button class="text-[#E4572E] underline">Hapus</button></form>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
</x-app-layout>
