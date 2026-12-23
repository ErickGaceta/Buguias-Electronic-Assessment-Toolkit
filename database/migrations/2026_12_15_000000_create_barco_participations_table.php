<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barco_participations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->unsignedSmallInteger('report_year');
            $table->unsignedSmallInteger('report_month');
            $table->unsignedInteger('total_officials');   // (a) BO + BSKO + Tanods
            $table->unsignedInteger('participants');      // (b) joined the monthly BaRCO
            $table->timestamps();

            $table->unique(['assessment_id', 'report_year', 'report_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barco_participations');
    }
};