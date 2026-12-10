<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use App\Observers\SaleItemObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

#[ObservedBy([SaleItemObserver::class])]

class SaleItem extends Model
{
    protected $guarded = [];

    public function product() {
        return $this->belongsTo(Product::class);
    }
}