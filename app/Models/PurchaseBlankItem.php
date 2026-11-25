<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PurchaseBlankItem extends Model {
    protected $guarded = [];
    public function blank() { return $this->belongsTo(Blank::class); }
}
