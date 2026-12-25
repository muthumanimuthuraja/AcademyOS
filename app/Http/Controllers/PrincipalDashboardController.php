<?php
namespace App\Http\Controllers;
use App\Models\Tenant;
use App\Services\PrincipalDashboard;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
class PrincipalDashboardController extends Controller{
 public function index(Request $request,Tenant $tenant){
  $m=$request->attributes->get('tenantMembership');
  abort_unless($m && in_array($m->role,[PrincipalDashboard::ROLE,'owner','org_admin'],true),403);
  return view('principal.dashboard',['tenant'=>$tenant]+app(PrincipalDashboard::class)->data($tenant));
 }
}
