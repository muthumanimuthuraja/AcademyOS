<?php
namespace App\Services;
use App\Support\MockClassEligibility;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
/** GT-11 exam-day gate (Muthu 2026-12-13, for Mon 2026-12-14):
 *  JEE GT 11 candidates = A - JEE(2026-27) + Simplify JEE + faculty51;
 *  NEET GT 11 = A - NEET(2026-27) + faculty51. Entry opens 08:00 IST on
 *  the exam date, no end time (any time that day); students see marks
 *  from 16:00 IST, admin immediately (preview/Total Results/live monitor
 *  bypass the student publish gate). Sets A-E by roll. Every other mock
 *  stays entry-closed. Idempotent; attempts/questions never touched.
 *  CVM batches are NOT included (Muthu named A + Simplify only). */
class MockGt11ExamDay {
    public const DATE = '2026-12-14';
    public const ENTRY_START = '08:00';
    public const RESULT_AT = '16:00';

    public function run(int $tenantId, bool $dryRun = false, string $date = self::DATE): array {
        $settings = app(MockExamSettings::class);
        $report = ['dry_run' => $dryRun, 'date' => $date, 'tracks' => [], 'others_closed' => 0];
        $work = function () use ($tenantId, $dryRun, $date, $settings, &$report) {
            $faculty = MockFacultyDemo::demoRecordIds($tenantId);
            foreach (['jee', 'neet'] as $track) {
                $exam = DB::table($track.'_mocks')->where('tenant_id', $tenantId)
                    ->where('title', strtoupper($track).' GT 11')->where('grade', 12)
                    ->orderBy('id')->first();
                if (!$exam) throw new RuntimeException(strtoupper($track).' GT 11 mock not found for tenant.');
                $batchNames = $track === 'jee'
                    ? ['A - JEE(2026-27)', MockClassEligibility::SIMPLIFY_JEE_BATCH]
                    : ['A - NEET(2026-27)'];
                $perBatch = [];
                $studentIds = [];
                foreach ($batchNames as $name) {
                    $ids = DB::table('student_records as s')
                        ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                        ->join('branches as br', 'br.id', '=', 'b.branch_id')
                        ->where('br.tenant_id', $tenantId)->where('b.name', $name)
                        ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
                    $perBatch[$name] = count($ids);
                    $studentIds = array_merge($studentIds, $ids);
                }
                $candidates = array_values(array_unique(array_merge($studentIds, $faculty)));
                $patch = [
                    'order' => 'abcde_roll', 'entry_closed' => false,
                    'exam_date' => $date, 'start_time' => self::ENTRY_START, 'end_time' => null,
                    'result_mode' => 'later', 'result_posted' => false,
                    'result_publish_mode' => null,
                    'result_publish_at' => Carbon::parse($date.' '.self::RESULT_AT, 'Asia/Kolkata')
                        ->utc()->toIso8601String(),
                ];
                $before = $settings->get($exam);
                $report['tracks'][$track] = [
                    'mock_id' => (int) $exam->id, 'title' => $exam->title,
                    'batches' => $perBatch, 'students' => count(array_unique($studentIds)),
                    'faculty' => count($faculty), 'candidates' => count($candidates),
                    'candidates_before' => count(json_decode($exam->candidates ?? '[]', true) ?: []),
                    'attempts' => DB::table($track.'_attempts')
                        ->where($track.'_mock_id', $exam->id)->count(),
                    'settings_before' => array_intersect_key($before, $patch),
                    'settings_after' => $patch,
                ];
                if (!$dryRun) {
                    DB::table($track.'_mocks')->where('id', $exam->id)->update([
                        'candidates' => json_encode($candidates),
                        'settings' => json_encode(array_merge($before, $patch)),
                        'updated_at' => now(),
                    ]);
                }
            }
            // Every other exam stays entry-closed.
            foreach (['jee', 'neet'] as $track) {
                foreach (DB::table($track.'_mocks')->where('tenant_id', $tenantId)->get() as $mock) {
                    if ($mock->title === strtoupper($track).' GT 11') continue;
                    $s = $settings->get($mock);
                    if (empty($s['entry_closed'])) {
                        $report['others_closed']++;
                        if (!$dryRun) DB::table($track.'_mocks')->where('id', $mock->id)->update([
                            'settings' => json_encode(array_merge($s, ['entry_closed' => true])),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        };
        if ($dryRun) $work(); else DB::transaction($work, 3);
        return $report;
    }
}
