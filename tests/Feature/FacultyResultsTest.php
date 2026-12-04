<?php

namespace Tests\Feature;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FacultyResultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_faculty_only_sees_results_from_assigned_branches(): void
    {
        $tenant = Tenant::create(['slug' => 'school', 'name' => 'School', 'type' => 'school']);
        $faculty = User::factory()->create();
        $membership = TenantMembership::create([
            'tenant_id' => $tenant->id, 'user_id' => $faculty->id, 'role' => 'faculty',
        ]);

        $runs = [];
        foreach (['A', 'B'] as $code) {
            $branch = DB::table('branches')->insertGetId([
                'tenant_id' => $tenant->id, 'code' => $code, 'name' => "Campus $code", 'active' => true,
            ]);
            $batch = DB::table('academic_batches')->insertGetId([
                'branch_id' => $branch, 'name' => 'Class 12', 'academic_year' => '2026-2027',
            ]);
            if ($code === 'A') {
                DB::table('branch_memberships')->insert([
                    'tenant_id' => $tenant->id, 'branch_id' => $branch,
                    'tenant_membership_id' => $membership->id,
                ]);
            }
            $runs[$code] = ExamRun::create([
                'tenant_id' => $tenant->id, 'title' => "Result $code", 'batch' => 'Class 12',
                'fingerprint' => str_repeat(strtolower($code), 64),
                'report' => ['academic_batch_id' => $batch, 'students' => []],
            ]);
        }

        $this->actingAs($faculty)->get('/t/school/faculty-results')
            ->assertOk()->assertSee('Result A')->assertDontSee('Result B');
        $this->get('/t/school/exams/'.$runs['B']->id)->assertForbidden();
        $this->get('/t/school/exams/'.$runs['B']->id.'/students/0')->assertForbidden();
    }
}
