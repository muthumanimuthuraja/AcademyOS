<?php
namespace App\Http\Middleware;
use App\Services\SingleSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSingleSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && !$request->routeIs('logout')
            && !SingleSession::validate($user, $request)) {
            Auth::logout();
            $request->session()->forget('mock_test_access');
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => SingleSession::MESSAGE,
                    'code' => 'single_session'], 401)
                    ->header('Cache-Control', 'private, no-store');
            }
            return redirect()->route('login')->withErrors(['email' => SingleSession::MESSAGE]);
        }
        return $next($request);
    }
}
