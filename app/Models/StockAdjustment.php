<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    protected $guarded = [];
    public function items() { return $this->hasMany(StockAdjustmentItem::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
}