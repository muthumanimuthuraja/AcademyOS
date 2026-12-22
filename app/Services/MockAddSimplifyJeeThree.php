<?php
namespace App\Services;
use App\Models\User;
use App\Support\MockClassEligibility;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
/** Muthu 2026-12-22: add 3 named Simplify JEE students (13031 Muthukumar,
 *  13032 Mannar Devasenapathy, 13033 Suganthan) + 5 spare seats
 *  13034-13038 (SIMPLIFY-12..16, continuing 13029=SIMPLIFY-10,
 *  13030=SIMPLIFY-11). Password = roll, must_change_password=false,
 *  same convention as the rest of the batch. All 8 are added as
 *  candidates (jee_mocks.candidates record-id list, the existing
 *  assignment pattern) to JEE GT 01..GT 14 so they are ready for
 *  GT-04 and future papers. Gates (Muthu 2026-12-22, confirmed):
 *  GT-01 unchanged open for all; GT-02/03/04 entry OPEN only for
 *  rolls 13031-13033 (entry_roll_rules AND Simplify JEE batch rule,
 *  date/time band cleared so entry is open now; this replaces the
 *  GT-02 postponed-seven roll rules, so 13022-13028 cannot enter);
 *  GT-05..GT-14 unchanged locked; result settings never touched.
 *  Violation limit (Muthu 2026-12-22): rolls 13031-13033 get 10
 *  violations total on GT-01..GT-04 only (settings
 *  violation_roll_limits {roll:10}); everyone else stays 3.
 *  GT-01 entry is NOT changed - only that one key is merged.
 *  (GT-02 immediate stays). Idempotent; refuses to rename a record
 *  that already holds
 *  a different real (non-SIMPLIFY-*) name. */
