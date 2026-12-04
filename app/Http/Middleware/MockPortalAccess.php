<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MockPortalAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $access = $request->session()->get('mock_test_access');
        if (is_array($access) && in_array($access['track'] ?? null, ['jee', 'neet'], true)
            && (int) ($access['expires_at'] ?? 0) > now()->timestamp
            && (int) ($access['user_id'] ?? 0) > 0
            && (int) ($access['student_record_id'] ?? 0) > 0 && (int) ($access['mock_id'] ?? 0) > 0) {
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
