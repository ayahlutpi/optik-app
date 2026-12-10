<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use App\Observers\PurchaseOrderItemObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

#[ObservedBy([PurchaseOrderItemObserver::class])]

class PurchaseOrderItem extends Model
{
    protected $guarded = [];
    public function product() { return $this->belongsTo(Product::class); }
}