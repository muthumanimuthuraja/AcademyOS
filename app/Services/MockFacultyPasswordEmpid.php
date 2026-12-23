<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/** Muthu 2026-12-23: faculty password for the 36 faculties — password
 *  is EMPID in small letters. The 36 = 35 staff faculty (SES001..SES035) +
 *  shared demo (studentadminsimplify, UNCHANGED). Sets each staff
 *  faculty login password to their EMPID in small letters (ses001 etc); username also small.
 *  Live reality (2026-12-23): only SES014 has a staff_profiles row;
 *  all 35 have FAC-SESxxx records + linked ses% logins. So the FAC
 *  record + linked login is REQUIRED; a staff_profiles login is
 *  optional and included when present (different user covered too).
 *  Refuses if any SES001..SES035 FAC record/login is missing or
 *  ambiguous, or if the demo user would be touched. Idempotent. */
class MockFacultyPasswordEmpid
{
    public function run(int $tenantId, bool $dryRun = false): array
    {
        $plan = $this->plan($tenantId);
        if ($dryRun) return ['dry_run' => true] + $plan['summary'];
        $backup = $this->backupSqlite();
        $result = DB::transaction(fn () => $this->apply($tenantId, $plan), 3);
        return ['dry_run' => false, 'backup' => $backup] + $result;
    }

    private function plan(int $tenantId): array
    {
        $empids = array_map(fn ($n) => sprintf('SES%03d', $n), range(1, 35));
        $profiles = DB::table('staff_profiles')->where('tenant_id', $tenantId)
            ->whereIn('employee_id', $empids)->get()
            ->groupBy(fn ($p) => strtoupper((string) $p->employee_id));
        $records = DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenantId)
            ->whereIn('s.roll', array_map(fn ($e) => 'FAC-'.$e, $empids))
            ->get(['s.id', 's.roll', 's.name'])
            ->groupBy('roll');
        $demoRecord = DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenantId)->where('s.roll', 'FACULTY-DEMO')
            ->first(['s.id']);
        $demoUserId = $demoRecord ? DB::table('student_account_links')
            ->where('tenant_id', $tenantId)
            ->where('student_record_id', $demoRecord->id)->value('user_id') : null;

        $targets = []; $missing = []; $staffLogins = 0;
        foreach ($empids as $empid) {
            $profile = $profiles->get($empid);
            $record = $records->get('FAC-'.$empid);
            if (!$record || $record->count() !== 1) {
                $missing[] = $empid; continue;
            }
            if ($profile && $profile->count() > 1) {
                $missing[] = $empid.' (ambiguous staff profile)'; continue;
            }
            $linkUserId = DB::table('student_account_links')
                ->where('tenant_id', $tenantId)
                ->where('student_record_id', $record->first()->id)
                ->value('user_id');
            if (!$linkUserId) { $missing[] = $empid.' (no faculty login)'; continue; }
            $userIds = [(int) $linkUserId];
            // Staff login optional (live: only SES014 has a profile).
            $staffUserId = ($profile && $profile->count() === 1)
                ? (int) $profile->first()->user_id : 0;
            if ($staffUserId) { $userIds[] = $staffUserId; $staffLogins++; }
            $userIds = array_values(array_unique($userIds));
            if ($demoUserId && in_array((int) $demoUserId, $userIds, true))
                throw new RuntimeException("$empid login is the shared demo user; refusing.");
            $targets[] = ['empid' => $empid, 'name' => $record->first()->name,
                'user_ids' => $userIds, 'password' => strtolower($empid)];
        }
        if ($missing)
            throw new RuntimeException('Missing/ambiguous faculty: '
                .implode(', ', $missing).' — nothing changed.');
        // One user must not serve two EMPIDs.
        $seen = [];
        foreach ($targets as $t) foreach ($t['user_ids'] as $uid) {
            if (isset($seen[$uid]) && $seen[$uid] !== $t['empid'])
                throw new RuntimeException("User $uid linked to both {$seen[$uid]} and {$t['empid']}; refusing.");
            $seen[$uid] = $t['empid'];
        }
        $already = 0; $toSet = 0;
        foreach ($targets as $t) foreach ($t['user_ids'] as $uid) {
            $user = DB::table('users')->where('id', $uid)->first();
            if (!$user) throw new RuntimeException("{$t['empid']} user $uid missing; refusing.");
            if (empty($user->must_change_password) && (($user->username ?? null) === $t['password'] || DB::table('users')->where('username', $t['password'])->where('id', '!=', $uid)->exists())
                && Hash::check($t['password'], (string) $user->password)) $already++;
            else $toSet++;
        }
        $summary = [
            'faculty_staff' => count($targets),
            'staff_logins_included' => $staffLogins,
            'demo_unchanged' => true,
            'logins_total' => $already + $toSet,
            'passwords_already_empid_small' => $already,
            'passwords_to_set' => $toSet,
            'empids' => $empids,
        ];
        return ['targets' => $targets, 'summary' => $summary];
    }

    private function apply(int $tenantId, array $plan): array
    {
        $set = 0;
        foreach ($plan['targets'] as $t) {
            foreach ($t['user_ids'] as $uid) {
                $user = DB::table('users')->where('id', $uid)->first();
                if (empty($user->must_change_password) && (($user->username ?? null) === $t['password'] || DB::table('users')->where('username', $t['password'])->where('id', '!=', $uid)->exists())
                    && Hash::check($t['password'], (string) $user->password)) continue;
                DB::table('users')->where('id', $uid)->update([
                    'password' => Hash::make($t['password']),
                    'must_change_password' => false,] + (DB::table('users')->where('username', $t['password'])->where('id', '!=', $uid)->exists() ? [] : ['username' => $t['password']]) + [
                    'updated_at' => now()]);
                $set++;
            }
        }
        if (Schema::hasTable('emergency_audit_logs')) {
            DB::table('emergency_audit_logs')->insert([
                'tenant_id' => $tenantId, 'user_id' => null,
                'action' => 'faculty_password_empid_small',
                'details' => json_encode($plan['summary']
                    + ['passwords_set' => $set]),
                'created_at_ts' => now()->timestamp]);
        }
        return $plan['summary'] + ['passwords_set' => $set];
    }

    private function backupSqlite(): ?string
    {
        $path = config('database.connections.sqlite.database');
        if (!$path || $path === ':memory:' || !is_file($path)) return null;
        $dir = storage_path('backups');
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $dest = $dir.'/pre-faculty-password-empid-'
            .now('Asia/Kolkata')->format('Ymd-His').'.sqlite';
        return copy($path, $dest) ? $dest : null;
    }
}
