<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
/** Muthu 2026-12-22: mothama Excel-la kudu — export every student
 * record (batch, roll, name) so he can regroup classes/heads and
 * send back. Read-only. */
class MockExportStudents
{
    public function rows(int $tenantId): array
    {
        return DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenantId)
            ->orderBy('b.name')->orderBy('s.roll')->orderBy('s.id')
            ->get(['b.name as batch', 's.roll', 's.name'])
            ->map(fn ($r) => ['batch' => (string) $r->batch,
                'roll' => (string) $r->roll, 'name' => (string) $r->name])
            ->all();
    }
}
