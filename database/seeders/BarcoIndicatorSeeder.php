<?php

namespace Database\Seeders;

use App\Models\AssessmentIndicator;
use Illuminate\Database\Seeder;

class BarcoIndicatorSeeder extends Seeder
{
    public function run(): void
    {
        $indicators = [
            [
                'indicator_name' => 'On-Site Road Inspection',
                'indicator_description' => 'CVATT ground validation of barangay roads, streets, and alleys. 1 point deducted per type of obstruction found (e.g., illegally parked vehicles, sidewalk vendors, protruding gates/houses, indiscriminate signage). Geo-tagged/dated photos required as proof of clean or cluttered roads.',
                'max_points' => 50,
                'scoring_method' => 'deduction',
            ],
            [
                'indicator_name' => 'Monthly Submissions (Annex C)',
                'indicator_description' => '5 points for each of the three monthly reports submitted during the quarter.',
                'max_points' => 15,
                'scoring_method' => 'auto_monthly',
            ],
            [
                'indicator_name' => 'Timeliness of Monthly Reports',
                'indicator_description' => '1 point per monthly report submitted on or before the 20th of the month; 0.5 if late but before the validation date; 0 if unsubmitted.',
                'max_points' => 3,
                'scoring_method' => 'auto_timeliness',
            ],
            [
                'indicator_name' => 'Referral System',
                'indicator_description' => 'Photocopy of a logbook showing obstructions outside barangay jurisdiction were referred to proper authorities and acknowledged.',
                'max_points' => 2,
                'scoring_method' => 'manual',
            ],
            [
                'indicator_name' => 'Road-Clearing Ordinance / Executive Order',
                'indicator_description' => 'Active barangay road-clearing ordinance or EO.',
                'max_points' => 10,
                'scoring_method' => 'manual',
            ],
            [
                'indicator_name' => 'Leadership Participation',
                'indicator_description' => 'Documentation showing active participation of the Punong Barangay, Sangguniang Barangay, SK Officials, and Barangay Tanods during operations.',
                'max_points' => 20,
                'scoring_method' => 'manual',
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