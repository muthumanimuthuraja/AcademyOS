<?php

namespace App\Http\Controllers;

use App\Services\MockExamSettings;
use App\Services\MockFacultyDemo;
use App\Services\SingleSession;
use App\Support\MockClassEligibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class MockTestPortalController
{
    public function index(Request $request, MockClassEligibility $eligibility)
    {
        // One student login: the class was already chosen in the first
        // login window (or in the portal entry), so a known student goes
        // straight to their own exam lobby — never ask JEE/NEET/class
        // again. The chooser is only for guests / no class selected, or
        // when the student explicitly taps "Change class" (?change=1).
        $knownTrack = $this->knownStudentTrack($request, $eligibility);
        if ($knownTrack === 'single_session_kicked') {
            return redirect()->route('login')
                ->withErrors(['roll' => SingleSession::MESSAGE]);
        }
        // Already logged in (admin/owner/administrator/staff/faculty/
        // student): never show the class chooser or ask password again.
        // Only an explicit Change class by a known student shows it.
        if (Auth::check() && !($request->boolean('change') && $knownTrack
                && !$this->hasNonStudentRole($request))) {
            return redirect()->to($this->authenticatedDestination($request, $knownTrack));
        }
        if (!$request->boolean('change') && $knownTrack) {
            return redirect()->route($knownTrack.'.index');
        }
        $requestedTrack = $request->query('track');
        $track = $requestedTrack ?? 'jee';
        abort_unless(is_string($track) && in_array(strtolower($track), ['jee', 'neet', 'prime'], true), 404);
        $track = strtolower($track);
        $mockTable = $track.'_mocks';
        // JEE shows A - JEE(2026-27) and Simplify JEE; NEET shows A - NEET.
        // The A label covers assigned candidates from any original batch
        // (12JEE/12NEET, CVM, or the A batch itself); Simplify JEE is its
        // own batch with its own mock. A class is shown only if that batch
        // actually has assigned candidates for this track.
        $labels = $track === 'jee'
            ? ['A - JEE(2026-27)', MockClassEligibility::SIMPLIFY_JEE_BATCH]
            : ($track === 'prime' ? array_values(MockClassEligibility::SPF_BATCHES) : ['A - NEET(2026-27)']);
        $classes = collect();
        $mocks = DB::table($mockTable)->when($track !== 'prime', fn ($q) => $q->where('grade', 12))->get(['tenant_id', 'candidates']);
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
                $label = $track === 'prime' ? $first->name
                    : ($first->name === MockClassEligibility::SIMPLIFY_JEE_BATCH
                    ? MockClassEligibility::SIMPLIFY_JEE_BATCH : $labels[0]);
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
        // Class+roll+password entry is for guests only. A logged-in user
        // (or valid portal session) is never asked password again.
        $knownTrack = $this->knownStudentTrack($request, $eligibility);
        if ($knownTrack === 'single_session_kicked') {
            return redirect()->route('login')
                ->withErrors(['roll' => SingleSession::MESSAGE]);
        }
        if (Auth::check()) {
            return redirect()->to($this->authenticatedDestination($request, $knownTrack));
        }
        $data = $request->validate(['track' => 'required|in:jee,neet,prime', 'batch_id' => 'required|integer|min:1', 'roll' => 'required|string|max:40',
            'password' => 'required|string|max:72']);
        $batch = DB::table('academic_batches as batches')->join('branches as campuses', 'campuses.id', '=', 'batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'campuses.tenant_id')->where('batches.id', $data['batch_id'])
            ->where('campuses.active', true)->whereIn('tenants.status', ['trial', 'active'])
            ->first(['batches.id', 'batches.name', 'tenants.id as tenant_id']);
        $invalid = ['roll' => 'Check your class, roll number, password and mock assignment.'];
        if (!$batch) throw ValidationException::withMessages($invalid);
        $table = $data['track'].'_mocks';
        $grade = $data['track'] === 'prime' ? $eligibility->spfGrade($batch->name) : 12;
        if ($grade === null) throw ValidationException::withMessages($invalid);
        // Access by candidate assignment + roll + password, regardless of the
        // student's original batch name (12/CVM/A batches all enter via A batch).
        $candidates = DB::table('student_records as students')
            ->join('student_account_links as links', 'links.student_record_id', '=', 'students.id')
            ->join('users', 'users.id', '=', 'links.user_id')
            ->join('academic_batches as sb', 'sb.id', '=', 'students.academic_batch_id')
            ->join('branches as sc', 'sc.id', '=', 'sb.branch_id')
            ->where('sc.tenant_id', $batch->tenant_id)->where('links.tenant_id', $batch->tenant_id)
            ->where('students.roll', strtoupper(trim($data['roll'])))
            ->get(['students.id', 'students.roll', 'sb.name as batch_name', 'users.id as user_id', 'users.password', 'users.must_change_password']);
        $student = null; $mocks = collect();
        foreach ($candidates as $cand) {
            if (!collect(array_unique([$data['password'], strtoupper($data['password']), strtolower($data['password'])]))->contains(fn ($pw) => Hash::check($pw, $cand->password))) continue; // student case-insensitive
            if ($data['track'] === 'prime' && $eligibility->spfGrade($cand->batch_name) !== $grade) continue;
            // Password Manager deactivation blocks portal entry too.
            if (DB::table('tenant_memberships')->where('tenant_id', $batch->tenant_id)
                ->where('user_id', $cand->user_id)->where('active', false)->exists()) continue;
            if (!app(MockClassEligibility::class)->matchesPublishedMock($cand->roll, strtoupper($data['track']), $grade)) continue;
            $assigned = DB::table($table)->where('tenant_id', $batch->tenant_id)->where('grade', $grade)
                ->orderByDesc('id')->get()->filter(fn ($m) => in_array((int) $cand->id,
                    json_decode($m->candidates, true, flags: JSON_THROW_ON_ERROR), true));
            if ($data['track'] === 'jee' && app(MockExamSettings::class)::simplifyOnlyToday()) {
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

        $request->session()->put('student_login_class', [
            'user_id' => (int) $student->user_id, 'track' => $data['track'],
            'class_id' => (int) $batch->id, 'class_name' => $batch->name,
        ]);
        $request->session()->put('mock_test_access', [
            'user_id' => (int) $student->user_id,
            'track' => $data['track'], 'student_record_id' => (int) $student->id,
            'mock_ids' => $mocks->pluck('id')->map(fn ($id) => (int) $id)->all(), 'expires_at' => now()->addHours(4)->timestamp,
        ]);

        return redirect()->route($data['track'].'.index');
    }

    /**
     * Track of a student we already know: valid portal-entry session,
     * the class selected at student login, or the authenticated
     * student's linked record(s). Null for guests, staff/faculty demo,
     * or an account linked to both tracks with no class selected.
     */
    private function knownStudentTrack(Request $request, MockClassEligibility $eligibility): ?string
    {
        $access = $request->session()->get('mock_test_access');
        if (is_array($access) && in_array($access['track'] ?? null, ['jee', 'neet', 'prime'], true)
            && (int) ($access['expires_at'] ?? 0) > now()->timestamp
            && (int) ($access['user_id'] ?? 0) > 0
            && (int) ($access['student_record_id'] ?? 0) > 0
            && (!Auth::check() || (int) Auth::id() === (int) $access['user_id'])) {
            if (!SingleSession::validateById((int) $access['user_id'], $request)) {
                $request->session()->forget('mock_test_access');
                return 'single_session_kicked';
            }
            return $access['track'];
        }
        if (!Auth::check() || MockFacultyDemo::isDemoUser(Auth::user())) return null;

        $selected = $request->session()->get('student_login_class');
        if (is_array($selected) && (int) ($selected['user_id'] ?? 0) === (int) Auth::id()
            && in_array($selected['track'] ?? null, ['jee', 'neet', 'prime'], true)) {
            return $selected['track'];
        }

        $rows = DB::table('student_records as students')
            ->join('student_account_links as links', 'links.student_record_id', '=', 'students.id')
            ->join('academic_batches as batches', 'batches.id', '=', 'students.academic_batch_id')
            ->join('branches as campuses', 'campuses.id', '=', 'batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'campuses.tenant_id')
            ->where('links.user_id', Auth::id())
            ->whereColumn('links.tenant_id', 'tenants.id')
            ->where('campuses.active', true)
            ->whereIn('tenants.status', ['trial', 'active'])
            ->get(['students.id', 'students.roll', 'batches.name', 'tenants.id as tenant_id']);
        $tracks = [];
        foreach ($rows as $row) {
            $track = $eligibility->trackForABatch($row->name);
            if ($track === null) {
                foreach (['JEE', 'NEET'] as $candidate) {
                    if ($eligibility->eligibleRestricted($row->name, $row->roll, $candidate)
                        || $eligibility->eligible($row->name, $row->roll, $candidate, $eligibility->grade($row->name, $row->roll))) {
                        $track = $candidate;
                        break;
                    }
                }
            }
            if ($track) $tracks[strtolower($track)][] = $row;
        }
        if (count($tracks) === 1) return array_key_first($tracks);
        if (count($tracks) > 1) {
            // Both tracks linked and no class selected at login: only
            // skip the chooser when assignments exist on one track.
            $assigned = [];
            foreach ($tracks as $track => $trackRows) {
                $table = $track.'_mocks';
                foreach ($trackRows as $row) {
                    $hit = DB::table($table)->where('tenant_id', $row->tenant_id)
                        ->get(['candidates'])->contains(fn ($mock) => in_array((int) $row->id,
                            json_decode($mock->candidates, true) ?: [], true));
                    if ($hit) { $assigned[] = $track; break; }
                }
            }
            if (count($assigned) === 1) return $assigned[0];
        }
        return null;
    }

    private function memberships(Request $request)
    {
        return DB::table('tenant_memberships as m')
            ->join('tenants as t', 't.id', '=', 'm.tenant_id')
            ->where('m.user_id', Auth::id())->where('m.active', true)
            ->whereIn('t.status', ['trial', 'active'])
            ->where('t.slug', 'not like', 'demo-%')
            ->get(['m.role', 't.id as tenant_id', 't.slug']);
    }

    private function staffRow(Request $request)
    {
        if (!Schema::hasTable('staff_members')) return null;
        return DB::table('staff_members as s')
            ->join('tenants as t', 't.id', '=', 's.tenant_id')
            ->where('s.user_id', Auth::id())->where('s.status', 'active')
            ->whereIn('t.status', ['trial', 'active'])
            ->first(['s.*', 't.slug']);
    }

    private function hasNonStudentRole(Request $request): bool
    {
        if (MockFacultyDemo::isDemoUser(Auth::user()) || $this->staffRow($request)) return true;
        return $this->memberships($request)
            ->contains(fn ($m) => $m->role !== 'student');
    }

    /** Where a logged-in user goes instead of the guest chooser. */
    private function authenticatedDestination(Request $request, ?string $knownTrack): string
    {
        $requested = strtolower((string) $request->input('track', $request->query('track', '')));
        $track = in_array($requested, ['jee', 'neet', 'prime'], true) ? $requested : ($knownTrack ?: 'jee');
        $memberships = $this->memberships($request);
        $admin = $memberships->first(fn ($m) => in_array($m->role,
            ['owner', 'org_admin', 'branch_admin'], true));
        if ($admin) return route('tenant.'.$track.'.index', $admin->slug);
        if ($slug = MockFacultyDemo::editorTenantSlug(Auth::user())) {
            return route('dashboard');
        }
        $staff = $this->staffRow($request);
        if ($staff) {
            $full = !empty($staff->is_owner) || !empty($staff->is_administrator);
            return route($full ? 'tenant.staff.index' : 'tenant.my-staff.index', $staff->slug);
        }
        if (MockFacultyDemo::isDemoUser(Auth::user())
            || $memberships->contains(fn ($m) => in_array($m->role,
                ['faculty', 'teacher', MockFacultyDemo::ROLE], true))) {
            return route($track.'.index');
        }
        if ($knownTrack) return route($knownTrack.'.index');
        return route('dashboard');
    }

    public function exit(Request $request)
    {
        $request->session()->forget('mock_test_access');

        return redirect()->route($request->user() ? 'dashboard' : 'home');
    }
}
