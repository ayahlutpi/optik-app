<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->enum('journal_type', ['umum', 'penyesuaian', 'penutup', 'koreksi', 'otomatis'])
                  ->default('umum')
                  ->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->dropColumn('journal_type');
        });
    }
};