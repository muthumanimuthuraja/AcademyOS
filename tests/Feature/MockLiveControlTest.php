<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\JeeMockAttempts;
use App\Services\JeeMockPaper;
use App\Services\MockExamSettings;
use App\Services\MockFacultyDemo;
use App\Services\MockGt11ExamDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
/** GT-11 exam-day live control: answer-change audit, 1s live monitor with
 *  admin-only live marks + flags, open-gate setup command. */
class MockLiveControlTest extends TestCase
{
    use RefreshDatabase;

    private function questions(int $n): array
    {
        $rows = [];
        for ($i = 1; $i <= $n; $i++) $rows[] = ['subject' => 'Physics', 'grade' => 12,
            'chapter' => 'GT 11', 'portion' => 'Q'.$i, 'difficulty' => 'easy', 'kind' => 'mcq',
            'question' => 'Q'.$i.'?', 'option_a' => 'a', 'option_b' => 'b', 'option_c' => 'c',
            'option_d' => 'd', 'answer' => 'B', 'solution' => 'S', 'source_number' => $i];
        return $rows;
    }

    private function setupAll(): array
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-lc', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $mkBatch = fn ($name) => DB::table('academic_batches')->insertGetId(
            ['branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => $name]);
        $bJee = $mkBatch('A - JEE(2026-27)'); $bSim = $mkBatch('Simplify JEE'); $bNeet = $mkBatch('A - NEET(2026-27)');
        $mkStudent = function ($batch, $roll, $name) use ($tenant) {
            $user = User::factory()->create();
            $record = DB::table('student_records')->insertGetId(
                ['academic_batch_id' => $batch, 'roll' => $roll, 'name' => $name]);
            DB::table('student_account_links')->insert(['tenant_id' => $tenant->id,
                'student_record_id' => $record, 'user_id' => $user->id, 'verified_at' => now(),
                'created_at' => now(), 'updated_at' => now()]);
            return [$user, $record];
        };
        [$student, $record] = $mkStudent($bJee, '12101', 'Asha');
        [, $record2] = $mkStudent($bJee, '12102', 'Bala');
        [, $simRecord] = $mkStudent($bSim, '13001', 'Chetan');
        [, $neetRecord] = $mkStudent($bNeet, '12201', 'Divya');
        $closed = json_encode(['order' => 'abcde_roll', 'entry_closed' => true]);
        $jeeMock = DB::table('jee_mocks')->insertGetId(['tenant_id' => $tenant->id,
            'title' => 'JEE GT 11', 'grade' => 12, 'seed' => 'seed',
            'questions' => json_encode($this->questions(4)), 'candidates' => '[]',
            'settings' => $closed, 'created_at' => now(), 'updated_at' => now()]);
        $neetMock = DB::table('neet_mocks')->insertGetId(['tenant_id' => $tenant->id,
            'title' => 'NEET GT 11', 'grade' => 12, 'seed' => 'seed',
            'questions' => json_encode($this->questions(4)), 'candidates' => '[]',
            'settings' => $closed, 'created_at' => now(), 'updated_at' => now()]);
        $otherMock = DB::table('jee_mocks')->insertGetId(['tenant_id' => $tenant->id,
            'title' => 'JEE GT 10', 'grade' => 12, 'seed' => 'seed',
            'questions' => json_encode($this->questions(4)), 'candidates' => '[]',
            'settings' => json_encode(['order' => 'original']), // entry open: setup must close it
            'created_at' => now(), 'updated_at' => now()]);
        Artisan::call('mock:create-faculty-demo', ['tenant' => 'school-lc']);
        $admin = User::factory()->create();
        $tenant->memberships()->create(['user_id' => $admin->id, 'role' => 'owner']);
        return compact('tenant', 'student', 'record', 'record2', 'simRecord', 'neetRecord',
            'jeeMock', 'neetMock', 'otherMock', 'admin');
    }

    public function test_setup_dry_run_counts_and_apply(): void
    {
        $x = $this->setupAll();
        $faculty = count(MockFacultyDemo::demoRecordIds($x['tenant']->id));
        $this->assertGreaterThanOrEqual(1, $faculty);

        $candidatesBefore = DB::table('jee_mocks')->where('id', $x['jeeMock'])->value('candidates');
        $dry = app(MockGt11ExamDay::class)->run($x['tenant']->id, true);
        $this->assertSame(2, $dry['tracks']['jee']['batches']['A - JEE(2026-27)']);
        $this->assertSame(1, $dry['tracks']['jee']['batches']['Simplify JEE']);
        $this->assertSame(3 + $faculty, $dry['tracks']['jee']['candidates']);
        $this->assertSame(1 + $faculty, $dry['tracks']['neet']['candidates']);
        $this->assertSame(1, $dry['others_closed']);
        // Dry-run changed nothing.
        $this->assertSame($candidatesBefore, DB::table('jee_mocks')->where('id', $x['jeeMock'])->value('candidates'));

        Artisan::call('mock:open-gt11-exam-day', ['tenant' => 'school-lc']);
        $exam = DB::table('jee_mocks')->find($x['jeeMock']);
        $candidates = json_decode($exam->candidates, true);
        $this->assertCount(3 + $faculty, $candidates);
        $this->assertContains($x['simRecord'], $candidates);
        $s = app(MockExamSettings::class)->get($exam);
        $this->assertFalse($s['entry_closed']);
        $this->assertSame('2026-12-14', $s['exam_date']);
        $this->assertSame('08:00', $s['start_time']);
        $this->assertNull($s['end_time']);
        $this->assertSame('abcde_roll', $s['order']);
        $this->assertSame('later', $s['result_mode']);
        // Student marks 16:00 IST; entry closed before 08:00, open after.
        $this->assertSame('2026-12-14 16:00',
            Carbon::parse($s['result_publish_at'])->setTimezone('Asia/Kolkata')->format('Y-m-d H:i'));
        $this->assertFalse(app(MockExamSettings::class)->resultVisible($exam));
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:59', 'Asia/Kolkata'));
        $this->assertFalse(app(MockExamSettings::class)->entryOpen($exam));
        Carbon::setTestNow(Carbon::parse('2026-12-14 08:00', 'Asia/Kolkata'));
        $this->assertTrue(app(MockExamSettings::class)->entryOpen($exam));
        Carbon::setTestNow(Carbon::parse('2026-12-14 23:30', 'Asia/Kolkata'));
        $this->assertTrue(app(MockExamSettings::class)->entryOpen($exam)); // any time that day
        Carbon::setTestNow();
        // Other exam forced entry-closed; idempotent re-run.
        $other = DB::table('jee_mocks')->find($x['otherMock']);
        $this->assertTrue(app(MockExamSettings::class)->entryClosed($other));
        $again = app(MockGt11ExamDay::class)->run($x['tenant']->id, false);
        $this->assertSame(0, $again['others_closed']);
        $this->assertSame(3 + $faculty, $again['tracks']['jee']['candidates']);
    }

