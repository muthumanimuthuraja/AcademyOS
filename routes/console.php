<?php
use Illuminate\Support\Facades\Artisan;
Artisan::command('academyos:about', function () {
    $this->comment('AcademyOS Stage 1 tenancy foundation');
});

\Illuminate\Support\Facades\Artisan::command('jee:finalize', function () {
    app(\App\Services\JeeMockAttempts::class)->finalizeExpired();
});
\Illuminate\Support\Facades\Schedule::command('jee:finalize')->everyMinute()->withoutOverlapping();
