<?php
namespace App\Services;
use App\Models\User;
use App\Support\MockClassEligibility;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/** Muthu 2026-12-22 Excel (All Students sheet): regroup every student
 *  under two login heads — Simplify JEE + Prime Foundation — with
 *  prefixed rolls (password = new roll, hyphen included):
 *  Prime A- = 6F-10F, B- = GR.6-9 MVM-2; Simplify A- = A-JEE/NEET,
 *  AA- = 11-JEE/NEET, B- = MVM-2 JEE/NEET, BB- = MVM-2 GR.11,
 *  E- = CVM JEE/NEET. Temporary Simplify JEE 13xxx records merge by
 *  name into their A / MVM-2 / CVM records (attempts, answer changes,
 *  candidates, gates transferred), spare seats + Faculty1-50 +
 *  Simplified Batch deleted, staff faculty kept. Thayalan is
 *  A-school (Muthu): A-JEE 12105 -> A-12105 kept, the duplicate
 *  MVM-2-NEET 12105 record merges into it, so Kiruthika keeps
 *  B-12105 with no duplicate. Batches stay as internal groups;
 *  only rolls/passwords/candidates/settings change. Refuses on any
 *  count/name/duplicate ambiguity; idempotent-ish (a second run
 *  finds prefixed rolls and no merge/delete sources). */
class MockRegroupStudents
{
    /** Expected pre-regroup record count per regroup batch. */
    public const EXPECTED = [
        '6F (2026-2027)' => 33, '7F (2026-2027)' => 22,
        '8F (2026-2027)' => 24, '9F (2026-2027)' => 13,
        '10 F (2026-2027)' => 17,
        'GR.6-MVM-2 (2026-27)' => 18, 'GR.7-MVM-2 (2026-27)' => 24,
        'GR.8-MVM-2 (2026-27)' => 10, 'GR.9-MVM-2 (2026-27)' => 14,
        'A - JEE(2026-27)' => 78, 'A - NEET(2026-27)' => 42,
        '11-JEE-(2026-2027)' => 46, '11-NEET-2026-2027' => 35,
        'MVM-2 -JEE-(2026-2027)' => 7, 'MVM-2-NEET (2026-2027)' => 9,
        'MVM-2 GR.11 JEE (2026 - 27)' => 14,
        'MVM-2 GR.11 NEET (2026 - 27)' => 9,
        'CVM-JEE-(2026-2027)' => 10, 'CVM-NEET-(2026-2027)' => 8,
    ];

    /** 13xxx roll => [source name, target batch, target old roll]. */
    public const MERGES = [
        '13001' => ['DHARSAN B', 'A - NEET(2026-27)', '12202'],
        '13002' => ['HARISH J', 'A - NEET(2026-27)', '12204'],
        '13003' => ['NAGUL S', 'A - NEET(2026-27)', '12207'],
        '13004' => ['NIRANJAN R M', 'A - NEET(2026-27)', '12209'],
        '13005' => ['BHAVITHRA S', 'A - NEET(2026-27)', '12216'],
        '13006' => ['YASWANTH S', 'A - NEET(2026-27)', '12224'],
        '13007' => ['SELVADHARANI M', 'A - NEET(2026-27)', '12225'],
        '13008' => ['PRANAV B', 'A - JEE(2026-27)', '12102'],
        '13009' => ['SHRI SAI S', 'A - JEE(2026-27)', '12104'],
        '13010' => ['DHANYA SHREE M', 'A - JEE(2026-27)', '12106'],
        '13011' => ['DHARANI BALAN R', 'A - JEE(2026-27)', '12117'],
        '13012' => ['DHOSIN VISVAHARI S', 'A - JEE(2026-27)', '12118'],
        '13013' => ['KIRUTHIKESH BOOBALAN G', 'A - JEE(2026-27)', '12129'],
        '13014' => ['SANTHOSH PANDI S M', 'A - JEE(2026-27)', '12140'],
        '13015' => ['SUDHARSANAM K', 'A - JEE(2026-27)', '12143'],
        '13016' => ['UDHAYCCHARAN', 'A - JEE(2026-27)', '12144'],
        '13017' => ['NANDHINI K', 'A - JEE(2026-27)', '12153'],
        '13018' => ['SAI LAKSHMI CHANDHIRA T', 'A - JEE(2026-27)', '12156'],
        '13019' => ['V VRITIKA', 'A - JEE(2026-27)', '12164'],
        '13020' => ['ABIVARSHINI A', 'A - NEET(2026-27)', '12213'],
        '13021' => ['HARRISH D', 'A - JEE(2026-27)', '12121'],
        '13022' => ['VIJAYA VAHINI S', 'MVM-2-NEET (2026-2027)', '12205'],
        '13023' => ['ELAKKIYAH R', 'MVM-2 -JEE-(2026-2027)', '12101'],
        '13024' => ['GIRI PURANY', 'MVM-2 -JEE-(2026-2027)', '12103'],
        '13025' => ['DEEVAJ V A', 'MVM-2-NEET (2026-2027)', '12201'],
        '13026' => ['HIRISH KESH K R', 'MVM-2 -JEE-(2026-2027)', '12104'],
        '13027' => ['PRANESH KANNAN', 'MVM-2 -JEE-(2026-2027)', '12106'],
        '13028' => ['YOGESHWARAN S', 'MVM-2 -JEE-(2026-2027)', '12107'],
        '13031' => ['Muthukumar', 'CVM-JEE-(2026-2027)', '12102'],
        '13032' => ['Mannar Devasenapathy', 'CVM-JEE-(2026-2027)', '12109'],
        '13033' => ['Suganthan', 'CVM-NEET-(2026-2027)', '12204'],
    ];

