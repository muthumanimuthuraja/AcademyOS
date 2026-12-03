<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Tenant;
use App\Support\PortalAccess;
use App\Support\DemoAccess;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request, DemoAccess $demoAccess)
    {
        $memberships = $request->user()->memberships()->where('active', true)
            ->whereHas('tenant', fn ($query) => $query->whereIn('status', ['trial', 'active']))
            ->with('tenant')->get()->sortBy('tenant.name');

        $portal = $request->query('portal');
        if (!is_string($portal) || !isset(PortalAccess::LABELS[$portal])) {
            $portal = null;
        }
        if ($portal !== null) {
            $memberships = $memberships->filter(fn ($member) => PortalAccess::matches($portal, $member));
        }

        $canOpenDemo = $demoAccess->canOpen($request->user());

        return view('dashboard', compact('memberships', 'portal', 'canOpenDemo'));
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

        return view('tenant-dashboard', [
            'tenant' => $tenant, 'membership' => $membership, 'branches' => $branches,
            'setupSteps' => $admin ? $this->setupSteps($tenant, $branches->modelKeys()) : [],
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
