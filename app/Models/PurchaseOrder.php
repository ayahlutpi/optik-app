<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    protected $guarded = [];
    public function items() { return $this->hasMany(PurchaseOrderItem::class); }
    public function branch() { return $this->belongsTo(Branch::class); }

    public function purchases() 
    { 
        return $this->hasMany(Purchase::class); 
    }
}