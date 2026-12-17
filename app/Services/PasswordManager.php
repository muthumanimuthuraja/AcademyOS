<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * One admin page for every login in the institution: admin, faculty
 * (incl. faculty1..50 + demo), students. Passwords are hashed in the
 * database and can NEVER be displayed — admin resets/generates a new
 * one (shown once) or sets student password = roll number. Every
 * action is audit-logged (existing audit_logs table) without ever
 * recording a password value.
 */
class PasswordManager
{
    public const TYPES = ['admin', 'faculty', 'student'];

    /** All accounts of a tenant with type/batch/school/status. */
    public static function accounts(int $tenantId): array
    {
        $hasLastLogin = Schema::hasColumn('users', 'last_login_at');
        $hasSession = Schema::hasColumn('users', 'active_session_token');
        $users = DB::table('users as u')
            ->leftJoin('tenant_memberships as m', function ($join) use ($tenantId) {
                $join->on('m.user_id', '=', 'u.id')->where('m.tenant_id', $tenantId);
            })
            ->where(function ($q) use ($tenantId) {
                $q->whereNotNull('m.id')
                    ->orWhereIn('u.id', DB::table('student_account_links')
                        ->where('tenant_id', $tenantId)->select('user_id'));
            })
            ->orderBy('u.name')
            ->get(array_filter([
                'u.id', 'u.name', 'u.email', 'u.username', 'u.is_demo',
                'u.faculty_subject', 'u.emp_id', 'u.school', 'u.must_change_password',
                $hasLastLogin ? 'u.last_login_at' : null,
                $hasSession ? 'u.active_session_token' : null,
                $hasSession ? 'u.active_session_at' : null,
                $hasSession ? 'u.active_session_ip' : null,
                'm.role', 'm.active as membership_active',
            ]));

        // Student records (batch/class + branch = school/institute).
        $records = DB::table('student_account_links as links')
            ->join('student_records as s', 's.id', '=', 'links.student_record_id')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('links.tenant_id', $tenantId)
            ->get(['links.user_id', 's.roll', 's.name as record_name',
                'b.name as batch_name', 'br.name as branch_name'])
            ->groupBy('user_id');

        return $users->map(function ($u) use ($records, $hasLastLogin, $hasSession) {
            $mine = $records->get($u->id, collect());
            $type = self::typeOf($u, $mine->isNotEmpty());
            $rolls = $mine->pluck('roll')->unique()->values()->all();
            return [
                'id' => (int) $u->id,
                'name' => $u->name,
                'login_id' => $u->username ?: ($type === 'student' && $rolls
                    ? implode(', ', $rolls) : $u->email),
                'email' => $u->email,
                'username' => $u->username,
                'rolls' => $rolls,
                'type' => $type,
                'role' => $u->role,
                'is_demo' => (bool) $u->is_demo,
                'batches' => $mine->pluck('batch_name')->unique()->values()->all(),
                'school' => $u->school ?: $mine->pluck('branch_name')->unique()->implode(', '),
                'subject' => $u->faculty_subject,
                'emp_id' => $u->emp_id,
                'active' => $u->membership_active === null ? true : (bool) $u->membership_active,
                'must_change_password' => (bool) $u->must_change_password,
                'last_login_at' => $hasLastLogin ? $u->last_login_at : null,
                'session_active' => $hasSession && SingleSession::hasActiveSession($u),
                'session_at' => $hasSession ? $u->active_session_at : null,
                'session_ip' => $hasSession ? $u->active_session_ip : null,
            ];
        })->all();
    }

    public static function typeOf(object $user, bool $hasStudentRecord): string
    {
        if (!empty($user->is_demo) || in_array($user->role ?? null,
            ['faculty', 'teacher', 'faculty_demo'], true)) return 'faculty';
        if (in_array($user->role ?? null, ['owner', 'org_admin', 'branch_admin'], true)) return 'admin';
        if ($hasStudentRecord || ($user->role ?? null) === 'student') return 'student';
        return 'faculty';
    }