    public const SPARE_ROLLS = ['13029', '13030', '13034', '13035',
        '13036', '13037', '13038'];

    public function run(int $tenantId, bool $dryRun = false): array
    {
        $plan = $this->plan($tenantId);
        $summary = $plan['summary'];
        if ($dryRun) return ['dry_run' => true] + $summary;

        $backup = $this->backupSqlite();
        $result = DB::transaction(function () use ($tenantId, $plan) {
            return $this->apply($tenantId, $plan);
        }, 3);
        return ['dry_run' => false, 'backup' => $backup] + $result;
    }

    /** Read + validate everything; refuse on ambiguity. */
    private function plan(int $tenantId): array
    {
        $records = DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenantId)
            ->get(['s.id', 's.roll', 's.name', 's.academic_batch_id',
                'b.name as batch'])
            ->map(fn ($r) => (object) ['id' => (int) $r->id,
                'roll' => (string) $r->roll, 'name' => (string) $r->name,
                'batch_id' => (int) $r->academic_batch_id,
                'batch' => (string) $r->batch]);
        $byBatch = $records->groupBy('batch');
        $known = array_merge(array_keys(self::EXPECTED),
            ['Simplify JEE', 'Faculty Demo', 'Simplified Batch']);
        foreach ($byBatch as $batch => $rows) {
            if (!in_array($batch, $known, true))
                throw new RuntimeException("Unknown batch '$batch' with {$rows->count()} records; refusing regroup.");
        }

        // Thayalan duplicate: MVM-2-NEET 12105 merges into A-JEE 12105.
        $dupSource = $this->find($byBatch, 'MVM-2-NEET (2026-2027)', ['12105', 'B-12105']);
        $thayalanA = $this->find($byBatch, 'A - JEE(2026-27)', ['12105', 'A-12105']);
        if (!$thayalanA || stripos($thayalanA->name, 'THAYALAN') === false)
            throw new RuntimeException('A-JEE 12105 Thayalan record not found; refusing.');
        if ($dupSource && stripos($dupSource->name, 'THAYALAN') === false)
            throw new RuntimeException("MVM-2-NEET 12105 is '{$dupSource->name}', not Thayalan; refusing.");

        $renames = []; $newRolls = [];
        foreach (self::EXPECTED as $batch => $expected) {
            [$prefix] = MockClassEligibility::REGROUP_BATCHES[$batch];
            $rows = $byBatch->get($batch, collect());
            $want = $batch === 'MVM-2-NEET (2026-2027)' && !$dupSource
                ? $expected - 1 : $expected;
            if ($rows->count() !== $want)
                throw new RuntimeException("Batch '$batch' has {$rows->count()} records, expected $want; refusing regroup.");
            foreach ($rows as $r) {
                if ($dupSource && $r->id === $dupSource->id) continue;
                if (preg_match('/\A\d+\z/', $r->roll)) $new = $prefix.'-'.$r->roll;
                elseif (preg_match('/\A'.preg_quote($prefix, '/').'-\d+\z/', $r->roll)) $new = $r->roll;
                else throw new RuntimeException("Unexpected roll '{$r->roll}' in '$batch' ({$r->name}); refusing.");
                if (isset($newRolls[$new]))
                    throw new RuntimeException("Duplicate new roll $new ({$newRolls[$new]} and {$r->name}); refusing.");
                $newRolls[$new] = $r->name;
                $renames[] = ['id' => $r->id, 'batch' => $batch,
                    'old' => $r->roll, 'new' => $new, 'name' => $r->name];
            }
        }

