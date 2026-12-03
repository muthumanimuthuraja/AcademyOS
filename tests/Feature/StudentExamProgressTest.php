<?php

namespace Tests\Feature;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentExamProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_progress_tracks_repeated_topic_gaps_and_links_to_the_filtered_report(): void
    {
        [$tenant, $student, $record] = $this->student('practice');
        $wrong = $this->publish($tenant, $record, 'First mock', 'wrong', -1, now()->subDays(3));
        $omitted = $this->publish($tenant, $record, 'Second mock', 'skipped', 0, now()->subDays(2));
        $latest = $this->publish($tenant, $record, 'Third mock', 'correct', 4, now()->subDay());

        $this->actingAs($student)->get('/my-results')->assertOk()->assertSee('Compare exam progress');
        $this->get('/my-results/progress')->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSeeInOrder(['Exam results', 'Third mock', 'Second mock', 'First mock'])
            ->assertSee('Missed in 2 of 3 exams')
            ->assertSee('Rework incorrect answers')->assertSee('Attempt omitted questions')
            ->assertSee(route('student.results.show', $wrong).'#question-1')
            ->assertSee(route('student.results.show', $omitted).'#question-1')
            ->assertDontSee(route('student.results.show', $latest).'#question-1')
            ->assertSee('-1 / 4 marks')->assertSee('100.0% vs 0.0%')
            ->assertSee('2 of 3 exams')->assertSee('Wrong in 1 · Omitted in 1')
            ->assertSee(route('student.results.show', [
                'publication' => $latest, 'subject' => 'Biology', 'syllabus' => 'NEET',
                'portion' => 'Genetics', 'topic' => 'DNA',
            ]).'#question-map');
    }

    public function test_a_single_missed_topic_is_available_to_revise_without_a_trend(): void
    {
        [$tenant, $student, $record] = $this->student('practice');
        $publication = $this->publish($tenant, $record, 'First mock', 'wrong', -1, now()->subDay());

        $this->actingAs($student)->get('/my-results/progress')->assertOk()
            ->assertSee('Missed in 1 of 1 exam')
            ->assertSee(route('student.results.show', $publication).'#question-1')
            ->assertDontSee('Attempt omitted questions')
            ->assertSee('at least two published exams');
    }

    public function test_progress_excludes_other_accounts_withdrawn_future_and_written_results(): void
    {
        [$tenant, $student, $record] = $this->student('practice');
        [$otherTenant, , $otherRecord] = $this->student('other');
        $this->publish($otherTenant, $otherRecord, 'Other account result', 'correct', 4, now()->subDay());
        $this->publish($tenant, $record, 'Future result', 'correct', 4, now()->addDay());
        $withdrawn = $this->publish($tenant, $record, 'Withdrawn result', 'wrong', -1, now()->subDay());
        DB::table('exam_result_publications')->where('id', $withdrawn)->update(['withdrawn_at' => now()]);
        $this->publish($tenant, $record, 'Written result', 'correct', 4, now()->subDay(), ['written_moderation' => ['summary' => []]]);
        $this->publish($tenant, $record, 'Visible objective result', 'correct', 4, now()->subDay());

        $this->get('/my-results/progress')->assertRedirect('/login');
        $this->actingAs($student)->get('/my-results/progress')->assertOk()
            ->assertSee('Visible objective result')->assertSee('at least two published exams')
            ->assertSee('No missed questions with curriculum tags')
            ->assertDontSee('Other account result')->assertDontSee('Future result')
            ->assertDontSee('Withdrawn result')->assertDontSee('Written result');
    }

    private function student(string $slug): array
    {
        $tenant = Tenant::create(['slug' => $slug, 'name' => ucfirst($slug), 'type' => 'academy']);
        $student = User::factory()->create();
        $branch = $tenant->branches()->create(['code' => 'HQ', 'name' => 'Main branch']);
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'name' => 'Grade 12', 'academic_year' => '2026-2027',
        ]);
        $record = DB::table('student_records')->insertGetId([
            'academic_batch_id' => $batch, 'roll' => '024', 'name' => 'Sample Student',
        ]);
        DB::table('student_account_links')->insert([
            'tenant_id' => $tenant->id, 'student_record_id' => $record, 'user_id' => $student->id, 'verified_at' => now(),
        ]);

        return [$tenant, $student, $record];
    }

    private function publish(Tenant $tenant, int $record, string $title, string $status, int $score, $date, array $extra = []): int
    {
        $exam = ExamRun::create([
            'tenant_id' => $tenant->id, 'title' => $title, 'batch' => 'Grade 12',
            'fingerprint' => hash('sha256', $title),
            'report' => $extra + [
                'maximum' => 4,
                'questions' => [[
                    'number' => 1, 'subject' => 'Biology', 'syllabus' => 'NEET',
                    'portion' => 'Genetics', 'topic' => 'DNA', 'answer' => 'A',
                ]],
                'students' => [[
                    'student_record_id' => $record, 'name' => 'Sample Student', 'score' => $score,
                    'correct' => (int) ($status === 'correct'), 'wrong' => (int) ($status === 'wrong'),
                    'skipped' => (int) ($status === 'skipped'), 'answers' => [['status' => $status]],
                ]],
            ],
        ]);

        return DB::table('exam_result_publications')->insertGetId([
            'exam_run_id' => $exam->id, 'student_record_id' => $record, 'result_index' => 0, 'published_at' => $date,
        ]);
    }
}
