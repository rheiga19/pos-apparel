<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    protected $guarded = [];
    protected $casts = ['date' => 'date', 'validated_at' => 'datetime'];

    public const STATUS = ['draft' => 'Menunggu validasi', 'validated' => 'Sudah masuk stok', 'cancelled' => 'Dibatalkan'];

    public function items() { return $this->hasMany(PurchaseItem::class); }
    public function creator() { return $this->belongsTo(User::class, 'user_id'); }
    public function validator() { return $this->belongsTo(User::class, 'validated_by'); }
    public function getIsDraftAttribute(): bool { return $this->status === 'draft'; }
}
