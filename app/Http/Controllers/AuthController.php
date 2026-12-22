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
            ->whereIn('batches.name', array_values(MockClassEligibility::SPF_BATCHES))
            ->get(['batches.id', 'batches.name', 'batches.academic_year'])
            ->map(fn ($batch) => tap($batch, fn ($b) => $b->grade = $eligibility->spfGrade($b->name)))
            ->sortBy('grade')->values();

        return view('auth.login', compact('classes', 'spfClasses'));
    }

    public function login(Request $request)
    {
        $request->validate(['account_type' => ['sometimes', 'in:staff,student']]);
        $accountType = $request->input('account_type', 'staff');

        $studentSelection = null;
        if ($accountType === 'student') {
            $data = $request->validate([
                'class_id' => ['required', 'string'],
                'spf_class_id' => ['nullable', 'integer'],
                'roll' => ['required', 'string', 'max:40'],
                'password' => ['required', 'string'],
            ]);
            // Prime Foundation selected ('prime', legacy 'spf'): grade
            // auto-detected from roll prefix, password = roll.
            if (in_array($data['class_id'], ['prime', 'spf'], true)) {
                $roll = trim($data['roll']);
                $grade = preg_match('/\A10\d{2}\z/', $roll) ? 10
                    : (preg_match('/\A([6-9])\d{3}\z/', $roll, $m) ? (int) $m[1] : null);
                if ($grade === null) {
                    throw ValidationException::withMessages(['roll' =>
                        'Prime Foundation roll number must start with your grade: 6, 7, 8 or 9 (e.g. 6001) or 10 (e.g. 1001). Check your roll number.']);
                }
                $batch = DB::table('academic_batches as batches')
                    ->join('branches', 'branches.id', '=', 'batches.branch_id')
                    ->join('tenants', 'tenants.id', '=', 'branches.tenant_id')
                    ->where('batches.name', MockClassEligibility::SPF_BATCHES[$grade])
                    ->where('branches.active', true)
                    ->whereIn('tenants.status', ['trial', 'active'])
                    ->when(!empty($data['spf_class_id']), fn ($q) => $q->where('batches.id', $data['spf_class_id']))
                    ->orderBy('batches.id')->first(['batches.id']);
                if (!$batch) {
                    throw ValidationException::withMessages(['roll' =>
                        'Prime Foundation Grade '.$grade.' class not found for roll '.$roll.'. Check your roll number.']);
                }
                $data['class_id'] = (string) $batch->id;
            }
            if (!ctype_digit($data['class_id'])) {
                throw ValidationException::withMessages(['class_id' => 'Choose your class.']);
            }
            $data['class_id'] = (int) $data['class_id'];

            // Only the two A classes may be selected. Students originally in
            // 12JEE/12NEET/CVM-JEE/CVM-NEET (or the A batches) log in through
            // the A class for their track; other batch selections are rejected.
            $eligibility = app(MockClassEligibility::class);
            $selected = DB::table('academic_batches as batches')
                ->join('branches', 'branches.id', '=', 'batches.branch_id')
                ->join('tenants', 'tenants.id', '=', 'branches.tenant_id')
                ->where('batches.id', $data['class_id'])
                ->where('branches.active', true)
                ->whereIn('tenants.status', ['trial', 'active'])
                ->first(['batches.name', 'tenants.id as tenant_id']);
            $track = $selected ? $eligibility->trackForABatch($selected->name) : null;
            if (!$selected || $track === null) {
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
                ->filter(fn ($candidate) => $track === 'PRIME'
                    // Prime collision guard: roll must be in the exact
                    // grade batch from its prefix (rolls repeat elsewhere).
                    ? $candidate->batch_name === $selected->name
                    : ($candidate->batch_name === MockClassEligibility::SIMPLIFY_JEE_BATCH
                        ? $track === 'JEE'
                        : $eligibility->eligibleRestricted($candidate->batch_name, $candidate->roll, $track)));

            // Password Manager deactivation: inactive membership blocks login.
            $candidates = $candidates->reject(fn ($candidate) => DB::table('tenant_memberships')
                ->where('tenant_id', $selected->tenant_id)->where('user_id', $candidate->id)
                ->where('active', false)->exists());
            $matches = $candidates->unique('id')->filter(fn ($candidate) => Hash::check($data['password'], $candidate->password));
            if ($matches->count() !== 1) {
                throw ValidationException::withMessages(['password' => 'Invalid or ambiguous student login. Check your class, roll number and password.']);
            }

            Auth::loginUsingId($matches->first()->id, false);
            // Remember the class chosen in this first login window so
            // /mock-tests never asks JEE/NEET/class again.
            $studentSelection = ['user_id' => (int) $matches->first()->id,
                'track' => strtolower($track), 'class_id' => (int) $data['class_id'],
                'class_name' => $selected->name];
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
                ->where('is_demo', true)->first();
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
        $staff = \Illuminate\Support\Facades\Schema::hasTable('staff_members')
            ? DB::table('staff_members as s')->join('tenants as t','t.id','=','s.tenant_id')
                ->where('s.user_id', Auth::id())->where('s.status','active')
                ->first(['s.is_owner', 's.is_administrator', 's.is_hod', 't.slug']) : null;
        if ($staff && !$studentSelection) {
            $full = !empty($staff->is_owner) || !empty($staff->is_administrator)
                || !empty($staff->is_hod);
            return redirect()->intended(route(
                $full ? 'tenant.staff.index' : 'tenant.my-staff.index', $staff->slug));
        }
        if ($studentSelection || MockFacultyDemo::isDemoUser(Auth::user())
            || $memberships->contains(fn ($m) => in_array($m->role,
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
