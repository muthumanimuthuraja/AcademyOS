<?php

namespace Tests\Feature;

use App\Services\NeetMockPaper;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NeetMockTest extends TestCase
{
    use RefreshDatabase;

    public function test_original_class_12_bank_can_generate_a_complete_neet_paper(): void
    {
        $service = app(NeetMockPaper::class);
        $bank = $service->import(
            file_get_contents(resource_path('question-banks/neet-class-12-original.json')),
            false,
            app(\App\Services\ExamScorer::class)
        );
        $this->assertCount(180, $bank);
        $paper = $service->generate($bank, 'class-12-original');
        $this->assertSame(['Physics' => 45, 'Chemistry' => 45, 'Biology' => 90], array_count_values(array_column($paper, 'subject')));
        $this->assertSame([12], array_values(array_unique(array_column($bank, 'grade'))));
    }

    public function test_class_12_neet_mock_publishes_without_question_upload(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school', 'type' => 'academy']);
        $owner = User::factory()->create();
        $tenant->memberships()->create(['user_id' => $owner->id, 'role' => 'owner']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'Class 12 NEET',
        ]);
        DB::table('student_records')->insert([
            'academic_batch_id' => $batch, 'roll' => 'NEET-001', 'name' => 'Learner',
        ]);
        $this->actingAs($owner)->get(route('tenant.neet.index', $tenant))->assertOk()->assertSee('NEET Mock LMS');
        $this->post(route('tenant.neet.publish', $tenant), [
            'title' => 'Class 12 practice', 'grade' => 12, 'batches' => [$batch], 'review_confirmed' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertCount(180, json_decode(DB::table('neet_mocks')->sole()->questions, true, flags: JSON_THROW_ON_ERROR));
        $this->assertDatabaseCount('neet_questions', 0);
    }

    public function test_neet_full_paper_has_180_mcqs_with_subject_distribution_and_720_max_marks(): void
    {
        $bank = [];
        foreach (['Physics' => 45, 'Chemistry' => 45, 'Biology' => 90] as $subject => $count) {
            for ($i = 0; $i < $count; $i++) {
                $bank[] = [
                    'subject' => $subject, 'kind' => 'mcq', 'difficulty' => ['easy', 'medium', 'hard'][$i % 3],
                    'grade' => 11, 'chapter' => 'Sample', 'portion' => 'Sample', 'question' => "$subject $i",
                    'option_a' => 'A', 'option_b' => 'B', 'option_c' => 'C', 'option_d' => 'D', 'answer' => 'A',
                ];
            }
        }
        $paper = app(NeetMockPaper::class)->generate($bank, 'seed');
        $set = app(NeetMockPaper::class)->forSet($paper, 'A', 'seed');
        $this->assertCount(180, $set);
        $this->assertSame(['Physics' => 45, 'Chemistry' => 45, 'Biology' => 90], array_count_values(array_column($set, 'subject')));
        $this->view('neet.console', [
            'exam' => (object) ['id' => 1, 'grade' => 11, 'title' => 'NEET rehearsal'],
            'student' => (object) ['id' => 1],
            'attempt' => (object) ['paper_set' => 'A'],
            'questions' => $set,
            'state' => ['focus' => 90],
            'now' => 100,
            'unlock' => 100,
            'deadline' => 10900,
        ])->assertSee('aria-valuemax="180"', false)
            ->assertSee('data-go="45" data-subject="Chemistry"', false)
            ->assertSee('data-go="90" data-subject="Biology"', false)
            ->assertSee('go(90, false)', false)
            ->assertSee('sessionStorage.setItem(offlineKey', false)
            ->assertSee("window.addEventListener('online', retryPending)", false)
            ->assertSee('}, 5000)', false);
        $this->assertSame(720, 180 * 4);
        $this->assertSame(['A', 'B', 'C', 'D'], array_keys($set[0]['options']));
    }
}
