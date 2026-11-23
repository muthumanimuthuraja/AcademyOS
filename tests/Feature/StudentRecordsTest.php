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
        $csv = $this->get("$path/roster")->assertOk()->assertDownload('batch-roster.csv');
        $this->assertSame("001,'=1+1\n", $csv->streamedContent());
        $this->get("/t/other/records/batches/$batch/roster")->assertNotFound();
    }
}
