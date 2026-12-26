<?php
namespace App\Http\Middleware;
use App\Services\PrincipalDashboard;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

/**
 * Principal (principal_view) is view-only: the ONLY page it may open is
 * its own dashboard. Any other route (old bookmark, home, /dashboard,
 * tenant pages, exam lobbies, write POSTs) redirects there instead of
 * showing a 403 page (Muthu 2026-12-26 screenshot). Logout stays open,
 * plus public static assets the browser/PWA needs. The redirect also
 * blocks writes: the original handler never runs.
 */
class PrincipalViewOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        // Sessionless public routes (home, brand/PWA assets) have no
        // logged-in user to check; they are public for everyone.
        if (!$request->hasSession()) {
            return $next($request);
        }
        $user = $request->user();
        if (!$user || !Schema::hasTable('tenant_memberships')) {
            return $next($request);
        }
        $slug = DB::table('tenant_memberships as m')
            ->join('tenants as t', 't.id', '=', 'm.tenant_id')
            ->where('m.user_id', $user->id)->where('m.active', true)
            ->where('m.role', PrincipalDashboard::ROLE)
            ->whereIn('t.status', ['trial', 'active'])
            ->value('t.slug');
        if (!$slug) {
            return $next($request);
        }
        $allowed = $request->routeIs(
            'logout', 'brand.asset', 'pwa.*', 'session.token', 'healthz',
        ) || ($request->routeIs('tenant.principal.index')
            && optional($request->route('tenant'))->slug === $slug);
        if ($allowed) {
            return $next($request);
        }
        return redirect()->route('tenant.principal.index', $slug);
    }
}
