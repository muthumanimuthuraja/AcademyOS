<?php

namespace Tests\Feature;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_preview_save_and_print_a_score_run(): void
    {
        [$tenant, $owner] = $this->institution('demo');
        $url = '/t/demo/exams';
        $data = $this->exam();
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('Load demo data');
        $this->post($url, $data + ['action' => 'preview'])->assertOk()->assertSee('37');
        $this->assertDatabaseCount('exam_runs', 0);

        $this->post($url, $data + ['action' => 'save'])->assertRedirect();
        $this->post($url, $data + ['action' => 'save'])->assertRedirect();
        $this->assertDatabaseCount('exam_runs', 1);
        $run = ExamRun::sole();
        $this->assertSame(37, $run->report['students'][0]['score']);
        $this->assertSame(60, $run->report['maximum']);
        $biology = $run->report['students'][0]['subjects']['Biology'];
        ksort($biology);
        $this->assertSame(['correct' => 10, 'score' => 37, 'skipped' => 2, 'wrong' => 3], $biology);
        $this->get("$url/{$run->id}")->assertOk()
            ->assertSee('Score distribution')->assertSee('50% to under 75%')
            ->assertSee('href="#rank-student-0"', false)->assertSee('id="rank-student-0"', false)
            ->assertSee('href="#subject-priority-0"', false)
            ->assertSee('href="#question-11"', false)->assertSee('id="question-11"', false);
        $this->get("$url/{$run->id}/students/0")->assertOk()->assertSee('37 / 60')
            ->assertSee('10 correct · 3 wrong · 2 omitted')
            ->assertSee('Wrong (3)')->assertSee('Omitted (2)')->assertSee('Correct (10)')
            ->assertSee('href="#question-11" aria-label="Question 11 · Wrong"', false)
            ->assertSee('href="#question-14" aria-label="Question 14 · Omitted"', false)
            ->assertSee('id="question-14"', false)
            ->assertSee('href="#subject-score-0"', false)->assertSee('id="subject-score-0"', false);
    }

    public function test_question_map_filters_match_the_complete_curriculum_selection(): void
    {
        [, $owner] = $this->institution('demo');
        $url = '/t/demo/exams';
        $data = array_replace($this->exam(), [
            'key' => "Biology,A,NEET,Genetics,DNA\nBiology,A,NEET,Inheritance,DNA\nPhysics,A,NEET,Mechanics,Motion\nBiology,A",
            'responses' => '001,B,,A,A',
        ]);
        $this->actingAs($owner)->post($url, $data + ['action' => 'save'])->assertRedirect();
        $student = $url.'/'.ExamRun::sole()->id.'/students/0';

        $this->get($student)->assertOk()
            ->assertSee('Review DNA questions')
            ->assertSee('Question 4 · Correct');

        $this->get($student.'?subject=Biology&syllabus=NEET&portion=Genetics&topic=DNA')->assertOk()
            ->assertSee('Showing 1 of 4 questions.')
            ->assertSee('Question 1 · Wrong')
            ->assertDontSee('Question 2 · Omitted')
            ->assertDontSee('Question 4 · Correct')
            ->assertSee('id="question-2"', false);

        $this->get($student.'?subject=Physics&topic=DNA')->assertOk()
            ->assertSee('No questions match this combination.');

        $this->get($student.'?topic%5B%5D=DNA')->assertOk()
            ->assertSee('Question 2 · Omitted')->assertSee('Question 4 · Correct');
    }

    public function test_bad_rows_are_rejected_and_saved_runs_are_tenant_scoped(): void
    {
        [, $owner] = $this->institution('demo');
        [, $other] = $this->institution('other');
        $url = '/t/demo/exams';
        $data = $this->exam();
        $bad = array_replace($data, ['responses' => $data['responses']."\n".$data['responses']."\nunknown,A"]);
        $this->actingAs($owner)->post($url, $bad + ['action' => 'save'])->assertSessionHasErrors('responses');
        $this->assertDatabaseCount('exam_runs', 0);

        $this->post($url, $data + ['action' => 'save'])->assertRedirect();
        $id = ExamRun::sole()->id;
        $this->actingAs($other)->get("$url/$id")->assertForbidden();
        $this->get("/t/other/exams/$id")->assertNotFound();
        $this->get("/t/other/exams/$id/students/0")->assertNotFound();
    }

    private function institution(string $slug): array
    {
        $tenant = Tenant::create(['slug' => $slug, 'name' => ucfirst($slug), 'type' => 'academy']);
        $user = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'owner']);

        return [$tenant, $user];
    }

    private function exam(): array
    {
        return ['title' => 'Weekly Test', 'batch' => 'Grade 12',
            'key' => implode("\n", array_fill(0, 15, 'Biology,A')),
            'roster' => '001,Demo Student',
            'responses' => implode(',', array_merge(['001'], array_fill(0, 10, 'A'), ['B', 'B', 'B', '', ''])),
            'correct' => 4, 'wrong' => -1, 'skipped' => 0];
    }
}
