<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionPaperTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_print_separate_neet_documents_and_download_the_scoring_key(): void
    {
        $owner = $this->member('owner');
        $url = '/t/paper-school/exams/paper-builder';
        $data = [
            'title' => 'NEET Weekly Test',
            'duration' => 180,
            'questions' => "subject,question,option_a,option_b,option_c,option_d,answer,solution\n"
                ."Physics,\"Force, in SI units, is measured in?\",Joule,Newton,Watt,Pascal,b,Force uses newtons.\n"
                ."Botany,<script>alert(1)</script>,Root,Stem,Leaf,Flower,D",
        ];

        $this->actingAs($owner)->get($url)->assertOk()->assertSee('NEET paper builder');

        $this->post($url, $data + ['output' => 'paper'])->assertOk()
            ->assertSeeInOrder(['3 Hrs', 'Force, in SI units, is measured in?', '(b) Newton'])
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('Answer key')->assertDontSee('Force uses newtons.');

        $this->post($url, $data + ['output' => 'key'])->assertOk()
            ->assertSeeInOrder(['Answer key', 'Physics', 'Answer B', 'Botany', 'Answer D'])
            ->assertDontSee('Newton')->assertDontSee('Force uses newtons.');

        $this->post($url, $data + ['output' => 'solutions'])->assertOk()
            ->assertSeeInOrder(['Solutions', 'Answer B', 'Force uses newtons.'])
            ->assertDontSee('(b) Newton');

        $this->post($url, $data + ['output' => 'teacher'])->assertOk()
            ->assertSeeInOrder(['Teacher’s copy', '(b) Newton', 'Answer B', 'Force uses newtons.']);

        $this->post($url, $data + ['output' => 'scoring'])->assertOk()
            ->assertDownload('academyos-scoring-key.csv')
            ->assertContent("Physics,B\nBotany,D\n");
        $this->post($url, $data + ['output' => 'key', 'sets' => 4])->assertOk()
            ->assertSeeInOrder(['Set A', 'Set B', 'Set C', 'Set D']);
        $this->post($url, $data + ['output' => 'scoring', 'sets' => 4, 'scoring_set' => 'D'])->assertOk()
            ->assertDownload('academyos-scoring-key.csv');
        $this->assertDatabaseCount('exam_runs', 0);
    }

    public function test_invalid_rows_and_unauthorized_requests_cannot_generate_a_paper(): void
    {
        $owner = $this->member('owner');
        $url = '/t/paper-school/exams/paper-builder';
        $data = [
            'title' => 'Test',
            'duration' => 180,
            'output' => 'paper',
            'questions' => "Physics,\"A valid question?\",One,Two,Three,Four,A\nBotany,Missing option,One,,Three,Four,B",
        ];

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($owner)->post($url, $data)->assertStatus(422)->assertSee('CSV row 2');
        $this->actingAs(User::factory()->create())->post($url, $data)->assertForbidden();

        TenantMembership::where('user_id', $owner->id)->update(['role' => 'student']);
        $this->actingAs($owner)->get($url)->assertForbidden();
        $this->post($url, $data)->assertForbidden();
    }

    private function member(string $role): User
    {
        $tenant = Tenant::create(['slug' => 'paper-school', 'name' => 'Paper School', 'type' => 'school']);
        $user = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => $role]);

        return $user;
    }
}
