<?php
namespace App\Services;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
/** Reopen one student's submitted JEE attempt from today (Simplify JEE).
 * Saved answers/state preserved; submitted_at/score cleared; deadline set to
 * now + (remaining-at-submit + extra minutes, minimum extra minutes);
 * violation limit = current count + extra violations. Audit in state. */
class MockReopenStudent
{
    public function run(int $tenantId, string $roll, int $violations = 3, int $extraMinutes = 10, bool $dry = false): array
    {
        if ($violations < 0 || $extraMinutes < 0) throw new \InvalidArgumentException('Violations/extra-minutes must be >= 0.');
        $work = function () use ($tenantId, $roll, $violations, $extraMinutes, $dry) {
            $records = DB::table('student_records as sr')
                ->join('academic_batches as b', 'b.id', '=', 'sr.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenantId)->where('b.name', 'Simplify JEE')->where('sr.roll', $roll)
                ->get(['sr.id', 'sr.name']);
            if ($records->count() !== 1) throw new \RuntimeException("Simplify JEE roll $roll: expected 1 record, found {$records->count()}.");
            $record = $records->first();
            $today = now('Asia/Kolkata')->toDateString();
            $dayStart = Carbon::parse($today.' 00:00:00', 'Asia/Kolkata')->timestamp;
            $mocks = DB::table('jee_mocks')->where('tenant_id', $tenantId)->get()->keyBy('id');
            $attempts = DB::table('jee_attempts')->whereIn('jee_mock_id', $mocks->keys() ?: [0])
                ->where('student_record_id', $record->id)
                ->whereBetween('started_at', [$dayStart, $dayStart + 86399])
                ->orderByDesc('started_at')->get();
            if ($attempts->isEmpty()) throw new \RuntimeException("No JEE attempt today for roll $roll.");
            $attempt = $attempts->first();
            $state = json_decode($attempt->state ?: '{}', true) ?: [];
            $history = $state['reopen_history'] ?? [];
            if ($attempt->submitted_at === null) {
                if ($history) return ['already_reopened' => true, 'roll' => $roll, 'name' => $record->name,
                    'record_id' => (int) $record->id, 'mock_id' => (int) $attempt->jee_mock_id,
                    'attempt_id' => (int) $attempt->id, 'answers' => count($state['answers'] ?? []),
                    'violation_limit' => MockExamEmergencyExtend::violationLimit($state), 'dry' => $dry];
                throw new \RuntimeException("Attempt for roll $roll is already in progress (not submitted); nothing to reopen.");
            }
            $now = now()->timestamp;
            $deadline = (int) $attempt->started_at + JeeMockPaper::READING + JeeMockPaper::WRITING
                + MockExamEmergencyExtend::extensionSeconds($state);
            $remainingAtSubmit = max(0, $deadline - (int) $attempt->submitted_at);
            $grantedSeconds = max($remainingAtSubmit + $extraMinutes * 60, $extraMinutes * 60);
            $newDeadline = $now + $grantedSeconds;
            $extension = MockExamEmergencyExtend::extensionSeconds($state) + max(0, $newDeadline - $deadline);
            $violationCount = (int) ($state['violation_count'] ?? count($state['violations'] ?? []));
            $violationLimit = $violationCount + $violations;
            $audit = ['at' => $now, 'roll' => $roll, 'previous_submitted_at' => (int) $attempt->submitted_at,
                'previous_score' => $attempt->score, 'remaining_at_submit_seconds' => $remainingAtSubmit,
                'extra_minutes' => $extraMinutes, 'granted_seconds' => $grantedSeconds,
                'new_deadline' => $newDeadline, 'violations_before' => $violationCount,
                'violation_limit' => $violationLimit, 'reason' => 'admin_reopen'];
            if (!$dry) {
                $state['emergency_extension_seconds'] = $extension;
                $state['violation_limit'] = max(3, $violationLimit);
                unset($state['auto_submitted_reason'], $state['emergency_paused_at']);
                $state['seen'] = $now;
                $history[] = $audit;
                $state['reopen_history'] = $history;
                $updated = DB::table('jee_attempts')->where('id', $attempt->id)
                    ->whereNotNull('submitted_at')
                    ->update(['submitted_at' => null, 'score' => null,
                        'state' => json_encode($state, JSON_THROW_ON_ERROR)]);
                if ($updated !== 1) throw new \RuntimeException('Attempt changed concurrently; reopen aborted.');
            }
            return ['already_reopened' => false, 'roll' => $roll, 'name' => $record->name,
                'record_id' => (int) $record->id, 'mock_id' => (int) $attempt->jee_mock_id,
                'mock_title' => $mocks[$attempt->jee_mock_id]->title ?? null,
                'attempt_id' => (int) $attempt->id, 'answers' => count($state['answers'] ?? []),
                'remaining_at_submit_seconds' => $remainingAtSubmit, 'granted_seconds' => $grantedSeconds,
                'new_deadline' => $newDeadline, 'violations_before' => $violationCount,
                'violation_limit' => max(3, $violationLimit), 'dry' => $dry];
        };
        return $dry ? $work() : DB::transaction($work, 3);
    }
}
