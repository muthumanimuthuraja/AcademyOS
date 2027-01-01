<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
/**
 * Faculty demo account (Muthu 2026-12-13): username AND password are both
 * "studentadminsimplify" (his chosen shared faculty credential).
 *
 * One demo user + one linked student record ("Faculty Demo" batch, roll
 * FACULTY-DEMO) that is a candidate in EVERY JEE/NEET mock of the tenant,
 * so faculty see the exact student experience: bypasses entry_closed and
 * entry date/time gates, no reading lock, no deadline/auto-submit, no
 * violation auto-submit, results/solutions always visible, own attempt
 * resettable. Demo is excluded from Total Results, live monitor,
 * subject-wise tables, CSV and rank/percentile cohorts.
 *
 * Admin power is scoped to the question editor only (tenant membership
 * role faculty_demo; ResolveTenant blocks every other tenant route).
 * The account can see answers/solutions and edit questions: faculty only.
 */
class MockFacultyDemo
{
    public const USERNAME = 'studentadminsimplify';
    public const EMAIL = 'studentadminsimplify@simplify.invalid';
    public const NAME = 'Faculty Demo (Student View)';
    public const BATCH = 'Faculty Demo';
    public const ROLL = 'FACULTY-DEMO';
    public const ROLE = 'faculty_demo';
    public const SUBJECTS = ['Physics', 'Chemistry', 'Mathematics', 'Biology'];

