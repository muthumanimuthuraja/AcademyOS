<?php

namespace Tests\Feature;

use App\Models\TeamMessage;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TeamChannelTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_faculty_can_post_and_open_a_thread_once(): void
    {
        [$tenant, $faculty] = $this->workspace('pilot', 'faculty');
        $url = route('tenant.team.index', [$tenant, 'teaching']);
        $message = ['body' => 'Synthetic class update', 'request_id' => (string) Str::uuid()];

        $this->actingAs($faculty)->post($url, $message)->assertRedirect($url);
        $this->post($url, $message)->assertRedirect($url);
        $this->assertDatabaseCount('team_messages', 1);

        $topic = TeamMessage::sole();
        $thread = route('tenant.team.thread', [$tenant, 'teaching', $topic]);
        $this->post($url, ['body' => '<b>Fictional reply</b>', 'request_id' => (string) Str::uuid(), 'parent_id' => $topic->id])
            ->assertRedirect($thread);
        $this->get($thread)->assertOk()->assertSee('Synthetic class update')->assertSee('<b>Fictional reply</b>')
            ->assertDontSee('<b>Fictional reply</b>', false);
        $this->get($url)->assertOk()->assertSee('1 reply')->assertDontSee('Fictional reply');
        $this->get(route('tenant.team.thread', [$tenant, 'exams', $topic]))->assertNotFound();
    }

    public function test_students_and_staff_from_another_institution_cannot_read_or_join_threads(): void
    {
        [$tenant, $faculty] = $this->workspace('pilot', 'teacher');
        [$other, $otherFaculty] = $this->workspace('other', 'teacher');
        $url = route('tenant.team.index', [$tenant, 'general']);
        $message = ['body' => 'Synthetic staff update', 'request_id' => (string) Str::uuid()];
        $this->actingAs($faculty)->post($url, $message)->assertRedirect($url);
        $thread = TeamMessage::sole();

        $otherUrl = route('tenant.team.index', [$other, 'general']);
        $this->actingAs($otherFaculty)->get($url)->assertForbidden();
        $this->get($otherUrl)->assertOk()->assertDontSee('Synthetic staff update');
        $this->post($otherUrl, $message + ['parent_id' => $thread->id])->assertNotFound();

        $student = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $student->id, 'role' => 'student']);
        $this->actingAs($student)->get($url)->assertForbidden();
        $this->post($url, $message)->assertForbidden();
        $this->assertDatabaseCount('team_messages', 1);
    }

    private function workspace(string $slug, string $role): array
    {
        $tenant = Tenant::create(['name' => ucfirst($slug), 'slug' => $slug, 'type' => 'school']);
        $user = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => $role]);

        return [$tenant, $user];
    }
}
