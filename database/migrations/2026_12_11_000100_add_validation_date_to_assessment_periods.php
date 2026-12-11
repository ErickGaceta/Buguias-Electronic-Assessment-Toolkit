<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_periods', function (Blueprint $table) {
            $table->date('validation_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assessment_periods', function (Blueprint $table) {
            $table->dropColumn('validation_date');
        });
    }
};