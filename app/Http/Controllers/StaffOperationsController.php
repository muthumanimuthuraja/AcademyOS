<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffOperationsController
{
    private function membership(Request $request): TenantMembership
    {
        return $request->attributes->get('tenantMembership');
    }

    private function admin(Request $request): void
    {
        abort_unless(in_array($this->membership($request)->role, ['owner', 'org_admin'], true), 403);
    }

    private function staff(Request $request, Tenant $tenant)
    {
        $membership = $this->membership($request);
        $query = DB::table('staff_profiles as staff')->where('staff.tenant_id', $tenant->id)->where('staff.active', true);
        if (!in_array($membership->role, ['owner', 'org_admin'], true)) {
            $query->where('staff.user_id', $request->user()->id);
        }
        return $query;
    }

    public function index(Request $request, Tenant $tenant)
    {
        abort_unless(in_array($this->membership($request)->role, ['owner', 'org_admin', 'branch_admin', 'faculty', 'teacher'], true), 403);
        $date = $request->validate(['date' => 'sometimes|date_format:Y-m-d'])['date'] ?? now($tenant->timezone)->toDateString();
        $staff = $this->staff($request, $tenant)->join('users', 'users.id', '=', 'staff.user_id')
            ->leftJoin('staff_attendance as attendance', fn ($join) => $join->on('attendance.staff_profile_id', '=', 'staff.id')->where('attendance.attendance_date', $date))
            ->orderBy('users.name')->get(['staff.*', 'users.name', 'users.email', 'attendance.status as attendance_status']);
        $reports = DB::table('staff_daily_reports as reports')->join('staff_profiles as staff', 'staff.id', '=', 'reports.staff_profile_id')
            ->join('users', 'users.id', '=', 'staff.user_id')->where('reports.tenant_id', $tenant->id)->where('reports.report_date', $date)
            ->when(!in_array($this->membership($request)->role, ['owner', 'org_admin'], true), fn ($q) => $q->where('staff.user_id', $request->user()->id))
            ->latest('reports.id')->get(['reports.*', 'users.name as staff_name', 'staff.subject as staff_subject']);
        return response()->view('staff.operations', compact('tenant', 'date', 'staff', 'reports'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, Tenant $tenant)
    {
        $this->admin($request);
        $data = $request->validate([
            'name' => 'required|string|max:120', 'email' => 'required|email|max:190',
            'employee_id' => ['required', 'string', 'max:40', Rule::unique('staff_profiles')->where('tenant_id', $tenant->id)],
            'designation' => 'required|string|max:80', 'subject' => 'nullable|string|max:80',
            'phone' => 'nullable|string|max:30', 'joined_on' => 'nullable|date_format:Y-m-d',
        ]);
        $user = User::firstOrCreate(['email' => strtolower($data['email'])], [
            'name' => $data['name'], 'password' => Hash::make(str()->random(32)), 'must_change_password' => true,
        ]);
        $user->update(['name' => $data['name']]);
        TenantMembership::updateOrCreate(['tenant_id' => $tenant->id, 'user_id' => $user->id], ['role' => 'faculty', 'active' => true]);
        DB::table('staff_profiles')->insert([
            'tenant_id' => $tenant->id, 'user_id' => $user->id, 'employee_id' => strtoupper($data['employee_id']),
            'designation' => $data['designation'], 'subject' => $data['subject'] ?? null, 'phone' => $data['phone'] ?? null,
            'joined_on' => $data['joined_on'] ?? null, 'active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        return back()->with('status', 'Staff profile created. The staff member can sign in with their email after an administrator sets or shares a password.');
    }

    public function attendance(Request $request, Tenant $tenant)
    {
        $this->admin($request);
        $data = $request->validate(['date' => 'required|date_format:Y-m-d', 'marks' => 'required|array', 'marks.*' => 'required|in:present,absent,leave,late']);
        $ids = array_keys($data['marks']);
        $valid = DB::table('staff_profiles')->where('tenant_id', $tenant->id)->whereIn('id', $ids)->count();
        abort_unless($valid === count($ids), 422);
        $rows = collect($data['marks'])->map(fn ($status, $id) => ['tenant_id' => $tenant->id, 'staff_profile_id' => $id, 'attendance_date' => $data['date'], 'status' => $status, 'marked_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()])->values()->all();
        DB::table('staff_attendance')->upsert($rows, ['staff_profile_id', 'attendance_date'], ['status', 'marked_by', 'updated_at']);
        return back()->with('status', 'Staff attendance saved.');
    }

    public function report(Request $request, Tenant $tenant)
    {
        $membership = $this->membership($request);
        abort_unless(in_array($membership->role, ['owner', 'org_admin', 'branch_admin', 'faculty', 'teacher'], true), 403);
        $data = $request->validate(['report_date' => 'required|date_format:Y-m-d', 'category' => 'required|in:Teaching,Planning,Student support,Exam duty,Administration,Leave', 'subject' => 'nullable|string|max:80', 'title' => 'required|string|max:160', 'body' => 'required|string|max:5000', 'staff_profile_id' => 'nullable|integer']);
        $profile = DB::table('staff_profiles')->where('tenant_id', $tenant->id)->where('user_id', $request->user()->id)->where('active', true)->first();
        if (in_array($membership->role, ['owner', 'org_admin'], true) && $request->filled('staff_profile_id')) {
            $profile = DB::table('staff_profiles')->where('tenant_id', $tenant->id)->where('id', $data['staff_profile_id'])->where('active', true)->first();
        }
        abort_unless($profile || in_array($membership->role, ['owner', 'org_admin'], true), 403);
        $profile ??= DB::table('staff_profiles')->where('tenant_id', $tenant->id)->where('id', $request->input('staff_profile_id'))->first() ?? abort(422);
        DB::table('staff_daily_reports')->insert(['tenant_id' => $tenant->id, 'staff_profile_id' => $profile->id, 'report_date' => $data['report_date'], 'category' => $data['category'], 'subject' => $data['subject'] ?? null, 'title' => $data['title'], 'body' => $data['body'], 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('status', 'Daily staff report submitted.');
    }
}
