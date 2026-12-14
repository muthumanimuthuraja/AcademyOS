<?php

namespace App\Http\Middleware;

use Closure;
use App\Services\SingleSession;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MockPortalAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $access = $request->session()->get('mock_test_access');
        $mockIds = is_array($access)
            ? array_filter(array_map('intval', (array) ($access['mock_ids'] ?? [])))
            : [];
        if (is_array($access) && in_array($access['track'] ?? null, ['jee', 'neet'], true)
            && (int) ($access['expires_at'] ?? 0) > now()->timestamp
            && (int) ($access['user_id'] ?? 0) > 0
            && (int) ($access['student_record_id'] ?? 0) > 0
            && ((int) ($access['mock_id'] ?? 0) > 0 || !empty($mockIds))) {
            if (!SingleSession::validateById((int) $access['user_id'], $request)) {
                $request->session()->forget('mock_test_access');
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['message' => SingleSession::MESSAGE,
                        'code' => 'single_session'], 401)
                        ->header('Cache-Control', 'private, no-store');
                }
                return redirect()->route('login')
                    ->withErrors(['roll' => SingleSession::MESSAGE]);
            }
            return $next($request);
        }
        $request->session()->forget('mock_test_access');
        if ($request->user()) {
            if ($request->user()->must_change_password) return redirect()->route('password.edit');
            return $next($request);
        }
        return redirect()->guest(route('login'));
    }
}
