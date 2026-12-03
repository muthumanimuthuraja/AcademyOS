<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspacePortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_portal_buttons_return_to_the_selected_workspace_after_sign_in(): void
    {
        $user = User::factory()->create(['password' => 'sample-password']);
        $this->membership($user, 'Sample School', 'school', 'faculty');

        $home = $this->get('/')->assertOk();
        $home->assertSee('Explore the student journey')->assertSee(route('demo', ['section' => 'admissions']));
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
            ->assertSee('no active assignments')->assertDontSee('Sample Institute');
        $this->get(route('tenant.dashboard', $school))->assertOk()->assertDontSee('Quick actions');
        $this->get(route('tenant.dashboard', $institute))->assertOk()
            ->assertSee('Quick actions')->assertSee('NEET paper builder')
            ->assertSee(route('tenant.exam-registrations.index', $institute));
    }

    private function membership(User $user, string $name, string $type, string $role): Tenant
    {
        $tenant = Tenant::create(['name' => $name, 'slug' => str($name)->slug(), 'type' => $type]);
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => $role]);

        return $tenant;
    }
}
