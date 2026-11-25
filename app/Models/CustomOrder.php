<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CustomOrder extends Model
{
    protected $guarded = [];
    protected $casts = ['sizes' => 'array', 'players' => 'array', 'items' => 'array', 'deadline' => 'date'];
    public function payments() { return $this->hasMany(OrderPayment::class); }
    public function cashier() { return $this->belongsTo(User::class, 'user_id'); }
    public function getPaidAttribute() { return $this->payments->sum('amount'); }
    public function getRemainingAttribute() { return max($this->total - $this->paid, 0); }
    public function getIsPaidAttribute() { return $this->remaining === 0; }
}