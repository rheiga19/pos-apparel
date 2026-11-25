<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Variant extends Model
{
    protected $guarded = [];

    public function product() { return $this->belongsTo(Product::class); }

    // "Kaos Polos / Hitam / L" (warna dilewati kalau kosong)
    public function getLabelAttribute(): string
    {
        return $this->product->name.($this->color !== '' && $this->color !== null ? ' / '.$this->color : '').' / '.$this->size;
    }

    public static function normSize(string $s): string
    {
        $s = trim($s);
        return preg_match('/^[a-z0-9]{1,4}$/i', $s) ? strtoupper($s) : ucwords(strtolower($s));
    }

    public static function normColor(?string $c): string
    {
        return mb_convert_case(trim(preg_replace('/\s+/', ' ', (string) $c)), MB_CASE_TITLE);
    }

    public static function exists3(int $productId, string $size, string $color): bool
    {
        return static::where('product_id', $productId)
            ->whereRaw('LOWER(size) = ?', [mb_strtolower(trim($size))])
            ->whereRaw('LOWER(color) = ?', [mb_strtolower(trim($color))])->exists();
    }
}
