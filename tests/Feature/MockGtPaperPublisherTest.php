<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Services\MockGtPaperPublisher;
use App\Services\MockQuestionEditor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Refresh fingerprint collision (2026-12-19): NEET GT-10 Q49 refresh
 * crashed on UNIQUE(tenant_id, grade, fingerprint) because a duplicate
 * bank row (repeated stem, NEET GT-04 Q77/Q88) already held the target
 * fingerprint while findBankRow returned the source-slot row first.
 * Publisher must update the fingerprint holder, leave the duplicate
 * untouched, and never crash — same shared code path for JEE.
 */
class MockGtPaperPublisherTest extends TestCase
{
    use RefreshDatabase;

    public function test_refresh_with_duplicate_bank_rows_updates_fingerprint_holder(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-fp', 'type' => 'academy']);
        $publisher = app(MockGtPaperPublisher::class);

        foreach (['neet' => 'Chemistry', 'jee' => 'Physics'] as $track => $subject) {
            $row = [
                'subject' => $subject, 'kind' => 'mcq', 'chapter' => 'GT 10',
                'portion' => 'Question 49', 'difficulty' => 'medium',
                'question' => 'Repeated stem question for '.$track.'?',
                'option_a' => '1', 'option_b' => '2', 'option_c' => '3', 'option_d' => '4',
                'answer' => 'B', 'solution' => 'Because 2.', 'source_number' => 49,
            ];
            // Source-slot duplicate: same source_number/subject/chapter,
            // older question text, so a different fingerprint. Inserted
            // first so the old single-pass scan returned it first.
            $stale = $row;
            $stale['question'] = 'Older wording of the '.$track.' question?';
            $stale['answer'] = 'A';
            $staleId = DB::table($track.'_questions')->insertGetId([
                'tenant_id' => $tenant->id, 'grade' => 12, 'subject' => $subject,
                'kind' => 'mcq', 'chapter' => 'GT 10', 'portion' => 'Question 49',
                'difficulty' => 'medium', 'content' => json_encode($stale),
                'fingerprint' => MockQuestionEditor::fingerprint($stale),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            // Fingerprint holder: repeated stem from another paper.
            $holder = $row;
            $holder['chapter'] = 'GT 04';
            $holder['portion'] = 'Question 77';
            $holder['source_number'] = 77;
            $holder['answer'] = 'C';
            $holderId = DB::table($track.'_questions')->insertGetId([
                'tenant_id' => $tenant->id, 'grade' => 12, 'subject' => $subject,
                'kind' => 'mcq', 'chapter' => 'GT 04', 'portion' => 'Question 77',
                'difficulty' => 'medium', 'content' => json_encode($holder),
                'fingerprint' => MockQuestionEditor::fingerprint($row),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $settings = json_encode(['entry_closed' => true, 'result_mode' => 'immediate']);
            $mockId = DB::table($track.'_mocks')->insertGetId([
                'tenant_id' => $tenant->id, 'title' => strtoupper($track).' GT 10',
                'grade' => 12, 'seed' => 'seed-'.$track, 'questions' => '[]',
                'candidates' => json_encode([7, 8]), 'settings' => $settings,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            // Refresh twice: no unique-constraint crash, idempotent.
            foreach ([1, 2] as $run) {
                $result = $publisher->publish($tenant->id, [$track], 'gt10',
                    null, [$track => [$row]], false, null, [7, 8]);
                $this->assertSame(0, $result['inserted'][$track], "$track run $run inserted");
                $this->assertSame(1, $result['updated'][$track], "$track run $run updated");
                $this->assertSame($mockId, $result['published'][$track]);
            }

            // Holder received the new content/answer; duplicate untouched.
            $holderRow = DB::table($track.'_questions')->where('id', $holderId)->first();
            $this->assertSame('B', json_decode($holderRow->content, true)['answer']);
            $this->assertSame(MockQuestionEditor::fingerprint($row), $holderRow->fingerprint);
            $staleRow = DB::table($track.'_questions')->where('id', $staleId)->first();
            $this->assertSame('A', json_decode($staleRow->content, true)['answer']);
            $this->assertSame(MockQuestionEditor::fingerprint($stale), $staleRow->fingerprint);
            $this->assertSame(2, DB::table($track.'_questions')->count());

            // Mock settings/candidates/seed preserved, questions refreshed.
            $mock = DB::table($track.'_mocks')->where('id', $mockId)->first();
            $this->assertSame($settings, $mock->settings);
            $this->assertSame([7, 8], json_decode($mock->candidates, true));
            $this->assertSame('seed-'.$track, $mock->seed);
            $this->assertCount(1, json_decode($mock->questions, true));
        }
    }
}
