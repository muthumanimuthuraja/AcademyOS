<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * ONE active login session per user account (Muthu 2026-12-14:
 * "anyone login one time only"). Sessions are file-based, so the
 * current session is identified by a random token: its SHA-256 hash
 * lives on users.active_session_token, the plain token in that
 * browser session. A second login anywhere replaces the hash, so the
 * first device is logged out on its next request/save/heartbeat.
 * Exam attempts/answers are server-side rows and are never touched —
 * the student logs in again and resumes the same attempt.
 * Only the shared studentadminsimplify demo is exempt (many faculty
 * share it; single-session would kick them off each other).
 */
class SingleSession
{
    public const EXEMPT_USERNAME = 'studentadminsimplify';
    public const MESSAGE = 'You were logged out because this account was logged in on another device. Your saved answers are safe — log in again to continue.';

    public static function isExempt(?User $user): bool
    {
        return $user && strcasecmp((string) $user->username, self::EXEMPT_USERNAME) === 0;
    }

    private static function key(int $userId): string { return 'single_session_token_'.$userId; }
    private static function ready(): bool { return Schema::hasColumn('users', 'active_session_token'); }

    /** Claim this browser as the one active session, kicking others. */
    public static function claim(User $user, Request $request): void
    {
        if (self::isExempt($user) || !self::ready()) return;
        $token = Str::random(64);
        DB::table('users')->where('id', $user->id)->update([
            'active_session_token' => hash('sha256', $token),
            'active_session_at' => now(),
            'active_session_ip' => $request->ip(),
        ]);
        $request->session()->put(self::key($user->id), $token);
    }

    public static function claimById(int $userId, Request $request): void
    {
        $user = User::find($userId);
        if ($user) self::claim($user, $request);
    }

    /**
     * Is this browser still the active session for the user?
     * A pre-feature session (no token anywhere) claims itself once so
     * nobody is mass-logged-out at deploy; after that, mismatch = kicked.
     */
    public static function validate(User $user, Request $request): bool
    {
        if (self::isExempt($user) || !self::ready()) return true;
        $row = DB::table('users')->where('id', $user->id)
            ->first(['active_session_token', 'active_session_at']);
        if (!$row) return false;
        $sessionToken = $request->session()->get(self::key($user->id));
        if (!$row->active_session_token) {
            if ($sessionToken) return false;
            self::claim($user, $request);
            return true;
        }
        return is_string($sessionToken) && $sessionToken !== ''
            && hash_equals($row->active_session_token, hash('sha256', $sessionToken));
    }

    public static function validateById(int $userId, Request $request): bool
    {
        $user = User::find($userId);
        return $user ? self::validate($user, $request) : false;
    }

    /** Admin force logout: current session dies on next request. */
    public static function forceLogout(int $userId): void
    {
        if (!self::ready()) return;
        // Random sentinel hash nobody holds; next real login replaces it.
        DB::table('users')->where('id', $userId)->update([
            'active_session_token' => hash('sha256', Str::random(64)),
            'active_session_at' => null, 'active_session_ip' => null,
        ]);
    }

    /** Own logout: clear only if this browser is the active one. */
    public static function clearIfCurrent(User $user, Request $request): void
    {
        if (self::isExempt($user) || !self::ready()) return;
        $sessionToken = $request->session()->get(self::key($user->id));
        if (!is_string($sessionToken) || $sessionToken === '') return;
        DB::table('users')->where('id', $user->id)
            ->where('active_session_token', hash('sha256', $sessionToken))
            ->update(['active_session_token' => null, 'active_session_at' => null,
                'active_session_ip' => null]);
    }

    public static function hasActiveSession(object $userRow): bool
    {
        return !empty($userRow->active_session_token) && !empty($userRow->active_session_at);
    }
}
