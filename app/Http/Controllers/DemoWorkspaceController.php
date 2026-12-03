<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\DemoWorkspace;
use App\Support\DemoAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DemoWorkspaceController
{
    public function create(Request $request, DemoWorkspace $demo, DemoAccess $access): RedirectResponse
    {
        abort_unless($access->canOpen($request->user()), 403);

        return redirect()->route('tenant.dashboard', $demo->open($request->user()));
    }

    public function store(Request $request, Tenant $tenant, DemoWorkspace $demo): RedirectResponse
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin'], true), 403);

        return redirect()->route('tenant.dashboard', $demo->open($request->user()));
    }
}
