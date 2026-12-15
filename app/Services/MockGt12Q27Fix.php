<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
/** Approved GT-12 JEE Q27 correction (Muthu 2026-12-15): the supplied
 *  match options contained no correct mapping. Option C becomes
 *  A-III, B-IV, C-I, D-II and the answer becomes C. Narrow + idempotent:
 *  only the JEE GT 12 mock question 27 and its matching bank row change;
 *  candidates, settings (except audit), attempts and every other
 *  question are untouched. Audit rows are written only on a real change,
 *  so re-running is a no-op. */
class MockGt12Q27Fix
{
    public const OPTION_C = 'A-III, B-IV, C-I, D-II';
    public const ANSWER = 'C';

    /** @return array{mock_id:?int,mock_changed:bool,bank_changed:int,already_fixed:bool} */
    public function run(int $tenantId, bool $dryRun = false): array
    {
        return DB::transaction(function () use ($tenantId, $dryRun) {
            $mock = DB::table('jee_mocks')->where('tenant_id', $tenantId)
                ->where('title', 'JEE GT 12')->where('grade', 12)->orderBy('id')->first();
            if (!$mock) {
                throw new RuntimeException('JEE GT 12 mock not found for this tenant; nothing changed.');
            }
            $questions = json_decode($mock->questions ?? '[]', true) ?: [];
            $index = null;
            foreach ($questions as $i => $row) {
                if ((int) ($row['source_number'] ?? 0) === 27
                    && ($row['chapter'] ?? '') === 'GT 12'
                    && str_contains((string) ($row['question'] ?? ''), 'Carbocation')
                    && str_contains((string) ($row['question'] ?? ''), 'Nucleophile')) {
                    $index = $i;
                    break;
                }
            }
            if ($index === null) {
                throw new RuntimeException('JEE GT 12 question 27 (Carbocation/Nucleophile match) not found; nothing changed.');
            }
            $old = $questions[$index];
            $fixed = $this->fixedRow($old);
            $mockChanged = $fixed !== $old;

            $bankRows = DB::table('jee_questions')->where('tenant_id', $tenantId)
                ->where('grade', 12)->where('chapter', 'GT 12')->get()
                ->filter(function ($record) {
                    $content = json_decode($record->content ?? '{}', true) ?: [];
                    return (int) ($content['source_number'] ?? 0) === 27
                        && str_contains((string) ($content['question'] ?? ''), 'Carbocation')
                        && str_contains((string) ($content['question'] ?? ''), 'Nucleophile');
                });
            $bankChanged = 0;
            foreach ($bankRows as $record) {
                $content = json_decode($record->content ?? '{}', true) ?: [];
                if ($this->fixedRow($content) !== $content) {
                    $bankChanged++;
                }
            }

            if (!$dryRun && ($mockChanged || $bankChanged)) {
                if ($mockChanged) {
                    $questions[$index] = $fixed;
                    $settings = app(MockExamSettings::class);
                    $audit = (array) ($settings->get($mock)['question_fix_audit'] ?? []);
                    $audit[] = ['question' => 27, 'fix' => 'gt12_q27_option_c_answer_c',
                        'old_option_c' => $old['option_c'] ?? null,
                        'new_option_c' => self::OPTION_C,
                        'old_answer' => $old['answer'] ?? null,
                        'new_answer' => self::ANSWER,
                        'by' => null, 'at' => now('Asia/Kolkata')->toIso8601String()];
                    DB::table('jee_mocks')->where('id', $mock->id)->update([
                        'questions' => json_encode($questions, JSON_THROW_ON_ERROR),
                        'updated_at' => now()]);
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
                if (Schema::hasTable('audit_logs')) {
                    DB::table('audit_logs')->insert([
                        'tenant_id' => $tenantId, 'actor_user_id' => null,
                        'action' => 'mock.gt12_q27_fix',
                        'entity_type' => 'jee_mock', 'entity_id' => (string) $mock->id,
                        'metadata' => json_encode([
                            'exam' => 'JEE GT 12', 'question' => 27,
                            'old_option_c' => $old['option_c'] ?? null,
                            'new_option_c' => self::OPTION_C,
                            'old_answer' => $old['answer'] ?? null,
                            'new_answer' => self::ANSWER,
                            'mock_changed' => $mockChanged,
                            'bank_rows_changed' => $bankChanged,
                            'approved_by' => 'Muthu 2026-12-15']),
                        'ip_address' => null,
                        'created_at' => now(), 'updated_at' => now()]);
                }
            }

            return ['mock_id' => (int) $mock->id, 'mock_changed' => $mockChanged,
                'bank_changed' => $bankChanged,
                'already_fixed' => !$mockChanged && $bankChanged === 0];
        });
    }

    private function fixedRow(array $row): array
    {
        $row['option_c'] = self::OPTION_C;
        $row['answer'] = self::ANSWER;
        if (isset($row['solution']) && is_string($row['solution'])) {
            $row['solution'] = preg_replace('/^\(a\)/i', '(c)', $row['solution'], 1);
        }
        return $row;
    }
}
