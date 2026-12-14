<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\JeeMockPaper;
use App\Services\MockInvalidQuestions;
use App\Services\MockResultsCertificates;
use App\Services\MockTotalResults;
use App\Services\NeetMockPaper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MockInvalidQuestionsTest extends TestCase
{
    use RefreshDatabase;

    private function questions(array $subjects, int $per = 2): array
    {
        $qs = [];
        foreach ($subjects as $subject) for ($i = 0; $i < $per; $i++)
            $qs[] = ['subject' => $subject, 'grade' => 12, 'chapter' => 'C', 'portion' => 'P',
                'difficulty' => 'easy', 'kind' => 'mcq', 'question' => 'Q'.count($qs),
                'option_a' => 'a', 'option_b' => 'b', 'option_c' => 'c', 'option_d' => 'd',
                'answer' => 'B', 'solution' => 'S'];
        return $qs;
    }

    public function test_scoring_invalid_plus4_correct_wrong_skipped_both_tracks(): void
    {
        foreach ([new JeeMockPaper, new NeetMockPaper] as $paperSvc) {
            $subjects = $paperSvc instanceof JeeMockPaper ? JeeMockPaper::SUBJECTS : NeetMockPaper::SUBJECTS;
            $paper = $paperSvc->forSet($this->questions($subjects), 'O', 'seed');
            // Q1 invalid. Correct, wrong, skipped all get +4 (not +4/-1/0).
            foreach ([['B', 4], ['A', 4], [null, 4]] as [$ans, $expect]) {
                $state = ['answers' => $ans === null ? [] : [0 => $ans]];
                $r = $paperSvc->results($paper, $state, [0]);
                $this->assertSame($expect, $r['review'][0]['marks']);
                $this->assertSame('invalid', $r['review'][0]['outcome']);
                $this->assertSame(1, $r['totals']['invalid']);
                $this->assertSame(0, $r['totals']['wrong'] + $r['totals']['omitted']
                    - (count($paper) - 1)); // rest omitted, invalid not omitted
            }
            // Subject marks include the +4.
            $r = $paperSvc->results($paper, ['answers' => [0 => 'A']], [0]);
            $this->assertSame(4, $r['subjects'][$subjects[0]]['marks']);
            // Untick = normal scoring restored.
            $r = $paperSvc->results($paper, ['answers' => [0 => 'A']], []);
            $this->assertSame(-1, $r['review'][0]['marks']);
        }
    }

    public function test_wrong_question_mode_plus4_attempted_only_skipped_zero(): void
    {
        foreach ([new JeeMockPaper, new NeetMockPaper] as $paperSvc) {
            $subjects = $paperSvc instanceof JeeMockPaper ? JeeMockPaper::SUBJECTS : NeetMockPaper::SUBJECTS;
            $paper = $paperSvc->forSet($this->questions($subjects), 'O', 'seed');
            // Attempted wrong and attempted correct: +4, -1 removed.
            foreach (['A', 'B'] as $ans) {
                $r = $paperSvc->results($paper, ['answers' => [0 => $ans]], [0 => 'attempted']);
                $this->assertSame(4, $r['review'][0]['marks']);
                $this->assertSame('invalid', $r['review'][0]['outcome']);
                $this->assertSame(4, $r['subjects'][$subjects[0]]['marks']);
            }
            // Skipped: 0, omitted, no bonus.
            $r = $paperSvc->results($paper, ['answers' => []], [0 => 'attempted']);
            $this->assertSame(0, $r['review'][0]['marks']);
            $this->assertSame('omitted', $r['review'][0]['outcome']);
            $this->assertSame(0, $r['totals']['invalid']);
            $this->assertSame(0, $r['subjects'][$subjects[0]]['marks']);
        }
    }

    public function test_shuffled_set_invalid_follows_original_question(): void
    {
        $paper = (new JeeMockPaper)->forSet($this->questions(JeeMockPaper::SUBJECTS, 25), 'A', 'seed-x');
        $pos = null;
        foreach ($paper as $i => $q) if (($q['_original_index'] ?? null) === 0) $pos = $i;
        $this->assertNotNull($pos);
        $r = (new JeeMockPaper)->results($paper, ['answers' => [$pos => 'A']], [0]);
        $this->assertSame('invalid', $r['review'][$pos]['outcome']);
        $this->assertSame(4, $r['review'][$pos]['marks']);
    }

    public function test_toggle_recalculates_totals_rank_certificate_and_reverses(): void
    {
        $tenant = Tenant::create(['name' => 'Simplify', 'slug' => 'simplify', 'type' => 'academy']);
        $owner = User::factory()->create();
        $tenant->memberships()->create(['user_id' => $owner->id, 'role' => 'owner']);
        $faculty = User::factory()->create(['is_demo' => true]);
        $tenant->memberships()->create(['user_id' => $faculty->id, 'role' => 'faculty_demo']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'A - JEE(2026-27)']);
        $records = [];
        foreach ([['12101', 'Wrong One'], ['12102', 'Skip Two']] as [$roll, $name])
            $records[$name] = DB::table('student_records')->insertGetId(
                ['academic_batch_id' => $batch, 'roll' => $roll, 'name' => $name]);
        $mock = DB::table('jee_mocks')->insertGetId(['tenant_id' => $tenant->id, 'title' => 'JEE GT 11',
            'grade' => 12, 'seed' => 'seed', 'questions' => json_encode($this->questions(JeeMockPaper::SUBJECTS)),
            'candidates' => json_encode(array_values($records)), 'created_at' => now(), 'updated_at' => now()]);
        // Wrong One: Q1 wrong (-1), Q2 correct (+4) = 3. Skip Two: Q2 correct = 4 (topper).
        DB::table('jee_attempts')->insert(['jee_mock_id' => $mock, 'student_record_id' => $records['Wrong One'],
            'paper_set' => 'O', 'started_at' => now()->timestamp - 3600, 'submitted_at' => now()->timestamp,
            'score' => 3, 'state' => json_encode(['answers' => [0 => 'A', 1 => 'B']])]);
        DB::table('jee_attempts')->insert(['jee_mock_id' => $mock, 'student_record_id' => $records['Skip Two'],
            'paper_set' => 'O', 'started_at' => now()->timestamp - 3600, 'submitted_at' => now()->timestamp,
            'score' => 4, 'state' => json_encode(['answers' => [1 => 'B']])]);

        // Faculty ticks Q1 invalid via UI route.
        $this->actingAs($faculty)->post(route('tenant.jee.questions.invalid', [$tenant, $mock]),
            ['question_number' => 1, 'invalid' => 1])->assertRedirect()
            ->assertSessionHas('status', fn ($s) => str_contains($s, '+4 marks given to every student'));

        // Both now 8 (4 invalid + 4 correct): joint first, certificates both.
        $this->assertSame([8, 8], DB::table('jee_attempts')->orderBy('id')->pluck('score')->all());
        $exam = DB::table('jee_mocks')->find($mock);
        $data = app(MockTotalResults::class)->build('jee', $exam);
        $this->assertSame([0 => 'all'], $data['invalid_questions']);
        foreach ($data['rows'] as $row) {
            $this->assertSame(8, $row['score']); $this->assertSame(1, $row['invalid']);
            $this->assertSame(8, $row['subject_marks']['Physics']);
        }
        $this->assertCount(2, app(MockResultsCertificates::class)->certificates($tenant->id));
        // Answers untouched + audit logged.
        $this->assertSame([0 => 'A', 1 => 'B'],
            json_decode(DB::table('jee_attempts')->first()->state, true)['answers']);
        $settings = json_decode($exam->settings, true);
        $this->assertCount(1, $settings['invalid_audit']);
        $this->assertTrue($settings['invalid_audit'][0]['invalid']);
        // Student result shows invalid +4.
        $this->actingAs($owner)->get(route('tenant.jee.exam.results.preview',
            [$tenant, $mock, $records['Wrong One']]))->assertOk()
            ->assertSee('marked invalid — +4 marks given to every student')
            ->assertSee('Invalid (+4 each)');

        // Switch to mode 2 (wrong question): Wrong One attempted Q1 stays
        // 8; Skip Two skipped Q1 drops to 4. Audit records the mode.
        $this->actingAs($owner)->post(route('tenant.jee.questions.invalid', [$tenant, $mock]),
            ['question_number' => 1, 'invalid' => 1, 'mode' => 'attempted'])->assertRedirect();
        $this->assertSame([8, 4], DB::table('jee_attempts')->orderBy('id')->pluck('score')->all());
        $exam = DB::table('jee_mocks')->find($mock);
        $this->assertSame([0 => 'attempted'],
            app(\App\Services\MockExamSettings::class)->invalidQuestions($exam));
        $audit = json_decode($exam->settings, true)['invalid_audit'];
        $this->assertSame('attempted', end($audit)['mode']);

        // Untick reverses everything.
        app(MockInvalidQuestions::class)->set('jee', $tenant->id, $mock, 0, false, $owner->id);
        $this->assertSame([3, 4], DB::table('jee_attempts')->orderBy('id')->pluck('score')->all());
        $this->assertCount(1, app(MockResultsCertificates::class)->certificates($tenant->id));
    }
}
