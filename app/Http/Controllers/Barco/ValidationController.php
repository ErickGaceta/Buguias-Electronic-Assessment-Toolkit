<?php

namespace App\Http\Controllers\Barco;

use App\Enums\ObstructionType;
use App\Http\Controllers\Controller;
use App\Models\AssessmentPeriod;
use App\Models\Barangay;
use App\Models\BarcoInspection;
use App\Services\BarcoAssessmentService;
use App\Services\BarcoInspectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ValidationController extends Controller
{
    public function index(): Response
    {
        $period = AssessmentPeriod::current();

        $inspected = BarcoInspection::with('assessment')
            ->whereHas('assessment', fn ($q) => $q->where('assessment_period_id', $period->id))
            ->get()
            ->keyBy(fn ($i) => $i->assessment->barangay_id);

        return Inertia::render('barco/validation/Index', [
            'period' => $period->period_name,
            'barangays' => Barangay::orderBy('barangay_name')->get()->map(fn ($b) => [
                'id' => $b->id,
                'name' => $b->barangay_name,
                'inspected_at' => $inspected->get($b->id)?->inspected_at?->toDateTimeString(),
            ]),
        ]);
    }

    public function show(Barangay $barangay, BarcoAssessmentService $service): Response
    {
        $period = AssessmentPeriod::current();
        $assessment = $service->forBarangay($barangay, $period);
        $inspection = BarcoInspection::with('findings')->where('assessment_id', $assessment->id)->first();

        return Inertia::render('barco/validation/Show', [
            'barangay' => ['id' => $barangay->id, 'name' => $barangay->barangay_name],
            'period' => $period->period_name,
            'summary' => $service->summary($assessment),
            'types' => collect(ObstructionType::cases())
                ->map(fn ($t) => ['value' => $t->value, 'label' => $t->label()]),
            'remarks' => $inspection?->remarks,
            'findings' => $inspection?->findings->map(fn ($f) => [
                'obstruction_type' => $f->obstruction_type->value,
                'location' => $f->location,
            ])->values() ?? [],
        ]);
    }

    public function scores(Request $request, Barangay $barangay, BarcoAssessmentService $service): RedirectResponse
    {
        $data = $request->validate([
            'scores' => ['required', 'array'],
            'scores.*.result_id' => ['required', 'integer'],
            'scores.*.score' => ['nullable', 'numeric', 'min:0'],
            'scores.*.remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $assessment = $service->forBarangay($barangay, AssessmentPeriod::current());
        $service->recordManualScores($assessment, $data['scores']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Scores saved.']);

        return back();
    }

    public function participation(Request $request, Barangay $barangay, BarcoAssessmentService $service): RedirectResponse
    {
        $data = $request->validate([
            'months' => ['required', 'array', 'size:3'],
            'months.*.year' => ['required', 'integer'],
            'months.*.month' => ['required', 'integer', 'between:1,12'],
            'months.*.total_officials' => ['required', 'integer', 'min:0'],
            'months.*.participants' => ['required', 'integer', 'min:0'],
        ]);

        $assessment = $service->forBarangay($barangay, AssessmentPeriod::current());
        $service->recordParticipation($assessment, $data['months']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Participation saved.']);

        return back();
    }

    public function store(
        Request $request,
        Barangay $barangay,
        BarcoAssessmentService $assessments,
        BarcoInspectionService $inspections,
    ): RedirectResponse {
        $data = $request->validate([
            'remarks' => ['nullable', 'string', 'max:2000'],
            'findings' => ['array'],
            'findings.*.obstruction_type' => ['required', Rule::enum(ObstructionType::class)],
            'findings.*.location' => ['nullable', 'string', 'max:255'],
        ]);

        $assessment = $assessments->forBarangay($barangay, AssessmentPeriod::current());

        $inspections->record(
            $assessment,
            $request->user(),
            $data['remarks'] ?? null,
            $data['findings'] ?? [],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Inspection saved.']);

        return to_route('barco.validation.show', $barangay);
    }
}