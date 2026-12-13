<?php
namespace App\Http\Controllers;
use App\Models\Tenant;
use App\Services\MockFacultyDemo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
/**
 * Per-question error reports from faculty reviewers/demo (and admin).
 * Saved permanently so mistakes are tracked for next exams. Admin sees
 * the full inbox (filter exam/subject/status), opens the question in the
 * editor from a report, rectifies, marks fixed. Faculty see own reports.
 */
class MockQuestionErrorReportController
{
    public function index(Request $request, Tenant $tenant)
    {
        $admin = $this->isAdmin($request);
        $filters = $request->validate([
            'track' => 'nullable|in:jee,neet',
            'subject' => 'nullable|string|max:40',
            'status' => 'nullable|in:open,fixed',
            'q' => 'nullable|string|max:200',
            'act_faculty' => 'nullable|integer',
            'act_exam' => 'nullable|string|max:30',
            'act_action' => 'nullable|in:done,error,change',
            'act_date' => 'nullable|date_format:Y-m-d',
        ]);
        $query = DB::table('mock_question_error_reports')
            ->where('tenant_id', $tenant->id)
            ->when(!$admin, fn ($q) => $q->where('reporter_user_id', $request->user()->id))
            ->when($filters['track'] ?? null, fn ($q, $v) => $q->where('track', $v))
            ->when($filters['subject'] ?? null, fn ($q, $v) => $q->where('subject', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('exam_title', 'like', "%$v%")->orWhere('note', 'like', "%$v%")
                ->orWhere('reporter_name', 'like', "%$v%")))
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->orderByDesc('id');
        $reports = $query->paginate(50)->withQueryString();
        $openCount = DB::table('mock_question_error_reports')->where('tenant_id', $tenant->id)
            ->where('status', 'open')
            ->when(!$admin, fn ($q) => $q->where('reporter_user_id', $request->user()->id))->count();
        return response()->view('mock-tests.question-errors', [
            'tenant' => $tenant, 'reports' => $reports, 'filters' => $filters,
            'admin' => $admin, 'openCount' => $openCount,
            'subjects' => MockFacultyDemo::SUBJECTS,
            'proofreadProgress' => $admin ? app(\App\Services\MockProofread::class)->adminProgress($tenant->id) : [],
            'facultyActivity' => $admin ? app(\App\Services\MockProofread::class)->adminActivity($tenant->id, [
                'faculty' => $filters['act_faculty'] ?? null, 'exam' => $filters['act_exam'] ?? null,
                'action' => $filters['act_action'] ?? null, 'date' => $filters['act_date'] ?? null,
                'track' => $filters['track'] ?? null, 'status' => $filters['status'] ?? null]) : [],
            'activityFaculty' => $admin ? app(\App\Services\MockProofread::class)->facultyAccounts($tenant->id) : [],
            'activityExams' => $admin ? app(\App\Services\MockProofread::class)->examOptions($tenant->id) : [],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'track' => ['required', Rule::in(['jee', 'neet'])],
            'source' => ['nullable', Rule::in(['mock', 'bank', 'import'])],
            'source_id' => 'nullable|integer|min:1',
            'question_number' => 'nullable|integer|min:1|max:1000',
            'subject' => ['nullable', Rule::in(MockFacultyDemo::SUBJECTS)],
            'exam_title' => 'nullable|string|max:200',
            'note' => 'required|string|max:2000',
            'error_type' => ['nullable', Rule::in(\App\Services\MockProofread::ERROR_TYPES)],
        ]);
        // Auto-fill subject/exam from the mock question when not supplied.
        if (($data['source'] ?? 'mock') === 'mock' && !empty($data['source_id'])) {
            $mock = DB::table($data['track'].'_mocks')->where('tenant_id', $tenant->id)
                ->find($data['source_id']);
            if ($mock) {
                $data['exam_title'] ??= $mock->title;
                if (empty($data['subject']) && !empty($data['question_number'])) {
                    $questions = json_decode($mock->questions, true) ?: [];
                    $row = collect($questions)->firstWhere('source_number', (int) $data['question_number'])
                        ?? ($questions[$data['question_number'] - 1] ?? null);
                    $data['subject'] = $row['subject'] ?? null;
                }
            }
        }
        $data['subject'] ??= $request->user()->faculty_subject;
        DB::table('mock_question_error_reports')->insert([
            'tenant_id' => $tenant->id, 'track' => $data['track'],
            'source' => $data['source'] ?? 'mock', 'source_id' => $data['source_id'] ?? null,
            'question_number' => $data['question_number'] ?? null,
            'subject' => $data['subject'] ?? null, 'exam_title' => $data['exam_title'] ?? null,
            'note' => trim($data['note']), 'error_type' => $data['error_type'] ?? null, 'reporter_user_id' => $request->user()->id,
            'reporter_name' => $request->user()->name, 'status' => 'open',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return back()->with('status', 'Error reported. Admin will see it in the error inbox.');
    }

    public function fixed(Request $request, Tenant $tenant, int $report)
    {
        abort_unless($this->isAdmin($request), 403);
        DB::table('mock_question_error_reports')->where('tenant_id', $tenant->id)
            ->where('id', $report)->update([
                'status' => 'fixed', 'fixed_by' => $request->user()->id,
                'fixed_at' => now(), 'updated_at' => now()]);
        return back()->with('status', 'Report marked fixed.');
    }

    public function reopen(Request $request, Tenant $tenant, int $report)
    {
        abort_unless($this->isAdmin($request), 403);
        DB::table('mock_question_error_reports')->where('tenant_id', $tenant->id)
            ->where('id', $report)->update([
                'status' => 'open', 'fixed_by' => null, 'fixed_at' => null, 'updated_at' => now()]);
        return back()->with('status', 'Report reopened.');
    }

    /** Admin list of faculty reviewer/demo accounts (never passwords). */
    public function facultyReviewers(Request $request, Tenant $tenant)
    {
        abort_unless($this->isAdmin($request), 403);
        return response()->view('mock-tests.faculty-reviewers', [
            'tenant' => $tenant,
            'reviewers' => MockFacultyDemo::reviewers($tenant->id),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function isAdmin(Request $request): bool
    {
        return in_array($request->attributes->get('tenantMembership')->role,
            ['owner', 'org_admin'], true);
    }
}
