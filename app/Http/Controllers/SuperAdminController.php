<?php
namespace App\Http\Controllers;
use App\Models\Tenant;
use App\Services\SuperAdminPanel;
use Illuminate\Http\Request;
/**
 * Super Admin panel (Muthu 2026-12-19): one control page for the owner.
 * Strictly owner/org_admin — faculty/demo, staff administrators and
 * students get 403 (same gate as Emergency Panel / Password Manager).
 * Read-only: actions live on their existing pages, linked from here.
 * Student login and student routes are not touched.
 */
class SuperAdminController {
 public function index(Request $request,Tenant $tenant,SuperAdminPanel $panel) {
  abort_unless(in_array($request->attributes->get('tenantMembership')?->role,
   ['owner','org_admin'],true),403);
  return response()->view('super-admin',[
   'tenant'=>$tenant,'d'=>$panel->data($tenant->id),
  ])->header('Cache-Control','private, no-store');
 }
}
