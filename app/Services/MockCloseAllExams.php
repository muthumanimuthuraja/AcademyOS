<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/** Muthu 2026-12-13: "Stop entry now — block students from entering all
 *  exams" (all classes, all JEE+NEET mocks). Sets the reversible
 *  settings.entry_closed flag on every mock of the tenant so no NEW
 *  attempt can start. Existing in-progress attempts continue, submitted
 *  results stay visible (result settings untouched), candidates /
 *  questions / attempts are never touched, nothing is deleted.
 *  --reopen clears the flag and restores open entry; mock:open-all-exams
 *  clears it too, so the two commands are consistent inverses. */
class MockCloseAllExams {
    public function run(int $tenantId, bool $dryRun = false, bool $reopen = false): array {
        $settings = app(MockExamSettings::class);
        $report = ['dry_run' => $dryRun, 'reopen' => $reopen, 'mocks' => []];
        $work = function () use ($tenantId, $dryRun, $reopen, $settings, &$report) {
            foreach (['jee', 'neet'] as $track) {
                foreach (DB::table($track.'_mocks')->where('tenant_id', $tenantId)->orderBy('id')->get() as $mock) {
                    $before = $settings->get($mock);
                    $wasClosed = !empty($before['entry_closed']);
                    $nowClosed = !$reopen;
                    $report['mocks'][] = ['track' => $track, 'id' => (int) $mock->id, 'title' => $mock->title,
                        'candidates' => count(json_decode($mock->candidates ?? '[]', true) ?: []),
                        'attempts' => DB::table($track.'_attempts')->where($track.'_mock_id', $mock->id)->count(),
                        'entry_closed_before' => $wasClosed,
                        'entry_closed_after' => $nowClosed,
                        'changed' => $wasClosed !== $nowClosed];
                    if (!$dryRun && $wasClosed !== $nowClosed
                        && Schema::hasColumn($track.'_mocks', 'settings')) {
                        DB::table($track.'_mocks')->where('id', $mock->id)->update([
                            'settings' => json_encode(array_merge($before, ['entry_closed' => $nowClosed])),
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
