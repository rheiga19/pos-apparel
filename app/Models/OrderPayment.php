<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OrderPayment extends Model {
    protected $guarded = [];
    public function order() { return $this->belongsTo(CustomOrder::class, 'custom_order_id'); }
}
