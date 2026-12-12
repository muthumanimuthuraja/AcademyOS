<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Services\JeeMockPaper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

class JeeMockTest extends TestCase
{
    use RefreshDatabase;

    public function test_original_class_12_bank_can_generate_a_complete_paper(): void
    {
        $service = app(JeeMockPaper::class);
        $bank = $service->import(
            file_get_contents(resource_path('question-banks/jee-class-12-original.json')),
            false,
            app(\App\Services\ExamScorer::class)
        );
        $this->assertCount(75, $bank);
        $this->assertCount(75, $service->generate($bank, 'class-12-original'));
        $this->assertSame([12], array_values(array_unique(array_column($bank, 'grade'))));
    }

    public function test_class_12_mock_publishes_without_a_question_upload(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school', 'type' => 'academy']);
        $owner = User::factory()->create();
        $tenant->memberships()->create(['user_id' => $owner->id, 'role' => 'owner']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'Class 12 JEE',
        ]);
        DB::table('student_records')->insert([
            'academic_batch_id' => $batch, 'roll' => 'JEE-001', 'name' => 'Learner',
        ]);

        $this->actingAs($owner)->post(route('tenant.jee.publish', $tenant), [
            'title' => 'Class 12 practice', 'grade' => 12, 'batches' => [$batch], 'review_confirmed' => '1', 'numerical' => '1', 'review_confirmed' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $mock = DB::table('jee_mocks')->sole();
        $questions = json_decode($mock->questions, true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(75, $questions);
        $this->assertDatabaseCount('jee_questions', 0);
    }

    public function test_excel_uses_the_first_worksheet_and_preserves_empty_option_columns(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'jee-workbook-');
        try {
            $zip = new ZipArchive();
            $zip->open($path, ZipArchive::OVERWRITE);
            $zip->addFromString('xl/workbook.xml', '<workbook xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet r:id="first"/></sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships><Relationship Id="first" Target="worksheets/sheet2.xml"/></Relationships>');
            $zip->addFromString('xl/sharedStrings.xml', '<sst><si><t>Physics</t></si></sst>');
            $zip->addFromString('xl/worksheets/sheet2.xml', '<worksheet><sheetData><row><c r="A1" t="s"><v>0</v></c><c r="L1"><v>-7</v></c><c r="M1" t="inlineStr"><is><t>Example</t></is></c></row></sheetData></worksheet>');
            $zip->close();
            $csv = app(\App\Services\JeeWorkbook::class)->csv($path);
            $this->assertSame("Physics,,,,,,,,,,,-7,Example\n", $csv);
        } finally {
            unlink($path);
        }
    }

    public function test_import_publish_reading_autosave_and_expiration_follow_the_assigned_roster(): void
    {
        // Exercise regular access outside the Simplify-only exam day.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-13 09:00', 'Asia/Kolkata'));
        $tenant = Tenant::create(['name' => 'Example Institute', 'slug' => 'example', 'type' => 'academy']);
        $owner = User::factory()->create();
        $learner = User::factory()->create();
        $tenant->memberships()->create(['user_id' => $owner->id, 'role' => 'owner']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main campus']);
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'Class 12 JEE',
        ]);
        $record = DB::table('student_records')->insertGetId([
            'academic_batch_id' => $batch, 'roll' => 'JEE-008', 'name' => 'Demo Candidate',
        ]);
        DB::table('student_account_links')->insert([
            'student_record_id' => $record, 'tenant_id' => $tenant->id, 'user_id' => $learner->id, 'verified_at' => now(),
        ]);
        $this->actingAs($owner)->get(route('tenant.jee.index', $tenant))->assertOk();
        $questions = [];
        foreach (JeeMockPaper::SUBJECTS as $subject) {
            for ($index = 1; $index <= 25; $index++) {
                $questions[] = [
                    'subject' => $subject, 'grade' => 12, 'chapter' => 'Sample chapter', 'portion' => 'Sample portion',
                    'difficulty' => ['easy', 'medium', 'hard'][$index % 3],
                    'kind' => $index <= 20 ? 'mcq' : 'numerical', 'question' => "$subject prompt $index",
                    'option_a' => 'Alpha', 'option_b' => 'Beta', 'option_c' => 'Gamma', 'option_d' => 'Delta',
                    'answer' => $index <= 20 ? 'A' : '-7', 'solution' => 'Worked example '.$index,
                ];
            }
        }
        foreach (range(1, 2) as $retry) {
            $this->post(route('tenant.jee.import', $tenant), [
                'questions' => UploadedFile::fake()->createWithContent('mock.json', json_encode($questions, JSON_THROW_ON_ERROR)),
            ])->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('jee_questions', 75);
        $this->post(route('tenant.jee.publish', $tenant), ['title' => 'Class 12 Mock', 'grade' => 12, 'batches' => [$batch], 'review_confirmed' => '1'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $mock = DB::table('jee_mocks')->sole();
        $service = app(JeeMockPaper::class);
        $snapshot = json_decode($mock->questions, true, flags: JSON_THROW_ON_ERROR);
        $sets = array_map(fn ($set) => $service->forSet($snapshot, $set, $mock->seed), str_split('ABCD'));
        $this->assertCount(4, array_unique(array_map(fn ($set) => json_encode(array_column($set, 'question')), $sets)));
        $this->assertSame(['Physics' => 25, 'Chemistry' => 25, 'Mathematics' => 25], array_count_values(array_column($sets[0], 'subject')));

        $url = route('jee.attempt', [$mock->id, $record]);
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->actingAs($learner)->get(route('jee.index'))->assertOk()->assertSee('Class 12 Mock');
        $this->post($url.'/start', ['roll' => 'JEE-008'])->assertRedirect($url);
        $this->post($url.'/start', ['roll' => 'JEE-008'])->assertRedirect($url);
        $attempt = DB::table('jee_attempts')->sole();
        $this->get($url)->assertOk()->assertSee('Question 75')->assertDontSee('Worked example 1');
        $this->postJson($url, ['question' => 0, 'answer' => 'A'])->assertStatus(409);
        $this->assertSame('{}', DB::table('jee_attempts')->value('state'));

        $this->travelTo(now()->setTimestamp($attempt->started_at + JeeMockPaper::READING));
        $paper = $sets[strpos('ABCD', $attempt->paper_set)];
        $correct = $paper[0]['answer'];
        $wrong = collect(['A', 'B', 'C', 'D'])->first(fn ($letter) => $letter !== $paper[1]['answer']);
        $this->postJson($url, ['question' => 0, 'answer' => $correct, 'focus' => 0])->assertOk();
        $this->travel(12)->seconds();
        $this->postJson($url, ['question' => 1, 'answer' => $wrong, 'review' => true, 'focus' => 1])->assertOk();
        $this->postJson($url, ['question' => 20, 'answer' => '-7'])->assertOk();
        $this->get($url)->assertOk()->assertDontSee('Worked example 1');
        $this->travelTo(now()->setTimestamp($attempt->started_at + JeeMockPaper::READING + JeeMockPaper::WRITING));
        $this->postJson($url, ['question' => 1, 'answer' => $paper[1]['answer']])->assertOk()->assertJson(['submitted' => true]);
        $final = DB::table('jee_attempts')->sole();
        $this->assertEquals(7, $final->score);
        $this->assertEquals(12, json_decode($final->state, true)['seconds'][0]);
        $this->get($url)->assertOk()->assertSee('7 / 300')->assertSee('Worked example 1')
            ->assertSee('Priority revision plan')->assertSee('Question 75, omitted');
        $this->get($url.'?format=standings')->assertOk()->assertJson(['rank' => 1, 'cohort' => 1]);
        $pdf = $this->get($url.'?format=scorecard')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->get($url.'?format=solutions')->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $mcq = [];
        foreach ($questions as $row) {
            $row['kind'] = 'mcq';
            $row['answer'] = 'A';
            $mcq[] = $row;
        }
        $choicePaper = $service->forSet($service->generate($mcq, 'choice-only', false), 'A', 'choice-only');
        $this->assertSame(['mcq' => 75], array_count_values(array_column($choicePaper, 'kind')));
    }
}
