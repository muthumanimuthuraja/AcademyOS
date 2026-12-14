<?php

namespace App\Http\Controllers;

use App\Services\MockExamSettings;
use App\Services\SingleSession;
use App\Support\MockClassEligibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class MockTestPortalController
{
    public function index(Request $request, MockClassEligibility $eligibility)
    {
        $requestedTrack = $request->query('track');
        if ($requestedTrack === null && Auth::check()) {
            $candidateRows = DB::table('student_records as students')
                ->join('student_account_links as links', 'links.student_record_id', '=', 'students.id')
                ->join('academic_batches as batches', 'batches.id', '=', 'students.academic_batch_id')
                ->where('links.user_id', Auth::id())->get(['students.id', 'students.roll', 'batches.name']);
            foreach (['neet', 'jee'] as $candidateTrack) {
                $table = $candidateTrack === 'jee' ? 'jee_mocks' : 'neet_mocks';
                $hasAssignment = $candidateRows->contains(function ($candidate) use ($candidateTrack, $table, $eligibility) {
                    $grade = $eligibility->grade($candidate->name, $candidate->roll);
                    if ($grade === null || !$eligibility->eligible($candidate->name, $candidate->roll, $candidateTrack, $grade)) return false;
                    return DB::table($table)->where('grade', $grade)->get(['candidates'])->contains(fn ($mock) => in_array((int) $candidate->id, json_decode($mock->candidates, true, flags: JSON_THROW_ON_ERROR), true));
                });
                if ($hasAssignment) { $requestedTrack = $candidateTrack; break; }
            }
        }
        $track = $requestedTrack ?? 'jee';
        abort_unless(is_string($track) && in_array(strtolower($track), ['jee', 'neet'], true), 404);
        $track = strtolower($track);
        $mockTable = $track === 'jee' ? 'jee_mocks' : 'neet_mocks';
        // JEE shows A - JEE(2026-27) and Simplify JEE; NEET shows A - NEET.
        // The A label covers assigned candidates from any original batch
        // (12JEE/12NEET, CVM, or the A batch itself); Simplify JEE is its
        // own batch with its own mock. A class is shown only if that batch
        // actually has assigned candidates for this track.
        $labels = $track === 'jee'
            ? ['A - JEE(2026-27)', MockClassEligibility::SIMPLIFY_JEE_BATCH]
            : ['A - NEET(2026-27)'];
        $classes = collect();
        $mocks = DB::table($mockTable)->where('grade', 12)->get(['tenant_id', 'candidates']);
        $tenantIds = $mocks->pluck('tenant_id')->unique();
        foreach ($tenantIds as $tenantId) {
            $assignedIds = $mocks->where('tenant_id', $tenantId)
                ->flatMap(fn ($m) => json_decode($m->candidates, true) ?: [])->unique()
                ->diff(\App\Services\MockFacultyDemo::demoRecordIds($tenantId));
            if ($assignedIds->isEmpty()) continue;
            $batches = DB::table('academic_batches as batches')
                ->join('branches as campuses', 'campuses.id', '=', 'batches.branch_id')
                ->join('tenants', 'tenants.id', '=', 'campuses.tenant_id')
                ->join('student_records as sr', 'sr.academic_batch_id', '=', 'batches.id')
                ->where('tenants.id', $tenantId)->where('campuses.active', true)
                ->whereIn('tenants.status', ['trial', 'active'])
                ->whereIn('sr.id', $assignedIds->all())
                ->get(['batches.id', 'batches.name', 'sr.roll']);
            $seenLabels = [];
            foreach ($batches->groupBy('id') as $batchRows) {
                $first = $batchRows->first();
                // A label is the display label for any batch with assigned
                // candidates on this track (12/CVM/A originals all enter
                // via it, as before); Simplify JEE is its own label.
                $label = $first->name === MockClassEligibility::SIMPLIFY_JEE_BATCH
                    ? MockClassEligibility::SIMPLIFY_JEE_BATCH : $labels[0];
                if (in_array($label, $seenLabels, true)) continue;
                $seenLabels[] = $label;
                $classes->push((object) ['id' => $first->id, 'label' => $label]);
            }
        }
        $classes = $classes->unique('id')->values();
        $selected = $request->query('class');
        $chosenClass = is_string($selected) ? $classes->first(fn ($class) => (string) $class->id === $selected) : null;
        abort_if($request->has('class') && !$chosenClass, 404);

        return response()->view('mock-tests.index', compact('track', 'classes', 'chosenClass'))->header('Cache-Control', 'private, no-store');
    }

    public function enter(Request $request, MockClassEligibility $eligibility)
    {
        $data = $request->validate(['track' => 'required|in:jee,neet', 'batch_id' => 'required|integer|min:1', 'roll' => 'required|string|max:40',
            'password' => 'required|string|max:72']);
        $batch = DB::table('academic_batches as batches')->join('branches as campuses', 'campuses.id', '=', 'batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'campuses.tenant_id')->where('batches.id', $data['batch_id'])
            ->where('campuses.active', true)->whereIn('tenants.status', ['trial', 'active'])
            ->first(['batches.id', 'batches.name', 'tenants.id as tenant_id']);
        $invalid = ['roll' => 'Check your class, roll number, password and mock assignment.'];
        if (!$batch) throw ValidationException::withMessages($invalid);
        $table = $data['track'] === 'jee' ? 'jee_mocks' : 'neet_mocks';
        $grade = 12;
        // Access by candidate assignment + roll + password, regardless of the
        // student's original batch name (12/CVM/A batches all enter via A batch).
        $candidates = DB::table('student_records as students')
            ->join('student_account_links as links', 'links.student_record_id', '=', 'students.id')
            ->join('users', 'users.id', '=', 'links.user_id')
            ->join('academic_batches as sb', 'sb.id', '=', 'students.academic_batch_id')
            ->join('branches as sc', 'sc.id', '=', 'sb.branch_id')
            ->where('sc.tenant_id', $batch->tenant_id)->where('links.tenant_id', $batch->tenant_id)
            ->where('students.roll', trim($data['roll']))
            ->get(['students.id', 'students.roll', 'users.id as user_id', 'users.password', 'users.must_change_password']);
        $student = null; $mocks = collect();
        foreach ($candidates as $cand) {
            if (!Hash::check($data['password'], $cand->password)) continue;
            // Password Manager deactivation blocks portal entry too.
            if (DB::table('tenant_memberships')->where('tenant_id', $batch->tenant_id)
                ->where('user_id', $cand->user_id)->where('active', false)->exists()) continue;
            if (!app(MockClassEligibility::class)->matchesPublishedMock($cand->roll, strtoupper($data['track']), 12)) continue;
            $assigned = DB::table($table)->where('tenant_id', $batch->tenant_id)->where('grade', $grade)
                ->orderByDesc('id')->get()->filter(fn ($m) => in_array((int) $cand->id,
                    json_decode($m->candidates, true, flags: JSON_THROW_ON_ERROR), true));
            if (app(MockExamSettings::class)::simplifyOnlyToday()) {
                $assigned = $assigned->filter(fn ($m) => $m->title === \App\Services\MockSimplifyJee::MOCK_TITLE);
            }
            if ($assigned->isNotEmpty()) { $student = $cand; $mocks = $assigned; break; }
        }
        if (!$student) throw ValidationException::withMessages($invalid);

        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'last_login_at')) {
            DB::table('users')->where('id', $student->user_id)->update(['last_login_at' => now()]);
        }
        $request->session()->regenerate();
        $request->session()->forget('mock_test_access');
        // One active session: exam entry kicks the same account elsewhere.
        SingleSession::claimById((int) $student->user_id, $request);
        if ($student->must_change_password) {
            Auth::loginUsingId($student->user_id);

            return redirect()->route('password.edit');
        }

        $request->session()->put('mock_test_access', [
            'user_id' => (int) $student->user_id,
            'track' => $data['track'], 'student_record_id' => (int) $student->id,
            'mock_ids' => $mocks->pluck('id')->map(fn ($id) => (int) $id)->all(), 'expires_at' => now()->addHours(4)->timestamp,
        ]);

        return redirect()->route($data['track'].'.index');
    }

    public function exit(Request $request)
    {
        $request->session()->forget('mock_test_access');

        return redirect()->route($request->user() ? 'dashboard' : 'home');
    }
}
