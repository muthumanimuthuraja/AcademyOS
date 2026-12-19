<?php
namespace App\Services;
use App\Support\MockClassEligibility;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
/** Muthu 2026-12-19: name Simplify JEE spare rolls 13022-13028 and open
 *  JEE GT-02 ONLY for these 7 on Sun 2026-12-20 from 08:00 IST (no entry
 *  end), results IMMEDIATE, Sets A-E, 15+180. Roll/password/login and
 *  attempts untouched. GT-13/GT-01/other exams untouched (GT-13 only
 *  gains these candidates if missing). Idempotent. */
class MockGt02SevenStudents {
    public const STUDENTS = [
        '13022' => 'VIJAYA VAHINI S', '13023' => 'ELAKKIYAH R',
        '13024' => 'GIRI PURANY', '13025' => 'DEEVAJ V A',
        '13026' => 'HIRISH KESH K R', '13027' => 'PRANESH KANNAN',
        '13028' => 'YOGESHWARAN S',
    ];
    public const DATE = '2026-12-20';
    public const ENTRY_START = '08:00';

    public function run(int $tenantId, bool $dryRun = false): array {
        $work = function () use ($tenantId, $dryRun) {
            $records = DB::table('student_records as sr')
                ->join('academic_batches as b', 'b.id', '=', 'sr.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenantId)
                ->where('b.name', MockClassEligibility::SIMPLIFY_JEE_BATCH)
                ->whereIn('sr.roll', array_keys(self::STUDENTS))
                ->get(['sr.id', 'sr.roll', 'sr.name']);
            $byRoll = $records->groupBy('roll');
            $students = []; $ids = [];
            foreach (self::STUDENTS as $roll => $name) {
                $found = $byRoll->get($roll);
                if (!$found || $found->count() === 0) throw new RuntimeException("Simplify JEE roll $roll not found.");
                if ($found->count() > 1) throw new RuntimeException("Multiple Simplify JEE roll $roll records; refusing.");
                $rec = $found->first(); $ids[] = (int) $rec->id;
                $link = DB::table('student_account_links')->where('tenant_id', $tenantId)
                    ->where('student_record_id', $rec->id)->first();
                $user = $link ? DB::table('users')->where('id', $link->user_id)->first(['id', 'name']) : null;
                $students[] = ['roll' => $roll, 'record_id' => (int) $rec->id,
                    'old_name' => $rec->name, 'new_name' => $name,
                    'record_changed' => $rec->name !== $name,
                    'user_id' => $user ? (int) $user->id : null,
                    'user_changed' => $user ? $user->name !== $name : false];
                if (!$dryRun) {
                    if ($rec->name !== $name)
                        DB::table('student_records')->where('id', $rec->id)->update(['name' => $name]);
                    if ($user && $user->name !== $name)
                        DB::table('users')->where('id', $user->id)
                            ->update(['name' => $name, 'updated_at' => now()]);
                }
            }
            $ensure = function (string $title) use ($tenantId, $ids, $dryRun) {
                $mock = DB::table('jee_mocks')->where('tenant_id', $tenantId)
                    ->where('title', $title)->where('grade', 12)->orderBy('id')->first();
                if (!$mock) throw new RuntimeException("$title mock not found for tenant.");
                $cands = array_map('intval', json_decode($mock->candidates ?? '[]', true) ?: []);
                $added = array_values(array_diff($ids, $cands));
                if (!$dryRun && $added) {
                    DB::table('jee_mocks')->where('id', $mock->id)->update([
                        'candidates' => json_encode(array_values(array_unique(array_merge($cands, $ids)))),
                        'updated_at' => now()]);
                }
                return ['mock' => $mock, 'added' => $added,
                    'candidates' => count(array_unique(array_merge($cands, $ids)))];
            };
            $gt13 = $ensure('JEE GT 13');
            $gt02 = $ensure('JEE GT 02');
            $opensAt = Carbon::parse(self::DATE.' '.self::ENTRY_START, 'Asia/Kolkata')->utc()->toIso8601String();
            $patch = [
                'order' => 'abcde_roll', 'entry_closed' => false,
                'exam_date' => self::DATE, 'start_time' => self::ENTRY_START, 'end_time' => null,
                'entry_batch_rules' => [MockClassEligibility::SIMPLIFY_JEE_BATCH => ['opens_at' => $opensAt]],
                'entry_roll_rules' => ['rolls' => array_keys(self::STUDENTS),
                    'record_ids' => $ids, 'batch' => MockClassEligibility::SIMPLIFY_JEE_BATCH,
                    'opens_at' => $opensAt],
                'result_mode' => 'immediate', 'result_posted' => true,
                'result_publish_mode' => null, 'result_publish_at' => null,
            ];
            $settings = app(MockExamSettings::class);
            if (!$dryRun) $settings->update('jee', $tenantId, (int) $gt02['mock']->id, $patch);
            $fresh = $dryRun ? $gt02['mock'] : DB::table('jee_mocks')->find($gt02['mock']->id);
            return ['dry_run' => $dryRun, 'students' => $students,
                'gt13' => ['mock_id' => (int) $gt13['mock']->id, 'added' => $gt13['added'],
                    'candidates' => $gt13['candidates']],
                'gt02' => ['mock_id' => (int) $gt02['mock']->id, 'added' => $gt02['added'],
                    'candidates' => $gt02['candidates']],
                'reading_minutes' => intdiv(JeeMockPaper::READING, 60),
                'writing_minutes' => intdiv(JeeMockPaper::WRITING, 60),
                'settings_after' => $dryRun ? $patch
                    : array_intersect_key($settings->get($fresh), $patch),
                'allowed_entry_state_now' => $dryRun ? 'upcoming'
                    : $settings->entryStateForRecord($fresh, $ids[0])['state']];
        };
        return $dryRun ? $work() : DB::transaction($work, 3);
    }
}
