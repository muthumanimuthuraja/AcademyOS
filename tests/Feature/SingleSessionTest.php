<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** One active login session per account (2026-12-14). */
class SingleSessionTest extends TestCase
{
    use RefreshDatabase;

    private function tenantAdmin(): array
    {
        $tenant = Tenant::create(['name' => 'Simplify', 'slug' => 'simplify', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Simplify']);
        $admin = User::factory()->create(['email' => 'admin@simplify.test',
            'password' => Hash::make('adminpass1')]);
        DB::table('tenant_memberships')->insert(['tenant_id' => $tenant->id,
            'user_id' => $admin->id, 'role' => 'owner', 'active' => true,
            'created_at' => now(), 'updated_at' => now()]);
        return [$tenant, $branch, $admin];
    }

    public function test_second_login_invalidates_first_device(): void
    {
        [, , $admin] = $this->tenantAdmin();
        $this->post('/login', ['email' => 'admin@simplify.test', 'password' => 'adminpass1'])
            ->assertRedirect('/dashboard');
        $firstToken = session('single_session_token_'.$admin->id);
        $this->assertNotEmpty($firstToken);
        $this->get('/dashboard')->assertOk();

        // Second device logs in (same test browser, new claim).
        $this->post('/logout');
        $this->post('/login', ['email' => 'admin@simplify.test', 'password' => 'adminpass1'])
            ->assertRedirect('/dashboard');
        $secondToken = session('single_session_token_'.$admin->id);
        $this->assertNotSame($firstToken, $secondToken);

        // First device's next request: logged out with message.
        $this->withSession(['single_session_token_'.$admin->id => $firstToken])
            ->get('/dashboard')->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Second device still valid.
        $this->actingAs($admin)
            ->withSession(['single_session_token_'.$admin->id => $secondToken])
            ->get('/dashboard')->assertOk();
    }

    public function test_exam_attempt_preserved_when_kicked_and_resumable(): void
    {
        [$tenant, $branch] = $this->tenantAdmin();
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'A - JEE(2026-27)']);
        $student = User::factory()->create(['password' => Hash::make('12101')]);
        $record = DB::table('student_records')->insertGetId(['academic_batch_id' => $batch,
            'roll' => '12101', 'name' => 'Asha']);
        DB::table('student_account_links')->insert(['tenant_id' => $tenant->id,
            'student_record_id' => $record, 'user_id' => $student->id,
            'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $mock = DB::table('jee_mocks')->insertGetId(['tenant_id' => $tenant->id,
            'title' => 'JEE GT 11', 'grade' => 12, 'questions' => '[]',
            'candidates' => json_encode([$record]), 'seed' => 'ss']);
        $state = json_encode(['answers' => [0 => 'A', 1 => 'B']]);
        DB::table('jee_attempts')->insert(['jee_mock_id' => $mock,
            'student_record_id' => $record, 'paper_set' => 'A',
            'started_at' => now()->timestamp - 600, 'state' => $state]);

        // Device 1 enters exam portal.
        $this->post('/mock-tests/access', ['track' => 'jee', 'batch_id' => $batch,
            'roll' => '12101', 'password' => '12101'])->assertRedirect('/jee');
        $firstToken = session('single_session_token_'.$student->id);
        $access = session('mock_test_access');
        $this->get('/jee')->assertOk();

        // Device 2 enters: kicks device 1.
        $this->post('/mock-tests/access', ['track' => 'jee', 'batch_id' => $batch,
            'roll' => '12101', 'password' => '12101'])->assertRedirect('/jee');

        // Device 1 save heartbeat gets 401 logged-out message.
        $this->withSession(['single_session_token_'.$student->id => $firstToken,
                'mock_test_access' => $access])
            ->postJson("/jee/$mock/$record", ['focus' => 0])
            ->assertStatus(401)->assertJsonPath('code', 'single_session');

        // Attempt + saved answers untouched, resumable on new login.
        $attempt = DB::table('jee_attempts')->where('jee_mock_id', $mock)
            ->where('student_record_id', $record)->first();
        $this->assertSame($state, $attempt->state);
        $this->assertNull($attempt->submitted_at);
        $this->post('/mock-tests/access', ['track' => 'jee', 'batch_id' => $batch,
            'roll' => '12101', 'password' => '12101'])->assertRedirect('/jee');
        $this->get('/jee')->assertOk();
    }

