<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use RuntimeException;
/** Muthu 2026-12-27: JEE FP OT 1 (Class 11) ONLY AA school
 *  (11-JEE + 11-NEET, 81) + faculty/demo (36). BB removed.
 *  Attempts/settings/gate untouched. */
class MockFpot1RestrictAa {
    public const AA_BATCHES = ['11-JEE-(2026-2027)', '11-NEET-2026-2027'];
    public function run(int $tenantId, bool $dryRun = false): array {
        $work = function () use ($tenantId, $dryRun) {
            $aa = DB::table('student_records as s')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenantId)->whereIn('b.name', self::AA_BATCHES)
                ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
            if (!$aa) throw new RuntimeException('No AA students found; refusing.');
            $faculty = MockFacultyDemo::demoRecordIds($tenantId);
            $candidates = array_values(array_unique(array_merge($aa, $faculty)));
            $mock = DB::table('jee_mocks')->where('tenant_id', $tenantId)
                ->where('title', 'JEE FP OT 1')->where('grade', 11)->orderBy('id')->first();
            if (!$mock) throw new RuntimeException('JEE FP OT 1 mock not found for tenant.');
            $before = array_map('intval', json_decode($mock->candidates ?? '[]', true) ?: []);
            $attempts = DB::table('jee_attempts')->where('jee_mock_id', $mock->id)->count();
            $settings = json_decode($mock->settings ?? '{}', true) ?: [];
            $settings['entry_batch_rules'] = array_fill_keys(self::AA_BATCHES, ['opens_at' => null]);
            if (!$dryRun) DB::table('jee_mocks')->where('id', $mock->id)->update([
                'candidates' => json_encode($candidates),
                'settings' => json_encode($settings), 'updated_at' => now()]);
            return ['mock_id' => (int) $mock->id, 'aa' => count($aa),
                'faculty' => count($faculty), 'before' => count($before),
                'after' => count($candidates),
                'removed' => count(array_diff($before, $candidates)),
                'attempts_preserved' => $attempts, 'dry_run' => $dryRun];
        };
        return $dryRun ? $work() : DB::transaction($work, 3);
    }
}
