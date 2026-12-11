<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Services\MockGtPaperPublisher;
use App\Services\MockQuestionValidator;
use App\Services\MockRichContent;
use App\Support\MockClassEligibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MockQuestionEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_restricted_batch_name_matching(): void
    {
        $e = app(MockClassEligibility::class);
        foreach (['12 JEE', 'Class 12 JEE', '12-JEE-(2026-2027)', '12JEE', 'CVM JEE', 'cvm-jee', 'CVM JEE A'] as $name) {
            $this->assertTrue($e->restrictedBatch($name, 'JEE'), $name);
            $this->assertFalse($e->restrictedBatch($name, 'NEET'), $name);
        }
        foreach (['12 NEET', '12NEET (2026-27)', 'CVM NEET'] as $name) {
            $this->assertTrue($e->restrictedBatch($name, 'NEET'), $name);
        }
        foreach (['11 JEE', '12 Science', 'CVM', '12 JEE NEET', 'Demo 12 JEE', '12 JEE Repeaters', 'MVM-2 GR.12 JEE'] as $name) {
            $this->assertFalse($e->restrictedBatch($name, 'JEE'), $name);
        }
        $this->assertTrue($e->eligibleRestricted('CVM JEE', 'JEE-001', 'JEE'));
        $this->assertTrue($e->eligibleRestricted('12 JEE', '12101', 'JEE'));
        $this->assertFalse($e->eligibleRestricted('12 JEE', '12201', 'JEE')); // NEET roll
        $this->assertFalse($e->eligibleRestricted('11 JEE', '11101', 'JEE'));
    }

    public function test_validator_surfaces_reconstructed_duplicate_and_latex_errors(): void
    {
        $v = app(MockQuestionValidator::class);
        $errors = $v->errors([
            'subject' => 'Biology', 'kind' => 'mcq', 'question' => 'Broken \\(x^2 and [Image]',
            'option_a' => 'Same', 'option_b' => 'Same', 'option_c' => '', 'option_d' => 'TODO',
            'answer' => 'E', 'solution' => 'Solution not provided',
        ], 'neet');
        $joined = implode(' ', $errors);
        $this->assertStringContainsString('duplicate options', $joined);
        $this->assertStringContainsString('Option C is missing', $joined);
        $this->assertStringContainsString('Answer key', $joined);
        $this->assertStringContainsString('unbalanced inline LaTeX', $joined);
        $this->assertStringContainsString('image/table that is missing', $joined);
        $this->assertStringContainsString('placeholder', $joined);
    }

    public function test_editor_lists_errors_and_edit_syncs_mock_and_bank_without_touching_attempts(): void
    {
        [$tenant, $owner, $batch, $record] = $this->setupInstitute();
        $row = $this->row(1, 'What is \\(2+2\\)? [Image]');
        $row['question_html'] = 'What is \\(2+2\\)? <img src="/mock-assets/gt10/jee/question-paper-abc.png" alt="Question figure">';
        $row['option_b'] = $row['option_a']; // duplicate -> errored
        $bankId = $this->insertBank($tenant->id, $row);
        $mockId = DB::table('jee_mocks')->insertGetId([
            'tenant_id' => $tenant->id, 'title' => 'JEE GT 10', 'grade' => 12, 'seed' => 'seed',
            'questions' => json_encode([$row]), 'candidates' => json_encode([$record]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('jee_attempts')->insert([
            'jee_mock_id' => $mockId, 'student_record_id' => $record, 'paper_set' => 'A',
            'started_at' => now()->timestamp, 'state' => '{"answers":{"1":"A"}}',
            'submitted_at' => now()->timestamp, 'score' => 4,
        ]);

        $this->actingAs($owner)
            ->get(route('tenant.jee.questions.index', [$tenant, 'source' => 'mock', 'status' => 'errors']))
            ->assertOk()->assertSee('duplicate options')->assertSee('Edit Q1');
        $this->get(route('tenant.jee.questions.edit', [$tenant, 'mock', $mockId, 1]))
            ->assertOk()->assertSee('attempt(s) already exist')->assertSee('Detected errors');

        $fixed = array_merge($row, ['option_b' => 'Four', 'question' => 'What is \\(2+2\\) really? [Image]']);
        unset($fixed['question_html']);
        $this->post(route('tenant.jee.questions.update', [$tenant, 'mock', $mockId, 1]),
            array_merge($fixed, ['editor_note' => 'Fixed duplicate option']))
            ->assertRedirect()->assertSessionHasNoErrors();

        $mockRow = json_decode(DB::table('jee_mocks')->value('questions'), true)[0];
        $bankRow = json_decode(DB::table('jee_questions')->where('id', $bankId)->value('content'), true);
        foreach ([$mockRow, $bankRow] as $saved) {
            $this->assertSame('Four', $saved['option_b']);
            $this->assertStringContainsString('really', $saved['question']);
            $this->assertStringContainsString('/mock-assets/gt10/jee/question-paper-abc.png', $saved['question_html']);
            $this->assertSame('Fixed duplicate option', $saved['_editor_note']);
            $this->assertNotEmpty($saved['_edited_at']);
        }
        $attempt = DB::table('jee_attempts')->sole();
        $this->assertSame(4, $attempt->score);
        $this->assertEquals(["answers" => ["1" => "A"]], json_decode($attempt->state, true));
    }

    public function test_editor_links_use_named_params_and_errored_link_keeps_filters(): void
    {
        [$tenant, $owner] = $this->setupInstitute();
        $row = $this->row(1, 'Link question?');
        $jeeMockId = DB::table('jee_mocks')->insertGetId([
            'tenant_id' => $tenant->id, 'title' => 'JEE GT 09', 'grade' => 12, 'seed' => 's',
            'questions' => json_encode([$row, $this->row(2, 'Second?'), $this->row(3, 'Third?')]), 'candidates' => '[]',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $neetMockId = DB::table('neet_mocks')->insertGetId([
            'tenant_id' => $tenant->id, 'title' => 'NEET GT 09', 'grade' => 12, 'seed' => 's',
            'questions' => json_encode([$row]), 'candidates' => '[]',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $bankId = $this->insertBank($tenant->id, $row);
        $importId = DB::table('mock_pdf_imports')->insertGetId([
            'tenant_id' => $tenant->id, 'track' => 'jee', 'grade' => 12, 'title' => 'Import',
            'questions' => json_encode([$row]), 'report' => '{}', 'source_files' => '{}',
            'status' => 'preview', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $slug = $tenant->slug;

        $this->actingAs($owner)
            ->get("/t/$slug/jee-mocks/questions?source=mock&mock_id=$jeeMockId&status=all")
            ->assertOk()
            ->assertSee("/t/$slug/jee-mocks/questions/mock/$jeeMockId/1?source=mock&amp;mock_id=$jeeMockId&amp;status=all", false)
            ->assertSee("/t/$slug/jee-mocks/questions?source=mock&amp;mock_id=$jeeMockId&amp;status=errors", false)
            ->assertDontSee("/questions/mock/mock/", false);
        $this->get("/t/$slug/neet-mocks/questions?source=mock&mock_id=$neetMockId&status=all")
            ->assertOk()
            ->assertSee("/t/$slug/neet-mocks/questions/mock/$neetMockId/1?source=mock&amp;mock_id=$neetMockId&amp;status=all", false)
            ->assertSee("/t/$slug/neet-mocks/questions?source=mock&amp;mock_id=$neetMockId&amp;status=errors", false)
            ->assertDontSee("/questions/mock/mock/", false);
        $this->get("/t/$slug/jee-mocks/questions?source=bank")
            ->assertOk()->assertSee("/t/$slug/jee-mocks/questions/bank/$bankId?source=bank", false);
        $this->get("/t/$slug/jee-mocks/questions?source=import&import_id=$importId")
            ->assertOk()->assertSee("/t/$slug/jee-mocks/questions/import/$importId/1?source=import&amp;import_id=$importId", false);
        // Prev/next keep the same correct path + filter query.
        $this->get("/t/$slug/jee-mocks/questions/mock/$jeeMockId/1?source=mock&mock_id=$jeeMockId&status=all")
            ->assertOk()
            ->assertSee("/t/$slug/jee-mocks/questions/mock/$jeeMockId/2?source=mock&amp;mock_id=$jeeMockId&amp;status=all", false);
        $this->get("/t/$slug/jee-mocks/questions/mock/$jeeMockId/2?source=mock&mock_id=$jeeMockId&status=all")
            ->assertOk()
            ->assertSee("/t/$slug/jee-mocks/questions/mock/$jeeMockId/1?source=mock&amp;mock_id=$jeeMockId&amp;status=all", false);
        // Nav order is Previous | Next | Save rectified at top and bottom,
        // all submitting the same update form (nav buttons via form attribute).
        $edit = $this->get("/t/$slug/jee-mocks/questions/mock/$jeeMockId/2?source=mock&mock_id=$jeeMockId&status=all")
            ->assertOk()->getContent();
        $this->assertSame(2, substr_count($edit, 'form="question-editor-form">Save rectified</button>'));
        $this->assertSame(3, substr_count($edit, '>Save rectified</button>'));
        $this->assertStringContainsString('id="question-editor-form"', $edit);
        // Top nav: Previous, then Next, then Save rectified.
        $this->assertLessThan(strpos($edit, 'Next question'), strpos($edit, 'Previous question'));
        $this->assertLessThan(strpos($edit, 'Save rectified'), strpos($edit, 'Next question'));
        // Bottom nav (after the form) keeps the same order.
        $this->assertGreaterThan(strpos($edit, '</form>'), strrpos($edit, 'Save rectified'));
        $this->assertLessThan(strrpos($edit, 'Next question'), strrpos($edit, 'Previous question'));
        $this->assertLessThan(strrpos($edit, 'Save rectified'), strrpos($edit, 'Next question'));
    }

    public function test_editor_authorization_and_tenant_isolation(): void
    {
        [$tenant, $owner] = $this->setupInstitute();
        $row = $this->row(1, 'Q?');
        $mockId = DB::table('jee_mocks')->insertGetId([
            'tenant_id' => $tenant->id, 'title' => 'JEE GT 10', 'grade' => 12, 'seed' => 's',
            'questions' => json_encode([$row]), 'candidates' => '[]',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $outsider = User::factory()->create();
        $this->actingAs($outsider)->get(route('tenant.jee.questions.index', $tenant))->assertForbidden();

        [$otherTenant, $otherOwner] = $this->setupInstitute('other');
        $this->actingAs($otherOwner)
            ->get(route('tenant.jee.questions.edit', [$otherTenant, 'mock', $mockId, 1]))
            ->assertNotFound();
    }

    public function test_gt09_publish_is_idempotent_restricted_and_keeps_gt10(): void
    {
        [$tenant, $owner, $batch, $record, $branch] = $this->setupInstitute();
        // Extra batches: CVM JEE (allowed), 11 JEE + 12 NEET (not for JEE GT-09).
        $cvm = $this->batch($branch, 'CVM JEE');
        $cvmRecord = $this->student($cvm, 'JEE-002');
        $this->student($this->batch($branch, '11 JEE'), '11101');
        $this->student($this->batch($branch, '12 NEET'), '12201');
        $neetBatch = $this->batch($branch, 'CVM NEET');
        $neetRecord = $this->student($neetBatch, 'NEET-001');
        $this->student($this->batch($branch, '12 JEE Repeaters'), 'JEE-009');

        $gt10Id = DB::table('jee_mocks')->insertGetId([
            'tenant_id' => $tenant->id, 'title' => 'JEE GT 10', 'grade' => 12, 'seed' => 'gt10',
            'questions' => '[]', 'candidates' => json_encode([$record]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('jee_attempts')->insert([
            'jee_mock_id' => $gt10Id, 'student_record_id' => $record, 'paper_set' => 'A',
            'started_at' => now()->timestamp, 'state' => '{}',
        ]);

        $publisher = app(MockGtPaperPublisher::class);
        $first = $publisher->publish($tenant->id);
        $this->assertSame(['jee' => 75, 'neet' => 180], $first['inserted']);
        $jeeMock = DB::table('jee_mocks')->where('title', 'JEE GT 09')->sole();
        $this->assertSame([$record, $cvmRecord], json_decode($jeeMock->candidates, true));
        $neetMock = DB::table('neet_mocks')->where('title', 'NEET GT 09')->sole();
        $this->assertContains($neetRecord, json_decode($neetMock->candidates, true));
        $questions = json_decode($jeeMock->questions, true);
        $this->assertCount(75, $questions);
        $this->assertTrue(collect($questions)->contains(
            fn ($row) => str_contains($row['question_html'] ?? '', '/mock-assets/gt09/jee/')));

        $second = $publisher->publish($tenant->id);
        $this->assertSame($jeeMock->id, $second['published']['jee']);
        $this->assertSame($neetMock->id, $second['published']['neet']);
        $this->assertSame(1, DB::table('jee_mocks')->where('title', 'JEE GT 09')->count());
        $this->assertSame(75, DB::table('jee_questions')->count());
        $this->assertSame(180, DB::table('neet_questions')->count());
        // GT-10 mock + attempt untouched.
        $this->assertDatabaseHas('jee_mocks', ['id' => $gt10Id, 'title' => 'JEE GT 10']);
        $this->assertDatabaseCount('jee_attempts', 1);
    }

    public function test_gt09_rich_placeholders_map_to_gt09_assets(): void
    {
        $row = MockRichContent::buildHtml([
            'question' => 'See [[IMAGE:pandoc/Question_Paper_-_GT_09_JEE_media/abc.png]]',
            'option_a' => 'One', 'option_b' => 'Two', 'option_c' => 'Three', 'option_d' => 'Four',
            'solution' => 'Done [[IMAGE:pandoc/Solutions_-_GT_09_NEET_media/def.jpg]]',
        ]);
        $this->assertStringContainsString('/mock-assets/gt09/jee/question-paper-abc.png', $row['question_html']);
        $this->assertStringContainsString('/mock-assets/gt09/neet/solutions-def.jpg', $row['solution_html']);
        $gt10 = MockRichContent::buildHtml([
            'question' => 'See [[IMAGE:pandoc/Question_Paper_-_JEE_GT_10-media/abc.png]]',
            'option_a' => 'One', 'option_b' => 'Two', 'option_c' => 'Three', 'option_d' => 'Four',
            'solution' => 'Done',
        ]);
        $this->assertStringContainsString('/mock-assets/gt10/jee/question-paper-abc.png', $gt10['question_html']);
    }

    private function row(int $number, string $question): array
    {
        return [
            'subject' => 'Physics', 'grade' => 12, 'chapter' => 'GT 10', 'portion' => 'Question '.$number,
            'difficulty' => 'medium', 'kind' => 'mcq', 'question' => $question,
            'option_a' => 'Three', 'option_b' => 'Four', 'option_c' => 'Five', 'option_d' => 'Six',
            'answer' => 'B', 'solution' => 'Two plus two is four.', 'source_number' => $number,
        ];
    }

    private function insertBank(int $tenantId, array $row): int
    {
        return DB::table('jee_questions')->insertGetId([
            'tenant_id' => $tenantId, 'grade' => 12, 'subject' => $row['subject'], 'kind' => $row['kind'],
            'chapter' => $row['chapter'], 'portion' => $row['portion'], 'difficulty' => $row['difficulty'],
            'fingerprint' => hash('sha256', strtolower(trim($row['subject'].' '.$row['question']))),
            'content' => json_encode($row), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function batch(int $branch, string $name): int
    {
        return DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch, 'academic_year' => '2026-2027', 'name' => $name,
        ]);
    }

    private function student(int $batch, string $roll): int
    {
        return DB::table('student_records')->insertGetId([
            'academic_batch_id' => $batch, 'roll' => $roll, 'name' => 'Learner '.$roll,
        ]);
    }

    private function setupInstitute(string $suffix = 'main'): array
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-'.$suffix, 'type' => 'academy']);
        $owner = User::factory()->create();
        $tenant->memberships()->create(['user_id' => $owner->id, 'role' => 'owner']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = $this->batch($branch->id, '12 JEE');
        $record = $this->student($batch, 'JEE-001');

        return [$tenant, $owner, $batch, $record, $branch->id];
    }
}
