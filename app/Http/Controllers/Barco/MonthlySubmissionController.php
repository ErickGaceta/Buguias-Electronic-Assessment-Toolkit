<?php

namespace App\Http\Controllers\Barco;

use App\Http\Controllers\Controller;
use App\Models\AssessmentPeriod;
use App\Models\Barangay;
use App\Models\MonthlySubmission;
use App\Models\MonthlySubmissionEvidence;
use App\Services\BarcoAssessmentService;
use App\Services\GoogleDriveService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MonthlySubmissionController extends Controller
{
    private const TYPE = 'BaRCO';

    public function index(Request $request): Response
    {
        $barangay = $this->barangay($request);
        $period = AssessmentPeriod::current();

        $months = collect($this->quarterMonths($period))->map(function (CarbonImmutable $m) use ($barangay) {
            $s = MonthlySubmission::with('evidence')
                ->where($this->key($barangay, $m->year, $m->month))
                ->first();

            return [
                'year' => $m->year,
                'month' => $m->month,
                'label' => $m->format('F Y'),
                'due' => $m->addMonth()->day(20)->toDateString(),
                'status' => $s?->status ?? 'draft',
                'submitted_at' => $s?->submitted_at?->toDateTimeString(),
                'evidence' => $s?->evidence->map(fn ($e) => [
                    'id' => $e->id,
                    'name' => $e->evidence_name,
                    'filename' => $e->original_filename,
                ])->values() ?? [],
            ];
        })->values();

        return Inertia::render('barco/Submissions', [
            'period' => $period->period_name,
            'months' => $months,
        ]);
    }

    public function store(Request $request, int $year, int $month, GoogleDriveService $drive): RedirectResponse
    {
        $barangay = $this->barangay($request);
        $this->assertInQuarter($year, $month);

        $data = $request->validate([
            'evidence_name' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);

        $submission = MonthlySubmission::firstOrCreate(
            $this->key($barangay, $year, $month),
            ['status' => 'draft'],
        );

        abort_if($submission->status === 'submitted', 403, 'This report was already submitted.');

        $file = $request->file('file');

        $driveId = $drive->upload($file, sprintf(
            '%s_%d-%02d_%s',
            Str::slug($barangay->barangay_name),
            $year,
            $month,
            $file->getClientOriginalName(),
        ));

        $submission->evidence()->create([
            'evidence_name' => $data['evidence_name'],
            'original_filename' => $file->getClientOriginalName(),
            'google_drive_file_id' => $driveId,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Document uploaded.']);

        return back();
    }

    public function destroy(Request $request, MonthlySubmissionEvidence $evidence, GoogleDriveService $drive): RedirectResponse
    {
        $barangay = $this->barangay($request);
        $submission = $evidence->submission;

        abort_unless($submission->barangay_id === $barangay->id, 403);
        abort_if($submission->status === 'submitted', 403, 'Submitted reports cannot be edited.');

        $driveId = $evidence->google_drive_file_id;
        $evidence->delete();
        $drive->delete($driveId);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Document removed.']);

        return back();
    }

    public function submit(Request $request, int $year, int $month, BarcoAssessmentService $assessments): RedirectResponse
    {
        $barangay = $this->barangay($request);
        $this->assertInQuarter($year, $month);

        $submission = MonthlySubmission::with('evidence')
            ->where($this->key($barangay, $year, $month))
            ->first();

        if (! $submission || $submission->evidence->isEmpty()) {
            throw ValidationException::withMessages([
                'submit' => 'Upload at least one document before submitting.',
            ]);
        }

        abort_if($submission->status === 'submitted', 403, 'Already submitted.');

        $submission->update(['status' => 'submitted', 'submitted_at' => now()]);

        // Recompute Annex C + timeliness scores
        $assessments->forBarangay($barangay, AssessmentPeriod::current());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Monthly report submitted.']);

        return back();
    }

    private function barangay(Request $request): Barangay
    {
        abort_if(! $request->user()->barangay_id, 403, 'Your account is not linked to a barangay.');

        return $request->user()->barangay;
    }

    /** @return array<string, mixed> */
    private function key(Barangay $barangay, int $year, int $month): array
    {
        return [
            'barangay_id' => $barangay->id,
            'report_type' => self::TYPE,
            'report_month' => $month,
            'report_year' => $year,
        ];
    }

    /** @return CarbonImmutable[] */
    private function quarterMonths(AssessmentPeriod $period): array
    {
        $start = CarbonImmutable::parse($period->start_date)->startOfMonth();

        return [$start, $start->addMonth(), $start->addMonths(2)];
    }

    private function assertInQuarter(int $year, int $month): void
    {
        abort_unless(
            collect($this->quarterMonths(AssessmentPeriod::current()))
                ->contains(fn ($m) => $m->year === $year && $m->month === $month),
            404,
        );
    }
}