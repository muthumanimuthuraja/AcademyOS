<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
/** Muthu 2026-12-22: Prime OT-08 candidate count inflated by 86
 * faculty/demo. Keep only that grade's F-batch students (roll catch:
 * Gr6 6xxx, 7 7xxx, 8 8xxx, 9 9xxx, 10 10xx). Expected live
 * 33/22/24/13/17. Refuses if a removed candidate has an attempt. */
class PrimeCleanCandidates
{
    public function run(int $tenantId, bool $dry = false): array
    {
        $plan = [];
        foreach (PrimeMockPaper::BATCHES as $grade => $batch) {
            $mock = DB::table('prime_mocks')->where('tenant_id', $tenantId)
                ->where('grade', $grade)->orderByDesc('id')->first();
            if (!$mock) throw new \RuntimeException("Prime mock grade $grade not found");
            $eligible = DB::table('student_records as s')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenantId)->where('b.name', $batch)
                ->orderBy('s.id')->get(['s.id', 's.roll'])
                ->filter(fn ($s) => $this->rollMatches($grade, (string) $s->roll))
                ->map(fn ($s) => (int) $s->id)->values()->all();
            $before = array_values(array_unique(array_map('intval',
                json_decode($mock->candidates, true) ?: [])));
            $removed = array_values(array_diff($before, $eligible));
            $attempts = $removed ? DB::table('prime_attempts')
                ->where('prime_mock_id', $mock->id)
                ->whereIn('student_record_id', $removed)->count() : 0;
            if ($attempts > 0) throw new \RuntimeException(
                "{$mock->title}: $attempts attempt(s) by candidates to remove; refusing");
            $plan[] = ['grade' => $grade, 'batch' => $batch, 'title' => $mock->title,
                'mock_id' => (int) $mock->id, 'before' => count($before),
                'after' => count($eligible), 'removed' => count($removed),
                'added' => count(array_diff($eligible, $before)),
                'candidates' => $eligible];
        }
        if (!$dry) DB::transaction(function () use ($plan) {
            foreach ($plan as $p) DB::table('prime_mocks')->where('id', $p['mock_id'])
                ->update(['candidates' => json_encode($p['candidates'], JSON_THROW_ON_ERROR),
                    'updated_at' => now()]);
        });
        return array_map(fn ($p) => array_diff_key($p, ['candidates' => 1]), $plan);
    }
    private function rollMatches(int $grade, string $roll): bool
    {
        return $grade === 10
            ? (bool) preg_match('/^10\d{2}$/', $roll)
            : (bool) preg_match('/^'.$grade.'\d{3}$/', $roll);
    }
}