    public static function isDemoUser($user): bool
    {
        return $user && !empty($user->is_demo);
    }
    /** studentadminsimplify = exact original student (2026-12-28): all exams
     *  entry-open, but NO answers/solutions/proofread/editor/reset/skip;
     *  shuffled set, reading, timer, fullscreen violations like students. */
    public static function isStudentDemoUser($user): bool { return self::isDemoUser($user) && ($user->username ?? null) === self::USERNAME || (self::isDemoUser($user) && ($user->username ?? null) === 'playreviewer')); }
    public static function isFacultyDemoUser($user): bool { return self::isDemoUser($user) && !self::isStudentDemoUser($user); }
    public static function isStudentDemoRecord(int $id): bool { return DB::table('student_records')->where('id',$id)->value('roll') === self::ROLL || DB::table('student_records')->where('id', $id)->value('roll') === 'FAC-PLAYREVIEWER'; }
    public static function isFacultyDemoRecord(int $id): bool { return self::isDemoRecord($id) && !self::isStudentDemoRecord($id); }

    /** Tenant slug where a faculty (is_demo, faculty_demo membership,
     *  ses001..35 FAC-linked) login lands: the Question Paper Editor
     *  hub. Null for admins/students/real staff-only logins. */
    public static function editorTenantSlug($user): ?string
    {
        if (!self::isFacultyDemoUser($user)) return null;
        $roles = DB::table('tenant_memberships as m')->join('tenants as t','t.id','=','m.tenant_id')
            ->where('m.user_id',$user->id)->where('m.active',true)
            ->whereIn('t.status',['trial','active'])->where('t.slug','not like','demo-%')
            ->get(['m.role','t.slug']);
        if ($roles->contains(fn ($m) => in_array($m->role,['owner','org_admin','branch_admin'],true))) return null;
        return $roles->firstWhere('role', self::ROLE)?->slug;
    }

    /** Linked staff logins keep exam/editor access only while proofreaders;
     *  unlinked faculty/demo accounts keep their existing access. */
    public static function canProofread($user): bool
    {
        if (!self::isFacultyDemoUser($user) || !Schema::hasTable('staff_members')) return self::isFacultyDemoUser($user);
        $linked = DB::table('staff_members')->where('user_id', $user->id)->where('status','active');
        if (!(clone $linked)->exists()) return true;
        return (clone $linked)->exists(); // all active faculty staff may proofread/edit (Muthu 2026-12-23)
    }

    /** @return int[] ALL faculty reviewer/demo student_record ids for a
     *  tenant (shared demo + faculty1..50 + per-faculty reviewers),
     *  optionally one tenant. GT-11 demo-only publish uses this so every
     *  faculty can preview/confirm while real students see nothing. */
    public static function demoRecordIds(?int $tenantId = null): array
    {
        if (!Schema::hasColumn('users', 'is_demo')) return [];
        return DB::table('student_account_links as links')
            ->join('users', 'users.id', '=', 'links.user_id')
            ->where('users.is_demo', true)
            ->when($tenantId, fn ($q) => $q->where('links.tenant_id', $tenantId))
            ->orderBy('links.student_record_id')
            ->pluck('links.student_record_id')->map(fn ($id) => (int) $id)->all();
    }

    public static function isDemoRecord(int $recordId): bool
    {
        return in_array($recordId, self::demoRecordIds(), true);
    }

    /** Shared-demo record id for a tenant (GT-11 demo-only candidate),
     *  or null if the shared demo is not created there. Falls back to any
     *  reviewer record only when no shared demo exists. */
    public static function recordIdForTenant(int $tenantId): ?int
    {
        $id = DB::table('student_account_links as links')
            ->join('users', 'users.id', '=', 'links.user_id')
            ->where('links.tenant_id', $tenantId)->where('users.is_demo', true)
            ->where('users.username', self::USERNAME)
            ->value('links.student_record_id');
        if ($id) return (int) $id;
        $ids = self::demoRecordIds($tenantId);
        return $ids ? $ids[0] : null;
    }

    /** All faculty reviewer/demo accounts of a tenant (never passwords). */
    public static function reviewers(int $tenantId): array
    {
        return DB::table('users as u')
            ->join('tenant_memberships as m', 'm.user_id', '=', 'u.id')
            ->leftJoin('student_account_links as links', function ($join) use ($tenantId) {
                $join->on('links.user_id', '=', 'u.id')->where('links.tenant_id', $tenantId);
            })
            ->where('m.tenant_id', $tenantId)->where('u.is_demo', true)
            ->orderBy('u.name')
            ->get(['u.id', 'u.username', 'u.name', 'u.faculty_subject', 'u.emp_id', 'u.school', 'm.role', 'm.active',
                'links.student_record_id'])
            ->map(fn ($r) => (array) $r)->all();
    }

    /** Seed faculty1..facultyN reviewer accounts (Muthu 2026-12-13: 50
     *  faculties, he edits their data). Password pattern faculty{N}@123
     *  (readable, unique per account; admin can reset/edit). Idempotent:
     *  existing accounts keep password and edited name/emp/school/subject.
     *  Returns one-time credentials ONLY for newly created accounts. */
    public function seedFaculty(int $tenantId, int $count = 50, bool $dryRun = false): array
    {
        $created = []; $existing = 0;
        for ($i = 1; $i <= $count; $i++) {
            $username = 'faculty'.$i;
            $password = 'faculty'.$i.'@123';
            $identity = self::reviewerIdentity($username, $password, 'Faculty '.$i, null);
            $report = $this->run($tenantId, $dryRun, $identity, preserveExisting: true);
            if ($report['user_created']) $created[] = ['username' => $username, 'password' => $password];
            else $existing++;
        }
        return ['created' => $created, 'existing' => $existing, 'total' => $count];
    }

    /** Create/update the demo account + candidacy in every mock. Idempotent;
     *  re-run resets the password and re-adds candidacy. Dry-run writes
     *  nothing. Never touches real students, questions or attempts. */
    /** Shared demo identity (studentadminsimplify). */
    public static function demoIdentity(): array
    {
        return ['username' => self::USERNAME, 'password' => self::USERNAME,
            'name' => self::NAME, 'subject' => null, 'roll' => self::ROLL, 'emp_id' => null, 'school' => null];
    }

    /** Per-faculty reviewer identity; same powers as the shared demo. */
    public static function reviewerIdentity(string $username, string $password, string $name, ?string $subject): array
    {
        $username = strtolower(trim($username));
        if (!preg_match('/\A[a-z0-9][a-z0-9._-]{2,39}\z/', $username)) {
            throw new \RuntimeException('Username must be 3-40 chars: lowercase letters, numbers, dot, underscore or hyphen.');
        }
        if (strlen($password) < 6) throw new \RuntimeException('Password must be at least 6 characters.');
        if (trim($name) === '') throw new \RuntimeException('Faculty name is required.');
        if ($subject !== null && $subject !== '' && !in_array($subject, self::SUBJECTS, true)) {
            throw new \RuntimeException('Subject must be one of: '.implode(', ', self::SUBJECTS).'.');
        }
        $roll = 'FAC-'.strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', $username));
        return ['username' => $username, 'password' => $password, 'name' => trim($name),
            'subject' => $subject ?: null, 'roll' => substr($roll, 0, 40), 'emp_id' => null, 'school' => null];
    }

    public function run(int $tenantId, bool $dryRun = false, ?array $identity = null, bool $preserveExisting = false): array
    {
        $identity ??= self::demoIdentity();
        $email = $identity['username'].'@simplify.invalid';
        $report = ['user_id' => null, 'user_created' => false, 'password_reset' => false,
            'record_id' => null, 'record_created' => false, 'membership' => null,
            'mocks' => ['jee' => 0, 'neet' => 0], 'candidacy_added' => ['jee' => 0, 'neet' => 0],
            'candidacy_present' => ['jee' => 0, 'neet' => 0]];
        $work = function () use ($tenantId, $dryRun, $identity, $email, $preserveExisting, &$report) {
            $user = DB::table('users')->where('username', $identity['username'])->first()
                ?? DB::table('users')->where('email', $email)->first();
            if ($user && empty($user->is_demo)) throw new \RuntimeException('Username '.$identity['username'].' is already used by a non-faculty account.');
            $report['user_created'] = !$user;
            $report['password_reset'] = !$preserveExisting && (!$user || !Hash::check($identity['password'], (string) $user->password))
                || empty($user->is_demo) || $user->must_change_password;
            if (!$dryRun) {
                if (!$user) {
                    $userId = DB::table('users')->insertGetId([
                        'name' => $identity['name'], 'email' => $email,
                        'username' => $identity['username'], 'faculty_subject' => $identity['subject'],
                        'emp_id' => $identity['emp_id'] ?? null, 'school' => $identity['school'] ?? null,
                        'password' => Hash::make($identity['password']),
                        'must_change_password' => false, 'is_demo' => true,
                        'created_at' => now(), 'updated_at' => now()]);
                    $user = DB::table('users')->find($userId);
                } elseif (!$preserveExisting) {
                    DB::table('users')->where('id', $user->id)->update([
                        'name' => $identity['name'], 'username' => $identity['username'],
                        'faculty_subject' => $identity['subject'],
                        'emp_id' => $identity['emp_id'] ?? $user->emp_id ?? null,
                        'school' => $identity['school'] ?? $user->school ?? null,
                        'password' => Hash::make($identity['password']),
                        'must_change_password' => false, 'is_demo' => true, 'updated_at' => now()]);
                }
            }
            $report['user_id'] = $user ? (int) $user->id : null;

            // Editor-only membership. Never downgrade a real admin role.
            $membership = $user ? DB::table('tenant_memberships')
                ->where('tenant_id', $tenantId)->where('user_id', $user->id)->first() : null;
            $report['membership'] = $membership->role ?? self::ROLE;
            if (!$dryRun && $user && (!$membership
                    || !in_array($membership->role, ['owner', 'org_admin'], true))) {
                DB::table('tenant_memberships')->updateOrInsert(
                    ['tenant_id' => $tenantId, 'user_id' => $user->id],
                    ['role' => self::ROLE, 'active' => true, 'updated_at' => now(),
                     'created_at' => $membership->created_at ?? now()]);
                $report['membership'] = self::ROLE;
            }

            // Demo batch + record (same branch/year as A-JEE when present).
            $aBatch = DB::table('academic_batches as b')->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenantId)->where('b.name', 'A - JEE(2026-27)')
                ->first(['b.branch_id', 'b.academic_year']);
            $branchId = $aBatch->branch_id ?? DB::table('branches')->where('tenant_id', $tenantId)
                ->where('active', true)->orderBy('id')->value('id');
            if (!$branchId) throw new \RuntimeException('No active branch for tenant; cannot create faculty demo.');
            $year = $aBatch->academic_year ?? '2026-2027';
            $batchId = DB::table('academic_batches')->where('branch_id', $branchId)
                ->where('academic_year', $year)->where('name', self::BATCH)->value('id');
            if (!$batchId && !$dryRun) {
                $batchId = DB::table('academic_batches')->insertGetId(
                    ['branch_id' => $branchId, 'academic_year' => $year, 'name' => self::BATCH]);
            }
            $record = $batchId ? DB::table('student_records')
                ->where('academic_batch_id', $batchId)->where('roll', $identity['roll'])->first() : null;
            $report['record_created'] = !$record;
            if (!$record && !$dryRun) {
                $recordId = DB::table('student_records')->insertGetId(
                    ['academic_batch_id' => $batchId, 'roll' => $identity['roll'], 'name' => $identity['name']]);
                $record = DB::table('student_records')->find($recordId);
            } elseif ($record && !$dryRun && !$preserveExisting && $record->name !== $identity['name']) {
                DB::table('student_records')->where('id', $record->id)->update(['name' => $identity['name']]);
            }
            $report['record_id'] = $record ? (int) $record->id : null;
            if (!$dryRun && $user && $record) {
                DB::table('student_account_links')->updateOrInsert(
                    ['student_record_id' => $record->id],
                    ['tenant_id' => $tenantId, 'user_id' => $user->id,
                     'verified_at' => now(), 'updated_at' => now(),
                     'created_at' => DB::table('student_account_links')
                        ->where('student_record_id', $record->id)->value('created_at') ?? now()]);
            }

            // Candidate in every JEE/NEET mock of the tenant.
            foreach (['jee', 'neet'] as $track) {
                $mocks = DB::table($track.'_mocks')->where('tenant_id', $tenantId)->get(['id', 'candidates']);
                $report['mocks'][$track] = $mocks->count();
                foreach ($mocks as $mock) {
                    $candidates = array_map('intval', json_decode($mock->candidates ?? '[]', true) ?: []);
                    if ($record && in_array((int) $record->id, $candidates, true)) {
                        $report['candidacy_present'][$track]++;
                        continue;
                    }
                    $report['candidacy_added'][$track]++;
                    if (!$dryRun && $record) {
                        $candidates[] = (int) $record->id;
                        DB::table($track.'_mocks')->where('id', $mock->id)->update([
                            'candidates' => json_encode(array_values($candidates)), 'updated_at' => now()]);
                    }
                }
            }
        };
        $dryRun ? $work() : DB::transaction($work, 3);
        return $report;
    }
}
