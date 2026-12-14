<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
/**
 * Rename Simplify JEE roll 13020 (was SIMPLIFY-1) to ABIVARSHINI A.
 * Updates student_records.name and the linked users.name only;
 * roll, password, batch, candidates and attempts untouched. Idempotent.
 */
class MockRenameSimplifyJee13020
{
    public const BATCH = 'Simplify JEE';
    public const ROLL = '13020';
    public const NEW_NAME = 'ABIVARSHINI A';

    public function run(int $tenantId, bool $dryRun = false): array
    {
        $work = function () use ($tenantId, $dryRun) {
            $records = DB::table('student_records as sr')
                ->join('academic_batches as b', 'b.id', '=', 'sr.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenantId)
                ->where('b.name', self::BATCH)
                ->where('sr.roll', self::ROLL)
                ->get(['sr.id', 'sr.name', 'sr.academic_batch_id']);
            if ($records->count() === 0) throw new \RuntimeException('Simplify JEE roll 13020 not found for tenant.');
            if ($records->count() > 1) throw new \RuntimeException('Multiple Simplify JEE roll 13020 records found; refusing to rename.');
            $record = $records->first();
            $link = DB::table('student_account_links')->where('tenant_id', $tenantId)
                ->where('student_record_id', $record->id)->first();
            $user = $link ? DB::table('users')->where('id', $link->user_id)->first(['id', 'name']) : null;
            $report = [
                'record_id' => (int) $record->id,
                'batch_id' => (int) $record->academic_batch_id,
                'roll' => self::ROLL,
                'old_name' => $record->name,
                'new_name' => self::NEW_NAME,
                'record_changed' => $record->name !== self::NEW_NAME,
                'user_id' => $user ? (int) $user->id : null,
                'user_old_name' => $user->name ?? null,
                'user_changed' => $user ? $user->name !== self::NEW_NAME : false,
            ];
            if (!$dryRun) {
                if ($report['record_changed']) {
                    DB::table('student_records')->where('id', $record->id)
                        ->update(['name' => self::NEW_NAME]);
                }
                if ($user && $report['user_changed']) {
                    DB::table('users')->where('id', $user->id)
                        ->update(['name' => self::NEW_NAME, 'updated_at' => now()]);
                }
            }
            return $report;
        };
        return $dryRun ? $work() : DB::transaction($work, 3);
    }
}
