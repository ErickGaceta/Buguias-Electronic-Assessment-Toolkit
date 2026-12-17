<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_indicators', function (Blueprint $table) {
            $table->string('component')->nullable()->index();
        });

        $barco = DB::table('assessment_indicators')->where('module', 'barco');

        (clone $barco)->where('scoring_method', 'deduction')->update(['component' => 'road_clearing']);
        (clone $barco)->whereIn('scoring_method', ['auto_monthly', 'auto_timeliness'])->update(['component' => 'report_referral']);
        (clone $barco)->where('indicator_name', 'Referral System')->update(['component' => 'report_referral']);
        (clone $barco)->where('indicator_name', 'Road-Clearing Ordinance / Executive Order')->update(['component' => 'policy']);
        (clone $barco)->where('indicator_name', 'Leadership Participation')->update(['component' => 'leadership']);
    }

    public function down(): void
    {
        Schema::table('assessment_indicators', function (Blueprint $table) {
            $table->dropColumn('component');
        });
    }
};