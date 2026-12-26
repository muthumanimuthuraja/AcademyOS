<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Mock (JEE/NEET) results in "My exam results" (/my-results).
 * Visibility reuses MockExamSettings::resultVisibleFor() exactly:
 * same_day_16 publishes at 16:00 IST on the submit day and stays
 * visible afterwards. Nothing here changes any publish time.
 */
class MockMyResultsTest extends TestCase
{
    use RefreshDatabase;

    private function questions(int $count, string $subject): array
    {
        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = ['subject' => $subject, 'grade' => 12, 'chapter' => 'Ch', 'portion' => 'Question '.$i,
                'difficulty' => 'easy', 'kind' => 'mcq', 'question' => 'Q'.$i.'?',
                'option_a' => 'a', 'option_b' => 'b', 'option_c' => 'c', 'option_d' => 'd',
                'answer' => 'B', 'solution' => 'Sol', 'source_number' => $i];
        }

        return $rows;
    }

    private function setupAll(): array
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-y', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $jeeBatch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'A - JEE(2026-27)']);
        $neetBatch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'A - NEET(2026-27)']);

        $student = User::factory()->create();
        $jeeRecord = DB::table('student_records')->insertGetId(['academic_batch_id' => $jeeBatch, 'roll' => '12101', 'name' => 'Asha']);
        $neetRecord = DB::table('student_records')->insertGetId(['academic_batch_id' => $neetBatch, 'roll' => '12201', 'name' => 'Asha']);
        foreach ([$jeeRecord, $neetRecord] as $recordId) {
            DB::table('student_account_links')->insert(['tenant_id' => $tenant->id, 'student_record_id' => $recordId,
                'user_id' => $student->id, 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        }

        $settings = json_encode(['order' => 'original', 'result_mode' => 'later', 'result_posted' => false, 'result_publish_mode' => 'same_day_16',
            'exam_date' => '2026-12-12', 'start_time' => '08:00', 'end_time' => null, 'result_publish_at' => null]);
        $jeeMock = DB::table('jee_mocks')->insertGetId(['tenant_id' => $tenant->id, 'title' => 'JEE GT-10 — Simplify JEE',
            'grade' => 12, 'seed' => 'seed', 'questions' => json_encode($this->questions(4, 'Physics')),
            'candidates' => json_encode([$jeeRecord]), 'settings' => $settings, 'created_at' => now(), 'updated_at' => now()]);
        $neetMock = DB::table('neet_mocks')->insertGetId(['tenant_id' => $tenant->id, 'title' => 'NEET GT-10 — Simplify NEET',
            'grade' => 12, 'seed' => 'seed', 'questions' => json_encode($this->questions(4, 'Physics')),
            'candidates' => json_encode([$neetRecord]), 'settings' => $settings, 'created_at' => now(), 'updated_at' => now()]);

        // Submitted 2026-12-12 10:00 IST, all 4 answers correct -> score 16.
        $submitted = Carbon::create(2026, 12, 12, 10, 0, 0, 'Asia/Kolkata')->timestamp;
        $state = json_encode(['answers' => [0 => 'B', 1 => 'B', 2 => 'B', 3 => 'B']]);
        DB::table('jee_attempts')->insert(['jee_mock_id' => $jeeMock, 'student_record_id' => $jeeRecord, 'paper_set' => 'O',
            'started_at' => $submitted - 3600, 'submitted_at' => $submitted, 'score' => 16, 'state' => $state]);
        DB::table('neet_attempts')->insert(['neet_mock_id' => $neetMock, 'student_record_id' => $neetRecord, 'paper_set' => 'O',
            'started_at' => $submitted - 3600, 'submitted_at' => $submitted, 'score' => 16, 'state' => $state]);

        return [$tenant, $student, $jeeMock, $jeeRecord, $neetMock, $neetRecord];
    }

    public function test_all_submitted_listed_before_publish_own_score_only_no_rank_solutions(): void
    {
        [, $student, $jeeMock, $jeeRecord] = $this->setupAll();
        Carbon::setTestNow(Carbon::create(2026, 12, 12, 15, 0, 0, 'Asia/Kolkata'));

        $this->actingAs($student)->get('/my-results')->assertOk()
            ->assertSee('JEE GT-10 — Simplify JEE')
            ->assertSee('NEET GT-10 — Simplify NEET')
            ->assertSee('Score: 16 / 16')
            ->assertSee('Rank and solutions after result is published')
            ->assertDontSee('Rank 1 of');
        // Direct URL: own score only — no answers/solutions/rank pre-publish.
        $this->actingAs($student)->get(route('jee.attempt', [$jeeMock, $jeeRecord]))->assertOk()
            ->assertSee('Exam submitted')->assertSee('Your score: 16 / 300')
            ->assertDontSee('Scorecard')->assertDontSee('Worked solution');
        Carbon::setTestNow();
    }

    public function test_submitted_mock_listed_at_16_00_with_score_and_link_to_result(): void
    {
        [, $student, $jeeMock, $jeeRecord, $neetMock, $neetRecord] = $this->setupAll();
        Carbon::setTestNow(Carbon::create(2026, 12, 12, 16, 0, 0, 'Asia/Kolkata'));

        $this->actingAs($student)->get('/my-results')->assertOk()
            ->assertSee('Mock test results')
            ->assertSee('JEE GT-10 — Simplify JEE')
            ->assertSee('NEET GT-10 — Simplify NEET')
            ->assertSee('Score: 16 / 16')
            ->assertSee('Sat 12 Dec 2026, 10:00 AM');
        // Tile link opens the full student result page.
        $this->actingAs($student)->get(route('jee.attempt', [$jeeMock, $jeeRecord]))->assertOk()
            ->assertSee('JEE GT-10 — Simplify JEE results')
            ->assertSee('16 / 300');
        $this->actingAs($student)->get(route('neet.attempt', [$neetMock, $neetRecord]))->assertOk()
            ->assertSee('NEET GT-10 — Simplify NEET results');
        Carbon::setTestNow();
    }

    public function test_mock_result_still_listed_the_next_day(): void
    {
        [, $student] = $this->setupAll();
        Carbon::setTestNow(Carbon::create(2026, 12, 13, 10, 0, 0, 'Asia/Kolkata'));

        $this->actingAs($student)->get('/my-results')->assertOk()
            ->assertSee('JEE GT-10 — Simplify JEE')
            ->assertSee('NEET GT-10 — Simplify NEET')
            ->assertSee('Score: 16 / 16');
        Carbon::setTestNow();
    }

    public function test_another_student_never_sees_my_mock_results(): void
    {
        [, $student] = $this->setupAll();
        $other = User::factory()->create();
        Carbon::setTestNow(Carbon::create(2026, 12, 12, 17, 0, 0, 'Asia/Kolkata'));

        $this->actingAs($other)->get('/my-results')->assertOk()
            ->assertDontSee('JEE GT-10 — Simplify JEE')
            ->assertDontSee('NEET GT-10 — Simplify NEET')
            ->assertSee('No submitted exam results linked to your account yet.');
        Carbon::setTestNow();
    }

    public function test_old_exam_publications_still_list_alongside_mock_results(): void
    {
        [$tenant, $student] = $this->setupAll();
        $record = DB::table('student_records')->where('roll', '12101')->first();
        $run = DB::table('exam_runs')->insertGetId(['tenant_id' => $tenant->id, 'title' => 'Sample Written Exam',
            'batch' => 'A - JEE(2026-27)', 'fingerprint' => 'fp1', 'report' => json_encode([]),
            'created_at' => now(), 'updated_at' => now()]);
        DB::table('exam_result_publications')->insert(['exam_run_id' => $run, 'student_record_id' => $record->id,
            'result_index' => 0, 'published_at' => Carbon::create(2026, 12, 12, 16, 30, 0, 'Asia/Kolkata')]);
        Carbon::setTestNow(Carbon::create(2026, 12, 12, 17, 0, 0, 'Asia/Kolkata'));

        $this->actingAs($student)->get('/my-results')->assertOk()
            ->assertSee('Sample Written Exam')
            ->assertSee('JEE GT-10 — Simplify JEE');
        Carbon::setTestNow();
    }
}