    public function test_admin_force_logout_and_shared_demo_single_session(): void
    {
        [$tenant, , $admin] = $this->tenantAdmin();
        $staff = User::factory()->create(['username' => 'ses008', 'is_demo' => true,
            'password' => Hash::make('ses008')]);
        DB::table('tenant_memberships')->insert(['tenant_id' => $tenant->id,
            'user_id' => $staff->id, 'role' => 'faculty_demo', 'active' => true,
            'created_at' => now(), 'updated_at' => now()]);
        $this->post('/login', ['email' => 'ses008', 'password' => 'ses008'])->assertRedirect();
        $staffToken = session('single_session_token_'.$staff->id);
        $this->assertNotEmpty($staffToken);

        // Admin sees active session + force logout button, then forces.
        $this->actingAs($admin)->get("/t/{$tenant->slug}/password-manager")
            ->assertOk()->assertSee('Active session')->assertSee('Force logout')
            ->assertSee('logged in');
        $this->actingAs($admin)
            ->post("/t/{$tenant->slug}/password-manager/{$staff->id}/force-logout")
            ->assertRedirect()->assertSessionHas('status',
                fn ($s) => str_contains($s, 'Force logout done'));
        $this->assertDatabaseHas('audit_logs',
            ['action' => 'password_manager.force_logout']);

        // Staff session now invalid.
        $this->actingAs($staff)
            ->withSession(['single_session_token_'.$staff->id => $staffToken])
            ->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();

        // Shared demo is NOT exempt (Muthu confirmed): one-login
        // applies to studentadminsimplify like every account.
        $demo = User::factory()->create(['username' => 'studentadminsimplify',
            'is_demo' => true, 'password' => Hash::make('studentadminsimplify')]);
        DB::table('tenant_memberships')->insert(['tenant_id' => $tenant->id,
            'user_id' => $demo->id, 'role' => 'faculty_demo', 'active' => true,
            'created_at' => now(), 'updated_at' => now()]);
        $this->post('/login', ['email' => 'studentadminsimplify',
            'password' => 'studentadminsimplify'])->assertRedirect();
        $demoFirstToken = session('single_session_token_'.$demo->id);
        $this->assertNotEmpty($demoFirstToken);
        $this->assertNotNull($demo->fresh()->active_session_token);
        $this->get('/jee')->assertOk();

        // Password Manager shows demo active session + Force logout,
        // no exempt label.
        $this->actingAs($admin)->get("/t/{$tenant->slug}/password-manager")
            ->assertOk()->assertSee('studentadminsimplify')
            ->assertSee('logged in')->assertSee('Force logout')
            ->assertDontSee('shared demo (exempt)');

        // Second demo login (another device) kicks the first.
        $this->post('/logout');
        $this->post('/login', ['email' => 'studentadminsimplify',
            'password' => 'studentadminsimplify'])->assertRedirect();
        $demoSecondToken = session('single_session_token_'.$demo->id);
        $this->assertNotEmpty($demoSecondToken);
        $this->assertNotSame($demoFirstToken, $demoSecondToken);
        $this->actingAs($demo)
            ->withSession(['single_session_token_'.$demo->id => $demoFirstToken])
            ->get('/jee')->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        // Second device still valid.
        $this->actingAs($demo)
            ->withSession(['single_session_token_'.$demo->id => $demoSecondToken])
            ->get('/jee')->assertOk();

        // Admin can force-logout the demo too.
        $this->actingAs($admin)
            ->post("/t/{$tenant->slug}/password-manager/{$demo->id}/force-logout")
            ->assertRedirect()->assertSessionHas('status',
                fn ($s) => str_contains($s, 'Force logout done'));
        $this->actingAs($demo)
            ->withSession(['single_session_token_'.$demo->id => $demoSecondToken])
            ->get('/jee')->assertRedirect('/login');
        $this->assertGuest();
    }
}
