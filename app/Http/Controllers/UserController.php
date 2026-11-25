<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class UserController extends Controller
{
    public function index() { return view('users.index', ['users' => User::orderBy('role')->orderBy('name')->get()]); }
    public function create() { return view('users.form', ['user' => new User]); }

    public function store(Request $r)
    {
        User::create($r->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|unique:users',
            'role' => 'required|in:superadmin,admin,kasir', 'password' => 'required|min:8',
        ]));
        return redirect()->route('users.index')->with('ok', 'Pengguna dibuat');
    }

    public function edit(User $user) { return view('users.form', compact('user')); }

    public function update(Request $r, User $user)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100', 'email' => "required|email|unique:users,email,{$user->id}",
            'role' => 'required|in:superadmin,admin,kasir', 'password' => 'nullable|min:8',
        ]);
        if (empty($d['password'])) $d = Arr::except($d, 'password');
        abort_if($user->id === auth()->id() && $d['role'] !== 'superadmin', 422, 'Tidak bisa menurunkan role akun sendiri');
        $user->update($d);
        return redirect()->route('users.index')->with('ok', 'Pengguna diperbarui');
    }

    public function destroy(User $user)
    {
        abort_if($user->id === auth()->id(), 422, 'Tidak bisa menghapus akun sendiri');
        $user->delete();
        return back()->with('ok', 'Pengguna dihapus');
    }
}
