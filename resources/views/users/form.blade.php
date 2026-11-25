<x-app-layout>
<div class="max-w-lg mx-auto p-4">
  <h1 class="text-xl font-semibold mb-4">{{ $user->exists ? 'Ubah pengguna' : 'Tambah pengguna' }}</h1>
  <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="bg-white border rounded-xl p-4 space-y-3">
    @csrf @if($user->exists) @method('PUT') @endif
    <label class="block text-sm">Nama<input name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded border-neutral-300"></label>
    <label class="block text-sm">Email<input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded border-neutral-300"></label>
    <label class="block text-sm">Role
      <select name="role" class="w-full rounded border-neutral-300">
        @foreach(['kasir' => 'Kasir', 'admin' => 'Admin', 'superadmin' => 'Super Admin'] as $k => $l)
          <option value="{{ $k }}" @selected(old('role', $user->role ?? 'kasir') === $k)>{{ $l }}</option>
        @endforeach
      </select></label>
    <label class="block text-sm">Password {{ $user->exists ? '(kosongkan jika tidak diganti)' : '' }}
      <input type="password" name="password" {{ $user->exists ? '' : 'required' }} class="w-full rounded border-neutral-300"></label>
    <button class="px-5 py-2 rounded-lg bg-[#14213D] text-white">Simpan</button>
  </form>
</div>
</x-app-layout>
