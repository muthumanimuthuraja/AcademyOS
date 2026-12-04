<?php

namespace Tests\Feature;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class WrittenResultPublicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_revise_and_publish_only_a_ready_written_result(): void
    {
        $tenant = Tenant::create(['slug' => 'writing', 'name' => 'Sample School', 'type' => 'school']);
        $owner = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $owner->id, 'role' => 'owner']);
        $student = User::factory()->create();
        $branch = $tenant->branches()->create(['code' => 'A', 'name' => 'School A']);
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'name' => 'Grade 12', 'academic_year' => '2026-2027',
        ]);
        DB::table('student_records')->insert([
            'academic_batch_id' => $batch, 'roll' => '024', 'name' => 'Sample Student',
        ]);

        $url = '/t/writing/exams/written-moderation';
        $data = [
            'action' => 'save', 'academic_batch_id' => $batch, 'roll' => '024',
            'reference' => 'Sample Written Exam', 'paper_version' => 'A', 'rubric_version' => 'R1',
            'rubric_approved' => '1', 'maximum' => '2',
            'sections' => [['code' => 'A', 'maximum' => '2']],
            'items' => [
                ['section' => 'A', 'question' => '1', 'maximum' => '1', 'status' => 'confirmed', 'award' => '2/3', 'evidence' => 'Internal reference page 1'],
                ['section' => 'A', 'question' => '2', 'maximum' => '1', 'status' => 'pending', 'reason' => 'Check alternate question'],
            ],
        ];

        $this->actingAs($owner)->post($url, $data)->assertSessionHasNoErrors();
        $review = ExamRun::sole();
        $this->post($url, $data)->assertRedirect("$url/$review->id");
        $this->assertDatabaseCount('exam_runs', 1);
        $this->get("$url/$review->id")->assertOk()->assertSee('Sample Student')
            ->assertSee('Check alternate question')->assertDontSee('Publish to student');

        $faculty = User::factory()->create();
        $teacher = TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $faculty->id, 'role' => 'faculty']);
        $teacher->branches()->attach($branch->id, ['tenant_id' => $tenant->id]);
        $this->actingAs($faculty)->get($url)->assertOk()->assertSee('Sample Written Exam');
        $this->get("$url/$review->id")->assertOk()->assertDontSee('Save written review');
        $this->post($url, $data)->assertForbidden();

        $source = "%PDF-1.4\n% Synthetic answer sheet\n%%EOF\n";
        $upload = fn () => UploadedFile::fake()->createWithContent('sample.pdf', $source);
        foreach (range(1, 2) as $try) {
            $this->post("$url/$review->id/evidence", ['kind' => 'answer-script', 'pdf' => $upload()])
                ->assertRedirect("$url/$review->id")->assertSessionHasNoErrors();
        }
        $attachment = DB::table('written_evidence')->sole();
        $this->assertStringNotContainsString('Synthetic answer sheet', $attachment->encrypted_pdf);
        $download = "$url/$review->id/evidence/$attachment->id";
        $this->assertSame($source, $this->get($download)->assertOk()->assertDownload()->getContent());
        $pdf = $this->get("$url/$review->id/report")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $teacher->branches()->detach($branch->id);
        $this->get($url)->assertOk()->assertDontSee('Sample Written Exam');
        $this->get($download)->assertNotFound();
        $this->actingAs($owner);

        $identityUrl = "/t/writing/exams/$review->id/students/0/account";
        $publishUrl = "/t/writing/exams/$review->id/students/0/publish";
        $this->post($identityUrl, ['student_email' => $student->email, 'identity_confirmed' => '1'])
            ->assertRedirect("$url/$review->id");
        $this->post($publishUrl, ['written_result_confirmed' => '1'])->assertSessionHasErrors('publication');
        $this->assertDatabaseCount('exam_result_publications', 0);

        $data['review_id'] = $review->id;
        $data['revision'] = $review->report['written_moderation']['revision'];
        $data['items'][1] = [
            'section' => 'A', 'question' => '2', 'maximum' => '1', 'status' => 'confirmed',
            'award' => '1/3', 'evidence' => 'Internal reference page 2', 'worked_solution' => 'Show the substitution first.',
        ];
        $this->post($url, $data)->assertRedirect("$url/$review->id");
        $this->post($url, $data)->assertSessionHasErrors('review');
        $this->get("$url/$review->id")->assertOk()->assertSee('Publish to student');
        $this->post($publishUrl)->assertSessionHasErrors('written_result_confirmed');
        $this->post($publishUrl, ['written_result_confirmed' => '1'])->assertRedirect("$url/$review->id");
        $publication = DB::table('exam_result_publications')->sole()->id;
        $this->post("$url/$review->id/evidence", ['kind' => 'rubric', 'pdf' => $upload()])->assertConflict();

        $data['revision'] = $review->fresh()->report['written_moderation']['revision'];
        $this->post($url, $data)->assertSessionHasErrors('review');
        $this->get("$url/$review->id")->assertOk()->assertSee('locked for editing');

        $other = User::factory()->create();
        $this->actingAs($other)->get("/my-results/$publication")->assertNotFound();
        $this->get("$url/$review->id")->assertForbidden();
        $this->actingAs($student)->get('/my-results')->assertOk()->assertSee('Sample Written Exam');
        $this->get("/my-results/$publication")->assertOk()
            ->assertSee('1.00 / 2.00 marks')->assertSee('Marks by question')->assertSee('2/3')
            ->assertSee('Show the substitution first.')->assertDontSee('Internal reference');
        $this->get($download)->assertForbidden();
    }
}
