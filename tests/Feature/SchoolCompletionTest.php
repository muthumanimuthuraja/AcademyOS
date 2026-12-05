<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SchoolCompletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_owner_issues_and_revokes_a_certificate_visible_only_to_the_linked_student(): void
    {
        $school = Tenant::create(['slug' => 'school', 'name' => 'Example School', 'type' => 'school']);
        $owner = User::factory()->create();
        $student = User::factory()->create();
        $stranger = User::factory()->create();
        TenantMembership::create(['tenant_id' => $school->id, 'user_id' => $owner->id, 'role' => 'owner']);
        TenantMembership::create(['tenant_id' => $school->id, 'user_id' => $student->id, 'role' => 'student']);
        TenantMembership::create(['tenant_id' => $school->id, 'user_id' => $stranger->id, 'role' => 'student']);
        $branch = $school->branches()->create(['code' => 'MAIN', 'name' => 'Main campus']);
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'name' => 'Class 12', 'academic_year' => '2026-2027',
        ]);
        $record = DB::table('student_records')->insertGetId([
            'academic_batch_id' => $batch, 'roll' => '001', 'name' => 'Sample Student',
        ]);
        DB::table('student_account_links')->insert([
            'tenant_id' => $school->id, 'student_record_id' => $record, 'user_id' => $student->id,
            'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $url = "/t/school/records/batches/$batch/students/$record/completion";

        $this->actingAs($student)->post($url, ['completed_on' => '2026-12-05'])->assertForbidden();
        $this->actingAs($owner)->post($url, ['completed_on' => '2025-12-05'])->assertSessionHasErrors('completed_on');
        $this->post($url, ['completed_on' => '2026-12-05'])->assertRedirect();
        $this->assertDatabaseCount('school_completions', 1);
        $this->post($url, ['completed_on' => '2026-12-05'])->assertRedirect();
        $this->assertDatabaseCount('school_completions', 1);
        $certificate = DB::table('school_completions')->first();
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($student)->get('/my-certificates')->assertOk()->assertSee($certificate->certificate_number);
        $this->get('/my-certificates/'.$certificate->id)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($stranger)->get($url)->assertForbidden();
        $this->get('/my-certificates/'.$certificate->id)->assertNotFound();
        $this->actingAs($owner)->post($url.'/revoke')->assertRedirect();
        $this->get($url)->assertNotFound();
        $this->actingAs($student)->get('/my-certificates')->assertDontSee($certificate->certificate_number);
    }

    public function test_non_school_tenant_cannot_issue_school_completion_certificate(): void
    {
        $academy = Tenant::create(['slug' => 'academy', 'name' => 'Academy', 'type' => 'academy']);
        $owner = User::factory()->create();
        TenantMembership::create(['tenant_id' => $academy->id, 'user_id' => $owner->id, 'role' => 'owner']);
        $branch = $academy->branches()->create(['code' => 'MAIN', 'name' => 'Main campus']);
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'name' => 'Class 12', 'academic_year' => '2026-2027',
        ]);
        $record = DB::table('student_records')->insertGetId([
            'academic_batch_id' => $batch, 'roll' => '001', 'name' => 'Learner',
        ]);
        $this->actingAs($owner)->post("/t/academy/records/batches/$batch/students/$record/completion", [
            'completed_on' => '2026-12-05',
        ])->assertNotFound();
    }
}
