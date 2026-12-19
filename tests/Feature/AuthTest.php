<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\TenantMembership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AuthTest extends TestCase {
    use RefreshDatabase;
    public function test_login_and_logout():void{
        $user=User::factory()->create(['password'=>'correct-password']);
        $tenant = app('db')->table('tenants')->insertGetId([
            'name' => 'Auth test academy', 'slug' => 'auth-test-academy', 'type' => 'academy', 'status' => 'active',
        ]);
        TenantMembership::create(['tenant_id' => $tenant, 'user_id' => $user->id, 'role' => 'org_admin', 'active' => true]);
        $this->post('/login',['email'=>$user->email,'password'=>'correct-password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
    public function test_wrong_password_is_rejected():void{
        $user=User::factory()->create(['password'=>'correct-password']);
        $this->post('/login',['email'=>$user->email,'password'=>'incorrect'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_student_login_requires_class_and_scopes_duplicate_rolls(): void
    {
        // Exercise regular access outside the Simplify-only exam day.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-13 09:00', 'Asia/Kolkata'));
        $db = app('db');
        $tenant = $db->table('tenants')->insertGetId([
            'name' => 'Test academy', 'slug' => 'test-academy', 'type' => 'academy', 'status' => 'active',
        ]);
        $branch = $db->table('branches')->insertGetId([
            'tenant_id' => $tenant, 'code' => 'MAIN', 'name' => 'Main', 'active' => true,
        ]);
        $classes = [];
        $users = [];
        foreach (['A - JEE(2026-27)' => '001', 'A - NEET(2026-27)' => '003',
                  'CVM-JEE-(2026-2027)' => '002', '11-JEE-(2026-2027)' => '004'] as $name => $roll) {
            $class = $db->table('academic_batches')->insertGetId([
                'branch_id' => $branch, 'name' => $name, 'academic_year' => '2026-2027',
            ]);
            $student = $db->table('student_records')->insertGetId([
                'academic_batch_id' => $class, 'roll' => $roll, 'name' => 'Test student',
            ]);
            $user = User::factory()->create(['password' => 'student-password']);
            $db->table('student_account_links')->insert([
                'tenant_id' => $tenant, 'student_record_id' => $student,
                'user_id' => $user->id, 'verified_at' => now(),
            ]);
            $classes[$name] = $class;
            $users[$roll] = $user;
        }
        // Login shows only the two A classes.
        $this->get('/login')->assertOk()->assertSee('Choose your class')
            ->assertSee('A - JEE(2026-27)')->assertSee('A - NEET(2026-27)')
            ->assertDontSee('CVM-JEE')->assertDontSee('11-JEE');
        $credentials = ['account_type' => 'student', 'password' => 'student-password'];
        $this->post('/login', $credentials + ['roll' => '001'])->assertSessionHasErrors('class_id');
        // Other batch selections are rejected server-side.
        $this->post('/login', $credentials + ['roll' => '002', 'class_id' => $classes['CVM-JEE-(2026-2027)']])
            ->assertSessionHasErrors('class_id');
        $this->assertGuest();
        // CVM student logs in through the A - JEE class.
        $this->post('/login', $credentials + ['roll' => '002', 'class_id' => $classes['A - JEE(2026-27)']])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($users['002']);
        // Data retained: hidden batches/students still exist.
        $this->assertDatabaseCount('academic_batches', 4);
        $this->assertDatabaseCount('student_records', 4);
    }
}
