<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/** Muthu 2026-12-22: delete extra SIMPLIFY spare logins in A-JEE /
 *  A-NEET (rolls A-12169..A-12178 and A-12233..A-12242, named
 *  SIMPLIFY - 1..10). Removes records, logins, mock candidates and
 *  roll-rule references. Unsubmitted attempts (and their answer
 *  changes) are deleted with the spares; REFUSES (deletes nothing)
 *  only if any spare has a SUBMITTED attempt, so real results are
 *  never silently lost.
 *  Idempotent: already-deleted spares are simply absent. */
class MockDeleteSimplifySpares
{
    public const TARGETS = [
        'A - JEE(2026-27)' => [12169, 12178],
        'A - NEET(2026-27)' => [12233, 12242],
    ];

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
        $records = DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenantId)
            ->get(['s.id', 's.roll', 's.name', 'b.name as batch']);
        $targets = [];
        foreach (self::TARGETS as $batch => [$from, $to]) {
            for ($n = $from; $n <= $to; $n++) {
                $roll = 'A-'.$n;
                $hits = $records->filter(fn ($r) =>
                    $r->batch === $batch && $r->roll === $roll)->values();
                if ($hits->count() > 1)
                    throw new RuntimeException("Multiple $batch $roll records; refusing.");
                if ($hits->isEmpty()) continue;
                $r = $hits->first();
                $expect = $n - $from + 1;
                if (!preg_match('/\ASIMPLIFY\s*-\s*(\d+)\z/i', trim($r->name), $m)
                    || (int) $m[1] !== $expect)
                    throw new RuntimeException("$batch $roll is named '{$r->name}', expected SIMPLIFY - $expect; refusing to delete a real student.");
                $targets[] = ['id' => (int) $r->id, 'batch' => $batch,
                    'roll' => $roll, 'name' => $r->name];
            }
        }
        $ids = array_column($targets, 'id');
        $attempts = [];
        foreach (['jee_attempts', 'neet_attempts', 'prime_attempts'] as $table) {
            if (!Schema::hasTable($table) || !$ids) continue;
            foreach (DB::table($table)->whereIn('student_record_id', $ids)->get() as $a) {
                $t = collect($targets)->firstWhere('id', (int) $a->student_record_id);
                $attempts[] = ['table' => $table, 'roll' => $t['roll'],
                    'name' => $t['name'], 'mock_id' => $a->{str_replace('_attempts', '_mock_id', $table)} ?? null,
                    'submitted' => !empty($a->submitted_at)];
            }
        }
        $submitted = array_values(array_filter($attempts, fn ($a) => $a['submitted']));
        $unsubmitted = array_values(array_filter($attempts, fn ($a) => !$a['submitted']));
        if ($submitted)
            throw new RuntimeException('Refusing: spare records have SUBMITTED exam attempts: '
                .json_encode($submitted).' — nothing deleted.');
        $links = $ids ? DB::table('student_account_links')
            ->where('tenant_id', $tenantId)->whereIn('student_record_id', $ids)->count() : 0;
        $candidateRefs = 0; $mocks = [];
        foreach (['jee_mocks', 'neet_mocks', 'prime_mocks'] as $table) {
            if (!Schema::hasTable($table)) continue;
            foreach (DB::table($table)->where('tenant_id', $tenantId)->get() as $mock) {
                $cands = array_map('intval', json_decode($mock->candidates ?? '[]', true) ?: []);
                $hit = count(array_intersect($cands, $ids));
                if ($hit) { $candidateRefs += $hit; $mocks[] = "$table#{$mock->id}"; }
            }
        }
        $summary = [
            'records_before' => $records->count(),
            'spares_found' => count($targets),
            'spares' => array_map(fn ($t) => "{$t['roll']} {$t['name']} ({$t['batch']})", $targets),
            'attempts_found' => count($attempts),
            'submitted_attempts' => 0,
            'unsubmitted_attempts_to_delete' => count($unsubmitted),
            'unsubmitted_attempts' => $unsubmitted,
            'logins_linked' => $links,
            'candidate_refs_to_remove' => $candidateRefs,
            'mocks_with_candidates' => $mocks,
            'records_after' => $records->count() - count($targets),
        ];
        return ['targets' => $targets, 'summary' => $summary];
    }

    private function apply(int $tenantId, array $plan): array
    {
        $ids = array_column($plan['targets'], 'id');
        $rolls = array_column($plan['targets'], 'roll');
        $stats = ['candidates_removed' => 0, 'mocks_updated' => 0,
            'unsubmitted_attempts_deleted' => 0,
            'settings_updated' => 0, 'rows_deleted' => 0,
            'users_deleted' => 0, 'records_deleted' => 0];
        if (!$ids) return $plan['summary'] + $stats;

        // Candidates + roll-rule references in every mock.
        foreach (['jee_mocks', 'neet_mocks', 'prime_mocks'] as $table) {
            if (!Schema::hasTable($table)) continue;
            foreach (DB::table($table)->where('tenant_id', $tenantId)->get() as $mock) {
                $cands = array_map('intval', json_decode($mock->candidates ?? '[]', true) ?: []);
                $kept = array_values(array_diff($cands, $ids));
                $patch = [];
                if ($kept !== $cands) {
                    $patch['candidates'] = json_encode($kept);
                    $stats['candidates_removed'] += count($cands) - count($kept);
                }
                if (Schema::hasColumn($table, 'settings') && !empty($mock->settings)) {
                    $s = json_decode($mock->settings, true) ?: [];
                    $s2 = $s;
                    if (is_array($s2['entry_roll_rules'] ?? null)) {
                        $rr = $s2['entry_roll_rules'];
                        $rr['rolls'] = array_values(array_diff(
                            array_map('strval', (array) ($rr['rolls'] ?? [])), $rolls));
                        $rr['record_ids'] = array_values(array_diff(
                            array_map('intval', (array) ($rr['record_ids'] ?? [])), $ids));
                        $s2['entry_roll_rules'] = $rr;
                    }
                    if (is_array($s2['violation_roll_limits'] ?? null)) {
                        foreach ($rolls as $roll) unset($s2['violation_roll_limits'][$roll]);
                    }
                    if ($s2 !== $s) {
                        $patch['settings'] = json_encode($s2);
                        $stats['settings_updated']++;
                    }
                }
                if ($patch) {
                    DB::table($table)->where('id', $mock->id)
                        ->update($patch + ['updated_at' => now()]);
                    $stats['mocks_updated']++;
                }
            }
        }

        // Unsubmitted attempts first (submitted refused in plan), then
        // other rows referencing the records (answer changes etc.):
        // delete so FKs do not block record delete.
        foreach (['jee_attempts', 'neet_attempts', 'prime_attempts'] as $table) {
            if (!Schema::hasTable($table)) continue;
            $stats['unsubmitted_attempts_deleted'] += DB::table($table)
                ->whereIn('student_record_id', $ids)
                ->whereNull('submitted_at')->delete();
        }
        foreach ($this->tablesWithColumn('student_record_id') as $table) {
            if ($table === 'student_account_links') continue;
            try {
                $stats['rows_deleted'] += DB::table($table)
                    ->whereIn('student_record_id', $ids)->delete();
            } catch (\Throwable) { /* FK cascade on record delete */ }
        }

        foreach ($ids as $recordId) {
            $stats['users_deleted'] += $this->deleteRecordLogin($tenantId, (int) $recordId);
            DB::table('student_account_links')->where('tenant_id', $tenantId)
                ->where('student_record_id', $recordId)->delete();
            $stats['records_deleted'] += DB::table('student_records')
                ->where('id', $recordId)->delete();
        }

        if (Schema::hasTable('emergency_audit_logs')) {
            DB::table('emergency_audit_logs')->insert([
                'tenant_id' => $tenantId, 'user_id' => null,
                'action' => 'delete_simplify_spares',
                'details' => json_encode($plan['summary'] + $stats),
                'created_at_ts' => now()->timestamp]);
        }
        return $plan['summary'] + $stats;
    }

    private function deleteRecordLogin(int $tenantId, int $recordId): int
    {
        $link = DB::table('student_account_links')->where('tenant_id', $tenantId)
            ->where('student_record_id', $recordId)->first();
        if (!$link) return 0;
        $userId = (int) $link->user_id;
        if (Schema::hasTable('staff_members')
            && DB::table('staff_members')->where('user_id', $userId)->exists())
            throw new RuntimeException("Record $recordId login is a staff account; refusing to delete.");
        $roles = DB::table('tenant_memberships')->where('user_id', $userId)
            ->pluck('role')->all();
        if (array_intersect($roles, ['owner', 'org_admin', 'branch_admin',
            'faculty', 'teacher']))
            throw new RuntimeException("Record $recordId login has staff role; refusing to delete.");
        $otherLinks = DB::table('student_account_links')->where('user_id', $userId)
            ->where('student_record_id', '!=', $recordId)->count();
        if ($otherLinks > 0) return 0;
        DB::table('tenant_memberships')->where('user_id', $userId)->delete();
        return DB::table('users')->where('id', $userId)->delete();
    }

    private function tablesWithColumn(string $column): array
    {
        if (DB::connection()->getDriverName() !== 'sqlite') return [];
        $out = [];
        foreach (DB::select("SELECT name FROM sqlite_master WHERE type='table'") as $t) {
            foreach (DB::select('PRAGMA table_info("'.$t->name.'")') as $col) {
                if ($col->name === $column) { $out[] = $t->name; break; }
            }
        }
        return $out;
    }

    private function backupSqlite(): ?string
    {
        $path = config('database.connections.sqlite.database');
        if (!$path || $path === ':memory:' || !is_file($path)) return null;
        $dir = storage_path('backups');
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $dest = $dir.'/pre-delete-simplify-spares-'.now('Asia/Kolkata')->format('Ymd-His').'.sqlite';
        return copy($path, $dest) ? $dest : null;
    }
}
