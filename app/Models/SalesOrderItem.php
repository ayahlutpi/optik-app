<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Observers\SalesOrderItemObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

#[ObservedBy([SalesOrderItemObserver::class])]
class SalesOrderItem extends Model
{
    protected $guarded = [];

    public function product() 
    { 
        return $this->belongsTo(Product::class); 
    }
}