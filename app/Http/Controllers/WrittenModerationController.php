<?php

namespace App\Http\Controllers;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Services\WrittenMarkSummary;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class WrittenModerationController
{
    public function index(Request $request, Tenant $tenant)
    {
        $canModerate = $this->canModerate($request);
        $batches = $this->batches($request, $tenant);
        $reviews = ExamRun::where('tenant_id', $tenant->id)
            ->whereNotNull('report->written_moderation->revision')
            ->when(! $canModerate, fn ($query) => $query->whereIn('report->academic_batch_id', $batches->pluck('id')))
            ->latest('id')->paginate(25, ['id', 'title', 'batch']);

        return $this->screen($tenant, compact('canModerate', 'reviews', 'batches'));
    }

    public function show(Request $request, Tenant $tenant, int $run)
    {
        $review = $this->review($request, $tenant, $run);
        $written = $review->report['written_moderation'];
        $locked = DB::table('exam_result_publications')->where('exam_run_id', $run)->exists();
        $canModerate = $this->canModerate($request);
        $evidence = DB::table('written_evidence')->where('exam_run_id', $run)->orderBy('id')
            ->get(['id', 'kind', 'filename', 'bytes', 'created_at']);

        return $this->screen($tenant, [
            'review' => $review, 'locked' => $locked, 'canModerate' => $canModerate, 'evidence' => $evidence,
            'data' => $written['data'], 'summary' => $written['summary'],
        ]);
    }

    public function uploadEvidence(Request $request, Tenant $tenant, int $run)
    {
        $this->review($request, $tenant, $run);
        $data = $request->validate(['kind' => 'required|in:answer-script,rubric,faculty-review',
            'pdf' => 'required|file|mimes:pdf|extensions:pdf|max:5120']);
        $pdf = $data['pdf']->get();
        if (!str_starts_with($pdf, '%PDF-')) {
            throw ValidationException::withMessages(['pdf' => 'Upload a valid PDF document.']);
        }
        $checksum = hash('sha256', $pdf);
        $filename = mb_substr(basename(str_replace('\\', '/', $data['pdf']->getClientOriginalName())), 0, 160);

        $id = DB::transaction(function () use ($request, $tenant, $run, $data, $pdf, $checksum, $filename) {
            $this->review($request, $tenant, $run, lock: true);
            abort_if(DB::table('exam_result_publications')->where('exam_run_id', $run)->exists(), 409);
            $query = DB::table('written_evidence')->where('exam_run_id', $run);
            $existing = (clone $query)->where('kind', $data['kind'])->where('checksum', $checksum)->value('id');
            if ($existing) return $existing;
            if ($query->count() >= 5) {
                throw ValidationException::withMessages(['pdf' => 'This review already has five evidence files.']);
            }

            return DB::table('written_evidence')->insertGetId([
                'exam_run_id' => $run, 'uploaded_by' => $request->user()->id, 'kind' => $data['kind'],
                'filename' => $filename, 'checksum' => $checksum, 'bytes' => strlen($pdf),
                'encrypted_pdf' => Crypt::encryptString($pdf), 'created_at' => now(),
            ]);
        }, 3);

        return redirect()->route('tenant.exams.written.show', [$tenant, $run])
            ->with('status', "Evidence E$id is ready to cite in your review.");
    }

