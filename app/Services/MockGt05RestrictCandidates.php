<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use RuntimeException;
/** Muthu 2026-12-27: JEE GT-05 candidates ONLY E-12102/E-12109/E-12204
 *  + faculty/demo. Attempts (incl. earlier excluded) untouched. */
class MockGt05RestrictCandidates {
    public const ROLLS = ['E-12102', 'E-12109', 'E-12204'];
    public function run(int $tenantId, bool $dryRun = false): array {
        $work = function () use ($tenantId, $dryRun) {
            $records = DB::table('student_records as sr')
                ->join('academic_batches as b', 'b.id', '=', 'sr.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenantId)->whereIn('sr.roll', self::ROLLS)
                ->get(['sr.id', 'sr.roll']);
            $ids = [];
            foreach (self::ROLLS as $roll) {
                $found = $records->where('roll', $roll);
                if ($found->count() !== 1) throw new RuntimeException("Roll $roll found {$found->count()} times; refusing.");
                $ids[] = (int) $found->first()->id;
            }
            $faculty = MockFacultyDemo::demoRecordIds($tenantId);
            $candidates = array_values(array_unique(array_merge($ids, $faculty)));
            $mock = DB::table('jee_mocks')->where('tenant_id', $tenantId)
                ->where('title', 'JEE GT 05')->where('grade', 12)->orderBy('id')->first();
            if (!$mock) throw new RuntimeException('JEE GT 05 mock not found for tenant.');
            $before = array_map('intval', json_decode($mock->candidates ?? '[]', true) ?: []);
            $attempts = DB::table('jee_attempts')->where('jee_mock_id', $mock->id)->count();
            if (!$dryRun) DB::table('jee_mocks')->where('id', $mock->id)->update([
                'candidates' => json_encode($candidates), 'updated_at' => now()]);
            return ['mock_id' => (int) $mock->id, 'rolls' => self::ROLLS,
                'student_ids' => $ids, 'faculty' => count($faculty),
                'before' => count($before), 'after' => count($candidates),
                'removed' => count(array_diff($before, $candidates)),
                'attempts_preserved' => $attempts, 'dry_run' => $dryRun];
        };
        return $dryRun ? $work() : DB::transaction($work, 3);
    }
}
