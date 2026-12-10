<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hanya buat tabel jika belum ada
        if (!Schema::hasTable('medical_records')) {
            Schema::create('medical_records', function (Blueprint $table) {
                $table->id();
                $table->string('record_no', 30)->unique();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches');
                $table->foreignId('doctor_id')->constrained('users');
                $table->dateTime('visit_date');
                $table->text('chief_complaint')->nullable();
                $table->decimal('od_sphere', 5, 2)->nullable();
                $table->decimal('od_cylinder', 5, 2)->nullable();
                $table->integer('od_axis')->nullable();
                $table->decimal('od_add', 5, 2)->nullable();
                $table->decimal('od_pd', 5, 2)->nullable();
                $table->string('visual_acuity_od', 20)->nullable();
                $table->decimal('os_sphere', 5, 2)->nullable();
                $table->decimal('os_cylinder', 5, 2)->nullable();
                $table->integer('os_axis')->nullable();
                $table->decimal('os_add', 5, 2)->nullable();
                $table->decimal('os_pd', 5, 2)->nullable();
                $table->string('visual_acuity_os', 20)->nullable();
                $table->text('diagnosis')->nullable();
                $table->text('prescription')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_records');
    }
};