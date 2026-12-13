<?php
namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Services\MockExamSettings;
use App\Services\MockResultsCertificates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MockResultsCertificatesTest extends TestCase
{
    use RefreshDatabase;

    private function setupAll(): array
    {
        $tenant = Tenant::create(['name' => 'Simplify', 'slug' => 'simplify', 'type' => 'academy']);
        $owner = User::factory()->create();
        $tenant->memberships()->create(['user_id' => $owner->id, 'role' => 'owner']);
        $faculty = User::factory()->create();
        $tenant->memberships()->create(['user_id' => $faculty->id, 'role' => 'faculty']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'A - JEE(2026-27)']);
        $demoBatch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'Faculty Demo']);

        $people = [];
        foreach ([['12101', 'Asha Topper', $batch], ['12102', 'Bala Topper', $batch],
                  ['12103', 'Cara Second', $batch], ['FACULTY-DEMO', 'Faculty Demo', $demoBatch]] as [$roll, $name, $b]) {
            $record = DB::table('student_records')->insertGetId(['academic_batch_id' => $b, 'roll' => $roll, 'name' => $name]);
            $user = User::factory()->create(['is_demo' => $roll === 'FACULTY-DEMO']);
            DB::table('student_account_links')->insert(['tenant_id' => $tenant->id,
                'student_record_id' => $record, 'user_id' => $user->id, 'verified_at' => now()]);
            $people[$name] = [$record, $user];
        }

        $questions = [];
        foreach (['Physics', 'Chemistry', 'Mathematics'] as $subject) {
            for ($i = 1; $i <= 2; $i++) $questions[] = ['subject' => $subject, 'grade' => 12,
                'chapter' => 'GT', 'portion' => 'Question '.(count($questions) + 1), 'difficulty' => 'easy',
                'kind' => 'mcq', 'question' => 'Q?', 'option_a' => 'a', 'option_b' => 'b',
                'option_c' => 'c', 'option_d' => 'd', 'answer' => 'B', 'solution' => 'Sol',
                'source_number' => count($questions) + 1];
        }
        $mock = DB::table('jee_mocks')->insertGetId(['tenant_id' => $tenant->id, 'title' => 'JEE GT 11',
            'grade' => 12, 'seed' => 'seed', 'questions' => json_encode($questions),
            'candidates' => json_encode(array_column(array_values($people), 0)),
            'created_at' => now(), 'updated_at' => now()]);

        $attempt = function ($record, array $answers, int $score) use ($mock) {
            DB::table('jee_attempts')->insert(['jee_mock_id' => $mock, 'student_record_id' => $record,
                'paper_set' => 'O', 'started_at' => now()->timestamp - 3600,
                'submitted_at' => now()->timestamp, 'score' => $score,
                'state' => json_encode(['answers' => $answers])]);
        };
        // Asha and Bala joint first on 16; Cara 8; demo perfect 24 but excluded.
        $attempt($people['Asha Topper'][0], [0 => 'B', 1 => 'B', 2 => 'B', 3 => 'B'], 16);
        $attempt($people['Bala Topper'][0], [0 => 'B', 1 => 'B', 4 => 'B', 5 => 'B'], 16);
        $attempt($people['Cara Second'][0], [0 => 'B', 1 => 'B'], 8);
        $attempt($people['Faculty Demo'][0], [0 => 'B', 1 => 'B', 2 => 'B', 3 => 'B', 4 => 'B', 5 => 'B'], 24);

        return [$tenant, $owner, $faculty, $people, $mock];
    }

    public function test_admin_faculty_all_results_and_joint_first_certificates(): void
    {
        [$tenant, $owner, $faculty, $people, $mock] = $this->setupAll();

        foreach ([$owner, $faculty] as $staff) {
            $this->actingAs($staff)->get(route('tenant.exam-results.index', $tenant))
                ->assertOk()->assertSee('Exam results')->assertSee('JEE GT 11')
                ->assertSee('Asha Topper')->assertSee('Bala Topper')->assertSee('Cara Second')
                ->assertSee('Physics 8')->assertDontSee('Faculty Demo');
            $this->actingAs($staff)->get(route('tenant.certificates.index', $tenant))
                ->assertOk()->assertSee('Asha Topper')->assertSee('Bala Topper')
                ->assertSee('joint first')->assertDontSee('Cara Second')->assertDontSee('Faculty Demo');
        }

        // Filters: exam + class + search.
        $this->actingAs($owner)->get(route('tenant.exam-results.index',
            [$tenant, 'exam' => 'jee:'.$mock, 'class' => 'A - JEE(2026-27)', 'search' => 'Cara']))
            ->assertOk()->assertSee('Cara Second')->assertDontSee('Asha Topper');

        $certs = app(MockResultsCertificates::class)->certificates($tenant->id);
        $this->assertCount(2, $certs);
        $this->assertTrue($certs[0]['joint_first']);
        $this->actingAs($owner)->get(route('tenant.certificates.show',
            [$tenant, 'jee', $mock, $people['Asha Topper'][0]]))
            ->assertOk()->assertSee('Certificate of Achievement')->assertSee('Asha Topper')
            ->assertSee('Rank 1 (Joint First)')->assertSee('16 / 24 marks')
            ->assertSee('/icons/logo-splash.png', false)->assertSee($certs[0]['id']);
        // Non-topper and demo get no certificate.
        $this->actingAs($owner)->get(route('tenant.certificates.show',
            [$tenant, 'jee', $mock, $people['Cara Second'][0]]))->assertNotFound();
        $this->actingAs($owner)->get(route('tenant.certificates.show',
            [$tenant, 'jee', $mock, $people['Faculty Demo'][0]]))->assertNotFound();
        // Public verification of the genuine ID.
        $this->get(route('certificates.verify', $certs[0]['id']))
            ->assertOk()->assertSee('Certificate verified')->assertSee($certs[0]['name']);
    }

    public function test_student_only_own_results_and_certificate_publish_gated(): void
    {
        [$tenant, $owner, , $people, $mock] = $this->setupAll();
        [$ashaRecord, $asha] = $people['Asha Topper'];
        [, $cara] = $people['Cara Second'];

        // Hold results: admin still sees certificate, student sees nothing.
        app(MockExamSettings::class)->update('jee', $tenant->id, $mock,
            ['result_mode' => 'later', 'result_posted' => false,
             'result_publish_at' => now()->addDay()->toIso8601String()]);
        $this->actingAs($owner)->get(route('tenant.certificates.index', $tenant))
            ->assertOk()->assertSee('Asha Topper')->assertSee('Admin/faculty only until results publish');
        $this->actingAs($asha)->get('/my-results')->assertOk()->assertDontSee('JEE GT 11');
        $this->actingAs($asha)->get('/my-certificates')->assertOk()->assertDontSee('Rank 1');
        $this->actingAs($asha)->get(route('student.certificates.top', ['jee', $mock, $ashaRecord]))
            ->assertNotFound();
        $cert = app(MockResultsCertificates::class)->certificate($tenant->id, 'jee', $mock, $ashaRecord);
        $this->get(route('certificates.verify', $cert['id']))->assertNotFound();

        // Publish: topper sees own result + rank + subject marks + certificate.
        app(MockExamSettings::class)->update('jee', $tenant->id, $mock,
            ['result_mode' => 'immediate', 'result_posted' => true, 'result_publish_at' => null]);
        $this->actingAs($asha)->get('/my-results')->assertOk()->assertSee('JEE GT 11')
            ->assertSee('Score: 16 / 24')->assertSee('Rank 1 of 3')
            ->assertSee('Physics 8')->assertSee('Rank 1 certificate available')
            ->assertDontSee('Bala Topper');
        $this->actingAs($asha)->get('/my-certificates')->assertOk()
            ->assertSee('Rank 1 (joint first)')->assertSee($cert['id']);
        $this->actingAs($asha)->get(route('student.certificates.top', ['jee', $mock, $ashaRecord]))
            ->assertOk()->assertSee('Asha Topper')->assertSee('Print / Save PDF');
        // Another student cannot open Asha's certificate or see it listed.
        $this->actingAs($cara)->get(route('student.certificates.top', ['jee', $mock, $ashaRecord]))
            ->assertNotFound();
        $this->actingAs($cara)->get('/my-certificates')->assertOk()->assertDontSee($cert['id']);
        $this->actingAs($cara)->get('/my-results')->assertOk()
            ->assertSee('Rank 3 of 3')->assertDontSee('Rank 1 certificate available');
        $this->get(route('certificates.verify', $cert['id']))->assertOk()->assertSee('Asha Topper');
    }
}
