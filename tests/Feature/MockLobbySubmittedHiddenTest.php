<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Per-student lobby (Muthu 2026-12-15): submitted GTs hidden from the
 * student's lobby (results stay in My Results), in-progress = Resume,
 * GT-12 upcoming featured top with countdown, faculty/demo see all.
 */
class MockLobbySubmittedHiddenTest extends TestCase
{
    use RefreshDatabase;

    private function questions(): array
    {
        return [['subject' => 'Physics', 'grade' => 12, 'chapter' => 'Ch', 'portion' => 'P',
            'difficulty' => 'easy', 'kind' => 'mcq', 'question' => 'Q?', 'option_a' => 'a',
            'option_b' => 'b', 'option_c' => 'c', 'option_d' => 'd', 'answer' => 'B',
            'solution' => 'Sol', 'source_number' => 1]];
    }

    private function makeMock(string $track, int $tenant, string $title, array $candidates, array $settings = []): int
    {
        return DB::table($track.'_mocks')->insertGetId([
            'tenant_id' => $tenant, 'title' => $title, 'grade' => 12, 'seed' => 's',
            'questions' => json_encode($this->questions()), 'candidates' => json_encode($candidates),
            'settings' => json_encode(array_merge(['order' => 'original', 'result_mode' => 'immediate'], $settings)),
            'created_at' => now(), 'updated_at' => now()]);
    }

