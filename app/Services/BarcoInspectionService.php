<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\BarcoInspection;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BarcoInspectionService
{
    /**
     * @param  array<int, array{obstruction_type: string, location?: ?string}>  $findings
     */
    public function record(Assessment $assessment, User $inspector, ?string $remarks, array $findings): BarcoInspection
    {
        return DB::transaction(function () use ($assessment, $inspector, $remarks, $findings) {
            $inspection = BarcoInspection::updateOrCreate(
                ['assessment_id' => $assessment->id],
                [
                    'inspected_by' => $inspector->id,
                    'inspected_at' => now(),
                    'remarks' => $remarks,
                ],
            );

            $inspection->findings()->delete();
            $inspection->findings()->createMany($findings);

            $result = $assessment->results()
                ->whereHas('indicator', fn ($q) => $q->where('scoring_method', 'deduction'))
                ->with('indicator')
                ->firstOrFail();

            $types = collect($findings)->pluck('obstruction_type')->unique()->count();

            $result->update([
                'score' => max(0, $result->indicator->max_points - $types),
                'status' => 'Assessed',
            ]);

            return $inspection;
        });
    }
}