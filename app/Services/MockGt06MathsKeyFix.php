<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
/** GT-06 JEE maths key corrections (Muthu 2026-12-27, E-school report):
 *  source Q54 (matrix, shuffled Q68) x+y+z=5 -> option B, was C (7);
 *  source Q57 (binomial, shuffled Q62) coeff of x^2 = 10C6*2^4 = 3360
 *  -> option B, was C (3480). Solutions already derive 5 / 3360.
 *  Narrow + idempotent: only those two mock questions + matching bank
 *  rows change; submitted attempts are rescored set-aware (answers
 *  untouched); candidates/settings (except audit) untouched. */
class MockGt06MathsKeyFix
{
    /** source_number => [question needle, expected option_b] */
    public const FIXES = [
        54 => ['matrix', '5'],
        57 => ['coefficient', '3360'],
    ];

    /** @return array{mock_id:int,mock_changed:bool,bank_changed:int,rescored:int,score_changes:array,already_fixed:bool} */
    public function run(int $tenantId, bool $dryRun = false): array
    {
        return DB::transaction(function () use ($tenantId, $dryRun) {
            $mock = DB::table('jee_mocks')->where('tenant_id', $tenantId)
                ->where('title', 'JEE GT 06')->where('grade', 12)->orderBy('id')->first();
            if (!$mock) {
                throw new RuntimeException('JEE GT 06 mock not found for this tenant; nothing changed.');
            }
            $questions = json_decode($mock->questions ?? '[]', true) ?: [];
            $indexes = [];
            foreach (self::FIXES as $source => [$needle, $optionB]) {
                foreach ($questions as $i => $row) {
                    if ((int) ($row['source_number'] ?? 0) === $source
                        && ($row['chapter'] ?? '') === 'GT 06'
                        && str_contains(strtolower((string) ($row['question'] ?? '')), $needle)) {
                        if (trim((string) ($row['option_b'] ?? '')) !== $optionB) {
                            throw new RuntimeException(
                                "JEE GT 06 Q$source option B is not $optionB; refusing to change the key.");
                        }
                        $indexes[$source] = $i;
                        break;
                    }
                }
                if (!isset($indexes[$source])) {
                    throw new RuntimeException("JEE GT 06 question $source ($needle) not found; nothing changed.");
                }
            }
            $mockChanged = false;
            foreach ($indexes as $i) {
                if ($this->fixedRow($questions[$i]) !== $questions[$i]) $mockChanged = true;
            }

            $bankRows = DB::table('jee_questions')->where('tenant_id', $tenantId)
                ->where('grade', 12)->where('chapter', 'GT 06')->get()
                ->filter(function ($record) {
                    $content = json_decode($record->content ?? '{}', true) ?: [];
                    $source = (int) ($content['source_number'] ?? 0);
                    return isset(self::FIXES[$source])
                        && str_contains(strtolower((string) ($content['question'] ?? '')), self::FIXES[$source][0])
                        && trim((string) ($content['option_b'] ?? '')) === self::FIXES[$source][1];
                });
            $bankChanged = 0;
            foreach ($bankRows as $record) {
                $content = json_decode($record->content ?? '{}', true) ?: [];
                if ($this->fixedRow($content) !== $content) $bankChanged++;
            }

            $scoreChanges = [];
            if (!$dryRun && ($mockChanged || $bankChanged)) {
                if ($mockChanged) {
                    foreach ($indexes as $i) $questions[$i] = $this->fixedRow($questions[$i]);
                    DB::table('jee_mocks')->where('id', $mock->id)->update([
                        'questions' => json_encode($questions, JSON_THROW_ON_ERROR),
                        'updated_at' => now()]);
                    $settings = app(MockExamSettings::class);
                    $fresh = DB::table('jee_mocks')->find($mock->id);
                    $audit = (array) ($settings->get($fresh)['question_fix_audit'] ?? []);
                    $audit[] = ['questions' => [54, 57], 'fix' => 'gt06_maths_keys_q54_q57_answer_b',
                        'old_answer' => 'C', 'new_answer' => 'B',
                        'by' => null, 'at' => now('Asia/Kolkata')->toIso8601String()];
                    $settings->update('jee', $tenantId, (int) $mock->id,
                        ['question_fix_audit' => array_slice($audit, -100)]);
                }
                foreach ($bankRows as $record) {
                    $content = json_decode($record->content ?? '{}', true) ?: [];
                    $bankFixed = $this->fixedRow($content);
                    if ($bankFixed !== $content) {
                        DB::table('jee_questions')->where('id', $record->id)->update([
                            'fingerprint' => MockQuestionEditor::fingerprint($bankFixed),
                            'content' => json_encode($bankFixed, JSON_THROW_ON_ERROR),
                            'updated_at' => now()]);
                    }
                }
                $scoreChanges = $this->rescoreSubmitted((int) $mock->id);
                if (Schema::hasTable('audit_logs')) {
                    DB::table('audit_logs')->insert([
                        'tenant_id' => $tenantId, 'actor_user_id' => null,
                        'action' => 'mock.gt06_maths_key_fix',
                        'entity_type' => 'jee_mock', 'entity_id' => (string) $mock->id,
                        'metadata' => json_encode([
                            'exam' => 'JEE GT 06', 'questions' => [54, 57],
                            'old_answer' => 'C', 'new_answer' => 'B',
                            'mock_changed' => $mockChanged,
                            'bank_rows_changed' => $bankChanged,
                            'score_changes' => $scoreChanges,
                            'approved_by' => 'Muthu 2026-12-27']),
                        'ip_address' => null,
                        'created_at' => now(), 'updated_at' => now()]);
                }
            }

            return ['mock_id' => (int) $mock->id, 'mock_changed' => $mockChanged,
                'bank_changed' => $bankChanged,
                'rescored' => count($scoreChanges),
                'score_changes' => $scoreChanges,
                'already_fixed' => !$mockChanged && $bankChanged === 0];
        });
    }

    /** Set-aware rescore of submitted attempts (same path as
     *  MockRoundIntegerAnswers): paper() applies each student's set
     *  shuffle, so the corrected key maps to their option letter. */
    private function rescoreSubmitted(int $mockId): array
    {
        $mock = DB::table('jee_mocks')->find($mockId);
        $papers = app(JeeMockPaper::class);
        $attemptSvc = app(JeeMockAttempts::class);
        $invalid = app(MockExamSettings::class)->invalidQuestions($mock);
        $changes = [];
        $attempts = DB::table('jee_attempts')->where('jee_mock_id', $mockId)
            ->whereNotNull('submitted_at')->get();
        foreach ($attempts as $a) {
            $state = json_decode($a->state ?: '{}', true) ?: [];
            $marks = $papers->results($attemptSvc->paper($mock, $a), $state, $invalid)['totals']['marks'];
            if ((int) $a->score !== (int) $marks) {
                DB::table('jee_attempts')->where('id', $a->id)->update(['score' => (int) $marks]);
                $changes[] = ['attempt_id' => (int) $a->id,
                    'student_record_id' => $a->student_record_id ?? null,
                    'from' => (int) $a->score, 'to' => (int) $marks];
            }
        }
        return $changes;
    }

    private function fixedRow(array $row): array
    {
        $row['answer'] = 'B';
        foreach (['solution', 'solution_html'] as $key) {
            if (isset($row[$key]) && is_string($row[$key])) {
                $row[$key] = preg_replace('/^\(c\)/i', '(b)', $row[$key], 1);
            }
        }
        return $row;
    }
}
