<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 50)->unique();
            $table->string('barcode', 50)->nullable()->unique();
            $table->string('name', 150);
            
            // Relasi ke tabel categories dan units
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->enum('type', ['barang', 'jasa']);
            $table->foreignId('base_unit_id')->constrained('units');
            
            // Harga dan Pajak
            $table->decimal('tax_percent', 5, 2)->default(0);
            $table->decimal('default_cogs', 15, 2)->default(0); // Harga Pokok
            $table->decimal('sell_price', 15, 2)->default(0);   // Harga Jual
            
            $table->string('image_path')->nullable();
            $table->text('description')->nullable();
            $table->decimal('min_stock', 15, 3)->default(0);
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};