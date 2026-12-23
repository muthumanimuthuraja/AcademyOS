<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Tenant;
use App\Services\MockFacultyDemo;
use App\Support\PortalAccess;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Faculty options dashboard (Muthu 2026-12-23): keep the
        // option cards; JEE & NEET / Prime cards open the all-exams
        // list, exam name opens the proofread console. No student
        // essentials/results/certificates or 403 links for faculty.
        $facultySlug = MockFacultyDemo::editorTenantSlug($request->user());
        $facultyStaff = $facultySlug && \Illuminate\Support\Facades\Schema::hasTable('staff_members')
            && DB::table('staff_members')->join('tenants','tenants.id','=','staff_members.tenant_id')
                ->where('tenants.slug',$facultySlug)->where('staff_members.user_id',$request->user()->id)
                ->where('staff_members.status','active')->exists();
        $memberships = $request->user()->memberships()->where('active', true)
            ->whereHas('tenant', fn ($query) => $query->whereIn('status', ['trial', 'active'])->where('slug', 'not like', 'demo-%'))
            ->with('tenant')->get()->sortBy('tenant.name');
        $hasStudentWorkspace = $memberships->contains('role', 'student') || DB::table('student_account_links')
            ->join('tenants', 'tenants.id', '=', 'student_account_links.tenant_id')
            ->where('student_account_links.user_id', $request->user()->id)
            ->whereIn('tenants.status', ['trial', 'active'])->where('tenants.slug', 'not like', 'demo-%')->exists();
        $availablePortals = collect(PortalAccess::LABELS)->filter(fn ($label, $key) => $memberships->contains(fn ($member) => PortalAccess::matches($key, $member)));
        if ($hasStudentWorkspace) $availablePortals->put('student', PortalAccess::LABELS['student']);

        $portal = $request->query('portal');
        if (!is_string($portal) || !isset(PortalAccess::LABELS[$portal])) {
            $portal = null;
        }
        if ($portal !== null && $availablePortals->has($portal)) {
            $memberships = $memberships->filter(fn ($member) => PortalAccess::matches($portal, $member));
        } else {
            $portal = null;
        }
        return view('dashboard', compact('memberships', 'portal', 'availablePortals', 'hasStudentWorkspace', 'facultySlug', 'facultyStaff'));
    }

    public function tenant(Request $request, Tenant $tenant)
    {
        $membership = $request->attributes->get('tenantMembership');
        $branches = $tenant->branches()->where('active', true);
        $admin = in_array($membership->role, ['owner', 'org_admin'], true);
        if (!$admin) {
            $branches->whereIn('id', $membership->branches()->select('branches.id'));
        }

        $branches = $branches->orderBy('name')->get();

        $analytics = null;
        if (in_array($membership->role, ['owner', 'org_admin', 'branch_admin', 'faculty', 'teacher'], true)) {
            $branchIds = $branches->modelKeys();
            $batchIds = DB::table('academic_batches')->whereIn('branch_id', $branchIds)->pluck('id');
            $studentQuery = DB::table('student_records')->whereIn('academic_batch_id', $batchIds);
            $studentCount = (clone $studentQuery)->count();
            $today = now($tenant->timezone)->toDateString();
            $attendance = DB::table('daily_attendance')
                ->join('student_records', 'student_records.id', '=', 'daily_attendance.student_record_id')
                ->whereIn('student_records.academic_batch_id', $batchIds)
                ->where('attendance_date', $today)
                ->selectRaw("SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
                    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
                    SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
                    COUNT(*) as marked")->first();
            $analytics = [
                'students' => $studentCount,
                'attendance' => [
                    'marked' => (int) ($attendance->marked ?? 0),
                    'present' => (int) ($attendance->present ?? 0),
                    'absent' => (int) ($attendance->absent ?? 0),
                    'late' => (int) ($attendance->late ?? 0),
                ],
                'published_results' => DB::table('exam_result_publications')
                    ->join('exam_runs', 'exam_runs.id', '=', 'exam_result_publications.exam_run_id')
                    ->where('exam_runs.tenant_id', $tenant->id)->whereNull('withdrawn_at')
                    ->where('published_at', '<=', now())->count(),
                'faculty_reports' => DB::table('faculty_work_logs')->where('tenant_id', $tenant->id)
                    ->where('work_date', $today)->count(),
            ];
        }

        return view('tenant-dashboard', [
            'tenant' => $tenant, 'membership' => $membership, 'branches' => $branches,
            'setupSteps' => $admin ? $this->setupSteps($tenant, $branches->modelKeys()) : [],
            'analytics' => $analytics,
        ]);
    }

    private function setupSteps(Tenant $tenant, array $branchIds): array
    {
        $recordsUrl = route('tenant.records.index', $tenant);
        $batches = DB::table('academic_batches')->whereIn('branch_id', $branchIds);
        $firstBatch = (clone $batches)->orderBy('id')->value('id');
        $enrolled = DB::table('student_records')
            ->whereIn('academic_batch_id', $batches->select('id'));
        $populatedBatch = (clone $enrolled)->orderBy('academic_batch_id')->value('academic_batch_id');
        $attendanceRecorded = DB::table('daily_attendance')
            ->whereIn('student_record_id', $enrolled->select('id'))->exists();
        $examSaved = DB::table('exam_runs')->where('tenant_id', $tenant->id)->exists();

        return [
            ['Add a branch', 'Create a campus or use one branch for your institution.', $recordsUrl.'#add-branch', $branchIds !== []],
            ['Create a batch', 'Add a class or coaching batch and select its academic year.', $branchIds ? $recordsUrl.'#add-batch' : null, $firstBatch !== null],
            ['Add a student', 'Enter the first student’s name and roll number in the batch.', $firstBatch ? route('tenant.records.show', [$tenant, $firstBatch]).'#add-student' : null, $populatedBatch !== null],
            ['Mark attendance', 'Open the daily register for a batch that has students.', $populatedBatch ? route('tenant.records.attendance', [$tenant, $populatedBatch]) : null, $attendanceRecorded],
            ['Save an exam result', 'Score an exam and save the result for review.', route('tenant.exams.index', $tenant).'#new-score-run', $examSaved],
        ];
    }

    public function branch(Request $request, Tenant $tenant, Branch $branch)
    {
        $membership = $request->attributes->get('tenantMembership');
        abort_unless($membership->canAccessBranch($branch), 403);

        return view('branch', compact('tenant', 'branch'));
    }
}