    /** Filter accounts by type/batch/school/search (in-memory, tenant scale). */
    public static function filter(array $accounts, array $filters): array
    {
        return array_values(array_filter($accounts, function ($a) use ($filters) {
            if (!empty($filters['type']) && $filters['type'] !== 'all'
                && $a['type'] !== $filters['type']) return false;
            if (!empty($filters['batch'])
                && !in_array($filters['batch'], $a['batches'], true)) return false;
            if (!empty($filters['school'])
                && stripos($a['school'] ?? '', $filters['school']) === false) return false;
            if (!empty($filters['status'])
                && $a['active'] !== ($filters['status'] === 'active')) return false;
            if (!empty($filters['q'])) {
                $haystack = strtolower(implode(' ', array_filter([
                    $a['name'], $a['login_id'], $a['email'], $a['username'],
                    $a['emp_id'], implode(' ', $a['rolls']),
                    implode(' ', $a['batches']), $a['school'], $a['subject'],
                ])));
                if (!str_contains($haystack, strtolower(trim($filters['q'])))) return false;
            }
            return true;
        }));
    }

    /** Strong but readable: e.g. Simplify-4821-Kite (shown once only). */
    public static function generatePassword(): string
    {
        $words = ['Kite', 'River', 'Lotus', 'Tiger', 'Mango', 'Pearl', 'Orbit',
            'Cedar', 'Falcon', 'Harbor', 'Indigo', 'Jasmine', 'Kaveri', 'Lotus'];
        return 'Simplify-'.random_int(100000, 999999).'-'.$words[array_rand($words)]
            .'-'.random_int(10, 99).'!';
    }

    /** Set a password + audit. Returns nothing; caller shows it once. */
    public static function setPassword(int $tenantId, int $actorId, array $account,
        string $password, string $action): void
    {
        DB::table('users')->where('id', $account['id'])->update([
            'password' => Hash::make($password),
            'must_change_password' => false, 'updated_at' => now(),
        ]);
        // Reset kills the account's live session (except actor's own).
        if ((int) $account['id'] !== $actorId) SingleSession::forceLogout((int) $account['id']);
        self::audit($tenantId, $actorId, $action, $account);
    }

    public static function setActive(int $tenantId, int $actorId, array $account, bool $active): void
    {
        $membership = DB::table('tenant_memberships')
            ->where('tenant_id', $tenantId)->where('user_id', $account['id'])->first();
        if ($membership) {
            DB::table('tenant_memberships')->where('id', $membership->id)
                ->update(['active' => $active, 'updated_at' => now()]);
        } else {
            // Student without membership: record inactive state so login blocks.
            DB::table('tenant_memberships')->insert([
                'tenant_id' => $tenantId, 'user_id' => $account['id'],
                'role' => 'student', 'active' => $active,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        if (!$active) SingleSession::forceLogout((int) $account['id']);
        self::audit($tenantId, $actorId, $active ? 'password_manager.activate'
            : 'password_manager.deactivate', $account);
    }

    /** Audit into existing audit_logs — NEVER a password value. */
    public static function audit(int $tenantId, int $actorId, string $action,
        ?array $account = null, array $extra = []): void
    {
        DB::table('audit_logs')->insert([
            'tenant_id' => $tenantId,
            'actor_user_id' => $actorId,
            'action' => $action,
            'entity_type' => $account ? 'user' : 'password_manager',
            'entity_id' => $account ? (string) $account['id'] : null,
            'metadata' => json_encode(array_merge($account ? [
                'login_id' => $account['login_id'], 'name' => $account['name'],
                'type' => $account['type'],
            ] : [], $extra)),
            'ip_address' => request()->ip(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public static function recentAudit(int $tenantId, int $limit = 50): array
    {
        return DB::table('audit_logs as a')
            ->leftJoin('users as actor', 'actor.id', '=', 'a.actor_user_id')
            ->where('a.tenant_id', $tenantId)
            ->where('a.action', 'like', 'password_manager.%')
            ->orderByDesc('a.id')->limit($limit)
            ->get(['a.action', 'a.entity_id', 'a.metadata', 'a.created_at',
                'actor.name as actor_name'])
            ->map(fn ($row) => [
                'action' => $row->action,
                'actor' => $row->actor_name,
                'target' => json_decode($row->metadata ?? '{}', true),
                'at' => $row->created_at,
            ])->all();
    }

    /** Find account by login id for Excel import (username/email/roll). */
    public static function findByLoginId(array $accounts, string $loginId): ?array
    {
        $loginId = trim($loginId);
        foreach ($accounts as $a) {
            if (strcasecmp((string) $a['username'], $loginId) === 0
                || strcasecmp((string) $a['email'], $loginId) === 0
                || in_array($loginId, $a['rolls'], true)) return $a;
        }
        return null;
    }
}
