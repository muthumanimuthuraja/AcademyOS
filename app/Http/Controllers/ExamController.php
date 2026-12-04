<?php

namespace App\Http\Controllers;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Models\User;
use App\Services\EvalBeeResponseImport;
use App\Services\ExamScorer;
use App\Services\OmrReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamController
{
    private function authorizeExam(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin'], true), 403);
    }

    private function authorizeReport(Request $request, Tenant $tenant, ExamRun $exam): void
    {
        $membership = $request->attributes->get('tenantMembership');
        if (in_array($membership->role, ['owner', 'org_admin'], true)) {
            return;
        }
        abort_unless(in_array($membership->role, ['faculty', 'teacher'], true), 403);
        $batchId = $exam->report['academic_batch_id'] ?? null;
        abort_unless($batchId && DB::table('academic_batches as batches')
            ->join('branch_memberships as access', 'access.branch_id', '=', 'batches.branch_id')
            ->where('batches.id', $batchId)
            ->where('access.tenant_id', $tenant->id)
            ->where('access.tenant_membership_id', $membership->id)
            ->exists(), 403);
    }

    public function facultyResults(Request $request, Tenant $tenant)
    {
        $membership = $request->attributes->get('tenantMembership');
        abort_unless(in_array($membership->role, ['faculty', 'teacher'], true), 403);
        $batchIds = DB::table('academic_batches as batches')
            ->join('branch_memberships as access', 'access.branch_id', '=', 'batches.branch_id')
            ->where('access.tenant_id', $tenant->id)
            ->where('access.tenant_membership_id', $membership->id)
            ->pluck('batches.id');
        $runs = ExamRun::where('tenant_id', $tenant->id)
            ->whereIn('report->academic_batch_id', $batchIds)
            ->latest()->paginate(20);

        return view('exams.faculty-results', compact('tenant', 'runs'));
    }

    private function availableBatches(Tenant $tenant)
    {
        return DB::table('academic_batches')
            ->join('branches', 'branches.id', '=', 'academic_batches.branch_id')
            ->where('branches.tenant_id', $tenant->id)
            ->where('branches.active', true);
    }

    public function index(Request $request, Tenant $tenant)
    {
        $this->authorizeExam($request);
        $runs = ExamRun::where('tenant_id', $tenant->id)->latest()->paginate(20);

        $batches = $this->availableBatches($tenant)
            ->orderBy('branches.name')->orderByDesc('academic_year')->orderBy('academic_batches.name')
            ->get(['academic_batches.*', 'branches.name as branch_name']);

        $sittings = $this->availableBatches($tenant)
            ->join('exam_sittings', 'exam_sittings.academic_batch_id', '=', 'academic_batches.id')
            ->orderByDesc('exam_sittings.exam_date')->orderByDesc('exam_sittings.id')
            ->get(['exam_sittings.*', 'academic_batches.name as batch_name']);

        return view('exams.index', compact('tenant', 'runs', 'batches', 'sittings'));
    }

    public function store(Request $request, Tenant $tenant, ExamScorer $scorer, EvalBeeResponseImport $evalBee, OmrReview $omr)
    {
        $this->authorizeExam($request);
        $scheduled = $request->filled('exam_sitting_id');
        $manualRosterRule = ($scheduled || $request->filled('batch_id')) ? 'exclude' : 'required';
        $data = $request->validate([
            'title' => [$scheduled ? 'exclude' : 'required', 'string', 'max:120'], 'batch' => [$manualRosterRule, 'string', 'max:80'],
            'batch_id' => [$scheduled ? 'exclude' : 'nullable', 'integer'],
            'exam_sitting_id' => 'nullable|integer',
            'paper_set' => [$scheduled ? 'required' : 'nullable', 'string', 'max:24', 'regex:/\A[A-Za-z0-9][A-Za-z0-9_-]*\z/'],
            'key' => 'required|string|max:100000', 'roster' => [$manualRosterRule, 'string', 'max:100000'],
            'responses' => 'nullable|string|max:500000',
            'file' => 'nullable|file|mimes:csv,txt|max:488',
            'correct' => 'required|integer|min:1|max:20', 'wrong' => 'required|integer|min:-20|max:0',
            'skipped' => 'required|integer|min:-20|max:0', 'action' => 'required|in:preview,save',
        ]);
        if (!mb_check_encoding($data['key'], 'UTF-8')) {
            throw ValidationException::withMessages(['key' => 'Save the answer key as UTF-8.']);
        }
        $key = [];
        foreach ($scorer->rows($data['key']) as $line => $cells) {
            if (!in_array(count($cells), [2, 5], true) || !preg_match('/^[\pL\pN][\pL\pN .&-]{0,39}$/uD', $cells[0])
                || !preg_match('/^(?:[A-D]|-?\d{1,8}(?:\.\d{1,6})?)$/D', strtoupper($cells[1]))) {
                throw ValidationException::withMessages(['key' => "Invalid answer key at row $line."]);
            }
            $row = [$cells[0], strtoupper($cells[1])];
            if (count($cells) === 5) {
                $labels = array_slice($cells, 2);
                if (collect($labels)->contains(fn ($label) => $label === '' || mb_strlen($label) > 100)) {
                    throw ValidationException::withMessages(['key' => "Enter the syllabus, portion and topic at row $line. Use up to 100 characters per label."]);
                }
                $row[] = array_combine(['syllabus', 'portion', 'topic'], $labels);
            }
            $key[] = $row;
        }
        if (!$key || count($key) > 250) {
            throw ValidationException::withMessages(['key' => 'Enter between 1 and 250 questions.']);
        }
        $responses = $request->file('file')?->get() ?? ($data['responses'] ?? '');
        if (!mb_check_encoding($responses, 'UTF-8')) {
            throw ValidationException::withMessages(['responses' => 'Save the response sheet as CSV UTF-8.']);
        }
        $paperSet = isset($data['paper_set']) ? strtoupper($data['paper_set']) : null;
        $sitting = null;
        if ($scheduled) {
            $sitting = $this->availableBatches($tenant)
                ->join('exam_sittings', 'exam_sittings.academic_batch_id', '=', 'academic_batches.id')
                ->where('exam_sittings.id', $data['exam_sitting_id'])->first(['exam_sittings.*']) ?? abort(404);
            if (! in_array($paperSet, json_decode($sitting->paper_sets, true, flags: JSON_THROW_ON_ERROR), true)) {
                throw ValidationException::withMessages(['paper_set' => 'Choose a paper set defined for this scheduled exam.']);
            }
        }

        $scannerResponses = $omr->responses($responses, $key, $scorer)
            ?? $evalBee->normalize($responses, $key, $paperSet, $scorer);
        $responses = $scannerResponses ?? $responses;

        $batchId = $sitting->academic_batch_id ?? $data['batch_id'] ?? null;
        if ($batchId !== null) {
            $record = $this->availableBatches($tenant)->where('academic_batches.id', $batchId)
                ->first(['academic_batches.id', 'academic_batches.name']) ?? abort(404);
            $batch = $record->name;
            $roster = DB::table('student_records')->where('academic_batch_id', $record->id)
                ->orderBy('roll')->get(['id', 'roll', 'name']);
            if ($roster->isEmpty()) {
                throw ValidationException::withMessages(['batch_id' => 'Enroll at least one student in the selected batch.']);
            }
            if ($sitting) {
                $assignments = DB::table('exam_registrations')->where('exam_sitting_id', $sitting->id)
                    ->pluck('paper_set', 'student_record_id');
                $studentsByRoll = $roster->keyBy('roll');
                $errors = [];
                foreach ($scorer->rows($responses) as $line => $cells) {
                    $roll = $cells[0];
                    $candidate = $studentsByRoll->get($roll);
                    $assignedSet = $candidate ? $assignments->get($candidate->id) : null;
                    if ($assignedSet === null) {
                        $errors[] = "Response row $line: roll $roll is not registered for this exam.";
                    } elseif ($assignedSet !== $paperSet) {
                        $errors[] = "Response row $line: roll $roll is assigned to set $assignedSet, not $paperSet.";
                    }
                    if (count($errors) >= 20) {
                        break;
                    }
                }
                if ($errors) {
                    throw ValidationException::withMessages(['responses' => $errors]);
                }
            }
            $studentIdsByRoll = $roster->pluck('id', 'roll');
            $roster = $roster->map(fn ($student) => [$student->roll, $student->name])->all();
        } else {
            $batch = $data['batch'];
            $roster = $data['roster'];
        }

        $report = $scorer->score($key, $roster, $responses, [
            'correct' => (int) $data['correct'], 'wrong' => (int) $data['wrong'], 'skipped' => (int) $data['skipped'],
        ], acceptMultipleMarks: $scannerResponses !== null);
        $title = $sitting->title ?? $data['title'];
        if ($paperSet !== null) {
            $report['paper_set'] = $paperSet;
        }
        if ($sitting) {
            $report['exam_sitting_id'] = (int) $sitting->id;
            $report['exam_date'] = $sitting->exam_date;
        }
        if ($batchId !== null) {
            $report['academic_batch_id'] = (int) $batchId;
            foreach ($report['students'] as &$result) {
                $result['student_record_id'] = (int) $studentIdsByRoll->get($result['roll']);
            }
            unset($result);
        }
        if ($data['action'] === 'preview') {
            return view('exams.report', compact('tenant', 'title', 'batch', 'report'));
        }
        $fingerprint = hash('sha256', json_encode([$title, $batch, $report], JSON_THROW_ON_ERROR));
        $run = ExamRun::firstOrCreate(['tenant_id' => $tenant->id, 'fingerprint' => $fingerprint],
            compact('title', 'batch', 'report'));

        return redirect()->route('tenant.exams.show', [$tenant, $run->id]);
    }

    public function show(Request $request, Tenant $tenant, int $run)
    {
        $exam = ExamRun::where('tenant_id', $tenant->id)->findOrFail($run);
        $this->authorizeReport($request, $tenant, $exam);
        if ($exam->isWrittenReview()) {
            return redirect()->route('tenant.exams.written.show', [$tenant, $run]);
        }
        $title = $exam->title;
        $batch = $exam->batch;
        $report = $exam->report;

        return view('exams.report', compact('tenant', 'exam', 'title', 'batch', 'report'));
    }

    public function linkStudentAccount(Request $request, Tenant $tenant, int $run, int $student)
    {
        $this->authorizeExam($request);
        $exam = ExamRun::where('tenant_id', $tenant->id)->findOrFail($run);
        $studentRecordId = $exam->report['students'][$student]['student_record_id'] ?? abort(404);
        $batch = $this->availableBatches($tenant)->where('academic_batches.id', $exam->report['academic_batch_id'] ?? 0)
            ->first(['academic_batches.id']) ?? abort(404);
        abort_unless(DB::table('student_records')->where('id', $studentRecordId)
            ->where('academic_batch_id', $batch->id)->exists(), 404);

        $data = $request->validate([
            'student_email' => 'required|email|max:255',
            'identity_confirmed' => 'accepted',
        ]);
        $account = User::where('email', $data['student_email'])->whereNotNull('email_verified_at')->first();
        if (! $account) {
            throw ValidationException::withMessages(['student_email' => 'Use an existing account with a verified email address.']);
        }

        DB::table('student_account_links')->insertOrIgnore([
            'tenant_id' => $tenant->id,
            'student_record_id' => $studentRecordId,
            'user_id' => $account->id,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (! DB::table('student_account_links')->where('student_record_id', $studentRecordId)
            ->where('tenant_id', $tenant->id)->where('user_id', $account->id)->exists()) {
            throw ValidationException::withMessages(['student_email' => 'This student record already has a different account link.']);
        }

        return ($exam->isWrittenReview()
            ? redirect()->route('tenant.exams.written.show', [$tenant, $run])
            : redirect()->route('tenant.exams.student', [$tenant, $run, $student]))
            ->with('student_account_status', 'Student account verified and linked.');
    }

    public function publish(Request $request, Tenant $tenant, int $run, int $student)
    {
        $this->authorizeExam($request);
        return DB::transaction(function () use ($request, $tenant, $run, $student) {
            $exam = ExamRun::where('tenant_id', $tenant->id)->lockForUpdate()->findOrFail($run);
            if ($exam->isWrittenReview()) {
                $request->validate(['written_result_confirmed' => 'accepted']);
                if (!isset($exam->report['written_moderation']['summary']['eligible_total'])) {
                    throw ValidationException::withMessages(['publication' => 'Resolve all pending marks and confirm the rubric before publishing.']);
                }
            }
            $studentRecordId = $exam->report['students'][$student]['student_record_id'] ?? abort(404);
            $verified = DB::table('student_account_links as links')
                ->join('student_records', 'student_records.id', '=', 'links.student_record_id')
                ->join('academic_batches', 'academic_batches.id', '=', 'student_records.academic_batch_id')
                ->join('branches', 'branches.id', '=', 'academic_batches.branch_id')
                ->where('links.student_record_id', $studentRecordId)
                ->where('links.tenant_id', $tenant->id)
                ->where('branches.tenant_id', $tenant->id)
                ->where('academic_batches.id', $exam->report['academic_batch_id'] ?? 0)
                ->exists();

            if (! $verified) {
                throw ValidationException::withMessages(['publication' => 'Verify the student account before publishing.']);
            }

            DB::table('exam_result_publications')->insertOrIgnore([
                'exam_run_id' => $exam->id,
                'student_record_id' => $studentRecordId,
                'result_index' => $student,
                'published_by' => $request->user()->id,
                'published_at' => now(),
            ]);

            if ($exam->isWrittenReview()) {
                return redirect()->route('tenant.exams.written.show', [$tenant, $run])
                    ->with('status', 'Written result published to the linked student account.');
            }

            return redirect()->route('tenant.exams.student', [$tenant, $run, $student]);
        });
    }

    public function student(Request $request, Tenant $tenant, int $run, int $student)
    {
        $exam = ExamRun::where('tenant_id', $tenant->id)->findOrFail($run);
        $this->authorizeReport($request, $tenant, $exam);
        $result = $exam->report['students'][$student] ?? abort(404);

        if ($exam->isWrittenReview()) {
            return redirect()->route('tenant.exams.written.show', [$tenant, $run]);
        }

        return view('exams.student', compact('tenant', 'exam', 'result') + [
            'resultIndex' => $student,
            'canManagePublication' => in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin'], true),
        ]);
    }
}
