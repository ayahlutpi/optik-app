<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class SalesOrder extends Model
{
    protected $guarded = [];
    public function sales() 
    { 
        return $this->hasOne(Sale::class); 
    }
    
    public function items() { return $this->hasMany(SalesOrderItem::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
}