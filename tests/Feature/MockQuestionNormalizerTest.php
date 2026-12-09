<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Services\MockQuestionNormalizer;
use App\Services\MockQuestionValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MockQuestionNormalizerTest extends TestCase
{
    use RefreshDatabase;

    private function arRow(array $options, string $answer): array
    {
        return ['subject' => 'Biology', 'grade' => 12, 'chapter' => 'GT', 'portion' => 'Q',
            'difficulty' => 'medium', 'kind' => 'mcq',
            'question' => 'Assertion (A): X happens. Reason (R): Y causes X.',
            'option_a' => $options[0], 'option_b' => $options[1],
            'option_c' => $options[2], 'option_d' => $options[3],
            'answer' => $answer, 'solution' => '('.strtolower($answer).') Because Y.'];
    }

    public function test_assertion_reason_fixed_options_and_answer_remapped_by_meaning(): void
    {
        $n = app(MockQuestionNormalizer::class);
        // Old order C/D/A/B meanings; correct old D = both true, not explanation => B.
        $row = $n->normalizeRow($this->arRow([
            'Assertion (A) is true, but Reason (R) is false.',
            'Assertion (A) is false, but Reason (R) is true.',
            'Both (A) and (R) are true and (R) is the correct explanation of (A).',
            'Both (A) and (R) are true but (R) is not a correct explanation of (A).',
        ], 'D'));
        $this->assertSame(MockQuestionNormalizer::ASSERTION_REASON_OPTIONS['a'], $row['option_a']);
        $this->assertSame(MockQuestionNormalizer::ASSERTION_REASON_OPTIONS['d'], $row['option_d']);
        $this->assertSame('B', $row['answer']);
        $this->assertStringStartsWith('(b)', $row['solution']);
        // Idempotent.
        $this->assertSame($row, $n->normalizeRow($row));
    }

    public function test_assertion_correct_incorrect_variants_and_both_incorrect(): void
    {
        $n = app(MockQuestionNormalizer::class);
        // GT10 NEET Q178 style: C assertion correct/reason incorrect, D both incorrect.
        $row = $n->normalizeRow($this->arRow([
            'Both Assertion and Reason are true and Reason is the correct explanation of Assertion.',
            'Both Assertion and Reason are true but Reason is not the correct explanation of Assertion.',
            'Assertion is correct but Reason is incorrect.',
            'Both Assertion and Reason are incorrect.',
        ], 'C'));
        $this->assertSame('C', $row['answer']);
        $this->assertArrayNotHasKey('_normalization_error', $row);
        // Correct option = both incorrect: unmappable, flagged, answer letter kept.
        $bad = $n->normalizeRow($this->arRow([
            'Both (A) and (R) are true and (R) is the correct explanation of (A).',
            'Both (A) and (R) are true but (R) is not the correct explanation of (A).',
            'Assertion is correct but Reason is incorrect.',
            'Both Assertion and Reason are incorrect.',
        ], 'D'));
        $this->assertSame('D', $bad['answer']);
        $this->assertArrayHasKey('_normalization_error', $bad);
    }

    public function test_truncated_assertion_options_resolved_by_elimination(): void
    {
        $n = app(MockQuestionNormalizer::class);
        $row = $n->normalizeRow($this->arRow([
            '.',
            '(A) is true but (R) is false.',
            '(A) is false but (R) is true.',
            'Both (A) and (R) are true and (R) is the correct explanation of $(A)$.',
        ], 'A'));
        // '.' is the missing B meaning by elimination.
        $this->assertSame('B', $row['answer']);
        $row2 = $n->normalizeRow($this->arRow([
            'Both (A) and (R) are true but (R) is not the correct explanation of (A).',
            'and (R) are true but (R) is not the correct explanation of (A).',
            '(A) is true but (R) is false.',
            '(A) is false but (R) is true.',
        ], 'B'));
        $this->assertSame('B', $row2['answer']);
    }

    public function test_match_options_repaired_from_stem_and_normalized(): void
    {
        $n = app(MockQuestionNormalizer::class);
        $row = ['subject' => 'Chemistry', 'grade' => 12, 'chapter' => 'GT', 'portion' => 'Q',
            'difficulty' => 'medium', 'kind' => 'mcq',
            'question' => "Match List-I with List-II.\n| List-I | List-II |\n| (A) x | (I) 1 |\n| (B) y | (II) 2 |\n"
                .'Choose: (a) (A)-(II), (B)-(I) (b) (A)-(I), (B)-(II) (c) (A)-(I), (B)-(I) (d) (A)-(II), (B)-(II)',
            'option_a' => '-(II),', 'option_b' => '-(I),', 'option_c' => '-(I),', 'option_d' => '-(II)',
            'answer' => 'B', 'solution' => '(b) mapping'];
        $out = $n->normalizeRow($row);
        $this->assertSame('(A)-(II), (B)-(I)', $out['option_a']);
        $this->assertSame('(A)-(I), (B)-(II)', $out['option_b']);
        $this->assertStringStartsWith('Match List-I with List-II.', $out['question']);
        $this->assertStringNotContainsString('(a) (A)-', $out['question']);
        $this->assertSame($out, $n->normalizeRow($out));
    }

    public function test_validator_flags_non_fixed_ar_and_broken_match(): void
    {
        $v = app(MockQuestionValidator::class);
        $ar = $this->arRow(['Both true.', 'Both true but not explanation.', 'A true R false.', 'A false R true.'], 'A');
        $this->assertNotEmpty(array_filter($v->errors($ar, 'neet'),
            fn ($e) => str_contains($e, 'fixed A/B/C/D')));
        $match = ['subject' => 'Chemistry', 'kind' => 'mcq', 'question' => 'Match List-I with List-II.',
            'option_a' => '-(III),', 'option_b' => 'x', 'option_c' => 'y', 'option_d' => 'z',
            'answer' => 'A', 'solution' => '(a) x'];
        $errors = implode(' ', $v->errors($match, 'jee'));
        $this->assertStringContainsString('broken/incomplete mapping', $errors);
        $this->assertStringContainsString('no List-I/List-II', $errors);
    }

    public function test_normalize_command_is_idempotent_and_keeps_attempts(): void
    {
        $tenant = Tenant::create(['name' => 'Fixture', 'slug' => 'fixture', 'type' => 'academy']);
        $row = $this->arRow([
            'Assertion (A) is true, but Reason (R) is false.',
            'Both (A) and (R) are true and (R) is the correct explanation of (A).',
            'Assertion (A) is false, but Reason (R) is true.',
            'Both (A) and (R) are true but (R) is not a correct explanation of (A).',
        ], 'B'); // meaning A after normalization
        DB::table('neet_questions')->insert(['tenant_id' => $tenant->id, 'grade' => 12,
            'subject' => 'Biology', 'kind' => 'mcq', 'chapter' => 'GT', 'portion' => 'Q',
            'difficulty' => 'medium', 'fingerprint' => 'x',
            'content' => json_encode($row), 'created_at' => now(), 'updated_at' => now()]);
        $mock = DB::table('neet_mocks')->insertGetId(['tenant_id' => $tenant->id, 'title' => 'NEET GT 10',
            'grade' => 12, 'seed' => 's', 'questions' => json_encode([$row]),
            'candidates' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('mock_pdf_imports')->insert(['tenant_id' => $tenant->id, 'track' => 'neet',
            'grade' => 12, 'title' => 'Import', 'questions' => json_encode([$row]),
            'report' => '{}', 'source_files' => '{}', 'status' => 'preview',
            'created_at' => now(), 'updated_at' => now()]);

        $this->assertSame(0, Artisan::call('mock:normalize-questions', ['tenant' => 'fixture', '--dry-run' => true]));
        $this->assertSame('B', json_decode(DB::table('neet_mocks')->find($mock)->questions, true)[0]['answer']);
        $this->assertSame(0, Artisan::call('mock:normalize-questions', ['tenant' => 'fixture']));
        $after = json_decode(DB::table('neet_mocks')->find($mock)->questions, true)[0];
        $this->assertSame('A', $after['answer']);
        $this->assertSame(MockQuestionNormalizer::ASSERTION_REASON_OPTIONS['a'], $after['option_a']);
        $bank = json_decode(DB::table('neet_questions')->first()->content, true);
        $this->assertSame('A', $bank['answer']);
        // Second run changes nothing.
        $this->assertSame(0, Artisan::call('mock:normalize-questions', ['tenant' => 'fixture']));
        $this->assertSame($after, json_decode(DB::table('neet_mocks')->find($mock)->questions, true)[0]);
    }
}
