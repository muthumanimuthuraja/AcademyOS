<?php

namespace Tests\Feature;

use App\Models\FacultyWorkLog;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacultyWorkLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_previews_and_saves_one_reviewed_daily_work_update(): void
    {
        [$tenant, $owner, $branch] = $this->workspace();
        $url = '/t/faculty-pilot/faculty-work';
        $data = [
            'branch_id' => $branch->id,
            'work_date' => '2026-12-02',
            'faculty' => 'Sample Faculty',
            'subject' => 'Chemistry',
        ];

        $this->actingAs($owner)->post($url, $data + [
            'message' => "Chemistry\n12th Q&A discussion\n11 – Thermochemistry\n10: Invigilation\nOn leave next week",
        ])->assertOk()->assertSeeInOrder(['Q&amp;A discussion', 'Thermochemistry', 'Invigilation'], false)
            ->assertSee('Review lines without a grade')->assertSee('On leave next week');
        $this->assertDatabaseCount('faculty_work_logs', 0);

        $activity = [
            'grade' => 11, 'activity' => 'Teaching', 'notes' => 'Reviewed Hess’s law example',
        ];
        $this->post("$url/save", $data + ['entries' => [$activity]])->assertRedirect();
        $this->post("$url/save", $data + ['entries' => [$activity]])->assertRedirect();
        $this->assertDatabaseCount('faculty_work_logs', 1);
        $stored = FacultyWorkLog::sole();
        $this->assertCount(1, $stored->entries);
        foreach ($activity as $field => $value) {
            $this->assertSame($value, $stored->entries[0][$field]);
        }
        $this->assertEquals($tenant->id, $stored->tenant_id);
        $this->assertEquals($owner->id, $stored->recorded_by);

        $this->get("$url?date=2026-12-02&branch_id={$branch->id}")->assertOk()
            ->assertSee('Reviewed Hess’s law example')->assertDontSee('On leave next week');
        $this->get("$url?date=2026-12-01")->assertOk()->assertDontSee('Reviewed Hess’s law example');
    }

    public function test_capture_is_restricted_to_coordinators_and_their_own_branches(): void
    {
        [$tenant, $owner] = $this->workspace();
        $other = Tenant::create(['slug' => 'other', 'name' => 'Other school', 'type' => 'school']);
        $foreign = $other->branches()->create(['code' => 'OUT', 'name' => 'Other school']);
        $url = '/t/faculty-pilot/faculty-work';
        $data = [
            'branch_id' => $foreign->id, 'work_date' => '2026-12-02',
            'faculty' => 'Sample Faculty', 'subject' => 'Physics',
            'message' => '12: Invigilation',
            'entries' => [['grade' => 12, 'activity' => 'Exam duty', 'notes' => 'Invigilation']],
        ];
        $this->actingAs($owner)->post($url, $data)->assertNotFound();
        $this->post("$url/save", $data)->assertNotFound();
        $this->get("$url?branch_id={$foreign->id}")->assertNotFound();

        $faculty = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $faculty->id, 'role' => 'faculty']);
        $this->actingAs($faculty)->get($url)->assertForbidden();
        $this->post("$url/save", $data)->assertForbidden();
        $this->assertDatabaseCount('faculty_work_logs', 0);
    }

    private function workspace(): array
    {
        $tenant = Tenant::create(['slug' => 'faculty-pilot', 'name' => 'Pilot school', 'type' => 'school']);
        $owner = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $owner->id, 'role' => 'owner']);
        $branch = $tenant->branches()->create(['code' => 'PILOT', 'name' => 'Pilot campus', 'active' => true]);

        return [$tenant, $owner, $branch];
    }
}
