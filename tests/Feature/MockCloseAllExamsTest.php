<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MockCloseAllExams;
use App\Services\MockExamSettings;
use App\Services\MockOpenAllExams;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
/** Muthu 2026-12-13: "Stop entry now — block students from entering all
 *  exams". entry_closed blocks NEW starts only; in-progress attempts
 *  continue, submitted results stay visible, --reopen restores entry. */
class MockCloseAllExamsTest extends TestCase
{
    use RefreshDatabase;
    private function questions(int $count = 4): array
    {
        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = ['subject' => 'Physics', 'grade' => 12, 'chapter' => 'Ch', 'portion' => 'Question '.$i,
                'difficulty' => 'easy', 'kind' => 'mcq', 'question' => 'Q'.$i.'?',
                'option_a' => 'a', 'option_b' => 'b', 'option_c' => 'c', 'option_d' => 'd',
                'answer' => 'B', 'solution' => 'Sol', 'source_number' => $i];
        }
        return $rows;
    }
    private function setupAll(): array
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-c', 'type' => 'academy']);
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
        // Open entry, immediate results — this morning's open-all state.
        $settings = json_encode(['order' => 'original', 'result_mode' => 'immediate', 'result_posted' => true,
            'exam_date' => null, 'start_time' => null, 'end_time' => null, 'result_publish_at' => null]);
        $jeeMock = DB::table('jee_mocks')->insertGetId(['tenant_id' => $tenant->id, 'title' => 'JEE GT 10',
            'grade' => 12, 'seed' => 'seed', 'questions' => json_encode($this->questions()),
            'candidates' => json_encode([$jeeRecord]), 'settings' => $settings, 'created_at' => now(), 'updated_at' => now()]);
        $neetMock = DB::table('neet_mocks')->insertGetId(['tenant_id' => $tenant->id, 'title' => 'NEET GT 10',
            'grade' => 12, 'seed' => 'seed', 'questions' => json_encode($this->questions()),
            'candidates' => json_encode([$neetRecord]), 'settings' => $settings, 'created_at' => now(), 'updated_at' => now()]);
        return [$tenant, $student, $jeeMock, $jeeRecord, $neetMock, $neetRecord];
    }
    public function test_close_all_blocks_new_starts_jee_and_neet(): void
    {
        [$tenant, $student, $jeeMock, $jeeRecord, $neetMock, $neetRecord] = $this->setupAll();
        // Dry run writes nothing.
        $dry = app(MockCloseAllExams::class)->run($tenant->id, true);
        $this->assertCount(2, $dry['mocks']);
        $settings = app(MockExamSettings::class);
        $this->assertTrue($settings->entryOpen(DB::table('jee_mocks')->find($jeeMock)));

        $this->assertSame(0, Artisan::call('mock:close-all-exams', ['tenant' => 'school-c']));
        foreach ([['jee', $jeeMock], ['neet', $neetMock]] as [$track, $id]) {
            $mock = DB::table($track.'_mocks')->find($id);
            $this->assertTrue($settings->entryClosed($mock), "$track entry_closed");
            $this->assertFalse($settings->entryOpen($mock), "$track entryOpen");
            // Result settings untouched: immediate stays visible.
            $this->assertTrue($settings->resultVisibleFor($mock, now()->timestamp));
            $this->assertSame('Entry closed', $settings->scheduleLabel($mock));
        }
        // Start pages show Entry closed, no start button.
        $this->actingAs($student)->get(route('jee.attempt', [$jeeMock, $jeeRecord]))
            ->assertOk()->assertSee('Entry closed')->assertDontSee('Start 15-minute reading time');
        $this->actingAs($student)->get(route('neet.attempt', [$neetMock, $neetRecord]))
            ->assertOk()->assertSee('Entry closed')->assertDontSee('Start 15-minute reading time');
        // Direct start POST blocked, no attempt created.
        $this->actingAs($student)->post("/jee/$jeeMock/$jeeRecord/start", ['roll' => '12101'])
            ->assertSessionHasErrors('roll');
        $this->actingAs($student)->post("/neet/$neetMock/$neetRecord/start", ['roll' => '12201'])
            ->assertSessionHasErrors('roll');
        $this->assertSame(0, DB::table('jee_attempts')->count());
        $this->assertSame(0, DB::table('neet_attempts')->count());
        // Idempotent: second close changes nothing.
        $again = app(MockCloseAllExams::class)->run($tenant->id);
        foreach ($again['mocks'] as $m) $this->assertFalse($m['changed']);
    }
    public function test_in_progress_continues_and_submitted_result_stays_visible(): void
    {
        [$tenant, $student, $jeeMock, $jeeRecord, $neetMock, $neetRecord] = $this->setupAll();
        $now = now()->timestamp;
        // JEE attempt in progress (started 5 min ago, inside reading+writing).
        DB::table('jee_attempts')->insert(['jee_mock_id' => $jeeMock, 'student_record_id' => $jeeRecord,
            'paper_set' => 'O', 'started_at' => $now - 300, 'submitted_at' => null, 'score' => 0,
            'state' => json_encode(['answers' => [0 => 'B']])]);
        // NEET attempt submitted, all correct.
        DB::table('neet_attempts')->insert(['neet_mock_id' => $neetMock, 'student_record_id' => $neetRecord,
            'paper_set' => 'O', 'started_at' => $now - 3600, 'submitted_at' => $now - 60, 'score' => 16,
            'state' => json_encode(['answers' => [0 => 'B', 1 => 'B', 2 => 'B', 3 => 'B']])]);

        $this->assertSame(0, Artisan::call('mock:close-all-exams', ['tenant' => 'school-c']));
        // In-progress console still loads (not bounced to Entry closed).
        $this->actingAs($student)->get(route('jee.attempt', [$jeeMock, $jeeRecord]))
            ->assertOk()->assertDontSee('Entry closed');
        // Submitted result still visible + listed in My exam results.
        $this->actingAs($student)->get(route('neet.attempt', [$neetMock, $neetRecord]))
            ->assertOk()->assertDontSee('Entry closed');
        $this->actingAs($student)->get('/my-results')->assertOk()->assertSee('NEET GT 10');
        // Attempts/candidates untouched.
        $this->assertSame(1, DB::table('jee_attempts')->count());
        $this->assertSame(1, DB::table('neet_attempts')->count());
        $this->assertSame([$jeeRecord], json_decode(DB::table('jee_mocks')->find($jeeMock)->candidates, true));
    }
    public function test_reopen_and_open_all_restore_entry(): void
    {
        [$tenant, $student, $jeeMock, $jeeRecord] = $this->setupAll();
        $settings = app(MockExamSettings::class);
        $this->assertSame(0, Artisan::call('mock:close-all-exams', ['tenant' => 'school-c']));
        $this->assertFalse($settings->entryOpen(DB::table('jee_mocks')->find($jeeMock)));
        // --reopen restores start.
        $this->assertSame(0, Artisan::call('mock:close-all-exams', ['tenant' => 'school-c', '--reopen' => true]));
        $this->assertTrue($settings->entryOpen(DB::table('jee_mocks')->find($jeeMock)));
        $this->actingAs($student)->post("/jee/$jeeMock/$jeeRecord/start", ['roll' => '12101'])
            ->assertRedirect(route('jee.attempt', [$jeeMock, $jeeRecord]));
        $this->assertSame(1, DB::table('jee_attempts')->count());
        // Close again, then mock:open-all-exams also clears entry_closed.
        $this->assertSame(0, Artisan::call('mock:close-all-exams', ['tenant' => 'school-c']));
        $this->assertFalse($settings->entryOpen(DB::table('jee_mocks')->find($jeeMock)));
        app(MockOpenAllExams::class)->run($tenant->id);
        $mock = DB::table('jee_mocks')->find($jeeMock);
        $this->assertFalse($settings->entryClosed($mock));
        $this->assertTrue($settings->entryOpen($mock));
    }
}
