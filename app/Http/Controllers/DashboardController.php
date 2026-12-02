<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Tenant;
use App\Support\PortalAccess;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DashboardController extends Controller
{
    public function index(Request $request)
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

        return view('dashboard', compact('memberships', 'portal'));
    }

    public function tenant(Request $request, Tenant $tenant)
    {
        $membership = $request->attributes->get('tenantMembership');
        $branches = $tenant->branches()->where('active', true);
        if (!in_array($membership->role, ['owner', 'org_admin'], true)) {
            $branches->whereIn('id', $membership->branches()->select('branches.id'));
        }

        return view('tenant-dashboard', [
            'tenant' => $tenant, 'membership' => $membership, 'branches' => $branches->orderBy('name')->get(),
        ]);
    }

    public function branch(Request $request, Tenant $tenant, Branch $branch)
    {
        $membership = $request->attributes->get('tenantMembership');
        abort_unless($membership->canAccessBranch($branch), 403);

        return view('branch', compact('tenant', 'branch'));
    }
}
