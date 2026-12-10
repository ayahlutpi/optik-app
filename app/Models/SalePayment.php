<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Observers\SalePaymentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

#[ObservedBy([SalePaymentObserver::class])]
class SalePayment extends Model
{
    protected $guarded = [];

    public function sale() 
    { 
        return $this->belongsTo(Sale::class); 
    }
}