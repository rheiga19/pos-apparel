<x-app-layout>
<x-slot name="header">Pengguna</x-slot>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h4>Daftar Pengguna</h4>
    <a href="{{ route('users.create') }}" class="btn btn-primary">Tambah pengguna</a>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
    <table class="table table-striped mb-0">
      <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th class="text-right">Aksi</th></tr></thead>
      <tbody>
        @foreach($users as $u)
          <tr>
            <td>{{ $u->name }}</td><td>{{ $u->email }}</td><td><span class="badge badge-primary">{{ $u->role }}</span></td>
            <td class="text-right">
              <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-secondary">Ubah</a>
              @if($u->id !== auth()->id())
                <form method="POST" action="{{ route('users.destroy', $u) }}" class="d-inline" onsubmit="return confirm('Hapus pengguna ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Hapus</button></form>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
    </div>
  </div>
</div>
</x-app-layout>
