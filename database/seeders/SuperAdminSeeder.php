<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;
// Hanya membuat 1 akun super admin (tanpa produk contoh). Ganti password setelah login pertama.
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'owner@orizadigitalprinting.test'], ['name' => 'Owner Oriza Digital Printing', 'role' => 'superadmin', 'password' => 'password']);
    }
}