    public function test_change_log_monitor_marks_flags_and_student_denied(): void
    {
        $x = $this->setupAll();
        app(MockGt11ExamDay::class)->run($x['tenant']->id, false);
        $exam = DB::table('jee_mocks')->find($x['jeeMock']);
        // Attempt in writing phase, deadline in 5 minutes (late-change zone).
        $started = now()->timestamp - JeeMockPaper::READING - JeeMockPaper::WRITING + 300;
        DB::table('jee_attempts')->insert(['jee_mock_id' => $x['jeeMock'],
            'student_record_id' => $x['record'], 'paper_set' => 'O', 'state' => '{}',
            'started_at' => $started]);
        $attempts = app(JeeMockAttempts::class);
        $attempts->update($exam, $x['record'], ['question' => 0, 'answer' => 'B']); // correct
        $attempts->update($exam, $x['record'], ['question' => 0, 'answer' => 'B']); // same: no log
        $attempts->update($exam, $x['record'], ['question' => 1, 'answer' => 'A']); // wrong
        $attempts->update($exam, $x['record'], ['question' => 1, 'answer' => 'C']);
        $attempts->update($exam, $x['record'], ['question' => 1, 'answer' => 'D']);
        $attempts->update($exam, $x['record'], ['question' => 1, 'answer' => 'A']); // 4th on Q2: repeat
        $attempts->update($exam, $x['record'], ['question' => 2, 'answer' => 'B']);
        $attempts->update($exam, $x['record'], ['question' => 2, 'answer' => null]); // clear logged
        $log = DB::table('mock_answer_changes')->orderBy('id')->get();
        $this->assertCount(7, $log);
        $this->assertNull($log[0]->old_answer); $this->assertSame('B', $log[0]->new_answer);
        $this->assertSame(1, $log[0]->question_number);
        $this->assertSame('writing', $log[0]->phase);
        $this->assertGreaterThan(0, $log[0]->seconds_from_start);
        $this->assertSame('B', $log[6]->old_answer); $this->assertNull($log[6]->new_answer);

        // Admin monitor JSON with live marks: correct 1, wrong 1, marks 3.
        $this->actingAs($x['admin']);
        $res = $this->getJson("/t/school-lc/jee-mocks/exam/{$x['jeeMock']}/live?format=json&marks=1")
            ->assertOk();
        $row = collect($res->json('rows'))->firstWhere('id', $x['record']);
        $this->assertSame(1, $row['correct']); $this->assertSame(1, $row['wrong']);
        $this->assertSame(2, $row['unanswered']); $this->assertSame(3, $row['marks']);
        $this->assertSame(7, $row['changes']);
        $this->assertContains('late', $row['flags']);
        $this->assertContains('repeat', $row['flags']);
        $this->assertNotNull($row['time_left']);
        $this->assertSame(3, $res->json('summary.top.marks'));
        // Without marks=1 no marks leak into payload.
        $plain = $this->getJson("/t/school-lc/jee-mocks/exam/{$x['jeeMock']}/live?format=json")->assertOk();
        $this->assertArrayNotHasKey('marks', collect($plain->json('rows'))->firstWhere('id', $x['record']));
        // Page: 1s refresh + toggle.
        $this->get("/t/school-lc/jee-mocks/exam/{$x['jeeMock']}/live")->assertOk()
            ->assertSee('Show live marks')->assertSee('setInterval(poll, 1000)', false)
            ->assertSee('Refreshes every 1 second');
        // Timeline endpoint.
        $tl = $this->getJson("/t/school-lc/jee-mocks/exam/{$x['jeeMock']}/live/changes/{$x['record']}")
            ->assertOk();
        $this->assertSame(7, $tl->json('count'));
        $this->assertSame('B', $tl->json('changes.0.new_answer'));
        $this->assertContains('late', $tl->json('changes.0.flags'));

        // Real student: monitor + timeline denied.
        $this->actingAs($x['student']);
        $this->get("/t/school-lc/jee-mocks/exam/{$x['jeeMock']}/live?format=json")->assertForbidden();
        $this->get("/t/school-lc/jee-mocks/exam/{$x['jeeMock']}/live/changes/{$x['record']}")
            ->assertForbidden();
    }
}
