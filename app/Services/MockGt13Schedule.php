<?php
namespace App\Services;
use App\Support\MockClassEligibility;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
/** JEE GT-13 schedule (Muthu 2026-12-18): Mon 2026-12-21, Simplify JEE
 *  only, entry from 13:00 IST (no entry end), results post-later
 *  18:00 IST, Sets A-E, 15 min reading + 180 min writing (JeeMockPaper
 *  constants). Entry stays LOCKED now; the exam-day gate opens it.
 *  Idempotent; questions/candidates/attempts/other exams untouched. */
class MockGt13Schedule {
    public const DATE = '2026-12-21';
    public const ENTRY_START = '13:00';
    public const RESULT_AT = '18:00';

    public function run(int $tenantId, bool $dryRun = false): array {
        $settings = app(MockExamSettings::class);
        $exam = DB::table('jee_mocks')->where('tenant_id', $tenantId)
            ->where(fn ($q) => $q->where('id', 18)->orWhere('title', 'JEE GT 13'))
            ->where('title', 'JEE GT 13')->where('grade', 12)
            ->orderBy('id')->first();
        if (!$exam) throw new RuntimeException('JEE GT 13 mock not found for tenant.');
        $patch = [
            'order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => self::DATE, 'start_time' => self::ENTRY_START, 'end_time' => null,
            'entry_batch_rules' => [MockClassEligibility::SIMPLIFY_JEE_BATCH =>
                ['opens_at' => Carbon::parse(self::DATE.' '.self::ENTRY_START, 'Asia/Kolkata')->utc()->toIso8601String()]],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null,
            'result_publish_at' => Carbon::parse(self::DATE.' '.self::RESULT_AT, 'Asia/Kolkata')->utc()->toIso8601String(),
        ];
        $before = $settings->get($exam);
        if (!$dryRun) $settings->update('jee', $tenantId, (int) $exam->id, $patch);
        $fresh = $dryRun ? $exam : DB::table('jee_mocks')->find($exam->id);
        $after = $dryRun ? array_merge($before, $patch) : $settings->get($fresh);
        return [
            'dry_run' => $dryRun, 'mock_id' => (int) $exam->id, 'title' => $exam->title,
            'candidates' => count(json_decode($exam->candidates ?? '[]', true) ?: []),
            'reading_minutes' => intdiv(JeeMockPaper::READING, 60),
            'writing_minutes' => intdiv(JeeMockPaper::WRITING, 60),
            'settings_before' => array_intersect_key($before, $patch),
            'settings_after' => array_intersect_key($after, $patch),
            'entry_open_now' => $dryRun ? false : $settings->entryOpen($fresh),
        ];
    }
}
