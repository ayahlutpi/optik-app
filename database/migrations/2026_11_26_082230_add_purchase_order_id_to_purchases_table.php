<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cek dulu, jika kolom belum ada, baru buat.
        // Jika sudah ada (karena dibuat manual), abaikan.
        if (!Schema::hasColumn('purchases', 'purchase_order_id')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('purchases', 'purchase_order_id')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->dropForeign(['purchase_order_id']);
                $table->dropColumn('purchase_order_id');
            });
        }
    }
};