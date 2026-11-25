<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public function payment()
    {
        return view('settings.payment', ['pay' => Setting::payment()]);
    }

    public function savePayment(Request $r)
    {
        $d = $r->validate([
            'bank_name' => 'nullable|string|max:60', 'bank_account' => 'nullable|string|max:40', 'bank_holder' => 'nullable|string|max:80',
            'qris_image' => 'nullable|image|max:4096', 'remove_qris' => 'nullable|boolean', 'transfer_unique_code' => 'nullable|boolean',
        ]);
        foreach (['bank_name', 'bank_account', 'bank_holder'] as $k) Setting::put($k, trim($d[$k] ?? ''));
        Setting::put('transfer_unique_code', $r->boolean('transfer_unique_code') ? '1' : '0');

        $old = Setting::val('qris_image');
        if ($r->hasFile('qris_image')) {
            $file = $r->file('qris_image');

            // Ekstensi selalu ditentukan sendiri: kalau ekstensi PHP "fileinfo" mati, store() menghasilkan
            // file tanpa ekstensi dan gambar tidak bisa ditampilkan.
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
            $ext = strtolower($file->getClientOriginalExtension());
            if (! in_array($ext, $allowed, true)) {
                $ext = strtolower((string) $file->guessExtension());
            }
            if (! in_array($ext, $allowed, true)) {
                $ext = 'png';
            }

            $path = $file->storeAs('settings', Str::random(40).'.'.$ext, 'public');   // file tidak diubah agar QR tetap terbaca
            if ($old) Storage::disk('public')->delete($old);
            Setting::put('qris_image', $path);
        } elseif ($r->boolean('remove_qris') && $old) {
            Storage::disk('public')->delete($old);
            Setting::put('qris_image', '');
        }
        return back()->with('ok', 'Pengaturan pembayaran disimpan.');
    }
}