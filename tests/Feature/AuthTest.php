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
        $db = app('db');
        $tenant = $db->table('tenants')->insertGetId([
            'name' => 'Test academy', 'slug' => 'test-academy', 'type' => 'academy', 'status' => 'active',
        ]);
        $branch = $db->table('branches')->insertGetId([
            'tenant_id' => $tenant, 'code' => 'MAIN', 'name' => 'Main', 'active' => true,
        ]);
        $classes = [];
        $users = [];
        foreach (['Class 11', 'Class 12'] as $name) {
            $class = $db->table('academic_batches')->insertGetId([
                'branch_id' => $branch, 'name' => $name, 'academic_year' => '2026-2027',
            ]);
            $student = $db->table('student_records')->insertGetId([
                'academic_batch_id' => $class, 'roll' => '001', 'name' => 'Test student',
            ]);
            $user = User::factory()->create(['password' => 'student-password']);
            $db->table('student_account_links')->insert([
                'tenant_id' => $tenant, 'student_record_id' => $student,
                'user_id' => $user->id, 'verified_at' => now(),
            ]);
            $classes[] = $class;
            $users[] = $user;
        }
        $this->get('/login')->assertOk()->assertSee('Choose your class')->assertSee('Class 11')->assertSee('Class 12');
        $credentials = ['account_type' => 'student', 'roll' => '001', 'password' => 'student-password'];
        $this->post('/login', $credentials)->assertSessionHasErrors('class_id');
        $this->assertGuest();
        $this->post('/login', $credentials + ['class_id' => $classes[1]])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($users[1]);
    }
}