    private function setupAll(): array
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 10, 0, 0, 'Asia/Kolkata'));
        $tenant = Tenant::create(['name' => 'Simplify', 'slug' => 'simplify', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $jeeBatch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'A - JEE(2026-27)']);
        $neetBatch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'A - NEET(2026-27)']);
        $demoBatch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'Faculty Demo']);

        $student = User::factory()->create();
        $jeeRec = DB::table('student_records')->insertGetId(['academic_batch_id' => $jeeBatch, 'roll' => '12101', 'name' => 'Asha']);
        $neetRec = DB::table('student_records')->insertGetId(['academic_batch_id' => $neetBatch, 'roll' => '12201', 'name' => 'Asha']);
        $demo = User::factory()->create(['is_demo' => true, 'username' => 'studentadminsimplify']);
        $demoRec = DB::table('student_records')->insertGetId(['academic_batch_id' => $demoBatch, 'roll' => 'FACULTY-DEMO', 'name' => 'Faculty Demo']);
        foreach ([[$student, $jeeRec], [$student, $neetRec], [$demo, $demoRec]] as [$u, $r]) {
            DB::table('student_account_links')->insert(['tenant_id' => $tenant->id, 'student_record_id' => $r,
                'user_id' => $u->id, 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        }

        $upcoming = ['exam_date' => '2026-12-16', 'start_time' => '08:00', 'end_time' => null,
            'result_mode' => 'later', 'result_publish_at' => '2026-12-16T10:30:00Z'];
        $ids = [];
        foreach (['jee' => $jeeRec, 'neet' => $neetRec] as $track => $rec) {
            $label = strtoupper($track);
            $ids[$track]['gt09'] = $this->makeMock($track, $tenant->id, "$label GT-09", [$rec, $demoRec]);
            $ids[$track]['gt10'] = $this->makeMock($track, $tenant->id, "$label GT-10", [$rec, $demoRec]);
            $ids[$track]['gt11'] = $this->makeMock($track, $tenant->id, "$label GT-11", [$rec, $demoRec]);
            $ids[$track]['gt12'] = $this->makeMock($track, $tenant->id, "$label GT-12", [$rec, $demoRec], $upcoming);
            // GT-11 submitted (old record), GT-10 in progress, GT-09 untouched.
            DB::table($track.'_attempts')->insert([$track.'_mock_id' => $ids[$track]['gt11'],
                'student_record_id' => $rec, 'paper_set' => 'O', 'started_at' => now()->timestamp - 7200,
                'submitted_at' => now()->timestamp - 3600, 'score' => 4, 'state' => '{"answers":{"0":"B"}}']);
            DB::table($track.'_attempts')->insert([$track.'_mock_id' => $ids[$track]['gt10'],
                'student_record_id' => $rec, 'paper_set' => 'O', 'started_at' => now()->timestamp - 600,
                'submitted_at' => null, 'score' => 0, 'state' => '{"answers":{}}']);
            // Demo also submitted GT-11: faculty must still see it.
            DB::table($track.'_attempts')->insert([$track.'_mock_id' => $ids[$track]['gt11'],
                'student_record_id' => $demoRec, 'paper_set' => 'O', 'started_at' => now()->timestamp - 7200,
                'submitted_at' => now()->timestamp - 3600, 'score' => 4, 'state' => '{"answers":{"0":"B"}}']);
        }

        return [$tenant, $student, $demo, $ids];
    }

    public function test_student_lobby_hides_submitted_shows_resume_and_gt12_top(): void
    {
        [, $student] = $this->setupAll();
        foreach (['jee' => 'JEE', 'neet' => 'NEET'] as $track => $label) {
            $html = $this->actingAs($student)->get('/'.$track)->assertOk()
                ->assertDontSee("$label GT-11")
                ->assertSee("$label GT-12")
                ->assertSee("$label GT-10")
                ->assertSee("$label GT-09")
                ->assertSee('Resume exam')
                ->assertSee('NEXT EXAM · GT-12')
                ->assertSee('1 completed exam is hidden')
                ->getContent();
            // GT-12 featured first, above GT-10/GT-09.
            $this->assertLessThan(strpos($html, "$label GT-10"), strpos($html, "$label GT-12"));
            $this->assertLessThan(strpos($html, "$label GT-09"), strpos($html, "$label GT-10"));
        }
        Carbon::setTestNow();
    }

    public function test_submitted_result_still_in_my_results(): void
    {
        [, $student] = $this->setupAll();
        $this->actingAs($student)->get('/my-results')->assertOk()
            ->assertSee('JEE GT-11')->assertSee('NEET GT-11');
        Carbon::setTestNow();
    }

    public function test_faculty_demo_sees_all_including_submitted(): void
    {
        [, , $demo] = $this->setupAll();
        foreach (['jee' => 'JEE', 'neet' => 'NEET'] as $track => $label) {
            $this->actingAs($demo)->get('/'.$track)->assertOk()
                ->assertSee("$label GT-12")->assertSee("$label GT-11")
                ->assertSee("$label GT-10")->assertSee("$label GT-09")
                ->assertSee('Submitted · Open')
                ->assertDontSee('completed exam is hidden');
        }
        Carbon::setTestNow();
    }

    public function test_tenant_admin_sees_all_including_submitted(): void
    {
        [$tenant, $student] = $this->setupAll();
        $tenant->memberships()->create(['user_id' => $student->id, 'role' => 'owner']);
        $this->actingAs($student)->get('/jee')->assertOk()
            ->assertSee('JEE GT-11')->assertSee('Submitted · Open');
        Carbon::setTestNow();
    }

    public function test_student_with_everything_submitted_sees_completed_state(): void
    {
        [, $student, , $ids] = $this->setupAll();
        foreach (['jee', 'neet'] as $track) {
            DB::table($track.'_attempts')->whereNull('submitted_at')
                ->update(['submitted_at' => now()->timestamp]);
            foreach (['gt09', 'gt12'] as $gt) {
                $rec = DB::table('student_records')->where('roll', $track === 'jee' ? '12101' : '12201')->value('id');
                DB::table($track.'_attempts')->insert([$track.'_mock_id' => $ids[$track][$gt],
                    'student_record_id' => $rec, 'paper_set' => 'O', 'started_at' => now()->timestamp - 3600,
                    'submitted_at' => now()->timestamp, 'score' => 4, 'state' => '{"answers":{"0":"B"}}']);
            }
        }
        $this->actingAs($student)->get('/jee')->assertOk()
            ->assertSee('All assigned JEE exams completed')
            ->assertDontSee('JEE GT-12');
        Carbon::setTestNow();
    }
}
