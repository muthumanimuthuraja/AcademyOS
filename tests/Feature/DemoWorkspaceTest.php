<?php

namespace Tests\Feature;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_reopen_an_isolated_demo_with_working_sample_reports(): void
    {
        $owner = User::factory()->create();
        $tenant = Tenant::create(['slug' => 'real', 'name' => 'Real institution', 'type' => 'academy']);
        $tenant->memberships()->create(['user_id' => $owner->id, 'role' => 'owner']);
        $route = route('tenant.demo-workspace.store', $tenant);

        $this->actingAs($owner)->get(route('tenant.dashboard', $tenant))->assertOk()->assertSee('Open demo workspace');
        $redirect = $this->post($route)->assertRedirect();
        $demo = Tenant::where('name', 'Demo Institution')->sole();
        $redirect->assertRedirect(route('tenant.dashboard', $demo));
        $this->get(route('tenant.dashboard', $demo))->assertOk()->assertSee('Demo Main Campus')->assertSee('Open sample student reports');
        $this->post($route)->assertRedirect(route('tenant.dashboard', $demo));
        $this->assertDatabaseCount('tenants', 2);
        $this->assertDatabaseCount('student_records', 8);
        $this->assertDatabaseCount('exam_registrations', 12);
        $this->assertDatabaseCount('faculty_work_logs', 1);
        $this->assertDatabaseCount('team_messages', 3);
        $this->assertDatabaseCount('exam_result_publications', 3);
        $this->assertSame(0, $tenant->branches()->count());
        $this->assertSame(0, ExamRun::where('tenant_id', $tenant->id)->count());

        $batch = DB::table('academic_batches')->where('name', 'Demo NEET Grade 12')->value('id');
        $this->get(route('tenant.records.attendance.report', [$demo, $batch]))->assertOk()->assertSee('Demo Learner A');
        $this->get(route('tenant.records.admissions', [$demo, $batch]))->assertOk()->assertSee('Demo Applicant F');
        $this->get(route('tenant.exams.paper.index', $demo))->assertOk()->assertSee('Demo NEET Practice Paper');
        $this->get(route('tenant.exams.omr.index', [$demo, 'sample' => 1]))->assertOk()->assertSee('Unclear B');
        $this->get(route('student.results.progress'))->assertOk()->assertSee('Demo NEET Mock 2')->assertSee('Rework incorrect answers');
        $this->get(route('jee.index'))->assertOk()->assertSee('DEMO · JEE Main Practice · Class 12 · 75 questions');
        $written = ExamRun::where('tenant_id', $demo->id)->where('title', 'Demo Written Review')->sole();
        $this->get(route('tenant.exams.written.show', [$demo, $written->id]))->assertOk()->assertSee('Demo Written Review');

        $faculty = User::factory()->create();
        $tenant->memberships()->create(['user_id' => $faculty->id, 'role' => 'faculty']);
        $this->actingAs($faculty)->post($route)->assertForbidden();
        $this->get(route('tenant.dashboard', $demo))->assertForbidden();
        $this->get(route('student.results.index'))->assertOk()->assertDontSee('Demo NEET Mock 2');
    }
    public function test_staging_can_archive_generated_demos_without_touching_real_tenants(): void
    {
        $owner = User::factory()->create();
        $demo = Tenant::create(['slug' => 'demo-workspace-'.$owner->id, 'name' => 'Demo Institution', 'type' => 'academy', 'status' => 'active']);
        $demo->branches()->create(['code' => 'DEMO-MAIN', 'name' => 'Demo Main Campus']);
        $demo->memberships()->create(['user_id' => $owner->id, 'role' => 'owner']);
        $real = Tenant::create(['slug' => 'real-academy', 'name' => 'Demo Institution', 'type' => 'academy', 'status' => 'active']);

        $this->artisan('academyos:archive-demo-workspaces')->assertSuccessful();
        $this->assertSame('active', $demo->fresh()->status);
        $this->artisan('academyos:archive-demo-workspaces --apply')->assertExitCode(1);

        config(['academy.demo_enabled' => false]);
        $this->app->instance('env', 'staging');
        $this->get('/')->assertOk()->assertDontSee('Try the exam demo');
        $this->get('/demo')->assertNotFound();
        $this->artisan('academyos:archive-demo-workspaces --apply')->assertSuccessful();
        $this->assertSame('suspended', $demo->fresh()->status);
        $this->assertSame('active', $real->fresh()->status);
        $this->actingAs($owner)->get(route('tenant.dashboard', $demo))->assertNotFound();
    }

}
