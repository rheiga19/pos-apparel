<x-app-layout>
<x-slot name="header">{{ $user->exists ? 'Ubah pengguna' : 'Tambah pengguna' }}</x-slot>
<div class="row">
  <div class="col-12 col-lg-8 col-xl-6">
  <div class="card">
  <div class="card-header"><h4>{{ $user->exists ? 'Ubah pengguna' : 'Tambah pengguna' }}</h4></div>
  <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card-body">
    @csrf @if($user->exists) @method('PUT') @endif
    <div class="form-group"><label>Nama</label><input name="name" value="{{ old('name', $user->name) }}" required class="form-control"></div>
    <div class="form-group"><label>Email</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required class="form-control"></div>
    <div class="form-group"><label>Role</label>
      <select name="role" class="form-control">
        @foreach(['kasir' => 'Kasir', 'admin' => 'Admin', 'superadmin' => 'Super Admin'] as $k => $l)
          <option value="{{ $k }}" @selected(old('role', $user->role ?? 'kasir') === $k)>{{ $l }}</option>
        @endforeach
      </select></div>
    <div class="form-group"><label>Password {{ $user->exists ? '(kosongkan jika tidak diganti)' : '' }}</label>
      <input type="password" name="password" {{ $user->exists ? '' : 'required' }} class="form-control"></div>
    <button type="submit" class="btn btn-primary">Simpan</button>
  </form>
  </div>
  </div>
</div>
</x-app-layout>
