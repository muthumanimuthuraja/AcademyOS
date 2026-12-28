<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\MockFacultyDemo;
use App\Services\SingleSession;
use App\Support\MockClassEligibility;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show()
    {
        $classes = DB::table('academic_batches as batches')
            ->join('branches', 'branches.id', '=', 'batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'branches.tenant_id')
            ->where('branches.active', true)
            ->whereIn('tenants.status', ['trial', 'active'])
            // Login shows only Simplify JEE + Prime Foundation
            // (Muthu 2026-12-22); A-JEE/A-NEET data retained, hidden,
            // and their class_id still works server-side (compat).
            ->whereIn('batches.name', [MockClassEligibility::SIMPLIFY_JEE_BATCH])
            ->orderBy('tenants.name')->orderBy('branches.name')
            ->orderByRaw('CASE WHEN batches.name = ? THEN 0 ELSE 1 END', [MockClassEligibility::A_BATCHES[0]])
            ->get(['batches.id', 'batches.name', 'batches.academic_year', 'branches.name as branch_name', 'tenants.name as institution_name']);

        // Prime Foundation: one entry in the class dropdown; grade is
        // auto-detected from the roll prefix at login (6xxx=Gr6 ...
        // 10xx=Gr10), no grade dropdown.
        $eligibility = app(MockClassEligibility::class);
        $spfClasses = DB::table('academic_batches as batches')
            ->join('branches', 'branches.id', '=', 'batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'branches.tenant_id')
            ->where('branches.active', true)
            ->whereIn('tenants.status', ['trial', 'active'])
            ->whereIn('batches.name', array_merge(array_values(MockClassEligibility::SPF_BATCHES), array_values(MockClassEligibility::PRIME_B_BATCHES)))
            ->get(['batches.id', 'batches.name', 'batches.academic_year'])
            ->map(fn ($batch) => tap($batch, fn ($b) => $b->grade = $eligibility->spfGrade($b->name)))
            ->sortBy('grade')->values();

        return view('auth.login', compact('classes', 'spfClasses'));
    }

    public function login(Request $request)
    {
        $request->validate(['account_type' => ['sometimes', 'in:staff,student']]);
        $accountType = $request->input('account_type', 'student');

        $studentSelection = null;
        if ($accountType === 'student') {
            $data = $request->validate([
                'class_id' => ['required'],
                'spf_class_id' => ['nullable', 'integer'],
                'roll' => ['required', 'string', 'max:40'],
                'password' => ['required', 'string'],
            ]);
            // Shared demo as a student (Muthu 2026-12-25): roll AND
            // password studentadminsimplify works on the Student tab
            // under EITHER class (Simplify JEE or Prime Foundation).
            // It then runs like a student account across JEE/NEET/Prime
            // with no entry locks (faculty-demo bypass in controllers).
            if (strtolower(trim($data['roll'])) === MockFacultyDemo::USERNAME) {
                if (!in_array((string) $data['class_id'], ['prime', 'spf'], true)
                    && !ctype_digit((string) $data['class_id'])) {
                    throw ValidationException::withMessages(['class_id' => 'Choose Simplify JEE or Prime Foundation.']);
                }
                $demo = User::where('username', MockFacultyDemo::USERNAME)
                    ->where('is_demo', true)->first();
                $activeMembership = $demo && DB::table('tenant_memberships')
                    ->where('user_id', $demo->id)->where('active', true)->exists();
                $pwVariants = array_unique([$data['password'], strtolower($data['password'])]);
                if (!$demo || !$activeMembership
                    || !collect($pwVariants)->contains(fn ($pw) => Hash::check($pw, $demo->password))) {
                    throw ValidationException::withMessages(['password' => 'Invalid student login. Check your class, roll number and password.']);
                }
                Auth::loginUsingId($demo->id, false);
                $studentSelection = ['user_id' => (int) $demo->id,
                    'track' => in_array((string) $data['class_id'], ['prime', 'spf'], true) ? 'prime' : 'jee',
                    'class_id' => ctype_digit((string) $data['class_id']) ? (int) $data['class_id'] : 0,
                    'class_name' => 'Faculty Demo'];
                goto student_login_done;
            }
            // Regroup 2026-12-22: two heads only. Prime Foundation
            // roll A-6xxx (6F) / B-6xxx (GR.6 MVM-2) etc; Simplify JEE
            // roll A-/AA-/B-/BB-/E-121xx routes to its batch. Password
            // is the new roll with hyphen. Legacy plain rolls still
            // work for un-regrouped records.
            $eligibility = app(MockClassEligibility::class);
            $data['roll'] = strtoupper(trim($data['roll']));
            $regroup = null;
            $data['class_id'] = (string) $data['class_id'];
            if (in_array($data['class_id'], ['prime', 'spf'], true)) {
                $roll = $data['roll'];
                $regroup = $eligibility->regroupBatchForRoll('prime', $roll);
                $grade = $regroup['grade'] ?? (preg_match('/\A10\d{2}\z/', $roll) ? 10
                    : (preg_match('/\A([6-9])\d{3}\z/', $roll, $m) ? (int) $m[1] : null));
                if ($grade === null) {
                    throw ValidationException::withMessages(['roll' =>
                        'Prime Foundation roll number looks like A-6001 or B-6001 (grade 6, 7, 8, 9 or 10). Check your roll number.']);
                }
                $batchName = $regroup['batch'] ?? MockClassEligibility::SPF_BATCHES[$grade];
                $batch = DB::table('academic_batches as batches')
                    ->join('branches', 'branches.id', '=', 'batches.branch_id')
                    ->join('tenants', 'tenants.id', '=', 'branches.tenant_id')
                    ->where('batches.name', $batchName)
                    ->where('branches.active', true)
                    ->whereIn('tenants.status', ['trial', 'active'])
                    ->when(!empty($data['spf_class_id']), fn ($q) => $q->where('batches.id', $data['spf_class_id']))
                    ->orderBy('batches.id')->first(['batches.id']);
                if (!$batch) {
                    throw ValidationException::withMessages(['roll' =>
                        'Prime Foundation Grade '.$grade.' class not found for roll '.$roll.'. Check your roll number.']);
                }
                $data['class_id'] = (string) $batch->id;
            } elseif (ctype_digit($data['class_id'])
                && ($regroup = $eligibility->regroupBatchForRoll('simplify', $data['roll']))) {
                // Simplify JEE head + prefixed roll: route to the
                // student's own batch inside the same tenant.
                $head = DB::table('academic_batches as batches')
                    ->join('branches', 'branches.id', '=', 'batches.branch_id')
                    ->join('tenants', 'tenants.id', '=', 'branches.tenant_id')
                    ->where('batches.id', (int) $data['class_id'])
                    ->where('branches.active', true)
                    ->whereIn('tenants.status', ['trial', 'active'])
                    ->first(['batches.name', 'tenants.id as tenant_id']);
                if ($head && $head->name === MockClassEligibility::SIMPLIFY_JEE_BATCH) {
                    $target = DB::table('academic_batches as batches')
                        ->join('branches', 'branches.id', '=', 'batches.branch_id')
                        ->where('branches.tenant_id', $head->tenant_id)
                        ->where('batches.name', $regroup['batch'])
                        ->where('branches.active', true)
                        ->orderBy('batches.id')->first(['batches.id']);
                    if (!$target) {
                        throw ValidationException::withMessages(['roll' =>
                            'Class for roll '.$data['roll'].' not found. Check your roll number.']);
                    }
                    $data['class_id'] = (string) $target->id;
                } else {
                    $regroup = null;
                }
            }
            if (!ctype_digit($data['class_id'])) {
                throw ValidationException::withMessages(['class_id' => 'Choose your class.']);
            }
            $data['class_id'] = (int) $data['class_id'];

            // Only the two A classes may be selected. Students originally in
            // 12JEE/12NEET/CVM-JEE/CVM-NEET (or the A batches) log in through
            // the A class for their track; other batch selections are rejected.
            $selected = DB::table('academic_batches as batches')
                ->join('branches', 'branches.id', '=', 'batches.branch_id')
                ->join('tenants', 'tenants.id', '=', 'branches.tenant_id')
                ->where('batches.id', $data['class_id'])
                ->where('branches.active', true)
                ->whereIn('tenants.status', ['trial', 'active'])
                ->first(['batches.name', 'tenants.id as tenant_id']);
            $track = $selected ? $eligibility->trackForABatch($selected->name) : null;
            // Direct selection: only the two heads (Simplify JEE batch,
            // Prime grade batches) + legacy A batches. Regroup target
            // batches are reached only via a prefixed roll above.
            $selectable = $selected && (in_array($selected->name,
                [MockClassEligibility::SIMPLIFY_JEE_BATCH,
                 ...MockClassEligibility::A_BATCHES], true)
                || $eligibility->spfGrade($selected->name) !== null);
            if (!$selected || $track === null || (!$regroup && !$selectable)) {
                throw ValidationException::withMessages(['class_id' => 'Choose Simplify JEE or Prime Foundation.']);
            }

            $candidates = DB::table('student_account_links as links')
                ->join('users', 'users.id', '=', 'links.user_id')
                ->join('student_records as students', 'students.id', '=', 'links.student_record_id')
                ->join('academic_batches as batches', 'batches.id', '=', 'students.academic_batch_id')
                ->join('branches as campuses', 'campuses.id', '=', 'batches.branch_id')
                ->join('tenants', 'tenants.id', '=', 'campuses.tenant_id')
                ->whereColumn('links.tenant_id', 'tenants.id')
                ->where('tenants.id', $selected->tenant_id)
                ->where('students.roll', trim($data['roll']))
                ->where('campuses.active', true)
                ->whereIn('tenants.status', ['trial', 'active'])
                ->get(['users.id', 'users.password', 'students.roll', 'batches.name as batch_name'])
                ->filter(fn ($candidate) => $regroup
                    // Regroup roll: exact batch from its prefix.
                    ? $candidate->batch_name === $selected->name
                    : ($track === 'PRIME'
                    // Prime collision guard: roll must be in the exact
                    // grade batch from its prefix (rolls repeat elsewhere).
                    ? $candidate->batch_name === $selected->name
                    : ($candidate->batch_name === MockClassEligibility::SIMPLIFY_JEE_BATCH
                        ? $track === 'JEE'
                        : $eligibility->eligibleRestricted($candidate->batch_name, $candidate->roll, $track))));

            // Password Manager deactivation: inactive membership blocks login.
            $candidates = $candidates->reject(fn ($candidate) => DB::table('tenant_memberships')
                ->where('tenant_id', $selected->tenant_id)->where('user_id', $candidate->id)
                ->where('active', false)->exists());
            // Student roll+password case-insensitive (Muthu 2026-12-23):
            // a-12101 / A-12101 any mix works. Roll already upper above;
            // password stored as roll, so check case variants.
            $pwVariants = array_unique([$data['password'], strtoupper($data['password']), strtolower($data['password'])]);
            $matches = $candidates->unique('id')->filter(fn ($candidate) => collect($pwVariants)->contains(fn ($pw) => Hash::check($pw, $candidate->password)));
            if ($matches->count() !== 1) {
                throw ValidationException::withMessages(['password' => 'Invalid or ambiguous student login. Check your class, roll number and password.']);
            }

            Auth::loginUsingId($matches->first()->id, false);
            // Remember the class chosen in this first login window so
            // /mock-tests never asks JEE/NEET/class again.
            $studentSelection = ['user_id' => (int) $matches->first()->id,
                'track' => strtolower($track), 'class_id' => (int) $data['class_id'],
                'class_name' => $selected->name];
            student_login_done: ;
        } elseif (!str_contains(trim((string) $request->input('email')), '@')) {
            // Faculty reviewer/demo login by username (shared demo:
            // username + password both "studentadminsimplify"). Only
            // is_demo reviewer accounts match; every other staff login
            // still requires a real email.
            $data = $request->validate([
                'email' => ['required', 'string'],
                'password' => ['required', 'string'],
            ]);
            $demo = User::where('username', strtolower(trim($data['email'])))
                ->where(fn($q)=>$q->where('is_demo', true)->orWhere('username', \App\Services\PrincipalDashboard::USERNAME))->first();
            $activeMembership = $demo && DB::table('tenant_memberships')
                ->where('user_id', $demo->id)->where('active', true)->exists();
            if (!$demo || !$activeMembership || !Hash::check($data['password'], $demo->password)) {
                throw ValidationException::withMessages(['email' => 'Invalid credentials.']);
            }
            Auth::loginUsingId($demo->id, false);
        } else {
            $data = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ]);
            if (!Auth::attempt(['email' => $data['email'], 'password' => $data['password']], false)) {
                throw ValidationException::withMessages(['email' => 'Invalid credentials.']);
            }

            $hasStaffMembership = DB::table('tenant_memberships')
                ->where('user_id', Auth::id())
                ->where('active', true)
                ->whereIn('role', ['owner', 'org_admin', 'branch_admin', 'faculty', 'teacher'])
                ->exists();

            if (!$hasStaffMembership) {
                Auth::logout();
                throw ValidationException::withMessages([
                    'email' => 'This account is not assigned to a Faculty or Admin workspace.',
                ]);
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'last_login_at')) {
            DB::table('users')->where('id', Auth::id())->update(['last_login_at' => now()]);
        }
        $request->session()->regenerate();
        // Never mix a previous student's portal access with this login.
        $request->session()->forget('mock_test_access');
        // One active session per account: this login kicks any other device.
        SingleSession::claim(Auth::user(), $request);
        if ($studentSelection) $request->session()->put('student_login_class', $studentSelection);
        else $request->session()->forget('student_login_class');

        // Role destinations, same as the portal: admin -> exam hub,
        // Owner/Administrator/HOD staff -> Staff Management, other staff
        // -> My Staff, faculty/demo -> lobby, student -> own lobby.
        // An intended URL still wins.
        $track = $studentSelection['track'] ?? 'jee';
        $memberships = DB::table('tenant_memberships as m')
            ->join('tenants as t', 't.id', '=', 'm.tenant_id')
            ->where('m.user_id', Auth::id())->where('m.active', true)
            ->whereIn('t.status', ['trial', 'active'])
            ->where('t.slug', 'not like', 'demo-%')
            ->get(['m.role', 't.slug']);
        $admin = $memberships->first(fn ($m) => in_array($m->role,
            ['owner', 'org_admin', 'branch_admin'], true));
        if ($admin && !$studentSelection) {
            return redirect()->intended(route('tenant.'.$track.'.index', $admin->slug));
        }
        // Faculty (ses001..35) land on the options dashboard (Muthu
        // 2026-12-23: options showing are correct) -- JEE & NEET mock
        // card -> all exams -> exam name -> proofread console. Never
        // Staff Management (403 for HODs).
        // Shared demo always lands in the student exam lobby (JEE tab,
        // with NEET + Prime Foundation switches), whichever login tab
        // was used; ses faculty keep the options dashboard below.
        if (!$studentSelection && Auth::user()?->username === \App\Services\PrincipalDashboard::USERNAME) {
            $slug = $memberships->firstWhere('role', \App\Services\PrincipalDashboard::ROLE)?->slug;
            if ($slug) return redirect()->route('tenant.principal.index', $slug);
        }
        if (!$studentSelection && Auth::user()?->username === MockFacultyDemo::USERNAME
            && MockFacultyDemo::isDemoUser(Auth::user())) {
            $intended = (string) $request->session()->pull('url.intended', '');
            $path = (string) parse_url($intended, PHP_URL_PATH);
            return redirect(preg_match('#^/(jee|neet|prime)(/|$)#', $path) ? $intended : route('jee.index'));
        }
        if (!$studentSelection && ($editorSlug = MockFacultyDemo::editorTenantSlug(Auth::user()))) {
            $intended = (string) $request->session()->pull('url.intended', '');
            $path = (string) parse_url($intended, PHP_URL_PATH);
            $allowed = $path === '/dashboard' || preg_match('#^/t/[^/]+/(question-editor|question-errors|my-staff|schedule)(/|$)#', $path)
                || preg_match('#^/t/[^/]+/(jee|neet|prime)-mocks/questions(/|$)#', $path);
            return redirect($allowed ? $intended : route('dashboard'));
        }
        $staff = \Illuminate\Support\Facades\Schema::hasTable('staff_members')
            ? DB::table('staff_members as s')->join('tenants as t','t.id','=','s.tenant_id')
                ->where('s.user_id', Auth::id())->where('s.status','active')
                ->first(['s.is_owner', 's.is_administrator', 's.is_hod', 't.slug']) : null;
        if ($staff && !$studentSelection) {
            $full = !empty($staff->is_owner) || !empty($staff->is_administrator);
            return redirect()->intended(route(
                $full ? 'tenant.staff.index' : 'tenant.my-staff.index', $staff->slug));
        }
        if ($studentSelection || MockFacultyDemo::isDemoUser(Auth::user())) {
            // Student/demo always land in own lobby; a stored faculty/
            // dashboard intended URL must never win (audit 2026-12-28).
            $intended = (string) $request->session()->pull('url.intended', '');
            $path = (string) parse_url($intended, PHP_URL_PATH);
            return redirect(preg_match('#^/(jee|neet|prime|my-results)(/|$)#', $path)
                ? $intended : route($track.'.index'));
        }
        if ($memberships->contains(fn ($m) => in_array($m->role,
                ['faculty', 'teacher', MockFacultyDemo::ROLE], true))) {
            return redirect()->intended(route($track.'.index'));
        }
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        if ($request->user()) SingleSession::clearIfCurrent($request->user(), $request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
