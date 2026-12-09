<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_action_marks_every_student_across_register_pages_present(): void
    {
        $tenant = Tenant::create(['slug' => 'school', 'name' => 'School', 'type' => 'academy']);
        $owner = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $owner->id, 'role' => 'owner']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'name' => 'Class 12', 'academic_year' => '2026-2027',
        ]);
        for ($number = 1; $number <= 51; $number++) {
            DB::table('student_records')->insert([
                'academic_batch_id' => $batch, 'roll' => sprintf('%03d', $number), 'name' => "Student $number",
            ]);
        }

        $this->actingAs($owner)->post("/t/school/records/batches/$batch/attendance/all-present", [
            'date' => '2026-12-04',
        ])->assertRedirect();

        $this->assertSame(51, DB::table('daily_attendance')->where('status', 'present')->count());
    }

    public function test_owner_can_create_and_export_a_roster_without_cross_tenant_access(): void
    {
        $tenant = Tenant::create(['slug' => 'demo', 'name' => 'Demo', 'type' => 'academy']);
        $other = Tenant::create(['slug' => 'other', 'name' => 'Other', 'type' => 'academy']);
        $owner = User::factory()->create();
        foreach ([$tenant, $other] as $organization) {
            TenantMembership::create(['tenant_id' => $organization->id, 'user_id' => $owner->id, 'role' => 'owner']);
        }
        $url = '/t/demo/records';
        $this->actingAs($owner)->get($url)->assertOk();
        $this->post("$url/branches", ['code' => 'MDU', 'name' => 'Madurai'])->assertRedirect();
        $branch = $tenant->branches()->sole();
        $data = ['branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'Grade 12'];
        $this->post('/t/other/records/batches', $data)->assertNotFound();
        $this->post("$url/batches", $data)->assertRedirect();
        $batch = DB::table('academic_batches')->value('id');
        $path = "$url/batches/$batch";
        $this->post("$path/students", ['roll' => '001', 'name' => 'Demo Student'])->assertRedirect();
        $this->post("$path/students", ['roll' => '001', 'name' => '=1+1'])->assertRedirect();
        $this->assertDatabaseCount('student_records', 1);
        $this->get($path)->assertOk()->assertSee('001');
        $student = DB::table('student_records')->value('id');
        $attendance = "$path/attendance";
        $day = ['date' => '2026-11-24', 'marks' => [$student => 'present']];
        $this->get($attendance.'?date=2026-11-24')->assertOk()->assertSee('Register for 2026-11-24');
        $this->post($attendance, $day)->assertRedirect();
        $this->post($attendance, array_replace($day, ['marks' => [$student => 'late']]))->assertRedirect();
        $this->assertDatabaseCount('daily_attendance', 1);
        $this->assertDatabaseHas('daily_attendance', ['student_record_id' => $student, 'status' => 'late', 'marked_by' => $owner->id]);
        $this->post($attendance, array_replace($day, ['marks' => [$student + 1 => 'absent']]))->assertSessionHasErrors('marks');
        $this->post("/t/other/records/batches/$batch/attendance", $day)->assertNotFound();
        $csv = $this->get("$path/roster")->assertOk()->assertDownload('batch-roster.csv');
        $this->assertSame("001,'=1+1\n", $csv->streamedContent());
        $admissions = "$path/admissions";
        $this->get($admissions)->assertOk();
        $this->post($admissions, ['applicant' => 'New Applicant', 'reference' => 'AD-001'])->assertRedirect();
        $application = DB::table('admission_applications')->value('id');
        $enroll = "$admissions/$application/enroll";
        $this->post($enroll, ['roll' => '001'])->assertSessionHasErrors('roll');
        $this->assertDatabaseHas('admission_applications', ['id' => $application, 'student_record_id' => null]);
        $this->post("/t/other/records/batches/$batch/admissions/$application/enroll", ['roll' => '002'])->assertNotFound();
        $this->post($enroll, ['roll' => '002'])->assertRedirect();
        $this->post($enroll, ['roll' => '003'])->assertRedirect();
        $this->assertDatabaseCount('student_records', 2);
        $this->assertDatabaseHas('student_records', ['academic_batch_id' => $batch, 'roll' => '002', 'name' => 'New Applicant']);
        $this->get($attendance)->assertSee('New Applicant');
        $this->get("/t/other/records/batches/$batch/roster")->assertNotFound();
    }
    public function test_monthly_attendance_reports_filter_and_export_only_the_selected_batch(): void
    {
        $tenant = Tenant::create(['slug' => 'demo', 'name' => 'Demo', 'type' => 'academy']);
        $other = Tenant::create(['slug' => 'other', 'name' => 'Other', 'type' => 'academy']);
        $owner = User::factory()->create();
        $faculty = User::factory()->create();
        foreach ([$tenant, $other] as $organization) {
            TenantMembership::create(['tenant_id' => $organization->id, 'user_id' => $owner->id, 'role' => 'owner']);
        }
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $faculty->id, 'role' => 'faculty']);
        $branch = $tenant->branches()->create(['code' => 'HQ', 'name' => 'Main branch']);
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'name' => 'Grade 12', 'academic_year' => '2026-2027',
        ]);
        $student = DB::table('student_records')->insertGetId([
            'academic_batch_id' => $batch, 'roll' => '001', 'name' => '=Sample Student',
        ]);
        DB::table('student_records')->insert([
            'academic_batch_id' => $batch, 'roll' => '002', 'name' => 'Unmarked Student',
        ]);
        foreach (['2026-11-01' => 'present', '2026-11-02' => 'absent', '2026-11-03' => 'late',
            '2026-11-04' => 'excused', '2026-12-01' => 'absent'] as $date => $status) {
            DB::table('daily_attendance')->insert([
                'student_record_id' => $student, 'attendance_date' => $date, 'status' => $status,
            ]);
        }

        $report = "/t/demo/records/batches/$batch/attendance/report";
        $this->actingAs($owner)->get($report.'?month=2026-11')->assertOk()
            ->assertSee('4 days with recorded attendance')->assertSee('66.7%')->assertSee('Unmarked Student')
            ->assertSee("/attendance?date=2026-11-02")->assertDontSee('2026-12-01');
        $this->get($report.'?month=2026-11&students=absences')->assertOk()->assertDontSee('Unmarked Student');
        $csv = $this->get($report.'?month=2026-11&students=absences&format=csv')->assertOk()->assertDownload('attendance-2026-11.csv');
        $content = $csv->streamedContent();
        $this->assertStringContainsString("001,\"'=Sample Student\",1,1,1,1,66.7", $content);
        $this->assertStringNotContainsString('Unmarked Student', $content);
        $this->get($report.'?month=2026-10')->assertOk()->assertSee('No attendance has been recorded for this month.');
        $this->getJson($report.'?month=2026-13')->assertUnprocessable()->assertJsonValidationErrors('month');
        $this->get("/t/other/records/batches/$batch/attendance/report?format=csv")->assertNotFound();
        $this->actingAs($faculty)->get($report.'?format=csv')->assertForbidden();
    }

    public function test_records_grid_shows_only_a_batches_without_deleting_data(): void
    {
        $tenant = Tenant::create(['slug' => 'demo', 'name' => 'Demo', 'type' => 'academy']);
        $owner = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $owner->id, 'role' => 'owner']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        foreach (['A - JEE(2026-27)', 'A - NEET(2026-27)', 'CVM-JEE-(2026-2027)', '10 F (2026-2027)'] as $name) {
            DB::table('academic_batches')->insert([
                'branch_id' => $branch->id, 'name' => $name, 'academic_year' => '2026-2027',
            ]);
        }
        $this->actingAs($owner)->get('/t/demo/records')->assertOk()
            ->assertSee('A - JEE(2026-27)')->assertSee('A - NEET(2026-27)')
            ->assertDontSee('CVM-JEE')->assertDontSee('10 F (2026-2027)');
        $this->assertDatabaseCount('academic_batches', 4);
    }
}
