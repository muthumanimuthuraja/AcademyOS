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
        if (\App\Services\MockFacultyDemo::isDemoUser($request->user())) {
            // Linked staff logins also get My Staff + schedule; editor routes
            // stay proofreader-only. Shared/unlinked demo: editor only.
            $staff = \Illuminate\Support\Facades\Schema::hasTable('staff_members')
                ? \Illuminate\Support\Facades\DB::table('staff_members')
                    ->where('tenant_id',$tenant->id)->where('user_id',$request->user()->id)
                    ->where('status','active')->first() : null;
            $editor = $request->routeIs('tenant.jee.questions.*','tenant.neet.questions.*',
                'tenant.prime.questions.*','tenant.question-editor.index','tenant.question-editor.console',
                'tenant.question-errors.index','tenant.question-errors.store')
                && !$request->routeIs('tenant.jee.questions.invalid','tenant.neet.questions.invalid',
                    'tenant.prime.questions.invalid');
            $selfService = $request->routeIs('tenant.my-staff.*','tenant.schedule.*','tenant.staff.*');
            if (!(($editor && (!$staff || $staff)) || ($selfService && $staff))) { // all active faculty staff may proofread/edit (Muthu 2026-12-23)
                abort(403,'Faculty demo access is limited to the question editor, error reports and linked staff pages.');
            }
        }
        $request->attributes->set('tenantMembership',$membership);
        return $next($request);
    }
}
