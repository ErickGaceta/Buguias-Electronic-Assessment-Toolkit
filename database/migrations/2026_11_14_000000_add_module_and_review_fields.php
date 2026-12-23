<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_indicators', function (Blueprint $table) {
            $table->string('module')->default('barco')->after('id')->index();
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::table('assessments', function (Blueprint $table) {
            $table->string('module')->default('barco')->after('barangay_id')->index();
        });

        Schema::table('assessment_evidence', function (Blueprint $table) {
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assessment_evidence', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn('reviewed_at');
        });

        Schema::table('assessments', function (Blueprint $table) {
            $table->dropColumn('module');
        });

        Schema::table('assessment_indicators', function (Blueprint $table) {
            $table->dropColumn(['module', 'sort_order']);
        });
    }
};