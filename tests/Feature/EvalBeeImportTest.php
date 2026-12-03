<?php

namespace Tests\Feature;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvalBeeImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_evalbee_report_scores_blanks_and_multiple_marks_against_the_approved_key(): void
    {
        $url = $this->staffExamUrl();
        $data = $this->exam(
            "Fictional NEET,,001,Imported Name,3,A,A,4,\"A, D\",C,-1,,B,0\n"
            ."Fictional NEET,,002,Unscanned,,,,,,,,,,"
        );

        $this->post($url, $data)->assertRedirect();
        $run = ExamRun::sole();
        $student = $run->report['students'][0];
        $this->assertCount(1, $run->report['students']);
        $this->assertSame('Roster Student', $student['name']);
        $this->assertSame(3, $student['score']);
        $this->assertSame(['correct', 'wrong', 'skipped'], array_column($student['answers'], 'status'));
        $this->assertSame('A,D', $student['answers'][1]['value']);
        $this->get("$url/{$run->id}/students/0")->assertOk()
            ->assertSeeInOrder(['Topics to revise', 'Equilibrium', 'Buffer solutions', 'Q2', 'Cell structure', 'Membrane transport', 'Q3'])
            ->assertSee('Attempt the omitted questions before checking the key.')
            ->assertSee('Marks earned');
    }

    public function test_a_different_answer_key_is_rejected_before_saving_results(): void
    {
        $url = $this->staffExamUrl();
        $data = $this->exam("Fictional NEET,A,001,Imported Name,8,A,A,4,C,D,-1,B,B,4");

        $this->post($url, $data)->assertSessionHasErrors('responses');
        $this->assertDatabaseCount('exam_runs', 0);
    }

    private function staffExamUrl(): string
    {
        $tenant = Tenant::create(['slug' => 'evalbee-test', 'name' => 'Paper School', 'type' => 'school']);
        $owner = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $owner->id, 'role' => 'owner']);
        $this->actingAs($owner);

        return '/t/evalbee-test/exams';
    }

    private function exam(string $responses): array
    {
        return [
            'title' => 'Synthetic NEET exam',
            'batch' => 'Grade 11',
            'key' => "Physics,A\nChemistry,C,Grade 11 NEET,Equilibrium,Buffer solutions\nBiology,B,Grade 11 NEET,Cell structure,Membrane transport",
            'roster' => "001,Roster Student\n002,Unscanned Student",
            'responses' => "Exam,Exam Set,Roll No,Name,Total Marks,Q 1 Options,Q 1 Key,Q 1 Marks,Q 2 Options,Q 2 Key,Q 2 Marks,Q 3 Options,Q 3 Key,Q 3 Marks\n".$responses,
            'correct' => 4,
            'wrong' => -1,
            'skipped' => 0,
            'action' => 'save',
        ];
    }
}
