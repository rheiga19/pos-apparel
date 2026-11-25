<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    public static function val(string $key, $default = null)
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }

    // Data pembayaran toko untuk ditampilkan di kasir (QRIS, rekening)
    public static function payment(): array
    {
        try {
            $img = static::val('qris_image');
            return [
                'qris_image_url' => $img ? asset('storage/'.$img) : null,
                'bank_name' => (string) static::val('bank_name', ''),
                'bank_account' => (string) static::val('bank_account', ''),
                'bank_holder' => (string) static::val('bank_holder', ''),
                'unique_code' => static::val('transfer_unique_code', '1') === '1',
            ];
        } catch (\Throwable $e) {
            return ['qris_image_url' => null, 'bank_name' => '', 'bank_account' => '', 'bank_holder' => '', 'unique_code' => false];
        }
    }
}
