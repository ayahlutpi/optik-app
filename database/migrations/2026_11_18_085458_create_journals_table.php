<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->string('journal_no', 30)->unique();
            $table->date('journal_date');
            $table->foreignId('branch_id')->constrained('branches');
            $table->string('source_type', 50); // Contoh: 'sales'
            $table->unsignedBigInteger('source_id')->nullable(); // ID dari tabel sales
            $table->string('description')->nullable();
            $table->decimal('total_debit', 15, 2)->default(0);
            $table->decimal('total_credit', 15, 2)->default(0);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('journals'); }
};