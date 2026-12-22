<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Muthu rule 2026-12-22: every integer/numerical answer is the
 * nearest integer (roundoff), before and hereafter. Rounds decimal
 * numerical answers in live mocks + question bank (jee/neet/prime),
 * reports each change, and recalculates stored scores of submitted
 * attempts on changed mocks (answers untouched), same scoring path
 * as MockQuestionEditor::recalcMockScores. Idempotent.
 */
class MockRoundIntegerAnswers
{
    /** @return array{changes:array<int,array>,recalculated:int,dry_run:bool} */
    public function run(int $tenantId, bool $dryRun = false): array
    {
        $changes = [];
        $recalculated = 0;
        $work = function () use ($tenantId, $dryRun, &$changes, &$recalculated) {
            foreach (['jee', 'neet', 'prime'] as $track) {
                // Question bank rows.
                foreach (DB::table($track.'_questions')->where('tenant_id', $tenantId)->get() as $record) {
                    $row = json_decode($record->content, true) ?: [];
                    $rounded = MockQuestionNormalizer::roundNumericalAnswer($row);
                    if ($rounded === null || $rounded === (string) $row['answer']) continue;
                    $changes[] = ['track' => $track, 'where' => 'bank #'.$record->id,
                        'q' => $row['source_number'] ?? null,
                        'from' => (string) $row['answer'], 'to' => $rounded];
                    if (!$dryRun) {
                        $row['answer'] = $rounded;
                        DB::table($track.'_questions')->where('id', $record->id)->update([
                            'content' => json_encode($row, JSON_THROW_ON_ERROR),
                            'fingerprint' => MockQuestionEditor::fingerprint($row),
                            'updated_at' => now(),
                        ]);
                    }
                }
                // Published mocks.
                foreach (DB::table($track.'_mocks')->where('tenant_id', $tenantId)->get() as $mock) {
                    $questions = json_decode($mock->questions, true) ?: [];
                    $dirty = false;
                    foreach ($questions as $i => $row) {
                        if (!is_array($row)) continue;
                        $rounded = MockQuestionNormalizer::roundNumericalAnswer($row);
                        if ($rounded === null || $rounded === (string) $row['answer']) continue;
                        $changes[] = ['track' => $track, 'where' => $mock->title.' (#'.$mock->id.')',
                            'q' => $row['source_number'] ?? ($i + 1),
                            'from' => (string) $row['answer'], 'to' => $rounded];
                        $questions[$i]['answer'] = $rounded;
                        $dirty = true;
                    }
                    if ($dirty && !$dryRun) {
                        DB::table($track.'_mocks')->where('id', $mock->id)->update([
                            'questions' => json_encode($questions, JSON_THROW_ON_ERROR),
                            'updated_at' => now(),
                        ]);
                        $recalculated += $this->recalcMockScores($track, (int) $mock->id);
                    }
                }
            }
        };
        if ($dryRun) $work(); else DB::transaction($work, 3);

        return ['changes' => $changes, 'recalculated' => $recalculated, 'dry_run' => $dryRun];
    }

    /** Same recompute as MockQuestionEditor: stored score of every
     *  submitted attempt; returns attempts whose score changed. */
    private function recalcMockScores(string $track, int $mockId): int
    {
        $mock = DB::table($track.'_mocks')->find($mockId);
        if (!$mock) return 0;
        $papers = app($track === 'jee' ? JeeMockPaper::class
            : ($track === 'prime' ? PrimeMockPaper::class : NeetMockPaper::class));
        $attemptSvc = app($track === 'jee' ? JeeMockAttempts::class
            : ($track === 'prime' ? PrimeMockAttempts::class : NeetMockAttempts::class));
        $invalid = app(MockExamSettings::class)->invalidQuestions($mock);
        $changed = 0;
        $attempts = DB::table($track.'_attempts')->where($track.'_mock_id', $mockId)
            ->whereNotNull('submitted_at')->get();
        foreach ($attempts as $a) {
            $state = json_decode($a->state ?: '{}', true) ?: [];
            $marks = $papers->results($attemptSvc->paper($mock, $a), $state, $invalid)['totals']['marks'];
            if ((int) $a->score !== (int) $marks) {
                DB::table($track.'_attempts')->where('id', $a->id)->update(['score' => (int) $marks]);
                $changed++;
            }
        }

        return $changed;
    }
}
