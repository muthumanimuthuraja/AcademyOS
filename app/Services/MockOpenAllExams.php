<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/** Muthu 2026-12-13: "all entries open, show all the previous, stop all
 *  exam gates to enter". Clears every entry/result gate on every JEE and
 *  NEET mock of the tenant and restores candidate lists that were cleared
 *  to hide mocks (2026-12-11) from the A-batch rosters. Never deletes
 *  attempts, questions or mocks; never removes candidates from a mock
 *  that already has them; the Simplify JEE mock keeps its own 30. */
class MockOpenAllExams {
    public const BATCHES = ['jee' => 'A - JEE(2026-27)', 'neet' => 'A - NEET(2026-27)'];
    public function run(int $tenantId, bool $dryRun = false): array {
        $settings = app(MockExamSettings::class);
        $report = ['dry_run' => $dryRun, 'mocks' => []];
        $work = function () use ($tenantId, $dryRun, $settings, &$report) {
            foreach (['jee', 'neet'] as $track) {
                $batchIds = $this->batchStudentIds($tenantId, self::BATCHES[$track]);
                foreach (DB::table($track.'_mocks')->where('tenant_id', $tenantId)->orderBy('id')->get() as $mock) {
                    $before = $settings->get($mock);
                    $candidates = array_map('intval', json_decode($mock->candidates ?? '[]', true) ?: []);
                    $isSimplify = MockExamSettings::isSimplifyMock($mock);
                    $restored = 0;
                    if (!$isSimplify && $candidates === [] && $batchIds !== []) {
                        $candidates = $batchIds;
                        $restored = count($batchIds);
                    }
                    // Every faculty reviewer (demo + faculty1-50) stays a
                    // candidate in every mock.
                    foreach (MockFacultyDemo::demoRecordIds($tenantId) as $facultyId) {
                        if (!in_array($facultyId, $candidates, true)) $candidates[] = $facultyId;
                    }
                    $patch = ['exam_date' => null, 'start_time' => null, 'end_time' => null,
                        'entry_closed' => false,
                        'result_mode' => 'immediate', 'result_posted' => true,
                        'result_publish_at' => null, 'result_publish_mode' => null];
                    $gatesCleared = [];
                    foreach ($patch as $key => $value) {
                        if (($before[$key] ?? null) !== $value) $gatesCleared[] = $key;
                    }
                    $report['mocks'][] = ['track' => $track, 'id' => (int) $mock->id, 'title' => $mock->title,
                        'simplify' => $isSimplify,
                        'candidates_before' => count(json_decode($mock->candidates ?? '[]', true) ?: []),
                        'candidates_after' => count($candidates), 'restored' => $restored,
                        'gates_cleared' => $gatesCleared,
                        'attempts' => DB::table($track.'_attempts')->where($track.'_mock_id', $mock->id)->count()];
                    if (!$dryRun) {
                        $update = ['candidates' => json_encode($candidates), 'updated_at' => now()];
                        if (Schema::hasColumn($track.'_mocks', 'settings')) {
                            $update['settings'] = json_encode(array_merge($before, $patch));
                        }
                        DB::table($track.'_mocks')->where('id', $mock->id)->update($update);
                    }
                }
            }
        };
        if ($dryRun) $work(); else DB::transaction($work, 3);
        return $report;
    }
    /** Student record ids of a named batch in this tenant, roll order. */
    private function batchStudentIds(int $tenantId, string $batchName): array {
        return DB::table('student_records as sr')
            ->join('academic_batches as b', 'b.id', '=', 'sr.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenantId)->where('b.name', $batchName)
            ->orderBy('sr.roll')->pluck('sr.id')->map(fn ($id) => (int) $id)->all();
    }
}
