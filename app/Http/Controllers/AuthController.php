<?php

namespace App\Http\Controllers;

use App\Models\User;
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
            ->orderBy('tenants.name')->orderBy('branches.name')->orderBy('batches.name')
            ->get(['batches.id', 'batches.name', 'batches.academic_year', 'branches.name as branch_name', 'tenants.name as institution_name']);

        return view('auth.login', compact('classes'));
    }

    public function login(Request $request)
    {
        $request->validate(['account_type' => ['sometimes', 'in:staff,student']]);
        $accountType = $request->input('account_type', 'staff');

        if ($accountType === 'student') {
            $data = $request->validate([
                'class_id' => ['required', 'integer'],
                'roll' => ['required', 'string', 'max:40'],
                'password' => ['required', 'string'],
            ]);

            $candidates = DB::table('student_account_links as links')
                ->join('users', 'users.id', '=', 'links.user_id')
                ->join('student_records as students', 'students.id', '=', 'links.student_record_id')
                ->join('academic_batches as batches', 'batches.id', '=', 'students.academic_batch_id')
                ->join('branches as campuses', 'campuses.id', '=', 'batches.branch_id')
                ->join('tenants', 'tenants.id', '=', 'campuses.tenant_id')
                ->whereColumn('links.tenant_id', 'tenants.id')
                ->where('batches.id', $data['class_id'])
                ->where('students.roll', trim($data['roll']))
                ->where('campuses.active', true)
                ->whereIn('tenants.status', ['trial', 'active'])
                ->get(['users.id', 'users.password']);

            $matches = $candidates->unique('id')->filter(fn ($candidate) => Hash::check($data['password'], $candidate->password));
            if ($matches->count() !== 1) {
                throw ValidationException::withMessages(['password' => 'Invalid or ambiguous student login. Check your class, roll number and password.']);
            }

            Auth::loginUsingId($matches->first()->id, false);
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

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
