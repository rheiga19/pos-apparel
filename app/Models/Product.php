<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];

    // jenis stok: jual = barang display (dijual di kasir), polos = bahan cetak, sablon = sudah disablon
    public const KINDS = ['jual' => 'Display (dijual di kasir)', 'polos' => 'Polos (bahan cetak)', 'sablon' => 'Sudah disablon'];

    public function category() { return $this->belongsTo(Category::class); }
    public function variants() { return $this->hasMany(Variant::class); }
    public function getImageUrlAttribute(): ?string { return $this->image ? asset('storage/'.$this->image) : null; }
    public function getKindLabelAttribute(): string { return self::KINDS[$this->kind] ?? $this->kind; }
}
