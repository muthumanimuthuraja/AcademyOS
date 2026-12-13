<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Centre-scale entry: 1000 students share one public IP, so limits
 * must key per student, not per IP.
 */
class ExamRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_limit_keys_per_roll_not_per_centre_ip(): void
    {
        $limiter = RateLimiter::limiter('exam-login');
        $this->assertNotNull($limiter);

        $keys = [];
        for ($i = 1; $i <= 1000; $i++) {
            $request = Request::create('/login', 'POST', ['roll' => (string) (13000 + $i)]);
            $request->server->set('REMOTE_ADDR', '203.0.113.10');
            $limits = $limiter($request);
            // Per-roll bucket is unique per student; IP ceiling is shared
            // but high enough for a full centre burst.
            $keys[] = $limits[0]->key;
            $this->assertSame(10, $limits[0]->maxAttempts);
            $this->assertGreaterThanOrEqual(1000, $limits[1]->maxAttempts);
        }
        $this->assertCount(1000, array_unique($keys));
    }

    public function test_save_limit_keys_per_student_record(): void
    {
        $limiter = RateLimiter::limiter('exam-save');
        $this->assertNotNull($limiter);

        $keys = [];
        for ($i = 1; $i <= 1000; $i++) {
            $request = Request::create("/jee/7/{$i}", 'POST');
            $request->server->set('REMOTE_ADDR', '203.0.113.10');
            $request->setRouteResolver(fn () => new class($i)
            {
                public function __construct(private int $record) {}

                public function parameter($name, $default = null)
                {
                    return $name === 'record' ? $this->record : $default;
                }
            });
            // Route parameter access in the limiter uses $request->route('record').
            $limits = $limiter($request);
            $keys[] = $limits[0]->key;
            // Heartbeat is 12/min; per-student allowance must cover it
            // plus answer clicks with wide headroom.
            $this->assertGreaterThanOrEqual(120, $limits[0]->maxAttempts);
            $this->assertCount(1, $limits, 'autosave must have no shared per-IP bucket');
        }
        $this->assertCount(1000, array_unique($keys));
    }

    public function test_same_roll_brute_force_is_still_limited(): void
    {
        // 10 failed logins for one roll from the centre IP pass the
        // throttle (and fail validation); the 11th is a 429. Other
        // rolls from the same IP are unaffected.
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', [
                'account_type' => 'student', 'class_id' => 1,
                'roll' => '13999', 'password' => 'wrong',
            ])->assertStatus(302);
        }
        $this->post('/login', [
            'account_type' => 'student', 'class_id' => 1,
            'roll' => '13999', 'password' => 'wrong',
        ])->assertStatus(429);

        $this->post('/login', [
            'account_type' => 'student', 'class_id' => 1,
            'roll' => '13001', 'password' => 'wrong',
        ])->assertStatus(302);
    }

    public function test_sqlite_and_session_hardening_config(): void
    {
        $this->assertSame('WAL', config('database.connections.sqlite.journal_mode'));
        $this->assertSame(5000, config('database.connections.sqlite.busy_timeout'));
        $this->assertGreaterThanOrEqual(720, (int) config('session.lifetime'));
    }
}
