<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\AssessmentIndicator;
use App\Models\AssessmentPeriod;
use App\Models\AssessmentResult;
use App\Models\MonthlySubmission;
use Carbon\CarbonImmutable;
use App\Models\Barangay;
use Illuminate\Support\Facades\DB;

class BarcoAssessmentService
{
    public function forBarangay(Barangay $barangay, AssessmentPeriod $period): Assessment
    {
        return DB::transaction(function () use ($barangay, $period) {
            $assessment = Assessment::firstOrCreate(
                [
                    'barangay_id' => $barangay->id,
                    'assessment_period_id' => $period->id,
                    'assessment_name' => 'BaRCO',
                ],
                ['module' => 'barco', 'status' => 'pending'],
            );

            $missing = AssessmentIndicator::where('module', 'barco')
                ->whereNotIn('id', $assessment->results()->pluck('assessment_indicator_id'))
                ->pluck('id')
                ->map(fn ($id) => ['assessment_indicator_id' => $id, 'status' => 'Not Assessed']);

            $assessment->results()->createMany($missing->all());

            $this->computeAutoScores($assessment, $barangay, $period);

            return $assessment;
        });
    }

    public function computeAutoScores(Assessment $assessment, Barangay $barangay, AssessmentPeriod $period): void
    {
        $start = CarbonImmutable::parse($period->start_date)->startOfMonth();

        $submissions = MonthlySubmission::where('barangay_id', $barangay->id)
            ->where('report_type', 'BaRCO')
            ->whereNotNull('submitted_at')
            ->get()
            ->keyBy(fn ($s) => $s->report_year.'-'.$s->report_month);

        $monthly = 0.0;
        $timeliness = 0.0;

        foreach (range(0, 2) as $offset) {
            $month = $start->addMonths($offset);
            $submission = $submissions->get($month->year.'-'.$month->month);

            if (! $submission) {
                continue;
            }

            $monthly += 5;

            // Due on the 20th of the month after the report month
            $due = $month->addMonth()->day(20)->endOfDay();

            if ($submission->submitted_at <= $due) {
                $timeliness += 1;
            } elseif (! $period->validation_date || $submission->submitted_at < $period->validation_date) {
                $timeliness += 0.5;
            }
        }

        $this->setScore($assessment, 'auto_monthly', $monthly);
        $this->setScore($assessment, 'auto_timeliness', $timeliness);
    }

    private function setScore(Assessment $assessment, string $method, float $score): void
    {
        AssessmentResult::where('assessment_id', $assessment->id)
            ->whereHas('indicator', fn ($q) => $q->where('scoring_method', $method))
            ->update(['score' => $score]);
    }
}