        // 13xxx merges + spares.
        $sj = $byBatch->get('Simplify JEE', collect());
        $merges = []; $deletes = [];
        foreach ($sj as $r) {
            if (isset(self::MERGES[$r->roll])) {
                [$name, $tBatch, $tRoll] = self::MERGES[$r->roll];
                if (strcasecmp(trim($r->name), $name) !== 0)
                    throw new RuntimeException("Simplify JEE {$r->roll} is '{$r->name}', expected '$name'; refusing.");
                [$tPrefix] = MockClassEligibility::REGROUP_BATCHES[$tBatch];
                $target = $this->find($byBatch, $tBatch, [$tRoll, $tPrefix.'-'.$tRoll]);
                if (!$target)
                    throw new RuntimeException("Merge target $tBatch $tRoll for {$r->roll} not found; refusing.");
                $merges[] = ['source_id' => $r->id, 'source_roll' => $r->roll,
                    'name' => $r->name, 'target_id' => $target->id,
                    'target_batch' => $tBatch, 'target_roll' => $tPrefix.'-'.$tRoll];
            } elseif (in_array($r->roll, self::SPARE_ROLLS, true)) {
                if (!preg_match('/\ASIMPLIFY-\d+\z/', $r->name))
                    throw new RuntimeException("Spare {$r->roll} named '{$r->name}'; refusing to delete.");
                $deletes[] = ['id' => $r->id, 'roll' => $r->roll,
                    'name' => $r->name, 'why' => 'spare seat'];
            } else {
                throw new RuntimeException("Unexpected Simplify JEE record {$r->roll} {$r->name}; refusing.");
            }
        }
        if ($dupSource) $merges[] = ['source_id' => $dupSource->id,
            'source_roll' => $dupSource->roll, 'name' => $dupSource->name,
            'target_id' => $thayalanA->id, 'target_batch' => 'A - JEE(2026-27)',
            'target_roll' => 'A-12105'];

        // Faculty1-50 delete, staff faculty keep; Simplified Batch delete.
        $faculty = $byBatch->get('Faculty Demo', collect());
        $facDelete = $faculty->filter(fn ($r) =>
            preg_match('/\AFAC-FACULTY\d+\z/', $r->roll))->values();
        $facKeep = $faculty->reject(fn ($r) =>
            preg_match('/\AFAC-FACULTY\d+\z/', $r->roll))->values();
        if (!in_array($facDelete->count(), [0, 50], true))
            throw new RuntimeException("Faculty1-50 count is {$facDelete->count()}, expected 50 or 0; refusing.");
        foreach ($facKeep as $r) {
            if (!preg_match('/\A(FAC-SES\d{3}|FACULTY-DEMO)\z/', $r->roll))
                throw new RuntimeException("Unexpected Faculty Demo record {$r->roll} {$r->name}; refusing.");
        }
        foreach ($facDelete as $r) $deletes[] = ['id' => $r->id,
            'roll' => $r->roll, 'name' => $r->name, 'why' => 'Faculty1-50'];
        foreach ($byBatch->get('Simplified Batch', collect()) as $r) {
            if ($r->roll !== '001')
                throw new RuntimeException("Unexpected Simplified Batch record {$r->roll}; refusing.");
            $deletes[] = ['id' => $r->id, 'roll' => $r->roll,
                'name' => $r->name, 'why' => 'Simplified Batch'];
        }

