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
        // Faculty demo (editor-only): every other tenant route is denied,
        // so the shared demo login can never reach settings, candidates,
        // roster, publish or records.
        if ($membership->role === \App\Services\MockFacultyDemo::ROLE
            && !\App\Services\MockFacultyDemo::isDemoUser($request->user())) {
            abort(403,'No access to this institution.');
        }
        if (\App\Services\MockFacultyDemo::isDemoUser($request->user())
            && !$request->routeIs('tenant.jee.questions.*','tenant.neet.questions.*','tenant.question-errors.index','tenant.question-errors.store')) {
            abort(403,'Faculty demo access is limited to the question editor and error reports.');
        }
        $request->attributes->set('tenantMembership',$membership);
        return $next($request);
    }
}
