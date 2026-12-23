<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MockFacultyPasswordEmpid;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class MockFacultyPasswordEmpidTest extends TestCase
{
    use RefreshDatabase;
    private function seedFaculty(Tenant $tenant, int $count = 35): array
    {
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'Faculty Demo']);
        $users = [];
        for ($n = 1; $n <= $count; $n++) {
            $empid = sprintf('SES%03d', $n);
            $user = User::create(['name' => "Faculty $n",
                'email' => strtolower($empid).'@accounts.simplify.invalid',
                'username' => strtoupper($empid), 'password' => Hash::make($empid),
                'must_change_password' => false]);
            // Live reality: only SES014 has a staff_profiles row, and
            // its staff login is a different user from the FAC login.
            if ($empid === 'SES014') {
                $staffUser = User::create(['name' => 'Faculty 14 Staff',
                    'email' => 'ses014-staff@accounts.simplify.invalid',
                    'username' => 'SES014-staff', 'password' => Hash::make('SES014'),
                    'must_change_password' => false]);
                DB::table('staff_profiles')->insert(['tenant_id' => $tenant->id,
                    'user_id' => $staffUser->id, 'employee_id' => $empid,
                    'designation' => 'Faculty', 'active' => true,
                    'created_at' => now(), 'updated_at' => now()]);
                $users['SES014_STAFF'] = $staffUser;
            }
            $recordId = DB::table('student_records')->insertGetId([
                'academic_batch_id' => $batch, 'roll' => 'FAC-'.$empid,
                'name' => "Faculty $n"]);
            DB::table('student_account_links')->insert(['tenant_id' => $tenant->id,
                'student_record_id' => $recordId, 'user_id' => $user->id,
                'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            $users[$empid] = $user;
        }
        $demo = User::create(['name' => 'Faculty Demo',
            'email' => 'studentadminsimplify@simplify.invalid',
            'password' => Hash::make('studentadminsimplify'),
            'must_change_password' => false]);
        $demoRecord = DB::table('student_records')->insertGetId([
            'academic_batch_id' => $batch, 'roll' => 'FACULTY-DEMO',
            'name' => 'Faculty Demo (Student View)']);
        DB::table('student_account_links')->insert(['tenant_id' => $tenant->id,
            'student_record_id' => $demoRecord, 'user_id' => $demo->id,
            'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        return [$users, $demo];
    }
    public function test_sets_empid_small_password_demo_unchanged_idempotent(): void
    {
        $tenant = Tenant::create(['name' => 'S', 'slug' => 's-'.uniqid(), 'type' => 'academy']);
        [$users, $demo] = $this->seedFaculty($tenant);
        $svc = app(MockFacultyPasswordEmpid::class);
        $dry = $svc->run($tenant->id, true);
        $this->assertSame(35, $dry['faculty_staff']);
        $this->assertSame(1, $dry['staff_logins_included']);
        $this->assertSame(36, $dry['logins_total']);
        $this->assertSame(36, $dry['passwords_to_set']);
        $this->assertTrue(Hash::check('SES001', $users['SES001']->fresh()->password));
        $r = $svc->run($tenant->id);
        $this->assertSame(36, $r['passwords_set']);
        $this->assertTrue(Hash::check('ses014', $users['SES014_STAFF']->fresh()->password));
        $this->assertSame('SES014-staff', $users['SES014_STAFF']->fresh()->username);
        foreach (['SES001', 'SES014', 'SES035'] as $empid) {
            $this->assertTrue(Hash::check(strtolower($empid), $users[$empid]->fresh()->password));
            $this->assertFalse(Hash::check($empid, $users[$empid]->fresh()->password));
            $this->assertSame(strtolower($empid), $users[$empid]->fresh()->username);
        }
        $this->assertTrue(Hash::check('studentadminsimplify', $demo->fresh()->password));
        $again = $svc->run($tenant->id);
        $this->assertSame(0, $again['passwords_set']);
        $this->assertSame(36, $again['passwords_already_empid_small']);
    }
    public function test_refuses_when_faculty_missing(): void
    {
        $tenant = Tenant::create(['name' => 'S', 'slug' => 's-'.uniqid(), 'type' => 'academy']);
        $this->seedFaculty($tenant, 34);
        $this->expectException(\RuntimeException::class);
        app(MockFacultyPasswordEmpid::class)->run($tenant->id, true);
    }
}
