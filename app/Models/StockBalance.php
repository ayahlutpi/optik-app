<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockBalance extends Model
{
    protected $guarded = [];

    // Relasi ke tabel Products
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Relasi ke tabel Branches
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}