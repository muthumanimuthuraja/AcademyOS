<?php
namespace App\Http\Controllers;
use App\Models\Branch;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
class DashboardController extends Controller {
    public function index(Request $request){
        $memberships=$request->user()->memberships()->where('active',true)
            ->whereHas('tenant',fn($q)=>$q->whereIn('status',['trial','active']))->with('tenant')->get();
        return view('dashboard',compact('memberships'));
    }
    public function tenant(Request $request,Tenant $tenant){
        $membership=$request->attributes->get('tenantMembership');
        $branches=$tenant->branches()->where('active',true)
            ->when(!in_array($membership->role,['owner','org_admin'],true),
                fn($q)=>$q->whereHas('dummyImpossibleRelation')); // replaced below
        $branches=$tenant->branches()->where('active',true);
        if (!in_array($membership->role,['owner','org_admin'],true)) {
            $branches->whereIn('id',$membership->branches()->select('branches.id'));
        }
        return view('tenant-dashboard',['tenant'=>$tenant,'branches'=>$branches->orderBy('name')->get()]);
    }
    public function branch(Request $request,Tenant $tenant,Branch $branch){
        $membership=$request->attributes->get('tenantMembership');
        abort_unless($membership->canAccessBranch($branch),403);
        return view('branch',['tenant'=>$tenant,'branch'=>$branch]);
    }
}
