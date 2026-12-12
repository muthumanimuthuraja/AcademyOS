<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Support\MockClassEligibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MockPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_mock_class_eligibility_handles_roster_labels(): void
    {
        $eligibility = app(MockClassEligibility::class);
        $this->assertTrue($eligibility->eligible('11-JEE-(2026-2027)', '11001', 'JEE', 11));
        $this->assertTrue($eligibility->eligible('MVM-2 GR.11 NEET (2026-27)', '11009', 'NEET', 11));
        $this->assertTrue($eligibility->eligible('12NEET (2026-27)', '12031', 'NEET', 12));
        $this->assertFalse($eligibility->eligible('Demo JEE Grade 12', '12001', 'JEE'));
        $this->assertFalse($eligibility->eligible('11-NEET-2026-2027', '11001', 'JEE'));
        $this->assertFalse($eligibility->eligible('10 F (2026-2027)', '11001', 'JEE'));
    }

    public function test_numbered_rolls_control_class_and_programme(): void
    {
        $eligibility = app(MockClassEligibility::class);
        $this->assertTrue($eligibility->eligible('Combined', '12201', 'NEET', 12));
        $this->assertTrue($eligibility->eligible('Combined', '11201', 'NEET', 11));
        $this->assertTrue($eligibility->eligible('Class 11', '12101', 'JEE', 12));
        $this->assertTrue($eligibility->eligible('Combined', '11101', 'JEE', 11));
        $this->assertFalse($eligibility->eligible('Class 12 JEE', '12201', 'JEE', 12));
        $this->assertFalse($eligibility->eligible('Class 12', '12101', 'JEE', 11));
    }

    public function test_assigned_mock_requires_password_and_rejects_the_other_programme(): void
    {
        // Exercise regular access outside the Simplify-only exam day.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-13 09:00', 'Asia/Kolkata'));
        $tenant = Tenant::create(['name' => 'Fixture Academy', 'slug' => 'fixture', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => '12JEE(2026-27)',
        ]);
        $password = Str::random(24);
        $user = User::factory()->create(['password' => $password]);
        $record = DB::table('student_records')->insertGetId([
            'academic_batch_id' => $batch, 'roll' => '12101', 'name' => 'Fixture Learner',
        ]);
        DB::table('student_account_links')->insert([
            'student_record_id' => $record, 'tenant_id' => $tenant->id, 'user_id' => $user->id, 'verified_at' => now(),
        ]);

        $paper = ['tenant_id' => $tenant->id, 'grade' => 12, 'questions' => '[]',
            'candidates' => json_encode([$record]), 'seed' => 'test'];
        $jee = DB::table('jee_mocks')->insertGetId($paper + ['title' => 'JEE GT 10']);
        DB::table('jee_mocks')->insert($paper + ['title' => 'JEE GT 09']);
        $neet = DB::table('neet_mocks')->insertGetId($paper + ['title' => 'NEET fixture']);

        $this->get('/mock-tests?track=jee')->assertOk()->assertSee('A - JEE(2026-27)')->assertDontSee('12JEE(2026-27)')->assertSee('75 questions');
        $this->get('/mock-tests?track=jee')->assertDontSee('name="password"', false);
        $this->get('/mock-tests?track=jee&class='.$batch)->assertOk()->assertSee('name="password"', false)
            ->assertDontSee('<select', false);
        $this->get('/mock-tests?track=neet')->assertSee('A - NEET(2026-27)');
        $this->get('/mock-tests?track=neet')->assertOk()->assertDontSee('12JEE(2026-27)')->assertSee('180 questions');
        $this->actingAs($user)->get('/neet')->assertOk()->assertSee('NEET mock tests');
        $path = '/mock-tests/access';
        $data = ['track' => 'jee', 'batch_id' => $batch, 'roll' => '12101'];
        $this->post($path, $data)->assertSessionHasErrors('password');
        $this->post($path, $data + ['password' => Str::random(24)])->assertSessionHasErrors('roll');
        $this->post($path, array_replace($data, ['track' => 'neet', 'password' => $password]))->assertSessionHasErrors('roll');
        $this->post($path, $data + ['password' => $password])->assertRedirect('/jee');
        $this->get('/jee')->assertOk()->assertSee('JEE GT 09')->assertSee('JEE GT 10')->assertSee('Class 12')->assertSee('SIMPLIFY CONNECT · MOCK TESTS')->assertSee('75 questions · 300 marks');
        $this->get("/jee/$jee/$record")->assertOk();
        $this->actingAs($user)->get("/neet/$neet/$record")->assertNotFound();
    }

    public function test_signed_in_student_defaults_to_their_assigned_programme(): void
    {
        $tenant = Tenant::create(['name' => 'NEET Fixture Academy', 'slug' => 'neet-fixture', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => '12NEET(2026-27)',
        ]);
        $user = User::factory()->create();
        $record = DB::table('student_records')->insertGetId([
            'academic_batch_id' => $batch, 'roll' => '12201', 'name' => 'NEET Learner',
        ]);
        DB::table('student_account_links')->insert([
            'student_record_id' => $record, 'tenant_id' => $tenant->id, 'user_id' => $user->id, 'verified_at' => now(),
        ]);
        DB::table('neet_mocks')->insert([
            'tenant_id' => $tenant->id, 'title' => 'NEET fixture', 'grade' => 12, 'questions' => '[]',
            'candidates' => json_encode([$record]), 'seed' => 'neet-default-test',
        ]);

        $this->actingAs($user)->get('/mock-tests')->assertOk()
            ->assertSee('Choose your NEET practice path')->assertSee('180 questions')
            ->assertDontSee('Choose your JEE practice path');
    }
}
