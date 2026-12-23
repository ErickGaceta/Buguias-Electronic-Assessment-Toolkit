<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_indicators', function (Blueprint $table) {
            $table->unsignedSmallInteger('max_points')->default(0);
            // deduction | auto_monthly | auto_timeliness | manual
            $table->string('scoring_method')->default('manual');
        });

        Schema::table('assessment_results', function (Blueprint $table) {
            $table->decimal('score', 5, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assessment_results', function (Blueprint $table) {
            $table->dropColumn('score');
        });

        Schema::table('assessment_indicators', function (Blueprint $table) {
            $table->dropColumn(['max_points', 'scoring_method']);
        });
    }
};