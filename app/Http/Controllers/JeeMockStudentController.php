<?php

namespace App\Http\Controllers;

use App\Services\JeeMockAttempts;
use App\Services\JeeMockPaper;
use App\Services\MockResultExport;
use App\Services\MockFacultyDemo;
use App\Support\MockClassEligibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JeeMockStudentController
{
    public function index(Request $request)
    {
        $records = $this->records($request)->get(['s.id', 's.roll', 's.name', 't.id as tenant_id', 't.name as institution']);
        $mockQuery = DB::table('jee_mocks')->whereIn('tenant_id', $records->pluck('tenant_id'))->orderByDesc('id');
        $scoped = $request->session()->get('mock_test_access');
        // All mocks, candidate-filtered below (no newest-20 cutoff hiding
        // older assigned exams / false "all completed").
        $mocks = $mockQuery->get(
            ['id', 'tenant_id', 'title', 'grade', 'candidates', 'settings']);
        $eligibility = app(MockClassEligibility::class);
        $demo = MockFacultyDemo::isFacultyDemoUser($request->user()); $studentDemo = MockFacultyDemo::isStudentDemoUser($request->user());
        $demoRecordIds = ($demo || $studentDemo) ? MockFacultyDemo::demoRecordIds() : [];
        $available = [];
        foreach ($mocks as $mock) {
            $candidates = json_decode($mock->candidates, true, flags: JSON_THROW_ON_ERROR);
            foreach ($records as $record) {
                if ((int) $mock->tenant_id === (int) $record->tenant_id && (in_array((int) $record->id, $demoRecordIds, true)
                    || (in_array((int) $record->id, $candidates, true)
                    && $eligibility->matchesPublishedMock($record->roll, 'JEE', (int) $mock->grade)))) {
                    $available[] = [$mock, $record, $eligibility->grade('', $record->roll)];
                }
            }
        }

        // Sat 2026-12-12 only: lobby shows ONLY the Simplify JEE mock
        // (faculty demo always sees every mock).
        if (!$demo && app(\App\Services\MockExamSettings::class)::simplifyOnlyToday()) {
            $available = array_values(array_filter($available, fn ($a) => app(\App\Services\MockExamSettings::class)::isSimplifyMock($a[0])));
        }
        $tenantSlug = $demo ? DB::table('tenants')->whereIn('id', $records->pluck('tenant_id'))->value('slug') : null;
        // Per-student lobby: hide GTs this student already submitted
        // (results stay in My Results); in-progress shows Resume;
        // faculty/demo/admin see every exam.
        $seeAll = \App\Services\MockLobbyAvailability::seesAll($request->user(), $records->pluck('tenant_id'));
        [$available, $completedHidden] = app(\App\Services\MockLobbyAvailability::class)
            ->filter('jee', $available, $seeAll);
        return response()->view('jee.lobby', compact('available', 'mocks', 'demo', 'studentDemo', 'tenantSlug', 'completedHidden'))->header('Cache-Control', 'private, no-store');
    }

    public function start(Request $request, int $mock, int $record, JeeMockAttempts $attempts)
    {
        [$exam, $student] = $this->access($request, $mock, $record);
        $existing = $attempts->get($exam, $record);
        $demo = MockFacultyDemo::isDemoRecord($record); // entry-open all exams
        if (!$demo && !$existing && app(\App\Services\MockExamSettings::class)::simplifyOnlyToday()
            && !app(\App\Services\MockExamSettings::class)::isSimplifyMock($exam)) {
            throw ValidationException::withMessages(['roll' => 'Only the Simplify JEE mock is available today (Sat 12.12.2026).']);
        }
        // Faculty demo bypasses entry_closed and entry date/time gates.
        if (!$demo && !$existing && !app(\App\Services\MockExamSettings::class)
                ->entryOpenForRecord($exam, $record, $student->timezone ?? 'Asia/Kolkata')) {
            throw ValidationException::withMessages(['roll' =>
                'This exam is not open for entry now. '
                .(app(\App\Services\MockExamSettings::class)->scheduleLabel($exam) ?? '')]);
        }
        // No roll re-entry: identity already proven at login/portal
        // entry; start uses the record's assigned roll server-side.
        $attempts->start($exam, $record, $student->roll);

        return redirect()->route('jee.attempt', [$mock, $record]);
    }

    public function show(Request $request, int $mock, int $record, JeeMockAttempts $attempts, JeeMockPaper $papers, MockResultExport $export)
    {
        [$exam, $student] = $this->access($request, $mock, $record);
        $attempt = $attempts->get($exam, $record);
        $demo = MockFacultyDemo::isFacultyDemoRecord($record); $entryOpen = MockFacultyDemo::isDemoRecord($record); [$reading,$writing]=app(\App\Services\MockExamSettings::class)->timing($exam,JeeMockPaper::READING,JeeMockPaper::WRITING); $readingMinutes=intdiv($reading,60);
        if (!$attempt) {
            return response()->view('jee.start', compact('exam', 'student', 'demo', 'entryOpen', 'readingMinutes'))->header('Cache-Control', 'private, no-store');
        }
        $now = now()->timestamp;
        // Faculty demo: answers unlocked immediately, no deadline.
        $state0 = json_decode($attempt->state, true) ?: [];
        $unlock = ($demo && !empty($state0['reading_skipped_at'])) ? (int) $state0['reading_skipped_at'] : $attempt->started_at + $reading;
        $deadline = $demo ? $now + 10 * 365 * 86400 : $unlock + $writing + \App\Services\MockExamEmergencyExtend::extensionSeconds($state0);
        if ($attempt->submitted_at === null && $now >= $deadline) {
            $attempt = $attempts->update($exam, $record);
        }
        $state = json_decode($attempt->state, true, flags: JSON_THROW_ON_ERROR);
        $paper = $attempts->paper($exam, $attempt);
        if ($attempt->submitted_at !== null) {
            if (!$demo && !app(\App\Services\MockExamSettings::class)->resultVisibleFor($exam, (int) $attempt->submitted_at) && !(str_contains(strtoupper((string) $exam->title), 'FP OT') || str_contains(strtoupper((string) $exam->title), 'GT'))) {
                $own = app(\App\Services\MockStudentResult::class)->data('jee', $exam, $attempt)['result']['totals'];
                return response()->view('mock-tests.submitted', ['exam' => $exam, 'ownScore' => $own['marks'], 'ownSubjects' => $own['subjects'] ?? $own['subject_marks'] ?? array_filter(['Physics'=>$own['physics'] ?? null,'Chemistry'=>$own['chemistry'] ?? null,'Biology'=>$own['biology'] ?? null,'Maths'=>$own['maths'] ?? $own['mathematics'] ?? null], fn($v)=>$v!==null), 'ownMax' => 300])->header('Cache-Control', 'private, no-store');
            }
            ['result' => $result, 'rank' => $rank, 'percentile' => $percentile, 'cohort' => $cohort]
                = app(\App\Services\MockStudentResult::class)->data('jee', $exam, $attempt);
            if ($request->query('format') === 'standings') {
                return response()->json(compact('rank', 'cohort', 'percentile'))->header('Cache-Control', 'private, no-store');
            }
            $format = $request->query('format');
            if (in_array($format, ['scorecard', 'solutions'], true)) {
                return $format === 'solutions' ? app(\App\Services\MockSolutionPdf::class)->download('jee', $exam) : $export->download('JEE', $exam, $attempt, $result, compact('rank', 'cohort', 'percentile'), false);
            }

            return response()->view('jee.result', compact('exam', 'result', 'attempt', 'rank', 'percentile', 'cohort', 'record', 'demo'))
                ->header('Cache-Control', 'private, no-store');
        }
        $questions = array_map(fn ($row) => array_intersect_key($row, array_flip(['subject', 'question', 'question_html', 'kind', 'options', 'options_html'])), $paper);

        $proofread = $demo && $request->user()
            ? app(\App\Services\MockProofread::class)->payload((int) $exam->tenant_id, 'jee', $exam, (int) $request->user()->id, $paper)
            : null;
        return response()->view('jee.console', compact('exam', 'student', 'attempt', 'questions', 'state', 'now', 'unlock', 'deadline', 'demo', 'proofread') + ['contentVersion' => \App\Services\MockContentSync::version($exam)])
            ->header('Cache-Control', 'private, no-store');
    }

    public function solutions(Request $request, int $mock, int $record, JeeMockAttempts $attempts)
    {
        [$exam] = $this->access($request, $mock, $record);
        $attempt = $attempts->get($exam, $record);
        abort_unless($attempt && $attempt->submitted_at !== null, 403);
        abort_unless(MockFacultyDemo::isFacultyDemoRecord($record)
            || app(\App\Services\MockExamSettings::class)->resultVisibleFor($exam, (int) $attempt->submitted_at) || (str_contains(strtoupper((string) $exam->title), 'FP OT') || str_contains(strtoupper((string) $exam->title), 'GT')), 403);
        return app(\App\Services\MockSolutionPdf::class)->download('jee', $exam);
    }

    public function save(Request $request, int $mock, int $record, JeeMockAttempts $attempts)
    {
        [$exam, $student] = $this->access($request, $mock, $record);
        $data = $request->validate([
            'question' => 'sometimes|required|integer|min:0|max:74',
            'answer' => 'sometimes|nullable|string|max:12',
            'review' => 'sometimes|required|boolean',
            'focus' => 'sometimes|required|integer|min:0|max:74',
            'finish' => 'sometimes|required|boolean',
            'violation' => 'sometimes|required|in:tab_hidden,window_blur,fullscreen_exit',
            'content_version' => 'sometimes|nullable|string|max:64',
            'content_refresh' => 'sometimes|boolean',
            'skip_reading' => 'sometimes|boolean',
        ]);
        $clientVersion = $data['content_version'] ?? null;
        $forceRefresh = !empty($data['content_refresh']);
        unset($data['content_version'], $data['content_refresh']);
        $attempt = $attempts->update($exam, $record, $data);

        $state = json_decode($attempt->state, true, flags: JSON_THROW_ON_ERROR);

        $demo = MockFacultyDemo::isFacultyDemoRecord($record); [$reading,$writing]=app(\App\Services\MockExamSettings::class)->timing($exam,JeeMockPaper::READING,JeeMockPaper::WRITING);
        $unlock = ($demo && !empty($state['reading_skipped_at'])) ? (int) $state['reading_skipped_at'] : $attempt->started_at + $reading;
        return response()->json(array_merge([
            'submitted' => $attempt->submitted_at !== null,
            'server_now' => now()->timestamp,
            'unlock' => $unlock,
            'deadline' => $demo ? now()->timestamp + 10 * 365 * 86400
                : $unlock + $writing + \App\Services\MockExamEmergencyExtend::extensionSeconds($state),
            'paused' => !empty($state['emergency_paused_at']),
            'violation_count' => (int) ($state['violation_count'] ?? count($state['violations'] ?? [])),
            'violation_limit' => \App\Services\MockExamEmergencyExtend::violationLimitFor($state, $exam, (string) $student->roll),
        ], $attempt->submitted_at === null
            ? \App\Services\MockContentSync::stalePayload($exam, $clientVersion, $attempts->paper($exam, $attempt), $forceRefresh)
            : []))->header('Cache-Control', 'private, no-store');
    }

    /** Faculty demo only: delete own attempt so faculty can re-enter fresh. */
    public function reset(Request $request, int $mock, int $record)
    {
        [$exam] = $this->access($request, $mock, $record);
        abort_unless(MockFacultyDemo::isFacultyDemoRecord($record)
            && MockFacultyDemo::isFacultyDemoUser($request->user()), 403);
        DB::table('jee_attempts')->where('jee_mock_id', $exam->id)
            ->where('student_record_id', $record)->delete();
        return redirect()->route('jee.attempt', [$mock, $record])
            ->with('status', 'Demo attempt reset. You can start this exam fresh.');
    }

    private function access(Request $request, int $mock, int $record): array
    {
        $scoped = $request->session()->get('mock_test_access');
        if (is_array($scoped) && in_array($scoped['track'] ?? null, ['jee', 'neet'], true)) {
            abort_unless((int) ($scoped['student_record_id'] ?? 0) === $record, 404);
        }
        if ($request->isMethod('get') && $request->user()) { $adminExam = DB::table('jee_mocks')->find($mock); if ($adminExam && DB::table('tenant_memberships')->where('tenant_id', $adminExam->tenant_id)->where('user_id', $request->user()->id)->whereIn('role', ['owner', 'org_admin'])->exists()) { $adminStudent = DB::table('student_records as s')->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')->join('branches as campus', 'campus.id', '=', 'b.branch_id')->join('tenants as t', 't.id', '=', 'campus.tenant_id')->where('s.id', $record)->where('t.id', $adminExam->tenant_id)->first(['s.id', 's.roll', 's.name', 't.id as tenant_id', 't.name as institution', 't.slug as tenant_slug']); if ($adminStudent) return [$adminExam, $adminStudent]; } } $student = $this->records($request)->where('s.id', $record)->first(['s.id', 's.roll', 's.name', 't.id as tenant_id', 't.timezone']) ?? abort(404);
        $exam = DB::table('jee_mocks')->where('tenant_id', $student->tenant_id)->find($mock) ?? abort(404);
        $candidates = json_decode($exam->candidates, true, flags: JSON_THROW_ON_ERROR);
        abort_unless(MockFacultyDemo::isDemoRecord($record) || (in_array($record, $candidates, true)
            && app(MockClassEligibility::class)->matchesPublishedMock($student->roll, 'JEE', (int) $exam->grade)), 404);

        return [$exam, $student];
    }

    private function records(Request $request)
    {
        $scoped = $request->session()->get('mock_test_access');
        if (is_array($scoped) && in_array($scoped['track'] ?? null, ['jee', 'neet'], true)) {
            return DB::table('student_records as s')->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as campus', 'campus.id', '=', 'b.branch_id')->join('tenants as t', 't.id', '=', 'campus.tenant_id')
                ->where('s.id', (int) $scoped['student_record_id'])->where('campus.active', true)->whereIn('t.status', ['active', 'trial']);
        }
        abort_unless($request->user(), 401);
        if (MockFacultyDemo::isFacultyDemoUser($request->user())) abort_unless(MockFacultyDemo::canProofread($request->user()), 403);
        return DB::table('student_account_links as links')->join('users', 'users.id', '=', 'links.user_id')->join('student_records as s', 's.id', '=', 'links.student_record_id')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as campus', 'campus.id', '=', 'b.branch_id')
            ->join('tenants as t', 't.id', '=', 'campus.tenant_id')
            ->where(fn ($q) => $q->where('links.user_id', $request->user()->id)
                ->orWhere(fn ($q2) => $q2->where('users.is_demo', true)
                    ->whereExists(fn ($m) => $m->selectRaw('1')->from('tenant_memberships')
                        ->whereColumn('tenant_memberships.tenant_id', 't.id')
                        ->where('tenant_memberships.user_id', $request->user()->id)
                        ->whereIn('tenant_memberships.role', ['owner', 'org_admin']))))->whereColumn('links.tenant_id', 't.id')
            ->where('campus.active', true)->whereIn('t.status', ['active', 'trial']);
    }
}
