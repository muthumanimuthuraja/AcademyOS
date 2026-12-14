<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Staff roles, HOD->Owner leave chain, owner inbox. Fake staff only. */
class StaffRolesApprovalChainTest extends TestCase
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
        $mk = function (string $emp, string $dept, string $designation = 'Teacher') use ($tenant, $admin) {
            $id = DB::table('staff_members')->insertGetId(['tenant_id' => $tenant->id,
                'emp_id' => $emp, 'name' => 'Fake '.$emp, 'designation' => $designation,
                'department' => $dept, 'status' => 'active',
                'created_at' => now(), 'updated_at' => now()]);
            $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/{$id}/create-login")
                ->assertRedirect();
            return DB::table('staff_members')->find($id);
        };
        $staff = [
            'SES001' => $mk('SES001', 'Mathematics'),
            'SES002' => $mk('SES002', 'Mathematics'),
            'SES003' => $mk('SES003', 'Physics'),
            'SES005' => $mk('SES005', 'Physics'),
            'SES008' => $mk('SES008', 'Chemistry', 'Director'),
            'SES009' => $mk('SES009', 'Chemistry'),
            'SES011' => $mk('SES011', 'Biology'),
            'SES013' => $mk('SES013', 'Administration', 'Administrator'),
            'SES020' => $mk('SES020', 'Mathematics'),
            'SES021' => $mk('SES021', 'Sports'),
        ];
        // SES014 has no login yet: assign-roles must NOT link the site owner;
        // --create-logins creates separate ses014 staff login.
        $id14 = DB::table('staff_members')->insertGetId(['tenant_id' => $tenant->id,
            'emp_id' => 'SES014', 'name' => 'Fake SES014', 'designation' => 'Admin',
            'department' => 'Administration', 'status' => 'active',
            'created_at' => now(), 'updated_at' => now()]);
        $staff['SES014'] = DB::table('staff_members')->find($id14);
        return [$tenant, $admin, $staff];
    }

    private function user(object $staff): User
    {
        return User::findOrFail(DB::table('staff_members')->find($staff->id)->user_id);
    }

    public function test_assign_roles_idempotent_creators_owner_hods_administrators_separate_ses014_login(): void
    {
        [$tenant, $admin, $staff] = $this->setupAll();
        $usersBefore = DB::table('users')->count();
        $hashBefore = DB::table('users')->where('id', $staff['SES002']->user_id)->value('password');

        $ownerHash = $admin->fresh()->password;
        Artisan::call('staff:assign-roles', ['tenant' => 'simplify']);
        // Roles only: SES014 Administrator, still unlinked (not site owner).
        $this->assertNull(DB::table('staff_members')->where('emp_id','SES014')->value('user_id'));
        Artisan::call('staff:assign-roles', ['tenant' => 'simplify', '--create-logins' => true]);
        Artisan::call('staff:assign-roles', ['tenant' => 'simplify', '--create-logins' => true]);

        // 4 creators allowed, single owner SES008.
        $this->assertSame(['SES001','SES002','SES003','SES008'],
            DB::table('staff_members')->where('is_schedule_creator',true)
                ->orderBy('emp_id')->pluck('emp_id')->all());
        $this->assertSame(['SES008'], DB::table('staff_members')->where('is_owner',true)
            ->pluck('emp_id')->all());
        // Initial HOD assignment.
        foreach (['Mathematics' => 'SES001', 'Physics' => 'SES005', 'Chemistry' => 'SES009',
                  'Biology' => 'SES011', 'Administration' => 'SES013'] as $dept => $emp) {
            $this->assertDatabaseHas('staff_members', ['emp_id' => $emp, 'is_hod' => 1,
                'hod_department' => $dept]);
        }
        // Administrators SES013 + SES014; SES014 separate ses014 login,
        // username=password=ses014, distinct from site owner, owner untouched.
        $this->assertSame(['SES013','SES014'], DB::table('staff_members')
            ->where('is_administrator',true)->orderBy('emp_id')->pluck('emp_id')->all());
        $ses014 = User::where('username','ses014')->firstOrFail();
        $this->assertNotSame($admin->id, $ses014->id);
        $this->assertTrue(Hash::check('ses014', $ses014->password));
        $this->assertSame($ses014->id, (int) DB::table('staff_members')
            ->where('emp_id','SES014')->value('user_id'));
        $this->assertSame($usersBefore + 1, DB::table('users')->count());
        $this->assertSame($ownerHash, $admin->fresh()->password);
        // All staff logins created in setup: username=password=Emp ID lowercase.
        foreach (['ses001','ses002','ses003','ses008','ses013'] as $username) {
            $this->assertTrue(Hash::check($username,
                User::where('username',$username)->firstOrFail()->password), $username);
        }
        $this->assertSame($hashBefore, DB::table('users')
            ->where('id', $staff['SES002']->user_id)->value('password'));
    }

    public function test_hod_then_owner_chain_reject_no_hod_administrator_and_creator_limits(): void
    {
        [$tenant, $admin, $staff] = $this->setupAll();
        Artisan::call('staff:assign-roles', ['tenant' => 'simplify']);
        $hod = $this->user($staff['SES001']);       // Mathematics HOD + creator
        $owner = $this->user($staff['SES008']);     // Owner
        $administrator = $this->user($staff['SES013']);
        $creator = $this->user($staff['SES002']);   // creator, not HOD/owner
        $maths = $this->user($staff['SES020']);
        $sports = $this->user($staff['SES021']);    // no HOD for Sports

        // Maths leave -> pending HOD; creator cannot approve; HOD approves -> Owner.
        $this->actingAs($maths)->post("/t/{$tenant->slug}/my-staff/leave", [
            'type' => 'casual', 'from_date' => '2026-12-20', 'to_date' => '2026-12-20',
            'reason' => 'Family'])->assertRedirect();
        $leave = DB::table('staff_leave_requests')->where('staff_member_id',$staff['SES020']->id)->first();
        $this->assertSame('pending_hod', $leave->status);
        $this->assertSame($staff['SES001']->id, (int) $leave->hod_staff_member_id);
        $this->actingAs($creator)->post("/t/{$tenant->slug}/staff/leave/{$leave->id}/review",
            ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($owner)->post("/t/{$tenant->slug}/staff/leave/{$leave->id}/review",
            ['decision' => 'approved'])->assertRedirect(); // Owner can act at HOD stage too
        // Reset to HOD stage to prove the normal chain.
        DB::table('staff_leave_requests')->where('id',$leave->id)
            ->update(['status' => 'pending_hod']);
        DB::table('staff_attendance')->where('staff_member_id',$staff['SES020']->id)->delete();
        $this->actingAs($hod)->get("/t/{$tenant->slug}/staff/leave")->assertOk()
            ->assertSee('Pending HOD approval')->assertSee('SES020');
        $this->actingAs($hod)->post("/t/{$tenant->slug}/staff/leave/{$leave->id}/review",
            ['decision' => 'approved', 'review_note' => 'HOD ok'])->assertRedirect();
        $leave = DB::table('staff_leave_requests')->find($leave->id);
        $this->assertSame('pending_owner', $leave->status);
        $this->assertSame('HOD ok', $leave->hod_review_note);
        $this->assertSame(0, DB::table('staff_attendance')
            ->where('staff_member_id',$staff['SES020']->id)->count()); // not reflected yet
        // HOD cannot give final approval; Owner can.
        $this->actingAs($hod)->post("/t/{$tenant->slug}/staff/leave/{$leave->id}/review",
            ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($owner)->post("/t/{$tenant->slug}/staff/leave/{$leave->id}/review",
            ['decision' => 'approved'])->assertRedirect();
        $this->assertSame('approved', DB::table('staff_leave_requests')->find($leave->id)->status);
        $this->assertSame('leave', DB::table('staff_attendance')
            ->where('staff_member_id',$staff['SES020']->id)
            ->where('attendance_date','2026-12-20')->value('status'));

        // HOD reject stops the chain.
        $this->actingAs($maths)->post("/t/{$tenant->slug}/my-staff/leave", [
            'type' => 'sick', 'from_date' => '2026-12-21', 'to_date' => '2026-12-21'])
            ->assertRedirect();
        $sick = DB::table('staff_leave_requests')->where('type','sick')->first();
        $this->actingAs($hod)->post("/t/{$tenant->slug}/staff/leave/{$sick->id}/review",
            ['decision' => 'rejected', 'review_note' => 'Exam duty'])->assertRedirect();
        $sick = DB::table('staff_leave_requests')->find($sick->id);
        $this->assertSame('rejected', $sick->status);
        $this->assertSame('hod', $sick->rejected_stage);

        // No HOD department -> straight to Owner; Administrator approves any stage.
        $this->actingAs($sports)->post("/t/{$tenant->slug}/my-staff/leave", [
            'type' => 'earned', 'from_date' => '2026-12-22', 'to_date' => '2026-12-22'])
            ->assertRedirect();
        $earned = DB::table('staff_leave_requests')->where('type','earned')->first();
        $this->assertSame('pending_owner', $earned->status);
        $this->actingAs($administrator)->post("/t/{$tenant->slug}/staff/leave/{$earned->id}/review",
            ['decision' => 'approved'])->assertRedirect();
        $this->assertSame('approved', DB::table('staff_leave_requests')->find($earned->id)->status);

        // Administrator all powers: directory, roles, schedule; cannot remove Owner.
        $this->actingAs($administrator)->get("/t/{$tenant->slug}/staff")->assertOk()
            ->assertSee('Departments')->assertSee('Attendance %');
        $this->actingAs($administrator)->get("/t/{$tenant->slug}/staff/work-reports")->assertOk();
        $this->actingAs($administrator)->post("/t/{$tenant->slug}/staff/{$staff['SES008']->id}/roles", [
            'is_schedule_creator' => 1, 'is_administrator' => 0])->assertForbidden();
        $this->assertSame(1, (int) DB::table('staff_members')
            ->where('emp_id','SES008')->value('is_owner'));
        // Creator non-owner: schedule edit yes, staff directory/leave approval no.
        $this->actingAs($creator)->get("/t/{$tenant->slug}/schedule")->assertOk()
            ->assertSee('Click-to-edit builder');
        $this->actingAs($creator)->get("/t/{$tenant->slug}/staff")->assertForbidden();
        $this->actingAs($creator)->get("/t/{$tenant->slug}/staff/work-reports")->assertForbidden();
        // HOD scoped work reports/attendance.
        $this->actingAs($hod)->get("/t/{$tenant->slug}/staff/work-reports")->assertOk()
            ->assertSee('SES020')->assertDontSee('SES021');
        $this->actingAs($hod)->get("/t/{$tenant->slug}/staff/attendance")->assertOk()
            ->assertSee('HOD view')->assertDontSee('SES021');
    }

    public function test_owner_inbox_all_reports_missing_alerts_and_dashboard(): void
    {
        [$tenant, $admin, $staff] = $this->setupAll();
        Artisan::call('staff:assign-roles', ['tenant' => 'simplify']);
        $owner = $this->user($staff['SES008']);
        $administrator = $this->user($staff['SES013']);
        $maths = $this->user($staff['SES020']);
        $today = now('Asia/Kolkata')->toDateString();

        $this->actingAs($maths)->post("/t/{$tenant->slug}/my-staff/work-report", [
            'report_date' => $today, 'work_done' => 'Maths revision done'])->assertRedirect();
        // Owner + Administrator inbox got the report; submitter did not.
        foreach (['SES008','SES013'] as $emp) {
            $this->assertDatabaseHas('staff_notifications', [
                'recipient_staff_member_id' => $staff[$emp]->id,
                'type' => 'work_report_submitted']);
        }
        $this->assertSame(0, DB::table('staff_notifications')
            ->where('recipient_staff_member_id', $staff['SES020']->id)
            ->where('type','work_report_submitted')->count());
        // Edit does not duplicate the inbox item.
        $this->actingAs($maths)->post("/t/{$tenant->slug}/my-staff/work-report", [
            'report_date' => $today, 'work_done' => 'Maths revision + doubt session'])
            ->assertRedirect();
        $this->assertSame(1, DB::table('staff_notifications')
            ->where('recipient_staff_member_id', $staff['SES008']->id)
            ->where('type','work_report_submitted')->count());

        // Owner dashboard: all submitted/missing + missing alert generated.
        $this->actingAs($owner)->get("/t/{$tenant->slug}/my-staff")->assertOk()
            ->assertSee('Owner dashboard')->assertSee('Maths revision')
            ->assertSee('Missing today')->assertSee('SES021')
            ->assertSee('Inbox');
        $this->assertDatabaseHas('staff_notifications', [
            'recipient_staff_member_id' => $staff['SES008']->id,
            'type' => 'missing_work_reports']);
        $this->assertDatabaseHas('staff_notifications', [
            'recipient_staff_member_id' => $staff['SES001']->id,
            'type' => 'missing_work_reports_hod']);
        $this->actingAs($administrator)->get("/t/{$tenant->slug}/my-staff")->assertOk()
            ->assertSee('Administrator dashboard')->assertSee('Maths revision');
        // Leave calendar + queues render for Owner.
        $this->actingAs($owner)->get("/t/{$tenant->slug}/staff/leave")->assertOk()
            ->assertSee('Leave calendar')->assertSee('Pending Owner approval');
    }
}
