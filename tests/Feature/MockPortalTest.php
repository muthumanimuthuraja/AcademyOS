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

        $this->get('/mock-tests')->assertOk()->assertSee('JEE')->assertSee('NEET')->assertSee('SPF Prime')
            ->assertDontSee('name="roll"', false)->assertDontSee('A - JEE(2026-27)');
        $this->get('/mock-tests?track=jee')->assertOk()->assertSee('name="roll"', false)
            ->assertSee('name="password"', false)->assertDontSee('A - JEE(2026-27)')
            ->assertDontSee('batch_id', false)->assertSee('Faculty / Demo / Principal sign in');
        $this->get('/mock-tests?track=prime')->assertOk()->assertSee('name="roll"', false);
        $this->actingAs($user)->get('/neet')->assertOk()->assertSee('NEET mock tests');
        $this->post('/logout'); // portal entry is guest-only
        $path = '/mock-tests/access';
        $data = ['track' => 'jee', 'roll' => '12101']; // roll only, no batch
        $this->post($path, $data)->assertSessionHasErrors('password');
        $this->post($path, $data + ['password' => Str::random(24)])->assertSessionHasErrors('roll');
        // Cross-track: assigned NEET paper opens from roll alone too.
        $this->post($path, array_replace($data, ['track' => 'neet', 'password' => $password]))->assertRedirect('/neet');
        $this->post('/mock-tests/exit');
        $this->post($path, $data + ['password' => $password])->assertRedirect('/jee');
        $this->get('/jee')->assertOk()->assertSee('JEE GT 09')->assertSee('JEE GT 10')->assertSee('Class 12')->assertSee('SIMPLIFY CONNECT · MOCK TESTS')->assertSee('75 questions · 300 marks');
        $this->get("/jee/$jee/$record")->assertOk();
        $this->actingAs($user)->get("/neet/$neet/$record")->assertOk(); // cross-track assigned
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

        // Class already known from the student record: straight to the
        // NEET lobby, no JEE/NEET/class chooser again.
        $this->actingAs($user)->get('/mock-tests')->assertRedirect('/neet');
        $this->actingAs($user)->get('/neet')->assertOk()
            ->assertSee('NEET mock tests')->assertSee('Change class')
            ->assertDontSee('Choose your NEET practice path');
        // Explicit Change class still shows the chooser.
        $this->actingAs($user)->get('/mock-tests?change=1&track=neet')->assertOk()
            ->assertSee('Choose your NEET practice path');
    }

    public function test_known_student_goes_straight_to_own_lobby_no_chooser(): void
    {
        $tenant = Tenant::create(['name' => 'Direct Lobby Academy', 'slug' => 'direct-lobby', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $cases = [
            ['A - JEE(2026-27)', '12101', 'jee', 'JEE GT 11'],
            [MockClassEligibility::SIMPLIFY_JEE_BATCH, '13001', 'jee', 'JEE GT 11 Simplify'],
            ['A - NEET(2026-27)', '12201', 'neet', 'NEET GT 11'],
        ];
        foreach ($cases as [$batchName, $roll, $track, $title]) {
            $batch = DB::table('academic_batches')->insertGetId([
                'branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => $batchName,
            ]);
            $user = User::factory()->create(['password' => 'direct-pass']);
            $record = DB::table('student_records')->insertGetId([
                'academic_batch_id' => $batch, 'roll' => $roll, 'name' => 'Direct '.$roll,
            ]);
            DB::table('student_account_links')->insert([
                'student_record_id' => $record, 'tenant_id' => $tenant->id,
                'user_id' => $user->id, 'verified_at' => now(),
            ]);
            DB::table($track.'_mocks')->insert([
                'tenant_id' => $tenant->id, 'title' => $title, 'grade' => 12, 'questions' => '[]',
                'candidates' => json_encode([$record]), 'seed' => 'direct-'.$roll,
            ]);
            // Authenticated student: /mock-tests redirects to own lobby.
            $this->actingAs($user)->get('/mock-tests')->assertRedirect('/'.$track);
            $this->actingAs($user)->get('/'.$track)->assertOk()->assertSee($title)
                ->assertDontSee('Choose your '.strtoupper($track).' practice path');
            // Portal-entry session (no full auth) also goes straight there.
            $this->post('/logout');
            $this->post('/mock-tests/access', ['track' => $track, 'batch_id' => $batch,
                'roll' => $roll, 'password' => 'direct-pass'])->assertRedirect('/'.$track);
            $this->get('/mock-tests')->assertRedirect('/'.$track);
            $this->post('/mock-tests/exit');
        }
        // Guest with no class selected still sees the chooser.
        $this->get('/mock-tests?track=jee')->assertOk()
            ->assertSee('Choose your JEE practice path')->assertSee('Account sign in');
    }

    public function test_logged_in_users_never_see_chooser_or_password_and_start_needs_no_roll(): void
    {
        $tenant = Tenant::create(['name' => 'Logged In Academy', 'slug' => 'logged-in', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'Simplify JEE',
        ]);
        $member = function (string $role, array $attrs = []) use ($tenant) {
            $user = User::factory()->create($attrs);
            DB::table('tenant_memberships')->insert(['tenant_id' => $tenant->id,
                'user_id' => $user->id, 'role' => $role, 'active' => true,
                'created_at' => now(), 'updated_at' => now()]);
            return $user;
        };
        // Admin/owner: exam admin hub, even with ?class= (password form URL).
        $admin = $member('owner');
        $this->actingAs($admin)->get('/mock-tests')->assertRedirect('/t/logged-in/jee-mocks');
        $this->actingAs($admin)->get('/mock-tests?track=neet&class='.$batch)
            ->assertRedirect('/t/logged-in/neet-mocks');
        $this->actingAs($admin)->post('/mock-tests/access', [])
            ->assertRedirect('/t/logged-in/jee-mocks')->assertSessionHasNoErrors();
        // Administrator staff: staff hub. Regular staff: My Staff.
        $staffAdmin = $member('faculty_demo', ['is_demo' => true]);
        DB::table('staff_members')->insert(['tenant_id' => $tenant->id, 'emp_id' => 'SES900',
            'name' => 'Fake Admin', 'department' => 'Administration', 'status' => 'active',
            'user_id' => $staffAdmin->id, 'is_administrator' => true,
            'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($staffAdmin)->get('/mock-tests')->assertRedirect('/t/logged-in/staff');
        $staff = $member('faculty_demo', ['is_demo' => true]);
        DB::table('staff_members')->insert(['tenant_id' => $tenant->id, 'emp_id' => 'SES901',
            'name' => 'Fake Staff', 'department' => 'Mathematics', 'status' => 'active',
            'user_id' => $staff->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($staff)->get('/mock-tests')->assertRedirect('/t/logged-in/my-staff');
        // Faculty + shared demo: exam lobby directly.
        $faculty = $member('faculty');
        $this->actingAs($faculty)->get('/mock-tests')->assertRedirect('/jee');
        $demo = $member('faculty_demo', ['is_demo' => true]);
        $this->actingAs($demo)->get('/mock-tests?track=neet')->assertRedirect('/neet');
        $this->actingAs($demo)->post('/mock-tests/access', [])->assertRedirect('/jee');
        // Start page: no roll input; start POST without roll field works,
        // and a wrong roll value is ignored (server uses assigned roll).
        $student = User::factory()->create(['password' => 'start-pass']);
        $record = DB::table('student_records')->insertGetId([
            'academic_batch_id' => $batch, 'roll' => '13029', 'name' => 'Start Learner',
        ]);
        DB::table('student_account_links')->insert(['student_record_id' => $record,
            'tenant_id' => $tenant->id, 'user_id' => $student->id, 'verified_at' => now()]);
        $mock = DB::table('jee_mocks')->insertGetId(['tenant_id' => $tenant->id,
            'title' => 'JEE Start Fixture', 'grade' => 12, 'questions' => '[]',
            'candidates' => json_encode([$record]), 'seed' => 'start-no-roll']);
        // Guest still gets chooser + class/roll/password form.
        $this->post('/logout');
        $this->get('/mock-tests?track=jee')->assertOk()->assertSee('Choose your JEE practice path');
        $this->get('/mock-tests?track=jee&class='.$batch)->assertOk()
            ->assertSee('name="password"', false)->assertSee('name="roll"', false);

        $this->actingAs($student)->get("/jee/$mock/$record")->assertOk()
            ->assertDontSee('Your roll number')->assertDontSee('name="roll"', false);
        $this->actingAs($student)->post("/jee/$mock/$record/start", ['roll' => '99999'])
            ->assertRedirect("/jee/$mock/$record")->assertSessionHasNoErrors();
        $this->assertDatabaseHas('jee_attempts', ['jee_mock_id' => $mock,
            'student_record_id' => $record]);
    }
}
