<?php

namespace App\\Http\\Controllers;

use Illuminate\\Http\\Request;
use Illuminate\\Routing\\Controller;
use Illuminate\\Support\\Facades\\Auth;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Validation\\ValidationException;

class AuthController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'account_type' => ['sometimes', 'in:staff,student'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'roll' => ['required_if:account_type,student', 'nullable', 'string', 'max:40'],
        ]);
        $accountType = $data['account_type'] ?? 'staff';

        if (!Auth::attempt(['email' => $data['email'], 'password' => $data['password']], false)) {
            throw ValidationException::withMessages(['email' => 'Invalid credentials.']);
        }

        if ($accountType === 'student') {
            $linked = DB::table('student_account_links as links')
                ->join('student_records as students', 'students.id', '=', 'links.student_record_id')
                ->join('academic_batches as batches', 'batches.id', '=', 'students.academic_batch_id')
                ->join('branches as campuses', 'campuses.id', '=', 'batches.branch_id')
                ->join('tenants', 'tenants.id', '=', 'campuses.tenant_id')
                ->where('links.user_id', Auth::id())
                ->whereColumn('links.tenant_id', 'tenants.id')
                ->where('students.roll', trim($data['roll']))
                ->where('campuses.active', true)
                ->whereIn('tenants.status', ['trial', 'active'])
                ->exists();

            if (!$linked) {
                Auth::logout();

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
