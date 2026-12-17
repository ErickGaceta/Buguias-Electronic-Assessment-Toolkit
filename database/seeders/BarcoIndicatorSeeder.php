<?php

namespace Database\Seeders;

use App\Models\AssessmentIndicator;
use Illuminate\Database\Seeder;

class BarcoIndicatorSeeder extends Seeder
{
    public function run(): void
    {
        // Keep existing results/evidence: rename the old 10-pt row instead of orphaning it
        AssessmentIndicator::where('module', 'barco')
            ->where('indicator_name', 'Road-Clearing Ordinance / Executive Order')
            ->update(['indicator_name' => 'Road-Clearing Ordinance']);

        $indicators = [
            [
                'component' => 'road_clearing',
                'indicator_name' => 'On-Site Road Inspection',
                'indicator_description' => 'Type/s of obstruction found. 1 point deducted per obstruction. Geo-tagged/dated photos required.',
                'max_points' => 50,
                'scoring_method' => 'deduction',
            ],
            [
                'component' => 'policy',
                'indicator_name' => 'Road-Clearing Ordinance',
                'indicator_description' => 'Barangay has enacted ordinance/s related to road clearing in accordance with SP/SB ordinance.',
                'max_points' => 5,
                'scoring_method' => 'manual',
            ],
            [
                'component' => 'policy',
                'indicator_name' => 'Barangay Policies and Strategies',
                'indicator_description' => 'Barangay has formulated its own policies and/or strategies in the conduct of road clearing operations.',
                'max_points' => 5,
                'scoring_method' => 'manual',
            ],
            [
                'component' => 'report_referral',
                'indicator_name' => 'Monthly Submissions (Annex C)',
                'indicator_description' => 'Barangay has submitted three (3) monthly reports in the quarter to the DILG FO. 5 points per report.',
                'max_points' => 15,
                'scoring_method' => 'auto_monthly',
            ],
            [
                'component' => 'report_referral',
                'indicator_name' => 'Referral System',
                'indicator_description' => 'Barangay has reported and/or referred road obstructions or violations outside its jurisdiction/management to the proper authorities for immediate and appropriate action.',
                'max_points' => 2,
                'scoring_method' => 'manual',
            ],
            [
                'component' => 'report_referral',
                'indicator_name' => 'Timeliness of Monthly Reports',
                'indicator_description' => 'Timely submission of the monthly BaRCO report on or before the 20th. 1 point per report; 0.5 if late.',
                'max_points' => 3,
                'scoring_method' => 'auto_timeliness',
            ],
            [
                'component' => 'leadership',
                'indicator_name' => 'Leadership Participation',
                'indicator_description' => 'Participation of Barangay Officials, SK Officials and Barangay Tanods during the monthly BaRCO. Monthly score = (b / a) x 20; total = (Month 1 + Month 2 + Month 3) / 3.',
                'max_points' => 20,
                'scoring_method' => 'participation',
            ],
        ];

        foreach ($indicators as $i => $data) {
            AssessmentIndicator::updateOrCreate(
                ['module' => 'barco', 'indicator_name' => $data['indicator_name']],
                [...$data, 'sort_order' => $i + 1],
            );
        }
    }
}