class MockAddSimplifyJeeThree {
    public const STUDENTS = [
        '13031' => 'Muthukumar',
        '13032' => 'Mannar Devasenapathy',
        '13033' => 'Suganthan',
        '13034' => 'SIMPLIFY-12',
        '13035' => 'SIMPLIFY-13',
        '13036' => 'SIMPLIFY-14',
        '13037' => 'SIMPLIFY-15',
        '13038' => 'SIMPLIFY-16',
    ];
    public const GT_NUMBERS = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14];
    /** Papers opened only for the three named students. */
    public const OPEN_GT_NUMBERS = [2, 3, 4];
    public const OPEN_ROLLS = ['13031', '13032', '13033'];
    /** Papers where the three get a higher violation total. */
    public const VIOLATION_GT_NUMBERS = [1, 2, 3, 4];
    public const VIOLATION_LIMIT = 10;

    public function run(int $tenantId, bool $dryRun = false): array {
        $work = function () use ($tenantId, $dryRun) {
            $batch = DB::table('academic_batches as b')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenantId)
                ->where('b.name', MockClassEligibility::SIMPLIFY_JEE_BATCH)
                ->orderBy('b.id')->first(['b.id']);
            if (!$batch) throw new RuntimeException('Simplify JEE batch not found for tenant.');
            $mocks = [];
            foreach (self::GT_NUMBERS as $n) {
                $title = sprintf('JEE GT %02d', $n);
                $mock = DB::table('jee_mocks')->where('tenant_id', $tenantId)
                    ->where('title', $title)->where('grade', 12)->orderBy('id')->first();
                if (!$mock) throw new RuntimeException("$title mock not found for tenant; nothing changed.");
                $mocks[$title] = $mock;
            }
            $students = []; $ids = [];
            foreach (self::STUDENTS as $roll => $name) { $roll = (string) $roll; // numeric keys become int
                $found = DB::table('student_records')
                    ->where('academic_batch_id', $batch->id)->where('roll', $roll)->get();
                if ($found->count() > 1)
                    throw new RuntimeException("Multiple Simplify JEE roll $roll records; refusing.");
                $rec = $found->first();
                if ($rec && $rec->name !== $name && !preg_match('/^SIMPLIFY-\d+$/', $rec->name))
                    throw new RuntimeException("Simplify JEE roll $roll already named '{$rec->name}'; refusing to rename.");
                $action = !$rec ? 'added' : ($rec->name !== $name ? 'renamed' : 'existing');
                $recordId = $rec ? (int) $rec->id : null;
                $login = 'existing';
                if (!$dryRun) {
                    if (!$rec) {
                        $recordId = DB::table('student_records')->insertGetId([
                            'academic_batch_id' => $batch->id, 'roll' => $roll, 'name' => $name]);
                    } elseif ($rec->name !== $name) {
                        DB::table('student_records')->where('id', $rec->id)->update(['name' => $name]);
                    }
                    $login = $this->ensureLogin($tenantId, $recordId, $name, $roll);
                } elseif (!$rec) {
                    $login = 'would_create';
                }
                if ($recordId) $ids[] = $recordId;
                $students[] = ['roll' => $roll, 'name' => $name,
                    'record_id' => $recordId, 'action' => $action, 'login' => $login];
            }
            $papers = [];
            foreach ($mocks as $title => $mock) {
                $cands = array_map('intval', json_decode($mock->candidates ?? '[]', true) ?: []);
                $added = array_values(array_diff($ids, $cands));
                // Dry run with not-yet-created records: every missing
                // student would also be added as a candidate.
                $wouldAdd = count($added) + ($dryRun ? count(self::STUDENTS) - count($ids) : 0);
                if (!$dryRun && $added) {
                    DB::table('jee_mocks')->where('id', $mock->id)->update([
                        'candidates' => json_encode(array_values(array_unique(array_merge($cands, $ids)))),
                        'updated_at' => now()]);
                }
                $papers[] = ['title' => $title, 'mock_id' => (int) $mock->id,
                    'candidates_added' => $wouldAdd,
                    'candidates' => count(array_unique(array_merge($cands, $ids)))
                        + ($dryRun ? count(self::STUDENTS) - count($ids) : 0)];
            }
            $namedIds = array_values(array_filter(array_map(
                fn ($st) => $st['record_id'],
                array_filter($students, fn ($st) => in_array($st['roll'], self::OPEN_ROLLS, true)))));
            $gates = $this->applyGates($tenantId, $mocks, $namedIds, $dryRun);
            return ['dry_run' => $dryRun, 'batch_id' => (int) $batch->id,
                'students' => $students, 'papers' => $papers, 'gates' => $gates];
        };
        return $dryRun ? $work() : DB::transaction($work, 3);
    }

    /** Open GT-02/03/04 only for rolls 13031-13033 and give those
     *  three 10 violations total on GT-01..GT-04 (GT-01: merge only
     *  violation_roll_limits, entry untouched). Result keys are
     *  never in the patch, so result mode/posted/publish stay as-is. */
    private function applyGates(int $tenantId, array $mocks, array $namedIds, bool $dryRun): array {
        $settings = app(MockExamSettings::class);
        $violationMap = array_fill_keys(self::OPEN_ROLLS, self::VIOLATION_LIMIT);
        $entryPatch = [
            'entry_closed' => false,
            'exam_date' => null, 'start_time' => null, 'end_time' => null,
            'entry_batch_rules' => [MockClassEligibility::SIMPLIFY_JEE_BATCH => ['opens_at' => null]],
            'entry_roll_rules' => ['rolls' => self::OPEN_ROLLS,
                'record_ids' => $namedIds,
                'batch' => MockClassEligibility::SIMPLIFY_JEE_BATCH,
                'opens_at' => null],
        ];
        $summarise = fn (array $s) => [
            'entry_closed' => !empty($s['entry_closed']),
            'exam_date' => $s['exam_date'] ?? null,
            'start_time' => $s['start_time'] ?? null,
            'end_time' => $s['end_time'] ?? null,
            'batch_rules' => $s['entry_batch_rules'] ?? null,
            'roll_rules_rolls' => $s['entry_roll_rules']['rolls'] ?? null,
            'violation_roll_limits' => $s['violation_roll_limits'] ?? null,
            'result_mode' => $s['result_mode'] ?? null,
            'result_posted' => $s['result_posted'] ?? null,
            'result_publish_at' => $s['result_publish_at'] ?? null,
        ];
        $gates = [];
        foreach (self::VIOLATION_GT_NUMBERS as $n) {
            $title = sprintf('JEE GT %02d', $n);
            $mock = $mocks[$title];
            $before = $settings->get($mock);
            // Preserve any other rolls' limits already configured.
            // Union, not array_merge: merge renumbers integer roll keys.
            $mergedMap = $violationMap + (is_array($before['violation_roll_limits'] ?? null)
                ? $before['violation_roll_limits'] : []);
            $patch = in_array($n, self::OPEN_GT_NUMBERS, true)
                ? $entryPatch + ['violation_roll_limits' => $mergedMap]
                : ['violation_roll_limits' => $mergedMap];
            $after = array_merge($before, $patch);
            $changed = $summarise($before) !== $summarise($after)
                || (in_array($n, self::OPEN_GT_NUMBERS, true)
                    && ($before['entry_roll_rules']['record_ids'] ?? null) !== $namedIds);
            if (!$dryRun && $changed) {
                if (in_array($n, self::OPEN_GT_NUMBERS, true)) {
                    $settings->update('jee', $tenantId, (int) $mock->id, $patch);
                } else {
                    // GT-01: merge ONLY violation_roll_limits into the raw
                    // settings JSON; entry/result keys stay byte-same values.
                    $raw = json_decode($mock->settings ?? '{}', true) ?: [];
                    $raw['violation_roll_limits'] = $mergedMap;
                    DB::table('jee_mocks')->where('id', $mock->id)->update([
                        'settings' => json_encode($raw), 'updated_at' => now()]);
                }
            }
            $gates[] = ['title' => $title, 'mock_id' => (int) $mock->id,
                'changed' => $changed,
                'before' => $summarise($before), 'after' => $summarise($after)];
        }
        return $gates;
    }

    /** Login like the rest of the batch: linked user, password = roll. */
    private function ensureLogin(int $tenantId, int $recordId, string $name, string $roll): string {
        $link = DB::table('student_account_links')->where('tenant_id', $tenantId)
            ->where('student_record_id', $recordId)->first();
        $user = $link ? DB::table('users')->where('id', $link->user_id)->first() : null;
        if ($user) {
            $patch = [];
            if ($user->name !== $name) $patch['name'] = $name;
            if ($user->must_change_password || !Hash::check($roll, (string) $user->password)) {
                $patch['password'] = Hash::make($roll);
                $patch['must_change_password'] = false;
            }
            if (!$patch) return 'existing';
            DB::table('users')->where('id', $user->id)
                ->update($patch + ['updated_at' => now()]);
            return 'repaired';
        }
        $created = User::create(['name' => $name,
            'email' => 'student-'.$recordId.'@accounts.simplify.invalid',
            'password' => Hash::make($roll), 'must_change_password' => false]);
        if ($link) DB::table('student_account_links')->where('id', $link->id)
            ->update(['user_id' => $created->id, 'updated_at' => now()]);
        else DB::table('student_account_links')->insert(['tenant_id' => $tenantId,
            'student_record_id' => $recordId, 'user_id' => $created->id,
            'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        return 'created';
    }
}
