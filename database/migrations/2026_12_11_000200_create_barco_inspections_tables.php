<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barco_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->unique()->constrained('assessments')->restrictOnDelete();
            $table->foreignId('inspected_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('inspected_at');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('barco_inspection_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barco_inspection_id')->constrained('barco_inspections')->cascadeOnDelete();
            $table->string('obstruction_type');
            $table->string('location')->nullable();
            $table->string('google_drive_file_id')->nullable(); // geo-tagged photo, wired in next slice
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barco_inspection_findings');
        Schema::dropIfExists('barco_inspections');
    }
};