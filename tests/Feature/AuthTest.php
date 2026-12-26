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
        $this->post('/login',['email'=>$user->email,'password'=>'correct-password'])->assertRedirect('/t/auth-test-academy/jee-mocks');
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
        // Login hides A-JEE/A-NEET (compat server-side below).
        $this->get('/login')->assertOk()->assertSee('Choose your class')
            ->assertDontSee('A - JEE(2026-27)')->assertDontSee('A - NEET(2026-27)')
            ->assertDontSee('CVM-JEE')->assertDontSee('11-JEE');
        $credentials = ['account_type' => 'student', 'password' => 'student-password'];
        $this->post('/login', $credentials + ['roll' => '001'])->assertSessionHasErrors('class_id');
        // Other batch selections are rejected server-side.
        $this->post('/login', $credentials + ['roll' => '002', 'class_id' => $classes['CVM-JEE-(2026-2027)']])
            ->assertSessionHasErrors('class_id');
        $this->assertGuest();
        // CVM student logs in through the A - JEE class.
        $this->post('/login', $credentials + ['roll' => '002', 'class_id' => $classes['A - JEE(2026-27)']])
            ->assertRedirect('/jee');
        $this->assertAuthenticatedAs($users['002']);
        // Data retained: hidden batches/students still exist.
        $this->assertDatabaseCount('academic_batches', 4);
        $this->assertDatabaseCount('student_records', 4);
    }

    public function test_prime_foundation_login_autodetects_grade_from_roll(): void
    {
        $db = app('db');
        $tenant = $db->table('tenants')->insertGetId([
            'name' => 'SPF academy', 'slug' => 'spf-academy', 'type' => 'academy', 'status' => 'active',
        ]);
        $branch = $db->table('branches')->insertGetId([
            'tenant_id' => $tenant, 'code' => 'MAIN', 'name' => 'Main', 'active' => true,
        ]);
        // Simplify JEE shown, A batches hidden.
        $db->table('academic_batches')->insert(['branch_id' => $branch,
            'name' => 'Simplify JEE', 'academic_year' => '2026-2027']);
        $db->table('academic_batches')->insert(['branch_id' => $branch,
            'name' => 'A - JEE(2026-27)', 'academic_year' => '2026-2027']);
        $prime = [];
        foreach ([6 => '6F (2026-2027)', 7 => '7F (2026-2027)', 8 => '8F (2026-2027)',
                  9 => '9F (2026-2027)', 10 => '10 F (2026-2027)'] as $grade => $name) {
            $class = $db->table('academic_batches')->insertGetId([
                'branch_id' => $branch, 'name' => $name, 'academic_year' => '2026-2027',
            ]);
            $roll = $grade === 10 ? '1001' : $grade.'001';
            $student = $db->table('student_records')->insertGetId([
                'academic_batch_id' => $class, 'roll' => $roll, 'name' => 'Prime '.$grade,
            ]);
            $user = User::factory()->create(['password' => $roll]);
            $db->table('student_account_links')->insert([
                'tenant_id' => $tenant, 'student_record_id' => $student,
                'user_id' => $user->id, 'verified_at' => now(),
            ]);
            $prime[$grade] = [$roll, $user];
        }
        $this->get('/login')->assertOk()->assertSee('Prime Foundation')
            ->assertSee('Simplify JEE')->assertDontSee('A - JEE(2026-27)')
            ->assertDontSee('SPF class')->assertDontSee('6F (2026-2027)');
        foreach ($prime as $grade => [$roll, $user]) {
            $this->post('/login', ['account_type' => 'student', 'class_id' => 'prime',
                'roll' => $roll, 'password' => $roll])->assertRedirect('/prime');
            $this->assertAuthenticatedAs($user);
            $this->assertSame('prime', session('student_login_class')['track']);
            $this->post('/logout');
        }
        // Student roll+password case-insensitive: a-6001 / A-6001 any mix.
        $db->table('student_records')->where('roll','6001')->update(['roll'=>'A-6001']);
        $prime[6][1]->update(['password'=>\Illuminate\Support\Facades\Hash::make('A-6001')]);
        foreach ([['a-6001','a-6001'],['A-6001','A-6001'],['a-6001','A-6001']] as [$r,$pw]) {
            $this->post('/login', ['account_type'=>'student','class_id'=>'prime','roll'=>$r,'password'=>$pw])->assertRedirect('/prime');
            $this->post('/logout');
        }
        $db->table('student_records')->where('roll','A-6001')->update(['roll'=>'6001']);
        $prime[6][1]->update(['password'=>\Illuminate\Support\Facades\Hash::make('6001')]);
        // Legacy 'spf' value still works.
        $this->post('/login', ['account_type' => 'student', 'class_id' => 'spf',
            'roll' => '6001', 'password' => '6001'])->assertRedirect('/prime');
        $this->post('/logout');
        // Wrong prefix: clear roll error.
        $this->post('/login', ['account_type' => 'student', 'class_id' => 'prime',
            'roll' => '5001', 'password' => '5001'])->assertSessionHasErrors('roll');
        $this->assertGuest();
        // Roll in wrong grade batch (7xxx not in Grade 7) rejected.
        $this->post('/login', ['account_type' => 'student', 'class_id' => 'prime',
            'roll' => '6999', 'password' => '6999'])->assertSessionHasErrors('password');
        $this->assertGuest();
    }
}
