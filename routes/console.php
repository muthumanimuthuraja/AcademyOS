<?php
use Illuminate\Support\Facades\Artisan;
Artisan::command('academyos:about', function () {
    $this->comment('AcademyOS Stage 1 tenancy foundation');
});

\Illuminate\Support\Facades\Artisan::command('jee:finalize', function () {
    app(\App\Services\JeeMockAttempts::class)->finalizeExpired();
});
\Illuminate\Support\Facades\Schedule::command('jee:finalize')->everyMinute()->withoutOverlapping();

Artisan::command('academyos:archive-demo-workspaces {--apply : Suspend verified synthetic workspaces}', function () {
    $workspaces = \App\Models\Tenant::where('slug', 'like', 'demo-workspace-%')
        ->where('name', 'Demo Institution')->where('type', 'academy')->whereIn('status', ['active', 'trial'])
        ->get(['id', 'slug'])->filter(function ($tenant) {
            if (!preg_match('/\Ademo-workspace-([1-9][0-9]*)\z/', $tenant->slug, $parts)) return false;

            return $tenant->memberships()->where('user_id', (int) $parts[1])->where('role', 'owner')->exists()
                && $tenant->branches()->where('code', 'DEMO-MAIN')->exists();
        });

    $this->line('Verified synthetic workspaces eligible to archive: '.$workspaces->count());
    if (!$this->option('apply')) return 0;

    if (!app()->environment('staging') || config('academy.demo_enabled')) {
        $this->error('Apply only on staging after setting ACADEMY_DEMO_ENABLED=false.');
        return 1;
    }

    $count = \App\Models\Tenant::whereIn('id', $workspaces->pluck('id'))->whereIn('status', ['active', 'trial'])
        ->update(['status' => 'suspended']);
    $this->info("Archived $count synthetic workspaces.");
    return 0;
});
