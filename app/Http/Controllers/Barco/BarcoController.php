<?php

namespace App\Http\Controllers\Barco;

use App\Http\Controllers\Controller;
use App\Models\AssessmentPeriod;
use App\Services\BarcoAssessmentService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BarcoController extends Controller
{
    public function index(Request $request, BarcoAssessmentService $service): Response
    {
        $user = $request->user();

        abort_if(! $user->barangay_id, 403, 'Your account is not linked to a barangay.');

        $period = AssessmentPeriod::current();
        
        $assessment = $service->forBarangay($user->barangay, $period);

        $results = $assessment->results()
            ->with(['indicator', 'evidence'])
            ->get()
            ->sortBy('indicator.sort_order')
            ->values()
            ->map(fn ($r) => [
                'id' => $r->id,
                'indicator' => $r->indicator->indicator_name,
                'description' => $r->indicator->indicator_description,
                'status' => $r->status,
                'remarks' => $r->remarks,
                'evidence_count' => $r->evidence->count(),
                'accepted_count' => $r->evidence
                    ->filter(fn ($e) => $e->review_status->value === 'accepted')->count(),
                'max_points' => $r->indicator->max_points,
                'score' => $r->score,
            ]);

        return Inertia::render('barco/Index', [
            'period' => ['name' => $period->period_name],
            'summary' => $service->summary($assessment),
        ]);
    }
}