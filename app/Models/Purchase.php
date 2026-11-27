<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    protected $guarded = [];

    public function items() 
    { 
        return $this->hasMany(PurchaseItem::class); 
    }
    
    public function branch() 
    { 
        return $this->belongsTo(Branch::class); 
    }

    public function purchaseOrder() 
    { 
        return $this->belongsTo(PurchaseOrder::class); 
    }
}