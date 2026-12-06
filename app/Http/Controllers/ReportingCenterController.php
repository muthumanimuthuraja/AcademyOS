<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Request;

class ReportingCenterController
{
    public function index(Request $request, Tenant $tenant)
    {
        $membership = $request->attributes->get('tenantMembership');
        abort_unless(in_array($membership->role, [
            'owner', 'org_admin', 'branch_admin', 'faculty', 'teacher',
        ], true), 403);

        $admin = in_array($membership->role, ['owner', 'org_admin', 'branch_admin'], true);

        return response()->view('reports.index', compact('tenant', 'membership', 'admin'))
            ->header('Cache-Control', 'private, no-store');
    }
}
