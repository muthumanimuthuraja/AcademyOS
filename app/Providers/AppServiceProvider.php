<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Centre-scale exam entry hardening.
 *
 * Students write from centres that share one public IP, so the default
 * per-IP throttle key makes the whole centre share one small bucket
 * (login 120/min, portal entry 240/min, start 120/min, autosave
 * 180/min live) and everyone past the bucket gets a 429 "error page".
 * At 1000 students the autosave heartbeat alone (every 5s in the
 * console) is ~12,000 requests/minute from that one IP.
 *
 * These named limiters key the real limit per student (roll/username
 * for unauthenticated entry, student record for start/autosave) and
 * keep only a high per-IP flood ceiling. Brute-force protection is
 * the per-identifier limit (10 tries/minute for one roll), which is
 * stricter for an attacker than the old shared bucket ever was.
 */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // SQLite under concurrent autosaves: WAL lets readers proceed
        // while one writer commits, busy_timeout makes writers queue
        // briefly instead of failing with "database is locked" (500),
        // synchronous=NORMAL is the safe WAL pairing. Only defaults:
        // explicit env/config values win.
        if (config('database.default') === 'sqlite') {
            foreach ([
                'journal_mode' => 'WAL',
                'busy_timeout' => 5000,
                'synchronous' => 'NORMAL',
            ] as $key => $value) {
                if (config("database.connections.sqlite.{$key}") === null) {
                    config(["database.connections.sqlite.{$key}" => $value]);
                }
            }
        }

        // Exam is 15 min reading + 180 min answering, plus login and
        // result viewing. Laravel's 120-minute idle session default
        // can expire a student who is disconnected/idle mid-exam and
        // surface as a CSRF/session error page on the next save.
        // Floor the idle lifetime at 12 hours; a longer configured
        // value is respected.
        if ((int) config('session.lifetime') < 720) {
            config(['session.lifetime' => 720]);
        }
    }

    public function boot(): void
    {
        // Unauthenticated entry: strict per identifier, high IP ceiling
        // so a 1000-student centre burst is not blocked as one bucket.
        $entry = fn (Request $request) => [
            Limit::perMinute(10)->by('entry:'.$request->ip().':'.self::identifier($request)),
            Limit::perMinute(3000)->by('entry-ip:'.$request->ip()),
        ];
        RateLimiter::for('exam-login', $entry);
        RateLimiter::for('exam-access', $entry);

        // Authenticated/portal exam actions: key by student record so
        // every student has their own bucket regardless of centre IP.
        // Start is once per exam; 20/min absorbs retries/double-clicks.
        RateLimiter::for('exam-start', fn (Request $request) => [
            Limit::perMinute(20)->by('start:'.self::recordKey($request)),
            Limit::perMinute(3000)->by('start-ip:'.$request->ip()),
        ]);

        // Autosave: heartbeat every 5s (12/min) + answer clicks.
        // 180/min per student is generous headroom and still stops a
        // runaway/abusive client; no shared IP bucket to exhaust.
        RateLimiter::for('exam-save', fn (Request $request) => [
            Limit::perMinute(180)->by('save:'.self::recordKey($request)),
        ]);
    }

    private static function identifier(Request $request): string
    {
        foreach (['roll', 'username', 'email'] as $field) {
            $value = trim((string) $request->input($field, ''));
            if ($value !== '') {
                return strtolower($value);
            }
        }

        return 'anonymous';
    }

    private static function recordKey(Request $request): string
    {
        $record = $request->route('record');
        if ($record !== null && $record !== '') {
            return 'record:'.$record;
        }

        return 'user:'.($request->user()?->getAuthIdentifier() ?? $request->ip());
    }
}
