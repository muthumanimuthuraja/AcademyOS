<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WrittenModerationScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_provisional_marks_are_distinct_from_a_confirmed_zero_and_pending_marks(): void
    {
        $path = $this->workspace('owner');
        $this->get($path)->assertOk()->assertSee('Written-answer moderation');

        $response = $this->post($path, $this->review());
        $response->assertOk()->assertSee('Provisional')->assertSee('0.67 / 2.00')
            ->assertSee('Paper version mismatch')->assertSee('proposed mark awaits confirmation')
            ->assertSee('Script page 3')->assertDontSee('Ready for approval');
        $summary = $response->viewData('summary');
        $this->assertSame(40, $summary['assessed_subtotal']);
        $this->assertSame(60, $summary['pending_maximum']);
        $this->assertNull($summary['eligible_total']);
        $this->assertDatabaseCount('exam_runs', 0);
    }

    public function test_reviewed_rubric_and_confirmed_awards_are_ready_for_approval(): void
    {
        $path = $this->workspace('org_admin');
        $review = $this->review();
        $review['items'][0]['status'] = 'confirmed';
        $review['items'][2]['status'] = 'confirmed';
        $review['items'][2]['award'] = '1/3';
        $review['items'][2]['evidence'] = 'Replacement question page 4';

        $this->post($path, $review)->assertOk()->assertSee('Ready for approval')
            ->assertSee('1.00 / 3.00');
        $review['items'][0]['award'] = '1/7';
        $this->post($path, $review)->assertSessionHasErrors('items.0.award');
    }

    public function test_a_student_cannot_open_or_calculate_a_review(): void
    {
        $path = $this->workspace('student');
        $this->get($path)->assertForbidden();
        $this->post($path, $this->review())->assertForbidden();
    }

    private function workspace(string $role): string
    {
        $tenant = Tenant::create(['slug' => 'written-'.$role, 'name' => 'Sample School', 'type' => 'school']);
        $user = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => $role]);
        $this->actingAs($user);

        return '/t/'.$tenant->slug.'/exams/written-moderation';
    }

    private function review(): array
    {
        return [
            'reference' => 'Sample test',
            'paper_version' => 'B',
            'rubric_version' => 'R1',
            'rubric_approved' => '1',
            'maximum' => '3',
            'sections' => [['code' => 'A', 'maximum' => '3']],
            'items' => [
                ['section' => 'A', 'question' => '1', 'maximum' => '1', 'status' => 'proposed', 'award' => '2/3', 'evidence' => 'Script page 3'],
                ['section' => 'A', 'question' => '2', 'maximum' => '1', 'status' => 'confirmed', 'award' => '0', 'evidence' => 'Blank area on page 3'],
                ['section' => 'A', 'question' => '3', 'maximum' => '1', 'status' => 'pending', 'reason' => 'Paper version mismatch'],
            ],
        ];
    }
}
