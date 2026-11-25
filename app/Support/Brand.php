<?php

namespace App\Support;

/**
 * NAMA & LOGO TOKO (satu tempat)
 *
 * Nama   : ubah APP_NAME dan SHOP_NAME di file .env, lalu jalankan: php artisan config:clear
 *          (APP_NAME dipakai di menu samping, halaman login, judul tab; SHOP_NAME di struk dan invoice)
 *
 * LOGO   : taruh file di folder  public/images/  dengan nama:
 *            logo.png         -> logo utama (latar terang: struk, invoice, ikon tab)
 *            logo-light.png   -> versi terang/putih untuk LATAR GELAP (menu samping, halaman login).
 *                                Kalau tidak ada, logo.png yang dipakai.
 *          Format yang dikenali: png, svg, jpg, jpeg, webp (invoice PDF hanya png/jpg).
 *          Tidak perlu mengubah kode lain: logo muncul otomatis begitu file ada.
 */
class Brand
{
    public static function name(): string
    {
        return (string) config('app.name');
    }

    public static function shop(): string
    {
        return (string) (env('SHOP_NAME') ?: config('app.name'));
    }

    // Path relatif di folder public (misal "images/logo.png"), atau null kalau belum ada file.
    public static function logo(bool $onDark = false): ?string
    {
        $bases = $onDark ? ['logo-light', 'logo'] : ['logo'];
        foreach ($bases as $b) {
            foreach (['png', 'svg', 'jpg', 'jpeg', 'webp'] as $ext) {
                $p = "images/{$b}.{$ext}";
                if (file_exists(public_path($p))) return $p;
            }
        }
        return null;
    }

    // Untuk invoice PDF (DomPDF): gambar disisipkan langsung agar pasti terbaca.
    public static function logoDataUri(): ?string
    {
        foreach (['png', 'jpg', 'jpeg'] as $ext) {
            $f = public_path("images/logo.{$ext}");
            if (file_exists($f)) {
                return 'data:image/'.($ext === 'png' ? 'png' : 'jpeg').';base64,'.base64_encode(file_get_contents($f));
            }
        }
        return null;
    }
}
