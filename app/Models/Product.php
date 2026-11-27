<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;
    
    // Mengizinkan semua kolom diisi
    protected $guarded = []; 

    // Relasi ke Kategori
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Relasi ke Satuan
    public function unit()
    {
        return $this->belongsTo(Unit::class, 'base_unit_id');
    }
}