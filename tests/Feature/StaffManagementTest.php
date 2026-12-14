<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MockPdfExcelWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Staff Management: fake staff only — real employee data is admin-uploaded live. */
class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    private function setupAll(): array
    {
        $tenant = Tenant::create(['name' => 'Simplify', 'slug' => 'simplify', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Simplify Institute']);
        DB::table('academic_batches')->insert(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'A - JEE(2026-27)']);
        $admin = User::factory()->create(['email' => 'admin@simplify.test']);
        DB::table('tenant_memberships')->insert(['tenant_id' => $tenant->id, 'user_id' => $admin->id,
            'role' => 'owner', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $student = User::factory()->create(['email' => 'student@simplify.test']);
        DB::table('tenant_memberships')->insert(['tenant_id' => $tenant->id, 'user_id' => $student->id,
            'role' => 'student', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        Artisan::call('mock:seed-faculty-accounts', ['tenant' => 'simplify', '--count' => 1]);
        $faculty = User::where('username', 'faculty1')->firstOrFail();
        return [$tenant, $admin, $student, $faculty];
    }

    private function importCsv(Tenant $tenant, User $admin, string $csv): void
    {
        $file = UploadedFile::fake()->createWithContent('staff.csv', $csv);
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff-upload", ['file' => $file])
            ->assertRedirect();
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff-upload/confirm")->assertRedirect();
    }

    public function test_import_header_row4_upsert_export_and_403s(): void
    {
        [$tenant, $admin, $student, $faculty] = $this->setupAll();
        $csv = "Simplify Employee Directory\nGenerated for test\n\n"
            ."S.No,Emp. ID,Name,Designation / Role,Department / Subject,Blood Group,Emergency Contact,Address,City / District,Pincode,Source File\n"
            ."1,EMP900,Fake Teacher One,Teacher,Physics,O+,9000000001,1 Test Street,Test City,600001,test.xlsx\n"
            ."2,EMP901,Fake Clerk Two,Clerk,Admin,B+,9000000002,2 Test Street,Test City,600002,test.xlsx\n"
            ."3,,Missing Id,Teacher,Physics,,,,,,\n";
        $file = UploadedFile::fake()->createWithContent('staff.csv', $csv);
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff-upload", ['file' => $file])
            ->assertRedirect()->assertSessionHas('status', fn ($s) => str_contains($s, '2 staff row(s)'));
        $this->assertCount(1, session('staff_import_preview')['errors']);
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff-upload/confirm")
            ->assertRedirect()->assertSessionHas('status', fn ($s) => str_contains($s, '2 created, 0 updated'));
        $this->assertDatabaseHas('staff_members', ['emp_id' => 'EMP900', 'department' => 'Physics',
            'is_proofreader' => 0, 'user_id' => null]);

        // XLSX import upserts by Emp. ID and preserves proofreader flag.
        DB::table('staff_members')->where('emp_id','EMP900')->update(['is_proofreader' => true]);
        $xlsx = (new MockPdfExcelWriter())->bytesFromRows(
            ['Emp. ID','Name','Designation / Role','Department / Subject'],
            [['EMP900','Fake Teacher One Updated','Senior Teacher','Chemistry'],
             ['EMP902','Fake Guard Three','Guard','Admin']], 'Staff');
        $file = UploadedFile::fake()->createWithContent('staff.xlsx', $xlsx);
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff-upload", ['file' => $file])->assertRedirect();
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff-upload/confirm")
            ->assertSessionHas('status', fn ($s) => str_contains($s, '1 created, 1 updated'));
        $row = DB::table('staff_members')->where('emp_id','EMP900')->first();
        $this->assertSame('Chemistry', $row->department);
        $this->assertSame(1, (int) $row->is_proofreader);

        $this->actingAs($admin)->get("/t/{$tenant->slug}/staff")->assertOk()
            ->assertSee('Staff Management')->assertSee('Fake Teacher One Updated')
            ->assertSee('Make proofreader')->assertSee('Login not linked');
        $this->actingAs($admin)->get("/t/{$tenant->slug}/staff?proofreader=1")->assertOk()
            ->assertSee('EMP900')->assertDontSee('EMP901');
        $download = $this->actingAs($admin)->get("/t/{$tenant->slug}/staff.xlsx");
        $download->assertOk();
        $this->assertStringContainsString('staff-directory.xlsx', $download->headers->get('Content-Disposition'));

        foreach ([$student, $faculty] as $user) {
            $this->actingAs($user)->get("/t/{$tenant->slug}/staff")->assertForbidden();
            $this->actingAs($user)->get("/t/{$tenant->slug}/staff/attendance")->assertForbidden();
            $this->actingAs($user)->get("/t/{$tenant->slug}/staff/leave")->assertForbidden();
        }
    }

    public function test_proofreader_toggle_and_create_login_once(): void
    {
        [$tenant, $admin] = $this->setupAll();
        $this->importCsv($tenant, $admin,
            "Emp. ID,Name,Designation / Role,Department / Subject\nEMP910,Fake Physics Teacher,Teacher,Physics\n");
        $staff = DB::table('staff_members')->where('emp_id','EMP910')->first();

        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/{$staff->id}/proofreader")
            ->assertRedirect()->assertSessionHas('status', fn ($s) => str_contains($s, 'Login not linked'));
        $this->assertSame(1, (int) DB::table('staff_members')->find($staff->id)->is_proofreader);

        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/{$staff->id}/create-login")
            ->assertRedirect()->assertSessionHas('status', fn ($s) => str_contains($s, 'username emp910')
                && str_contains($s, 'shown once'));
        preg_match('/password (Simplify-\d{4}-\w+)/', session('status'), $m);
        $user = User::where('username','emp910')->firstOrFail();
        $this->assertTrue((bool) $user->is_demo);
        $this->assertSame('EMP910', $user->emp_id);
        $this->assertTrue(Hash::check($m[1], $user->password));
        $this->assertDatabaseHas('tenant_memberships', ['tenant_id' => $tenant->id,
            'user_id' => $user->id, 'role' => 'faculty_demo', 'active' => 1]);
        $this->assertSame($user->id, (int) DB::table('staff_members')->find($staff->id)->user_id);

        // Second click never overwrites the password.
        $hash = $user->password;
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/{$staff->id}/create-login")
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'already linked'));
        $this->assertSame($hash, $user->fresh()->password);

        // Removing proofreader: login stays for My Staff self-service, but
        // editor/exam access is gated off (see StaffSelfServiceScheduleTest).
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/{$staff->id}/proofreader")->assertRedirect();
        $this->assertDatabaseHas('tenant_memberships', ['user_id' => $user->id, 'active' => 1]);
        $this->actingAs($user)->get("/t/{$tenant->slug}/my-staff")->assertOk();
        $this->actingAs($user)->get("/t/{$tenant->slug}/jee-mocks/questions")->assertForbidden();
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/{$staff->id}/proofreader")->assertRedirect();
        $this->assertDatabaseHas('tenant_memberships', ['user_id' => $user->id, 'active' => 1]);
        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_attendance_bulk_summary_leave_and_permission(): void
    {
        [$tenant, $admin] = $this->setupAll();
        $this->importCsv($tenant, $admin,
            "Emp. ID,Name,Department / Subject\nEMP920,Fake Staff A,Admin\nEMP921,Fake Staff B,Admin\n");
        [$a, $b] = DB::table('staff_members')->orderBy('emp_id')->pluck('id')->all();

        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/attendance/all-present",
            ['date' => '2026-12-14'])->assertRedirect();
        $this->assertSame(2, DB::table('staff_attendance')->where('attendance_date','2026-12-14')
            ->where('status','present')->count());
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/attendance", [
            'date' => '2026-12-15',
            'attendance' => [$a => ['status' => 'late', 'check_in' => '09:20', 'check_out' => '17:00', 'note' => 'Bus'],
                             $b => ['status' => 'absent']],
        ])->assertRedirect();
        $this->actingAs($admin)->get("/t/{$tenant->slug}/staff/attendance?date=2026-12-15&month=2026-12")
            ->assertOk()->assertSee('Monthly summary')->assertSee('Fake Staff A');

        // Casual leave approved: attendance becomes leave, present mark untouched.
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/leave", [
            'staff_member_id' => $a, 'type' => 'casual',
            'from_date' => '2026-12-14', 'to_date' => '2026-12-16', 'reason' => 'Family work',
        ])->assertRedirect();
        $leave = DB::table('staff_leave_requests')->first();
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/leave/{$leave->id}/review",
            ['decision' => 'approved', 'review_note' => 'OK'])->assertRedirect();
        $this->assertSame('present', DB::table('staff_attendance')->where('staff_member_id',$a)
            ->where('attendance_date','2026-12-14')->value('status'));
        $this->assertSame('late', DB::table('staff_attendance')->where('staff_member_id',$a)
            ->where('attendance_date','2026-12-15')->value('status'));
        $this->assertSame('leave', DB::table('staff_attendance')->where('staff_member_id',$a)
            ->where('attendance_date','2026-12-16')->value('status'));

        // Permission hours request + approve reflects as permission; reject changes nothing.
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/leave", [
            'staff_member_id' => $b, 'type' => 'permission',
            'permission_date' => '2026-12-17', 'permission_hours' => 2, 'reason' => 'Bank work',
        ])->assertRedirect();
        $permission = DB::table('staff_leave_requests')->where('type','permission')->first();
        $this->assertSame('2026-12-17', $permission->permission_date);
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/leave/{$permission->id}/review",
            ['decision' => 'approved'])->assertRedirect();
        $this->assertSame('permission', DB::table('staff_attendance')->where('staff_member_id',$b)
            ->where('attendance_date','2026-12-17')->value('status'));
        $this->actingAs($admin)->get("/t/{$tenant->slug}/staff/leave?status=approved&type=permission")
            ->assertOk()->assertSee('Bank work')->assertDontSee('Family work');
    }
}
