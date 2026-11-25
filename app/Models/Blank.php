<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Blank extends Model
{
    protected $guarded = [];

    // Cari polos tanpa peduli huruf besar/kecil ("Kaos Polos Hitam" = "kaos polos hitam")
    public static function lookup(string $name, string $size, bool $lock = false): ?self
    {
        $q = static::whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])
            ->whereRaw('LOWER(size) = ?', [mb_strtolower(trim($size))]);
        if ($lock) $q->lockForUpdate();
        return $q->first();
    }

    // Pakai yang sudah ada, atau buat baru dengan penulisan rapi (spasi dan ukuran)
    public static function resolve(string $name, string $size): self
    {
        $found = static::lookup($name, $size);
        if ($found) return $found;
        $name = trim(preg_replace('/\s+/', ' ', $name));
        $size = trim($size);
        $size = preg_match('/^[a-z0-9]{1,4}$/i', $size) ? strtoupper($size) : ucwords(strtolower($size));
        return static::create(['name' => $name, 'size' => $size]);
    }
}
