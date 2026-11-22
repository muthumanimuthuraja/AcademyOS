<?php
namespace App\Http\Middleware;
use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class ResolveTenant {
    public function handle(Request $request,Closure $next):Response {
        $tenant=$request->route('tenant');
        abort_unless($tenant instanceof Tenant && in_array($tenant->status,['trial','active'],true),404);
        $membership=$request->user()->memberships()->where('tenant_id',$tenant->id)->where('active',true)->first();
        abort_unless($membership,403,'No access to this institution.');
        $request->attributes->set('tenantMembership',$membership);
        return $next($request);
    }
}
