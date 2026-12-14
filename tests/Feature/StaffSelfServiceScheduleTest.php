<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Staff self-service, work reports, schedule builder. Fake staff only. */
class StaffSelfServiceScheduleTest extends TestCase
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
        $mkStaff = function (string $emp, string $name, string $dept) use ($tenant, $admin) {
            $id = DB::table('staff_members')->insertGetId(['tenant_id' => $tenant->id,
                'emp_id' => $emp, 'name' => $name, 'designation' => 'Teacher',
                'department' => $dept, 'status' => 'active',
                'created_at' => now(), 'updated_at' => now()]);
            // Create/link login through the real admin action.
            $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/{$id}/create-login")->assertRedirect();
            return DB::table('staff_members')->find($id);
        };
        $a = $mkStaff('EMP930', 'Fake Staff Alpha', 'Physics');
        $b = $mkStaff('EMP931', 'Fake Staff Beta', 'Chemistry');
        $c = $mkStaff('EMP932', 'Fake Staff Gamma', 'Admin');
        return [$tenant, $admin, $student, $faculty, $a, $b, $c];
    }

    public function test_my_staff_report_leave_attendance_own_only(): void
    {
        [$tenant, $admin, $student, $faculty, $a, $b] = $this->setupAll();
        $userA = User::findOrFail($a->user_id);
        $today = now('Asia/Kolkata')->toDateString();

        $this->actingAs($userA)->get("/t/{$tenant->slug}/my-staff")->assertOk()
            ->assertSee('Fake Staff Alpha')->assertSee('not submitted yet')
            ->assertDontSee('Fake Staff Beta');
        // Submit + edit own report (one per date).
        $this->actingAs($userA)->post("/t/{$tenant->slug}/my-staff/work-report", [
            'report_date' => $today, 'work_done' => 'Taught rotational mechanics',
            'classes_count' => 3, 'class_topics' => 'Torque', 'students_handled' => 60,
            'proofreading_exam' => 'JEE GT-11', 'proofreading_questions' => 10,
            'tomorrow_plan' => 'Revision test'])->assertRedirect();
        $this->actingAs($userA)->post("/t/{$tenant->slug}/my-staff/work-report", [
            'report_date' => $today, 'work_done' => 'Taught rotational mechanics + doubt session'])
            ->assertRedirect();
        $this->assertSame(1, DB::table('staff_work_reports')->where('staff_member_id',$a->id)->count());
        $this->assertStringContainsString('doubt session',
            DB::table('staff_work_reports')->where('staff_member_id',$a->id)->value('work_done'));
        $this->actingAs($userA)->post("/t/{$tenant->slug}/my-staff/work-report", [
            'report_date' => $today, 'work_done' => ''])->assertSessionHasErrors('work_done');

        // Own leave + permission apply; admin approves.
        $this->actingAs($userA)->post("/t/{$tenant->slug}/my-staff/leave", [
            'type' => 'casual', 'from_date' => '2026-12-20', 'to_date' => '2026-12-21',
            'reason' => 'Family'])->assertRedirect();
        $this->actingAs($userA)->post("/t/{$tenant->slug}/my-staff/leave", [
            'type' => 'permission', 'permission_date' => '2026-12-22',
            'permission_hours' => 2, 'reason' => 'Bank'])->assertRedirect();
        $this->assertSame(2, DB::table('staff_leave_requests')
            ->where('staff_member_id',$a->id)->where('status','pending_owner')->count());
        $leave = DB::table('staff_leave_requests')->where('type','casual')->first();
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/leave/{$leave->id}/review",
            ['decision' => 'approved'])->assertRedirect();
        $this->actingAs($userA)->get("/t/{$tenant->slug}/my-staff")->assertOk()
            ->assertSee('Approved')->assertSee('Casual: 2');

        // Check in/out today.
        $this->actingAs($userA)->post("/t/{$tenant->slug}/my-staff/attendance",
            ['action' => 'check_in'])->assertRedirect();
        $row = DB::table('staff_attendance')->where('staff_member_id',$a->id)
            ->where('attendance_date',$today)->first();
        $this->assertSame('present', $row->status);
        $this->assertNotNull($row->check_in);
        $this->actingAs($userA)->post("/t/{$tenant->slug}/my-staff/attendance",
            ['action' => 'check_out'])->assertRedirect();
        $this->assertNotNull(DB::table('staff_attendance')->where('staff_member_id',$a->id)
            ->where('attendance_date',$today)->value('check_out'));

        // Others cannot use My Staff; staff cannot use admin pages.
        foreach ([$student, $faculty] as $user) {
            $this->actingAs($user)->get("/t/{$tenant->slug}/my-staff")->assertForbidden();
            $this->actingAs($user)->post("/t/{$tenant->slug}/my-staff/work-report",
                ['report_date' => $today, 'work_done' => 'x'])->assertForbidden();
        }
        $this->actingAs($userA)->get("/t/{$tenant->slug}/staff")->assertForbidden();
        $this->actingAs($userA)->get("/t/{$tenant->slug}/staff/work-reports")->assertForbidden();
        // Non-proofreader staff: no exam lobby access.
        $this->actingAs($userA)->get('/jee')->assertForbidden();
    }

    public function test_admin_work_reports_submitted_missing_export_proofread_count(): void
    {
        [$tenant, $admin, , , $a, $b] = $this->setupAll();
        $today = now('Asia/Kolkata')->toDateString();
        DB::table('staff_work_reports')->insert(['tenant_id' => $tenant->id,
            'staff_member_id' => $a->id, 'report_date' => $today,
            'work_done' => 'Alpha work', 'submitted_at' => now(),
            'created_at' => now(), 'updated_at' => now()]);
        DB::table('mock_question_proofreads')->insert([
            ['tenant_id' => $tenant->id, 'track' => 'jee', 'mock_id' => 8,
             'question_number' => 1, 'faculty_user_id' => $a->user_id,
             'done_at' => $today.' 10:00:00', 'created_at' => now(), 'updated_at' => now()],
            ['tenant_id' => $tenant->id, 'track' => 'jee', 'mock_id' => 8,
             'question_number' => 2, 'faculty_user_id' => $a->user_id,
             'done_at' => $today.' 10:05:00', 'created_at' => now(), 'updated_at' => now()]]);
        $this->actingAs($admin)->get("/t/{$tenant->slug}/staff/work-reports?date={$today}")
            ->assertOk()->assertSee('Submitted 1 / 3')->assertSee('Alpha work')
            ->assertSee('Not submitted')->assertSee('Fake Staff Beta')
            ->assertSee('System proofread count: 2');
        $this->actingAs($admin)->get("/t/{$tenant->slug}/staff/work-reports?date={$today}&department=Chemistry")
            ->assertOk()->assertSee('Submitted 0 / 1')->assertDontSee('Alpha work');
        $export = $this->actingAs($admin)->get(
            "/t/{$tenant->slug}/staff/work-reports.xlsx?from={$today}&to={$today}");
        $export->assertOk();
        $this->assertStringContainsString('staff-work-reports.xlsx',
            $export->headers->get('Content-Disposition'));
    }

    public function test_schedule_creators_multiple_publish_view_copy_previous(): void
    {
        [$tenant, $admin, $student, $faculty, $a, $b, $c] = $this->setupAll();
        $userA = User::findOrFail($a->user_id);
        $userB = User::findOrFail($b->user_id);
        $today = now('Asia/Kolkata')->toDateString();
        $tomorrow = now('Asia/Kolkata')->addDay()->toDateString();

        // Admin assigns multiple creators (no max-2 limit).
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/schedule-creators",
            ['staff_ids' => [$a->id, $b->id, $c->id]])->assertRedirect();
        $this->assertSame(3, DB::table('staff_members')->where('is_schedule_creator',true)->count());
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/schedule-creators",
            ['staff_ids' => [$a->id]])->assertRedirect();
        $this->assertSame(1, (int) DB::table('staff_members')->find($a->id)->is_schedule_creator);
        // Non-admin cannot assign.
        $this->actingAs($userB)->post("/t/{$tenant->slug}/staff/schedule-creators",
            ['staff_ids' => [$b->id]])->assertForbidden();

        $data = ['sections' => [[
            'title' => 'Senior Classes Timetable', 'type' => 'blocks',
            'columns' => ['8:00–8:40','8:40–9:20'],
            'rows' => [['label' => 'Class 12', 'cells' => [[
                'text' => 'Physics', 'teachers' => [$a->id], 'teacher_text' => '',
                'color' => '#dbeafe', 'colspan' => 2]]]]]]];
        // Non-creator cannot save; creator saves draft then publishes.
        $this->actingAs($userB)->post("/t/{$tenant->slug}/schedule/save", [
            'schedule_date' => $today, 'status' => 'published',
            'data_json' => json_encode($data)])->assertForbidden();
        $this->actingAs($userA)->post("/t/{$tenant->slug}/schedule/save", [
            'schedule_date' => $today, 'title' => 'Daily Schedule', 'quote' => 'Keep going.',
            'status' => 'draft', 'data_json' => json_encode($data)])->assertRedirect();
        // Draft hidden from non-creator, visible to creator.
        $this->actingAs($userB)->get("/t/{$tenant->slug}/schedule?date={$today}")
            ->assertOk()->assertSee('not published yet')->assertDontSee('Physics');
        $this->actingAs($userA)->get("/t/{$tenant->slug}/schedule?date={$today}")
            ->assertOk()->assertSee('Click-to-edit builder')->assertSee('Physics');
        $this->actingAs($userA)->post("/t/{$tenant->slug}/schedule/save", [
            'schedule_date' => $today, 'title' => 'Daily Schedule', 'quote' => 'Keep going.',
            'status' => 'published', 'data_json' => json_encode($data)])->assertRedirect();
        $day = DB::table('schedule_days')->where('schedule_date',$today)->first();
        $this->assertSame('published', $day->status);
        $this->assertSame(2, (int) $day->version);
        $this->assertSame(2, DB::table('schedule_day_versions')
            ->where('schedule_day_id',$day->id)->count());
        // Published: non-creator views, own classes highlighted/listed, WhatsApp link.
        $this->actingAs($userB)->get("/t/{$tenant->slug}/schedule?date={$today}")
            ->assertOk()->assertSee('Physics')->assertSee('View only')
            ->assertSee('wa.me')->assertDontSee('Click-to-edit builder');
        $this->actingAs($userA)->get("/t/{$tenant->slug}/my-staff")->assertOk()
            ->assertSee('My classes today')->assertSee('Physics');
        // Student + unlinked faculty cannot view schedule.
        $this->actingAs($student)->get("/t/{$tenant->slug}/schedule")->assertForbidden();
        $this->actingAs($faculty)->get("/t/{$tenant->slug}/schedule")->assertForbidden();

        // Copy previous day to tomorrow as draft.
        $this->actingAs($userA)->post("/t/{$tenant->slug}/schedule/copy-previous",
            ['schedule_date' => $tomorrow])->assertRedirect();
        $copy = DB::table('schedule_days')->where('schedule_date',$tomorrow)->first();
        $this->assertSame('draft', $copy->status);
        $this->assertStringContainsString('Physics', $copy->data);
        // Copy again without replace warns and does not overwrite version.
        $this->actingAs($userA)->post("/t/{$tenant->slug}/schedule/copy-previous",
            ['schedule_date' => $tomorrow])
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'already exists'));
        $this->assertSame(1, (int) DB::table('schedule_days')
            ->where('schedule_date',$tomorrow)->value('version'));
    }
}
