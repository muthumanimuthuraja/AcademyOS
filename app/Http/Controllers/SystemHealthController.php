<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SystemHealthController
{
    public function probe()
    {
        try {
            DB::connection()->getPdo();
            return response()->json([
                'status' => 'ok',
                'app' => config('app.name'),
                'environment' => app()->environment(),
                'database' => 'ok',
            ])->header('Cache-Control', 'no-store');
        } catch (\Throwable $error) {
            report($error);
            return response()->json([
                'status' => 'degraded',
                'app' => config('app.name'),
                'environment' => app()->environment(),
                'database' => 'error',
            ], 503)->header('Cache-Control', 'no-store');
        }
    }

    public function index(Request $request, Tenant $tenant)
    {
        $membership = $request->attributes->get('tenantMembership');
        abort_unless(in_array($membership->role, ['owner', 'org_admin'], true), 403);

        $checks = [];
        try {
            DB::connection()->getPdo();
            $checks[] = ['name' => 'Database connection', 'status' => 'ok', 'detail' => 'The application can connect to its database.'];
        } catch (\Throwable $error) {
            report($error);
            $checks[] = ['name' => 'Database connection', 'status' => 'error', 'detail' => 'The database connection failed.'];
        }

        foreach ([
            'bootstrap/cache' => base_path('bootstrap/cache'),
            'storage/framework/cache' => storage_path('framework/cache'),
            'storage/framework/views' => storage_path('framework/views'),
            'storage/framework/sessions' => storage_path('framework/sessions'),
        ] as $label => $path) {
            $checks[] = [
                'name' => $label,
                'status' => is_dir($path) && is_writable($path) ? 'ok' : 'error',
                'detail' => is_dir($path) && is_writable($path) ? 'Present and writable.' : 'Missing or not writable.',
            ];
        }

        $checks[] = [
            'name' => 'Mail transport',
            'status' => config('mail.default') === 'smtp' ? 'ok' : 'warning',
            'detail' => config('mail.default') === 'smtp' ? 'SMTP is configured.' : 'Mail is using '.config('mail.default').'.',
        ];
        $checks[] = [
            'name' => 'Application mode',
            'status' => app()->environment('production') && !config('app.debug') ? 'ok' : 'warning',
            'detail' => app()->environment('production') && !config('app.debug') ? 'Production-safe settings enabled.' : 'Review APP_ENV and APP_DEBUG before launch.',
        ];

        return response()->view('system-health.index', compact('tenant', 'membership', 'checks'))
            ->header('Cache-Control', 'private, no-store');
    }
}