    public function downloadEvidence(Request $request, Tenant $tenant, int $run, int $evidence)
    {
        $this->review($request, $tenant, $run);
        $record = DB::table('written_evidence')->where('exam_run_id', $run)->where('id', $evidence)->first();
        abort_unless($record, 404);
        $pdf = Crypt::decryptString($record->encrypted_pdf);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="written-evidence-'.$evidence.'.pdf"',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadReport(Request $request, Tenant $tenant, int $run)
    {
        $review = $this->review($request, $tenant, $run);
        $written = $review->report['written_moderation'];
        $published = DB::table('exam_result_publications')->where('exam_run_id', $run)->exists();
        $pdf = new Dompdf(new Options([
            'isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false,
            'defaultFont' => 'DejaVu Sans',
        ]));
        $pdf->loadHtml(view('exams.written-faculty-pdf', compact('tenant', 'review', 'written', 'published'))->render(), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="written-review-'.$run.'.pdf"',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function review(Request $request, Tenant $tenant, int $run, bool $lock = false): ExamRun
    {
        $admin = $this->canModerate($request);
        $batches = $admin ? null : $this->batches($request, $tenant);
        $review = ExamRun::where('tenant_id', $tenant->id)
            ->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($run);
        abort_unless($review->isWrittenReview(), 404);
        if (!$admin) {
            abort_unless($batches->contains('id', $review->report['academic_batch_id'] ?? null), 404);
        }

        return $review;
    }

    private function batches(Request $request, Tenant $tenant)
    {
        $membership = $request->attributes->get('tenantMembership');
        $admin = $this->canModerate($request);
        abort_unless($admin || in_array($membership->role, ['faculty', 'teacher'], true), 403);

        return DB::table('academic_batches')->join('branches', 'branches.id', '=', 'academic_batches.branch_id')
            ->where('branches.tenant_id', $tenant->id)->where('branches.active', true)
            ->when(!$admin, fn ($query) => $query->whereIn('branches.id', $membership->branches()->select('branches.id')))
            ->orderBy('branches.name')->orderByDesc('academic_year')->orderBy('academic_batches.name')
            ->get(['academic_batches.id', 'academic_batches.name', 'academic_year', 'branches.name as branch_name']);
    }

    private function canModerate(Request $request): bool
    {
        return in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin'], true);
    }

    public function preview(Request $request, Tenant $tenant, WrittenMarkSummary $ledger)
    {
        $this->authorizeExam($request);
        $data = $request->validate([
            'action' => 'sometimes|in:preview,save',
            'review_id' => 'nullable|integer|min:1',
            'revision' => 'nullable|uuid',
            'academic_batch_id' => 'required_if:action,save|nullable|integer|min:1',
            'roll' => 'required_if:action,save|nullable|string|max:40',
            'reference' => 'required|string|max:120',
            'paper_version' => 'required|string|max:80',
            'rubric_version' => 'required|string|max:80',
            'maximum' => 'required|string|max:16',
            'rubric_approved' => 'sometimes|accepted',
            'paper_hold' => 'nullable|string|max:500',
            'sections' => 'required|array|max:12',
            'sections.*' => 'array:code,maximum,hold',
            'sections.*.code' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{1,12}\z/', 'distinct:ignore_case'],
            'sections.*.maximum' => 'required|string|max:16',
            'sections.*.hold' => 'nullable|string|max:500',
            'items' => 'required|array|max:100',
            'items.*' => 'array:section,question,maximum,status,award,evidence,reason,worked_solution',
            'items.*.section' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{1,12}\z/'],
            'items.*.question' => ['required', 'string', 'regex:/\A[A-Za-z0-9][A-Za-z0-9._-]{0,23}\z/'],
            'items.*.maximum' => 'required|string|max:16',
            'items.*.status' => 'required|in:confirmed,proposed,pending',
            'items.*.award' => 'nullable|string|max:16',
            'items.*.evidence' => 'nullable|string|max:500',
            'items.*.reason' => 'nullable|string|max:500',
            'items.*.worked_solution' => 'nullable|string|max:2000',
        ]);

        $maximum = $this->units($data['maximum'], 'maximum');
        $sections = [];
        foreach ($data['sections'] as $index => $section) {
            $sections[strtoupper($section['code'])] = [
                'maximum' => $this->units($section['maximum'], "sections.$index.maximum"),
                'items' => [],
                'hold' => $section['hold'] ?? null,
            ];
        }

        $awards = [];
        foreach ($data['items'] as $index => $item) {
            $section = strtoupper($item['section']);
            if (!isset($sections[$section])) {
                throw ValidationException::withMessages(["items.$index.section" => "Add section $section before assigning questions to it."]);
            }

            $question = strtoupper($item['question']);
            $id = "$section/$question";
            if (isset($awards[$id])) {
                throw ValidationException::withMessages(["items.$index.question" => "Question $id appears more than once."]);
            }

            $sections[$section]['items'][$id] = $this->units($item['maximum'], "items.$index.maximum");
            if ($item['status'] === 'pending') {
                if (isset($item['award'])) {
                    throw ValidationException::withMessages(["items.$index.award" => "Clear the award on pending question $id."]);
                }
                $awards[$id] = ['status' => 'pending', 'reason' => $item['reason'] ?? ''];

                continue;
            }

            if (!isset($item['award'], $item['evidence'])) {
                throw ValidationException::withMessages(["items.$index.award" => "Enter both marks and an evidence reference for $id."]);
            }
            $awards[$id] = [
                'status' => $item['status'],
                'units' => $this->units($item['award'], "items.$index.award"),
                'evidence' => $item['evidence'],
            ];
        }

        try {
            $summary = $ledger->summarize(
                $maximum, $sections, $awards, isset($data['rubric_approved']),
                isset($data['paper_hold']) ? [$data['paper_hold']] : [],
            );
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['items' => $exception->getMessage()]);
        }

        if (($data['action'] ?? null) === 'save') {
            $review = $this->saveReview($tenant, $data, $summary);

            $status = !isset($data['review_id']) && !$review->wasRecentlyCreated
                ? 'An existing review for this student and paper was opened.'
                : 'Written review saved.';

            return redirect()->route('tenant.exams.written.show', [$tenant, $review->id])->with('status', $status);
        }

        return $this->screen($tenant, compact('data', 'summary'));
    }

    private function screen(Tenant $tenant, array $view = [])
    {
        $batches = DB::table('academic_batches')
            ->join('branches', 'branches.id', '=', 'academic_batches.branch_id')
            ->where('branches.tenant_id', $tenant->id)->where('branches.active', true)
            ->orderBy('branches.name')->orderByDesc('academic_year')->orderBy('academic_batches.name')
            ->get(['academic_batches.id', 'academic_batches.name', 'academic_year', 'branches.name as branch_name']);

        return response()->view('exams.written-moderation', $view + compact('tenant', 'batches'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function saveReview(Tenant $tenant, array $data, array $summary): ExamRun
    {
        $student = DB::table('student_records')
            ->join('academic_batches', 'academic_batches.id', '=', 'student_records.academic_batch_id')
            ->join('branches', 'branches.id', '=', 'academic_batches.branch_id')
            ->where('branches.tenant_id', $tenant->id)->where('branches.active', true)
            ->where('academic_batches.id', $data['academic_batch_id'])->where('student_records.roll', $data['roll'])
            ->first(['student_records.id', 'student_records.roll', 'student_records.name', 'academic_batches.name as batch']);
        if (!$student) {
            throw ValidationException::withMessages(['roll' => 'Choose the enrolled student’s batch and roll number.']);
        }

        $reviewId = $data['review_id'] ?? null;
        $revision = $data['revision'] ?? null;
        unset($data['action'], $data['review_id'], $data['revision']);
        $report = [
            'academic_batch_id' => (int) $data['academic_batch_id'],
            'students' => [['student_record_id' => (int) $student->id, 'roll' => $student->roll, 'name' => $student->name]],
            'written_moderation' => ['revision' => (string) Str::uuid(), 'data' => $data, 'summary' => $summary],
        ];
        $title = $data['reference'];
        $batch = $student->batch;

        if ($reviewId === null) {
            $fingerprint = hash('sha256', json_encode([
                'written', $student->id, mb_strtolower($title), mb_strtolower($data['paper_version']),
            ], JSON_THROW_ON_ERROR));

            return ExamRun::firstOrCreate(['tenant_id' => $tenant->id, 'fingerprint' => $fingerprint], compact('title', 'batch', 'report'));
        }

        return DB::transaction(function () use ($tenant, $reviewId, $revision, $student, $title, $batch, $report) {
            $review = ExamRun::where('tenant_id', $tenant->id)->lockForUpdate()->findOrFail($reviewId);
            abort_unless($review->isWrittenReview(), 404);
            if ((int) $review->report['students'][0]['student_record_id'] !== (int) $student->id
                || $review->title !== $title
                || $review->report['written_moderation']['data']['paper_version'] !== $report['written_moderation']['data']['paper_version']
                || $review->report['written_moderation']['revision'] !== $revision
                || DB::table('exam_result_publications')->where('exam_run_id', $review->id)->exists()) {
                throw ValidationException::withMessages(['review' => 'The student, paper identity, revision, or publication status changed. Reopen the saved review before editing.']);
            }
            $review->update(compact('title', 'batch', 'report'));

            return $review;
        });
    }

    private function units(string $value, string $field): int
    {
        $scale = WrittenMarkSummary::UNITS_PER_MARK;
        if (preg_match('/\A([0-9]{1,4})(?:\.([0-9]{1,2}))?\z/', $value, $decimal)) {
            $denominator = isset($decimal[2]) ? 10 ** strlen($decimal[2]) : 1;
            $numerator = (int) $decimal[1] * $denominator + (int) ($decimal[2] ?? 0);
        } elseif (preg_match('/\A([0-9]{1,5})\/([1-9][0-9]?)\z/', $value, $fraction)) {
            $numerator = (int) $fraction[1];
            $denominator = (int) $fraction[2];
        } else {
            throw ValidationException::withMessages([$field => 'Use whole marks, a decimal such as 0.5, or a fraction such as 2/3.']);
        }

        if (($numerator * $scale) % $denominator !== 0) {
            throw ValidationException::withMessages([$field => 'Use a fraction that the mark scale can represent exactly, such as 1/2, 1/3 or 1/4.']);
        }

        return intdiv($numerator * $scale, $denominator);
    }

    private function authorizeExam(Request $request): void
    {
        abort_unless($this->canModerate($request), 403);
    }
}
