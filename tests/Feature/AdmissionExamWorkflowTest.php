<?php

namespace Tests\Feature;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdmissionExamWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_score_an_uploaded_exam_from_an_enrolled_batch(): void
    {
        $tenant = Tenant::create(['slug' => 'demo', 'name' => 'Demo Academy', 'type' => 'academy']);
        $other = Tenant::create(['slug' => 'other', 'name' => 'Other Academy', 'type' => 'academy']);
        $owner = User::factory()->create();
        foreach ([$tenant, $other] as $institution) {
            TenantMembership::create(['tenant_id' => $institution->id, 'user_id' => $owner->id, 'role' => 'owner']);
        }

        $records = '/t/demo/records';
        $this->actingAs($owner)->post("$records/branches", ['code' => 'MAIN', 'name' => 'Main'])->assertRedirect();
        $this->post("$records/batches", [
            'branch_id' => $tenant->branches()->sole()->id,
            'academic_year' => '2026-2027',
            'name' => 'Grade 12',
        ])->assertRedirect();
        $batch = DB::table('academic_batches')->sole();
        $batchUrl = "$records/batches/$batch->id";

        $this->post("$batchUrl/admissions", ['applicant' => 'Demo Applicant', 'reference' => 'DEMO-01'])->assertRedirect();
        $application = DB::table('admission_applications')->sole();
        $this->post("$batchUrl/admissions/$application->id/enroll", ['roll' => '001'])->assertRedirect();
        $this->post("$batchUrl/students", ['name' => 'Demo Peer', 'roll' => '002'])->assertRedirect();
        $this->post("$batchUrl/students", ['name' => 'Demo Third', 'roll' => '003'])->assertRedirect();

        $this->post('/t/other/records/branches', ['code' => 'MAIN', 'name' => 'Main'])->assertRedirect();
        $this->post('/t/other/records/batches', [
            'branch_id' => $other->branches()->sole()->id,
            'academic_year' => '2026-2027',
            'name' => 'Grade 12',
        ])->assertRedirect();
        $otherBatch = DB::table('academic_batches')->where('branch_id', $other->branches()->sole()->id)->sole();
        $this->post("/t/other/records/batches/$otherBatch->id/students", ['name' => 'Other Student', 'roll' => '001'])->assertRedirect();

        $this->get('/t/demo/exams')->assertOk()
            ->assertSee('Grade 12 · Main · 2026-2027')
            ->assertDontSee('<option value="'.$otherBatch->id.'"', false);
        $registrations = '/t/demo/exam-registrations';
        $schedule = ['batch_id' => $batch->id, 'title' => 'Synthetic sitting', 'exam_date' => '2026-12-12', 'paper_sets' => 'A, B'];
        $this->get($registrations)->assertOk();
        $this->post($registrations, array_replace($schedule, ['batch_id' => $otherBatch->id]))->assertNotFound();
        $this->post($registrations, $schedule)->assertRedirect();
        $sitting = DB::table('exam_sittings')->sole();
        $student = DB::table('student_records')->where('academic_batch_id', $batch->id)->where('roll', '001')->sole();
        $otherStudent = DB::table('student_records')->where('academic_batch_id', $otherBatch->id)->sole();
        $assignment = "$registrations/$sitting->id/assign";
        $this->get("/t/other/exam-registrations/$sitting->id")->assertNotFound();
        $this->post($assignment, ['student_record_id' => $otherStudent->id, 'paper_set' => 'A'])->assertNotFound();
        $this->post($assignment, ['student_record_id' => $student->id, 'paper_set' => 'C'])->assertSessionHasErrors('paper_set');
        $this->post($assignment, ['student_record_id' => $student->id, 'paper_set' => 'A'])->assertRedirect();
        $this->post($assignment, ['student_record_id' => $student->id, 'paper_set' => 'B'])->assertRedirect();
        $this->assertDatabaseCount('exam_registrations', 1);
        $this->assertDatabaseHas('exam_registrations', ['student_record_id' => $student->id, 'paper_set' => 'B']);
        $this->get("$registrations/$sitting->id")->assertOk()->assertSee('Demo Applicant')->assertDontSee('Other Student');
        $localIds = DB::table('student_records')->where('academic_batch_id', $batch->id)->pluck('id')->all();
        $bulk = "$registrations/$sitting->id/assign-many";
        $this->post($bulk, ['students' => [$localIds[0], $otherStudent->id], 'paper_set' => 'A'])->assertNotFound();
        $this->post($bulk, ['students' => $localIds, 'paper_set' => 'C'])->assertSessionHasErrors('paper_set');
        $this->post($bulk, ['students' => $localIds, 'paper_set' => 'A'])->assertRedirect();
        $this->assertDatabaseCount('exam_registrations', 3);
        $this->get("$registrations/$sitting->id?registration=assigned&sort=name&direction=desc")
            ->assertOk()->assertSee('Select all students on this page');
        DB::table('exam_registrations')->where('exam_sitting_id', $sitting->id)
            ->where('student_record_id', '!=', $student->id)->delete();
        DB::table('exam_registrations')->where('exam_sitting_id', $sitting->id)
            ->where('student_record_id', $student->id)->update(['paper_set' => 'B']);

        $examUrl = '/t/demo/exams';
        $exam = [
            'title' => 'Synthetic weekly test',
            'paper_set' => 'a',
            'batch_id' => $batch->id,
            'key' => "Biology,A\nPhysics,B",
            'correct' => 4,
            'wrong' => -1,
            'skipped' => 0,
            'action' => 'save',
        ];

        $this->post($examUrl, $exam + [
            'file' => UploadedFile::fake()->createWithContent('invalid.csv', "999,A,B\n"),
        ])->assertSessionHasErrors('responses');
        $this->post($examUrl, array_replace($exam, [
            'batch_id' => $otherBatch->id,
            'responses' => "001,A,B\n",
        ]))->assertNotFound();

        $this->post($examUrl, array_replace($exam, [
            'batch_id' => '',
            'batch' => 'Manual batch',
            'roster' => '001,Manual Student',
            'responses' => '001,A,B',
            'action' => 'preview',
        ]))->assertOk()->assertSee('Manual Student');

        $this->assertDatabaseCount('exam_runs', 0);

        $this->post($examUrl, $exam + [
            'file' => UploadedFile::fake()->createWithContent('responses.csv', "001,A,B\n002,A,B\n003,D,\n"),
        ])->assertRedirect();
        $this->post($examUrl, $exam + [
            'batch' => 'Ignored manual batch',
            'roster' => '001,Ignored manual student',
            'responses' => "001,A,B\n002,A,B\n003,D,\n",
        ])->assertRedirect();

        $run = ExamRun::sole();
        $this->assertSame($batch->id, $run->report['academic_batch_id']);
        $this->assertSame('A', $run->report['paper_set']);

        $studentIdsByRoll = DB::table('student_records')->where('academic_batch_id', $batch->id)
            ->pluck('id', 'roll');
        $this->assertSame([
            (int) $studentIdsByRoll['001'],
            (int) $studentIdsByRoll['002'],
            (int) $studentIdsByRoll['003'],
        ], array_column($run->report['students'], 'student_record_id'));

        $this->get("$examUrl/$run->id")->assertOk()
            ->assertSee('Paper set A')
            ->assertSee('Subject revision priorities')
            ->assertSee('Accuracy')
            ->assertSee('66.7%');

        $this->assertSame(8, $run->report['maximum']);
        $this->assertSame(['001', '002', '003'], array_column($run->report['students'], 'roll'));
        $this->assertSame([8, 8, -1], array_column($run->report['students'], 'score'));
        $this->assertSame([1, 1, 3], array_column($run->report['students'], 'rank'));
        $this->assertSame([2, 2], array_column($run->report['questions'], 'correct'));
        $this->assertSame([1, 0], array_column($run->report['questions'], 'wrong'));
        $this->assertSame([0, 1], array_column($run->report['questions'], 'skipped'));

        $this->get("$examUrl/$run->id/students/0")->assertOk()->assertSee('Demo Applicant')->assertSee('8 / 8')
            ->assertSee('All questions were answered correctly in this exam.');
        $this->get("$examUrl/$run->id/students/2")->assertOk()
            ->assertSee('Question review')->assertSee('Demo Third')
            ->assertSee('Revision plan')
            ->assertSee('Rework incorrect answers')->assertSee('Attempt omitted questions')
            ->assertSee('href="#question-1"', false)->assertSee('href="#question-2"', false)
            ->assertSee('>Wrong</td>', false)->assertSee('>Omitted</td>', false)
            ->assertDontSee('Demo Peer');
        $this->get("/t/other/exams/$run->id/students/0")->assertNotFound();

        $this->post($examUrl, array_replace($exam, [
            'paper_set' => 'B',
            'responses' => "001,A,B\n002,A,B\n003,D,\n",
        ]))->assertRedirect();
        $this->assertDatabaseCount('exam_runs', 2);

        $scheduled = array_replace($exam, [
            'exam_sitting_id' => $sitting->id, 'paper_set' => 'B', 'responses' => '001,A,B',
        ]);
        unset($scheduled['title'], $scheduled['batch_id']);
        $this->get($examUrl)->assertOk()->assertSee('Synthetic sitting');
        $this->post($examUrl, array_replace($scheduled, ['paper_set' => 'A']))
            ->assertSessionHasErrors(['responses' => 'Response row 1: roll 001 is assigned to set B, not A.']);
        $this->post($examUrl, array_replace($scheduled, ['responses' => '002,A,B']))
            ->assertSessionHasErrors(['responses' => 'Response row 1: roll 002 is not registered for this exam.']);
        $this->post($examUrl, array_replace($scheduled, ['responses' => "001,A,B\n001,A,B"]))
            ->assertSessionHasErrors('responses');
        $this->post('/t/other/exams', $scheduled)->assertNotFound();
        $this->assertDatabaseCount('exam_runs', 2);
        $this->post($examUrl, array_replace($scheduled, ['action' => 'preview']))
            ->assertOk()->assertSee('Synthetic sitting')->assertSee('Paper set B');
        $this->post($examUrl, $scheduled)->assertRedirect();
        $saved = ExamRun::where('title', 'Synthetic sitting')->sole();
        $this->assertSame((int) $sitting->id, $saved->report['exam_sitting_id']);
        $this->assertSame('B', $saved->report['paper_set']);
        $this->assertSame(8, $saved->report['students'][0]['score']);
        $student = User::factory()->create();
        $accountUrl = "$examUrl/$run->id/students/0/account";
        $link = ['student_email' => $student->email, 'identity_confirmed' => '1'];
        $this->post($accountUrl, ['student_email' => $student->email])->assertSessionHasErrors('identity_confirmed');
        $this->post($accountUrl, $link)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('student_account_links', [
            'student_record_id' => $studentIdsByRoll['001'],
            'user_id' => $student->id,
            'verified_by' => $owner->id,
        ]);
        $this->post($accountUrl, array_replace($link, ['student_email' => $owner->email]))
            ->assertSessionHasErrors('student_email');
        $this->assertDatabaseCount('student_account_links', 1);

        $this->actingAs($student)->get('/my-results')->assertOk()->assertDontSee($run->title);
        $this->get('/my-results/1')->assertNotFound();

        $publishUrl = "$examUrl/$run->id/students/0/publish";
        $this->post($publishUrl)->assertForbidden();
        $this->actingAs($owner)->post($publishUrl)->assertRedirect();
        $this->post($publishUrl)->assertRedirect();
        $this->assertDatabaseCount('exam_result_publications', 1);
        $publication = DB::table('exam_result_publications')->sole()->id;
        $this->actingAs($student);

        $this->get('/dashboard?portal=student')->assertOk()->assertSee('My exam results');
        $this->get('/my-results')->assertOk()->assertSee($run->title);
        $this->get("/my-results/$publication")->assertOk()
            ->assertSee('Demo Applicant')->assertSee('Question review')->assertDontSee('Demo Peer');
        $this->actingAs(User::factory()->create())->get("/my-results/$publication")->assertNotFound();

        DB::table('exam_result_publications')->where('id', $publication)->update(['withdrawn_at' => now()]);
        $this->actingAs($student)->get("/my-results/$publication")->assertNotFound();
        $this->get('/my-results')->assertOk()->assertDontSee($run->title);
    }
}
