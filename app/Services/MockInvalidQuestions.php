<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/** Invalid-question bonus (Muthu 2026-12-14): admin/faculty ticks a
 *  question invalid per exam -> +4 to EVERY student (attempted, wrong
 *  or skipped), -1 removed. Stored in settings.invalid_questions as
 *  ORIGINAL (pre-shuffle) indexes, so every set is covered. Reversible:
 *  untick restores normal scoring. Answers never touched; submitted
 *  attempt scores are recalculated so rank/results/certificates (which
 *  read MockTotalResults / stored score) all move together. */
class MockInvalidQuestions {
    /** @return array{invalid_questions:int[],recalculated:int,changed:bool} */
    public function set(string $track, int $tenantId, int $mockId, int $originalIndex,
                        bool $invalid, ?int $userId = null, string $mode = 'all'): array {
        return DB::transaction(function () use ($track, $tenantId, $mockId, $originalIndex, $invalid, $userId, $mode) {
            $exam = DB::table($track.'_mocks')->where('tenant_id', $tenantId)->find($mockId) ?? abort(404);
            $questions = json_decode($exam->questions ?? '[]', true) ?: [];
            abort_unless($originalIndex >= 0 && $originalIndex < count($questions), 422, 'Question not in this exam.');
            $settings = app(MockExamSettings::class);
            $current = $settings->invalidQuestions($exam);
            $mode = $mode === 'attempted' ? 'attempted' : 'all';
            $next = $current;
            if ($invalid) $next[$originalIndex] = $mode; else unset($next[$originalIndex]);
            ksort($next);
            $changed = $next !== $current;
            if ($changed) {
                $audit = (array) ($settings->get($exam)['invalid_audit'] ?? []);
                $audit[] = ['question' => $originalIndex + 1, 'invalid' => $invalid, 'mode' => $invalid ? $mode : null,
                    'by' => $userId, 'at' => now('Asia/Kolkata')->toIso8601String()];
                $settings->update($track, $tenantId, $mockId,
                    ['invalid_questions' => $next, 'invalid_audit' => array_slice($audit, -100)]);
                if (Schema::hasTable('emergency_audit_logs')) {
                    DB::table('emergency_audit_logs')->insert(['tenant_id' => $tenantId,
                        'user_id' => $userId,
                        'action' => $invalid ? 'invalid_question_marked' : 'invalid_question_unmarked',
                        'details' => json_encode(['track' => $track, 'mock_id' => $mockId,
                            'exam' => $exam->title ?? null, 'question' => $originalIndex + 1,
                            'mode' => $invalid ? $mode : null, 'invalid_questions' => $next]),
                        'created_at_ts' => now()->timestamp]);
                }
            }
            // Recalculate stored scores of submitted attempts (answers intact).
            $exam = DB::table($track.'_mocks')->find($mockId);
            $papers = app($track === 'jee' ? JeeMockPaper::class : ($track === 'prime' ? PrimeMockPaper::class : NeetMockPaper::class));
            $attemptSvc = app($track === 'jee' ? JeeMockAttempts::class : ($track === 'prime' ? PrimeMockAttempts::class : NeetMockAttempts::class));
            $recalculated = 0;
            foreach (DB::table($track.'_attempts')->where($track.'_mock_id', $mockId)
                         ->whereNotNull('submitted_at')->get() as $attempt) {
                $state = json_decode($attempt->state ?: '{}', true) ?: [];
                $score = $papers->results($attemptSvc->paper($exam, $attempt), $state, $next)['totals']['marks'];
                if ((int) $attempt->score !== $score) {
                    DB::table($track.'_attempts')->where('id', $attempt->id)->update(['score' => $score]);
                    $recalculated++;
                }
            }
            return ['invalid_questions' => $next, 'recalculated' => $recalculated, 'changed' => $changed];
        });
    }
}
