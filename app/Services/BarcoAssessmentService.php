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
use Illuminate\Validation\ValidationException;

class BarcoAssessmentService
{
    public const COMPONENTS = [
        'road_clearing' => ['numeral' => 'I', 'title' => 'Barangay Road Clearing Component (On-site)'],
        'policy' => ['numeral' => 'II', 'title' => 'Policy Component'],
        'report_referral' => ['numeral' => 'III', 'title' => 'Report and Referral Component'],
        'leadership' => ['numeral' => 'IV', 'title' => 'Leadership/Participation of Barangay Officials, SK Officials, and Barangay Tanods during the Monthly BaRCO'],
    ];

    /** @return array{components: array<int, array<string, mixed>>, total: float, max: int} */
    public function summary(Assessment $assessment): array
    {
        $assessment->loadMissing('period');

        $results = $assessment->results()
            ->with(['indicator', 'evidence'])
            ->get()
            ->sortBy('indicator.sort_order');

        $components = collect(self::COMPONENTS)->map(function ($meta, $key) use ($results) {
            $items = $results->filter(fn ($r) => $r->indicator->component === $key)->values();

            return [
                'key' => $key,
                'numeral' => $meta['numeral'],
                'title' => $meta['title'],
                'max_points' => (int) $items->sum(fn ($r) => $r->indicator->max_points),
                'score' => (float) $items->sum(fn ($r) => (float) $r->score),
                'indicators' => $items->map(fn ($r) => [
                    'id' => $r->id,
                    'name' => $r->indicator->indicator_name,
                    'description' => $r->indicator->indicator_description,
                    'scoring_method' => $r->indicator->scoring_method,
                    'max_points' => $r->indicator->max_points,
                    'score' => $r->score === null ? null : (float) $r->score,
                    'status' => $r->status,
                    'remarks' => $r->remarks,
                    'evidence' => $r->evidence->map(fn ($e) => [
                        'id' => $e->id,
                        'name' => $e->evidence_name,
                        'review_status' => $e->review_status->value,
                    ])->values(),
                ])->values(),
            ];
        })->values();

        return [
            'components' => $components->all(),
            'total' => (float) $components->sum('score'),
            'max' => (int) $components->sum('max_points'),
            'participation' => $this->participation($assessment),
        ];
    }

    /** @param array<int, array{result_id: int|string, score?: mixed, remarks?: ?string}> $scores */
    public function recordManualScores(Assessment $assessment, array $scores): void
    {
        DB::transaction(function () use ($assessment, $scores) {
            $results = $assessment->results()->with('indicator')->get()->keyBy('id');

            foreach ($scores as $i => $row) {
                $result = $results->get((int) $row['result_id']);

                if (! $result || $result->indicator->scoring_method !== 'manual') {
                    throw ValidationException::withMessages(["scores.$i.result_id" => 'Invalid indicator.']);
                }

                $score = $row['score'] ?? null;

                if ($score !== null && (float) $score > $result->indicator->max_points) {
                    throw ValidationException::withMessages([
                        "scores.$i.score" => "Maximum is {$result->indicator->max_points}.",
                    ]);
                }

                $result->update([
                    'score' => $score,
                    'remarks' => $row['remarks'] ?? null,
                    'status' => $score === null ? 'Not Assessed' : 'Assessed',
                ]);
            }
        });
    }

    /** @return array<int, array{year:int, month:int, label:string, total_officials:int, participants:int}> */
    public function participation(Assessment $assessment): array
    {
        $assessment->loadMissing('period');

        $start = CarbonImmutable::parse($assessment->period->start_date)->startOfMonth();
        $saved = $assessment->participations()->get()
            ->keyBy(fn ($p) => $p->report_year.'-'.$p->report_month);

        return collect(range(0, 2))->map(function ($offset) use ($start, $saved) {
            $m = $start->addMonths($offset);
            $p = $saved->get($m->year.'-'.$m->month);

            return [
                'year' => $m->year,
                'month' => $m->month,
                'label' => $m->format('F Y'),
                'total_officials' => $p?->total_officials ?? 0,
                'participants' => $p?->participants ?? 0,
            ];
        })->all();
    }

    /** @param array<int, array{year: int|string, month: int|string, total_officials: int|string, participants: int|string}> $months */
    public function recordParticipation(Assessment $assessment, array $months): void
    {
        DB::transaction(function () use ($assessment, $months) {
            $allowed = collect($this->participation($assessment))
                ->map(fn ($m) => $m['year'].'-'.$m['month']);

            foreach ($months as $i => $row) {
                if (! $allowed->contains((int) $row['year'].'-'.(int) $row['month'])) {
                    throw ValidationException::withMessages(["months.$i.month" => 'Month is outside this quarter.']);
                }

                $a = (int) $row['total_officials'];
                $b = (int) $row['participants'];

                if ($b > $a) {
                    throw ValidationException::withMessages([
                        "months.$i.participants" => 'Participants cannot exceed the total number of officials.',
                    ]);
                }

                $assessment->participations()->updateOrCreate(
                    ['report_year' => (int) $row['year'], 'report_month' => (int) $row['month']],
                    ['total_officials' => $a, 'participants' => $b],
                );
            }

            // Recompute from saved rows: sum of monthly scores / 3 (unsaved months count as 0)
            $total = collect($this->participation($assessment))
                ->sum(fn ($m) => $m['total_officials'] > 0
                    ? ($m['participants'] / $m['total_officials']) * 20
                    : 0);

            AssessmentResult::where('assessment_id', $assessment->id)
                ->whereHas('indicator', fn ($q) => $q->where('scoring_method', 'participation'))
                ->update(['score' => round($total / 3, 2), 'status' => 'Assessed']);
        });
    }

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