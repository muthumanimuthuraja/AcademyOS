<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Services\MockQuestionNormalizer;
use App\Services\MockRoundIntegerAnswers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MockRoundIntegerAnswersTest extends TestCase
{
    use RefreshDatabase;

    public function test_normalizer_rounds_numerical_answers_nearest_integer(): void
    {
        $n = app(MockQuestionNormalizer::class);
        $base = ['subject' => 'Physics', 'grade' => 12, 'chapter' => 'GT', 'portion' => 'Q',
            'difficulty' => 'medium', 'kind' => 'numerical', 'question' => 'Value?',
            'option_a' => '', 'option_b' => '', 'option_c' => '', 'option_d' => '',
            'solution' => 'Done.'];
        foreach (['0.05' => '0', '488.9' => '489', '40.5' => '41', '11.4' => '11',
                     '3.684' => '4', '-2.5' => '-3', '7' => '7'] as $in => $out) {
            $this->assertSame($out, $n->normalizeRow($base + ['answer' => $in])['answer'], $in);
        }
        // MCQ letter answers untouched.
        $mcq = $base; $mcq['kind'] = 'mcq'; $mcq['answer'] = 'B';
        $this->assertSame('B', $n->normalizeRow($mcq)['answer']);
    }

    public function test_command_service_rounds_live_mock_and_bank_idempotent(): void
    {
        $tenant = Tenant::create(['name' => 'Simplify', 'slug' => 'simplify']);
        $q = [['subject' => 'Physics', 'grade' => 12, 'chapter' => 'GT', 'portion' => 'Q',
            'difficulty' => 'medium', 'kind' => 'numerical', 'question' => 'Value?',
            'option_a' => '', 'option_b' => '', 'option_c' => '', 'option_d' => '',
            'answer' => '40.5', 'solution' => 'Done.', 'source_number' => 46]];
        DB::table('jee_mocks')->insert(['tenant_id' => $tenant->id, 'title' => 'JEE GT 13',
            'grade' => 12, 'questions' => json_encode($q), 'candidates' => '[]',
            'seed' => 'test', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('jee_questions')->insert(['tenant_id' => $tenant->id, 'grade' => 12,
            'subject' => 'Physics', 'kind' => 'numerical', 'chapter' => 'GT', 'portion' => 'Q',
            'difficulty' => 'medium', 'fingerprint' => 'x',
            'content' => json_encode($q[0]), 'created_at' => now(), 'updated_at' => now()]);

        $svc = app(MockRoundIntegerAnswers::class);
        $dry = $svc->run($tenant->id, true);
        $this->assertCount(2, $dry['changes']);
        $this->assertSame('40.5', json_decode(DB::table('jee_mocks')->value('questions'), true)[0]['answer']);

        $real = $svc->run($tenant->id);
        $this->assertCount(2, $real['changes']);
        $this->assertSame('41', $real['changes'][0]['to']);
        $this->assertSame('41', json_decode(DB::table('jee_mocks')->value('questions'), true)[0]['answer']);
        $this->assertSame('41', json_decode(DB::table('jee_questions')->value('content'), true)['answer']);
        $this->assertCount(0, $svc->run($tenant->id)['changes']);
    }
}
