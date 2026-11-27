<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('branch_id')->constrained('branches');
            $table->decimal('qty_on_hand', 15, 3)->default(0);
            $table->decimal('avg_cost', 15, 4)->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'branch_id']); // 1 produk 1 cabang
        });
    }
    public function down(): void { Schema::dropIfExists('stock_balances'); }
};