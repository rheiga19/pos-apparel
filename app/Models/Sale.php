<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $guarded = [];
    protected $casts = ['confirmed_at' => 'datetime', 'voided_at' => 'datetime'];

    public const METHODS = ['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'];
    public const STATUS = ['paid' => 'Lunas', 'pending' => 'Menunggu pembayaran', 'void' => 'Dibatalkan'];

    public function items() { return $this->hasMany(SaleItem::class); }
    public function cashier() { return $this->belongsTo(User::class, 'user_id'); }
}
