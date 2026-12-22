<?php

namespace Tests\Feature;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkspacePortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_portal_buttons_return_to_the_selected_workspace_after_sign_in(): void
    {
        $user = User::factory()->create(['password' => 'sample-password']);
        $this->membership($user, 'Sample School', 'school', 'faculty');

        $home = $this->get('/')->assertOk();
        $home->assertSee('Mock Tests')->assertDontSee('Try the exam demo');
        foreach (['school', 'institute', 'admin', 'faculty', 'student'] as $portal) {
            $home->assertSee(route('dashboard', ['portal' => $portal]));
        }

        $target = route('dashboard', ['portal' => 'faculty']);
        $this->get($target)->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'sample-password'])
            ->assertRedirect($target);
        $this->get($target)->assertOk()->assertSee('Faculty workspaces')->assertSee('Sample School');
    }

    public function test_portal_selection_filters_existing_memberships_without_changing_permissions(): void
    {
        $user = User::factory()->create();
        $school = $this->membership($user, 'Sample School', 'school', 'teacher');
        $institute = $this->membership($user, 'Sample Institute', 'academy', 'owner');

        $this->actingAs($user)->get('/dashboard?portal=institute')->assertOk()
            ->assertSee('Sample Institute')->assertDontSee('Sample School');
        $this->get('/dashboard?portal=student')->assertOk()
            ->assertSee('Sample Institute')->assertDontSee('My exam results')->assertDontSee('JEE and NEET mock tests');
        $this->get(route('tenant.dashboard', $school))->assertOk()->assertDontSee('Quick actions')->assertDontSee('Set up your institution');
        $this->get(route('tenant.dashboard', $institute))->assertOk()
            ->assertSee('Quick actions')->assertSee('NEET paper builder')
            ->assertDontSee(route('tenant.exam-registrations.index', $institute));
    }

    public function test_institution_setup_progress_follows_real_batch_activity(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->membership($owner, 'New School', 'school', 'owner');
        $records = route('tenant.records.index', $tenant);
        $overview = route('tenant.dashboard', $tenant);
        $this->actingAs($owner)->get($overview)->assertOk()
            ->assertSee('0 of 5 steps complete')->assertSee($records.'#add-branch');

        $this->post($records.'/branches', ['code' => 'HQ', 'name' => 'Main campus'])->assertRedirect();
        $this->get($overview)->assertSee('1 of 5 steps complete');
        $this->post($records.'/batches', [
            'branch_id' => $tenant->branches()->sole()->id, 'name' => 'Grade 12', 'academic_year' => '2026-2027',
        ])->assertRedirect();
        $batch = DB::table('academic_batches')->value('id');
        $batchUrl = route('tenant.records.show', [$tenant, $batch]);
        $this->get($overview)->assertSee('2 of 5 steps complete')->assertSee($batchUrl.'#add-student');

        $this->post($batchUrl.'/students', ['roll' => '001', 'name' => 'Sample Student'])->assertRedirect();
        $this->get($overview)->assertSee('3 of 5 steps complete')->assertSee($batchUrl.'/attendance');
        $this->post($batchUrl.'/attendance', [
            'date' => '2026-12-01', 'marks' => [DB::table('student_records')->value('id') => 'present'],
        ])->assertRedirect();
        $this->get($overview)->assertSee('4 of 5 steps complete');

        $other = $this->membership($owner, 'Other School', 'school', 'owner');
        ExamRun::create([
            'tenant_id' => $other->id, 'title' => 'Mock', 'batch' => 'Grade 12',
            'fingerprint' => hash('sha256', 'mock'), 'report' => [],
        ]);
        $this->get($overview)->assertSee('4 of 5 steps complete');
        ExamRun::create([
            'tenant_id' => $tenant->id, 'title' => 'Mock', 'batch' => 'Grade 12',
            'fingerprint' => hash('sha256', 'mock'), 'report' => [],
        ]);
        $this->get($overview)->assertDontSee('Set up your institution')->assertSee('Quick actions');
    }

    public function test_student_workspace_hides_staff_navigation_and_demo_institution(): void
    {
        $user = User::factory()->create();
        $student = $this->membership($user, 'Student Academy', 'academy', 'student');
        $demo = $this->membership($user, 'Demo Institution', 'academy', 'owner');
        $demo->update(['slug' => 'demo-workspace-1']);
        $this->actingAs($user)->get('/dashboard?portal=student')->assertOk()
            ->assertSee('Student Academy')->assertDontSee('Demo Institution')
            ->assertDontSee('Administrator')->assertSee('My exam results');
    }

    public function test_workspace_navigation_only_offers_actions_for_the_current_role(): void
    {
        $student = User::factory()->create();
        $studentTenant = $this->membership($student, 'Student School', 'school', 'student');
        $studentPage = $this->actingAs($student)->get(route('tenant.dashboard', $studentTenant))->assertOk();
        $studentPage->assertSee('JEE and NEET mock tests')->assertSee('My results')
            ->assertDontSee('Exam registrations')->assertDontSee('Student records');

        $faculty = User::factory()->create();
        $facultyTenant = $this->membership($faculty, 'Faculty School', 'school', 'faculty');
        $facultyPage = $this->actingAs($faculty)->get(route('tenant.dashboard', $facultyTenant))->assertOk();
        $facultyPage->assertSee('Student results')->assertSee('Written reviews')
            ->assertDontSee('Exam registrations')->assertDontSee('Student records');

        $owner = User::factory()->create();
        $ownerTenant = $this->membership($owner, 'Owner School', 'school', 'owner');
        $ownerPage = $this->actingAs($owner)->get(route('tenant.dashboard', $ownerTenant))->assertOk();
        $ownerPage->assertDontSee('Exam registrations')->assertDontSee('Exam intelligence')->assertSee('JEE mocks')->assertSee('NEET mocks')->assertSee('Staff Management')
            ->assertDontSee('Written reviews');
    }

    private function membership(User $user, string $name, string $type, string $role): Tenant
    {
        $tenant = Tenant::create(['name' => $name, 'slug' => str($name)->slug(), 'type' => $type]);
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => $role]);

        return $tenant;
    }
}
