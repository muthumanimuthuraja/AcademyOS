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
        $studentClasses = DB::table('student_account_links as links')
            ->join('student_records as students', 'students.id', '=', 'links.student_record_id')
            ->join('academic_batches as batches', 'batches.id', '=', 'students.academic_batch_id')
            ->join('branches as campuses', 'campuses.id', '=', 'batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'campuses.tenant_id')
            ->whereColumn('links.tenant_id', 'tenants.id')
            ->where('campuses.active', true)
            ->whereIn('tenants.status', ['trial', 'active'])
            ->distinct()
            ->orderBy('batches.name')
            ->pluck('batches.name');

        return view('auth.login', compact('studentClasses'));
    }

    public function login(Request $request)
    {
        $request->validate(['account_type' => ['sometimes', 'in:staff,student']]);
        $accountType = $request->input('account_type', 'staff');

        if ($accountType === 'student') {
            $data = $request->validate([
                'class_name' => ['required', 'string', 'max:80'],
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
                ->where('students.roll', trim($data['roll']))
                ->where('batches.name', trim($data['class_name']))
                ->where('campuses.active', true)
                ->whereIn('tenants.status', ['trial', 'active'])
                ->get(['users.id', 'users.password']);

            $matches = $candidates->filter(fn ($candidate) => Hash::check($data['password'], $candidate->password));
            if ($matches->count() !== 1) {
                throw ValidationException::withMessages(['password' => 'Invalid class, roll number, or password.']);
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