        $sourceIds = array_column($merges, 'source_id');
        $attempts = 0; $conflicts = 0;
        foreach (['jee_attempts' => 'jee_mock_id', 'neet_attempts' => 'neet_mock_id',
                  'prime_attempts' => 'prime_mock_id'] as $table => $mockCol) {
            if (!Schema::hasTable($table) || !$sourceIds) continue;
            $src = DB::table($table)->whereIn('student_record_id', $sourceIds)->get();
            $attempts += $src->count();
            foreach ($src as $a) {
                $targetId = collect($merges)->firstWhere('source_id', (int) $a->student_record_id)['target_id'];
                if (DB::table($table)->where($mockCol, $a->$mockCol)
                    ->where('student_record_id', $targetId)->exists()) $conflicts++;
            }
        }
        $linked = DB::table('student_account_links')->where('tenant_id', $tenantId)
            ->pluck('student_record_id')->map(fn ($i) => (int) $i)->all();
        $missingLogins = count(array_filter($renames,
            fn ($r) => !in_array($r['id'], $linked, true)));

        $prime = count(array_filter($renames, fn ($r) =>
            MockClassEligibility::REGROUP_BATCHES[$r['batch']][1] === 'prime'));
        $summary = [
            'records_before' => $records->count(),
            'records_after' => count($renames) + $facKeep->count(),
            'prime_students' => $prime,
            'simplify_students' => count($renames) - $prime,
            'staff_faculty_kept' => $facKeep->count(),
            'rolls_to_prefix' => count(array_filter($renames, fn ($r) => $r['old'] !== $r['new'])),
            'merges' => count($merges),
            'merge_list' => array_map(fn ($m) =>
                "{$m['source_roll']} {$m['name']} -> {$m['target_roll']}", $merges),
            'deletes' => count($deletes),
            'attempts_to_transfer' => $attempts,
            'attempt_conflicts' => $conflicts,
            'logins_missing' => $missingLogins,
            'passwords_reset_to_new_roll' => count($renames),
        ];
        return ['renames' => $renames, 'merges' => $merges,
            'deletes' => $deletes, 'summary' => $summary];
    }

    private function find($byBatch, string $batch, array $rolls): ?object
    {
        $hits = $byBatch->get($batch, collect())
            ->filter(fn ($r) => in_array($r->roll, $rolls, true))->values();
        if ($hits->count() > 1)
            throw new RuntimeException("Multiple records in '$batch' for roll ".implode('/', $rolls).'; refusing.');
        return $hits->first();
    }

    private function apply(int $tenantId, array $plan): array
    {
        $idMap = [];
        foreach ($plan['merges'] as $m) $idMap[$m['source_id']] = $m['target_id'];
        $deleteIds = array_column($plan['deletes'], 'id');
        $stats = ['attempts_moved' => 0, 'attempt_conflicts_resolved' => 0,
            'rows_moved' => 0, 'candidates_updated_mocks' => 0,
            'prime_candidates_added' => 0, 'settings_updated_mocks' => 0,
            'logins_created' => 0, 'passwords_reset' => 0,
            'records_deleted' => 0, 'users_deleted' => 0];

        // Attempts: move to target; on same-mock conflict keep
        // submitted > in-progress, then higher score, then later submit.
        foreach (['jee_attempts' => 'jee_mock_id', 'neet_attempts' => 'neet_mock_id',
                  'prime_attempts' => 'prime_mock_id'] as $table => $mockCol) {
            if (!Schema::hasTable($table)) continue;
            foreach ($idMap as $src => $dst) {
                foreach (DB::table($table)->where('student_record_id', $src)->get() as $a) {
                    $existing = DB::table($table)->where($mockCol, $a->$mockCol)
                        ->where('student_record_id', $dst)->first();
                    if (!$existing) {
                        DB::table($table)->where('id', $a->id)
                            ->update(['student_record_id' => $dst]);
                        $stats['attempts_moved']++;
                        continue;
                    }
                    $stats['attempt_conflicts_resolved']++;
                    $score = fn ($x) => [($x->submitted_at ?? null) ? 1 : 0,
                        (int) ($x->score ?? -9999), (int) ($x->submitted_at ?? 0)];
                    if ($score($a) > $score($existing)) {
                        DB::table($table)->where('id', $existing->id)->delete();
                        DB::table($table)->where('id', $a->id)
                            ->update(['student_record_id' => $dst]);
                        $stats['attempts_moved']++;
                    } else {
                        DB::table($table)->where('id', $a->id)->delete();
                    }
                }
            }
            if ($deleteIds) DB::table($table)
                ->whereIn('student_record_id', $deleteIds)->delete();
        }

        // Every other table referencing student_record_id (answer
        // changes, attendance, registrations, results...): move to
        // target, target row wins on unique conflict.
        foreach ($this->tablesWithColumn('student_record_id') as $table) {
            if (in_array($table, ['jee_attempts', 'neet_attempts',
                'prime_attempts', 'student_account_links'], true)) continue;
            foreach ($idMap as $src => $dst) {
                foreach (DB::table($table)->where('student_record_id', $src)
                    ->pluck('id') as $rowId) {
                    try {
                        DB::table($table)->where('id', $rowId)
                            ->update(['student_record_id' => $dst]);
                        $stats['rows_moved']++;
                    } catch (\Throwable) {
                        DB::table($table)->where('id', $rowId)->delete();
                    }
                }
            }
            if ($deleteIds) {
                try {
                    DB::table($table)->whereIn('student_record_id', $deleteIds)->delete();
                } catch (\Throwable) { /* FK cascade on record delete */ }
            }
        }

        // Candidates + settings in every mock of the tenant.
        $rollMap = [];
        foreach ($plan['merges'] as $m) $rollMap[$m['source_roll']] = $m['target_roll'];
        // Prime mocks: full grade cohort (A- and B-) as candidates.
        $primeByGrade = [];
        foreach ($plan['renames'] as $r) {
            if (MockClassEligibility::REGROUP_BATCHES[$r['batch']][1] === 'prime') {
                $grade = app(MockClassEligibility::class)->spfGrade($r['batch']);
                $primeByGrade[$grade][] = $r['id'];
            }
        }
        foreach (['jee', 'neet', 'prime'] as $track) {
            $table = $track.'_mocks';
            if (!Schema::hasTable($table)) continue;
            foreach (DB::table($table)->where('tenant_id', $tenantId)->get() as $mock) {
                $cands = array_map('intval', json_decode($mock->candidates ?? '[]', true) ?: []);
                $mapped = [];
                foreach ($cands as $cid) {
                    if (in_array($cid, $deleteIds, true)) continue;
                    $mapped[] = $idMap[$cid] ?? $cid;
                }
                if ($track === 'prime' && isset($primeByGrade[(int) $mock->grade])) {
                    $before = count(array_unique($mapped));
                    $mapped = array_merge($mapped, $primeByGrade[(int) $mock->grade]);
                    $stats['prime_candidates_added'] +=
                        count(array_unique($mapped)) - $before;
                }
                $mapped = array_values(array_unique($mapped));
                $patch = [];
                if ($mapped !== $cands) {
                    $patch['candidates'] = json_encode($mapped);
                    $stats['candidates_updated_mocks']++;
                }
                if (Schema::hasColumn($table, 'settings') && !empty($mock->settings)) {
                    $s = json_decode($mock->settings, true) ?: [];
                    $s2 = $this->remapSettings($s, $idMap, $deleteIds, $rollMap, $plan);
                    if ($s2 !== $s) {
                        $patch['settings'] = json_encode($s2);
                        $stats['settings_updated_mocks']++;
                    }
                }
                if ($patch) DB::table($table)->where('id', $mock->id)
                    ->update($patch + ['updated_at' => now()]);
            }
        }

        // Rename rolls, ensure login, password = new roll.
        foreach ($plan['renames'] as $r) {
            if ($r['old'] !== $r['new']) DB::table('student_records')
                ->where('id', $r['id'])->update(['roll' => $r['new']]);
            $stats['logins_created'] += $this->ensureLogin(
                $tenantId, $r['id'], $r['name'], $r['new']) === 'created' ? 1 : 0;
            $stats['passwords_reset']++;
        }

        // Delete merged sources + delete list, with their logins.
        foreach (array_merge(array_keys($idMap), $deleteIds) as $recordId) {
            $stats['users_deleted'] += $this->deleteRecordLogin($tenantId, (int) $recordId);
            DB::table('student_account_links')->where('tenant_id', $tenantId)
                ->where('student_record_id', $recordId)->delete();
            $stats['records_deleted'] += DB::table('student_records')
                ->where('id', $recordId)->delete();
        }

        if (Schema::hasTable('emergency_audit_logs')) {
            DB::table('emergency_audit_logs')->insert([
                'tenant_id' => $tenantId, 'user_id' => null,
                'action' => 'regroup_students',
                'details' => json_encode($plan['summary'] + $stats),
                'created_at_ts' => now()->timestamp]);
        }
        return $plan['summary'] + $stats;
    }

    /** entry_roll_rules / violation_roll_limits: 13031 -> E-12102 etc.
     *  GT-02/03/04 stay open only for the three CVM students, now via
     *  their E- records (batch rule expanded to CVM-JEE + CVM-NEET). */
    private function remapSettings(array $s, array $idMap, array $deleteIds,
        array $rollMap, array $plan): array
    {
        if (is_array($s['entry_roll_rules'] ?? null)) {
            $rr = $s['entry_roll_rules'];
            $rolls = array_map(fn ($roll) => $rollMap[(string) $roll] ?? (string) $roll,
                (array) ($rr['rolls'] ?? []));
            $ids = [];
            foreach ((array) ($rr['record_ids'] ?? []) as $cid) {
                if (in_array((int) $cid, $deleteIds, true)) continue;
                $ids[] = $idMap[(int) $cid] ?? (int) $cid;
            }
            $rr['rolls'] = array_values(array_unique($rolls));
            $rr['record_ids'] = array_values(array_unique($ids));
            $targetBatches = [];
            foreach ($plan['merges'] as $m) {
                if (in_array($m['target_roll'], $rr['rolls'], true))
                    $targetBatches[$m['target_batch']] = true;
            }
            if ($targetBatches && ($rr['batch'] ?? null) === 'Simplify JEE') {
                $rr['batch'] = null;
                if (is_array($s['entry_batch_rules'] ?? null)) {
                    $rules = $s['entry_batch_rules'];
                    $opens = $rules['Simplify JEE'] ?? ['opens_at' => null];
                    unset($rules['Simplify JEE']);
                    foreach (array_keys($targetBatches) as $b) $rules[$b] = $opens;
                    $s['entry_batch_rules'] = $rules;
                }
            }
            $s['entry_roll_rules'] = $rr;
        }
        if (is_array($s['violation_roll_limits'] ?? null)) {
            $map = [];
            foreach ($s['violation_roll_limits'] as $roll => $limit) {
                $map[$rollMap[(string) $roll] ?? (string) $roll] = $limit;
            }
            $s['violation_roll_limits'] = $map;
        }
        return $s;
    }

    private function ensureLogin(int $tenantId, int $recordId,
        string $name, string $newRoll): string
    {
        $link = DB::table('student_account_links')->where('tenant_id', $tenantId)
            ->where('student_record_id', $recordId)->first();
        $user = $link ? DB::table('users')->where('id', $link->user_id)->first() : null;
        if ($user) {
            $patch = [];
            if ($user->name !== $name) $patch['name'] = $name;
            if (!empty($user->must_change_password)
                || !Hash::check($newRoll, (string) $user->password)) {
                $patch['password'] = Hash::make($newRoll);
                $patch['must_change_password'] = false;
            }
            if ($patch) DB::table('users')->where('id', $user->id)
                ->update($patch + ['updated_at' => now()]);
            return 'existing';
        }
        $created = User::create(['name' => $name,
            'email' => 'student-'.$recordId.'@accounts.simplify.invalid',
            'password' => Hash::make($newRoll), 'must_change_password' => false]);
        if ($link) DB::table('student_account_links')->where('id', $link->id)
            ->update(['user_id' => $created->id, 'updated_at' => now()]);
        else DB::table('student_account_links')->insert(['tenant_id' => $tenantId,
            'student_record_id' => $recordId, 'user_id' => $created->id,
            'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        return 'created';
    }

    /** Delete the login user of a removed record, unless it is a
     *  staff/faculty account that must survive. */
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
        // Another surviving record still uses this login: keep user.
        $otherLinks = DB::table('student_account_links')->where('user_id', $userId)
            ->where('student_record_id', '!=', $recordId)->count();
        if ($otherLinks > 0) return 0;
        DB::table('tenant_memberships')->where('user_id', $userId)->delete();
        return DB::table('users')->where('id', $userId)->delete();
    }

    private function tablesWithColumn(string $column): array
    {
        if (DB::connection()->getDriverName() !== 'sqlite') return [];
        $tables = DB::select("SELECT name FROM sqlite_master WHERE type='table'");
        $out = [];
        foreach ($tables as $t) {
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
        $dest = $dir.'/pre-regroup-students-'.now('Asia/Kolkata')->format('Ymd-His').'.sqlite';
        return copy($path, $dest) ? $dest : null;
    }
}
