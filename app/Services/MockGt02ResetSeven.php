<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class MockGt02ResetSeven
{
    public const ROLLS = ['13022', '13023', '13024', '13025', '13026', '13027', '13028'];
    public function run(int $tenantId, bool $dryRun = false): array
    {
        $mock = DB::table('jee_mocks')->where('tenant_id', $tenantId)
            ->where('title', 'JEE GT 02')->where('grade', 12)->orderBy('id')->first();
        if (!$mock) {
            throw new \RuntimeException('JEE GT 02 mock not found; nothing reset.');
        }
        $records = DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenantId)->where('b.name', 'Simplify JEE')
            ->whereIn('s.roll', self::ROLLS)
            ->get(['s.id', 's.roll', 's.name'])->keyBy(fn ($r) => (string) $r->roll);
        $missing = array_values(array_diff(self::ROLLS, array_keys($records->all())));
        if ($missing) {
            throw new \RuntimeException('Simplify JEE records missing for rolls '
                .implode(',', $missing).'; nothing reset.');
        }
        $ids = array_map(fn ($roll) => (int) $records[$roll]->id, self::ROLLS);
        $attempts = DB::table('jee_attempts')->where('jee_mock_id', $mock->id)
            ->whereIn('student_record_id', $ids)->get()->keyBy('student_record_id');
        $answerChanges = Schema::hasTable('mock_answer_changes')
            ? DB::table('mock_answer_changes')->where('track', 'jee')
                ->where('mock_id', $mock->id)->whereIn('student_record_id', $ids)->count()
            : 0;
        $settingsBefore = json_decode((string) ($mock->settings ?? ''), true) ?: [];
        $settingsAfter = $settingsBefore;
        $settingsAfter['entry_closed'] = true;
        $totalAttempts = DB::table('jee_attempts')->where('jee_mock_id', $mock->id)->count();
        $students = [];
        foreach (self::ROLLS as $i => $roll) {
            $a = $attempts[$ids[$i]] ?? null;
            $state = $a ? (json_decode((string) $a->state, true) ?: []) : [];
            $students[] = ['roll' => $roll, 'record_id' => $ids[$i],
                'name' => $records[$roll]->name,
                'status' => !$a ? 'not_started' : ($a->submitted_at ? 'submitted' : 'in_progress'),
                'answered' => $a ? count((array) ($state['answers'] ?? [])) : 0,
                'score' => $a?->score];
        }
        $result = ['mock_id' => (int) $mock->id, 'students' => $students,
            'attempts_to_delete' => $attempts->count(),
            'answer_changes_to_delete' => $answerChanges,
            'attempts_remaining' => $totalAttempts - $attempts->count(),
            'settings_before' => $settingsBefore, 'settings_after' => $settingsAfter,
            'dry_run' => $dryRun];
        if ($dryRun) {
            return $result;
        }
        DB::transaction(function () use ($tenantId, $mock, $ids, $settingsAfter, $result) {
            if (Schema::hasTable('mock_answer_changes')) {
                DB::table('mock_answer_changes')->where('track', 'jee')
                    ->where('mock_id', $mock->id)->whereIn('student_record_id', $ids)->delete();
            }
            DB::table('jee_attempts')->where('jee_mock_id', $mock->id)
                ->whereIn('student_record_id', $ids)->delete();
            DB::table('jee_mocks')->where('id', $mock->id)->update([
                'settings' => json_encode($settingsAfter), 'updated_at' => now()]);
            if (Schema::hasTable('emergency_audit_logs')) {
                DB::table('emergency_audit_logs')->insert(['tenant_id' => $tenantId,
                    'user_id' => null, 'action' => 'gt02_reset_seven',
                    'details' => json_encode(['mock_id' => (int) $mock->id,
                        'rolls' => self::ROLLS,
                        'attempts_deleted' => $result['attempts_to_delete'],
                        'answer_changes_deleted' => $result['answer_changes_to_delete'],
                        'entry_closed' => true, 'reason' => 'exam postponed']),
                    'created_at_ts' => now()->timestamp]);
            }
        });
        return $result;
    }
}
