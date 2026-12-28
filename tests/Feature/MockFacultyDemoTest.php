<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\JeeMockAttempts;
use App\Services\MockFacultyDemo;
use App\Services\MockLiveMonitor;
use App\Services\MockTotalResults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
/** Faculty demo (2026-12-13): username+password studentadminsimplify,
 *  student view everywhere, no gates/timer, editor-only admin, excluded
 *  from results, GT-11 hidden demo-only publish then full upgrade. */
class MockFacultyDemoTest extends TestCase
{
    use RefreshDatabase;
    private function questions(int $count = 4): array
    {
        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = ['subject' => 'Physics', 'grade' => 12, 'chapter' => 'GT 10', 'portion' => 'Question '.$i,
                'difficulty' => 'easy', 'kind' => 'mcq', 'question' => 'Q'.$i.'?',
                'option_a' => 'a', 'option_b' => 'b', 'option_c' => 'c', 'option_d' => 'd',
                'answer' => 'B', 'solution' => 'Sol '.$i, 'source_number' => $i];
        }
        return $rows;
    }
    private function setupAll(): array
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-demo', 'type' => 'academy']);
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
        // Entry CLOSED + results held: demo must bypass both.
        $settings = json_encode(['order' => 'original', 'result_mode' => 'later', 'result_posted' => false,
            'entry_closed' => true, 'exam_date' => '2026-12-12', 'start_time' => '08:00', 'end_time' => null,
            'result_publish_at' => null]);
        $jeeMock = DB::table('jee_mocks')->insertGetId(['tenant_id' => $tenant->id, 'title' => 'JEE GT 10',
            'grade' => 12, 'seed' => 'seed', 'questions' => json_encode($this->questions()),
            'candidates' => json_encode([$jeeRecord]), 'settings' => $settings, 'created_at' => now(), 'updated_at' => now()]);
        $neetMock = DB::table('neet_mocks')->insertGetId(['tenant_id' => $tenant->id, 'title' => 'NEET GT 10',
            'grade' => 12, 'seed' => 'seed', 'questions' => json_encode($this->questions()),
            'candidates' => json_encode([$neetRecord]), 'settings' => $settings, 'created_at' => now(), 'updated_at' => now()]);
        return [$tenant, $student, $jeeMock, $jeeRecord, $neetMock, $neetRecord];
    }
    private function demoUser(): User
    {
        return User::where('email', MockFacultyDemo::EMAIL)->firstOrFail();
    }

    public function test_create_login_bypass_no_timer_result_reset_and_idempotent(): void
    {
        [$tenant, $student, $jeeMock, $jeeRecord] = $this->setupAll();
        // Dry run writes nothing.
        $this->assertSame(0, Artisan::call('mock:create-faculty-demo', ['tenant' => 'school-demo', '--dry-run' => true]));
        $this->assertSame(0, DB::table('users')->where('is_demo', true)->count());

        $this->assertSame(0, Artisan::call('mock:create-faculty-demo', ['tenant' => 'school-demo']));
        $demo = $this->demoUser();
        $this->assertTrue((bool) $demo->is_demo);
        $this->assertTrue(Hash::check('studentadminsimplify', $demo->password));
        $demoRecord = MockFacultyDemo::recordIdForTenant($tenant->id);
        $this->assertNotNull($demoRecord);
        foreach (['jee', 'neet'] as $track) {
            $candidates = json_decode(DB::table($track.'_mocks')->value('candidates'), true);
            $this->assertContains($demoRecord, $candidates, "$track demo candidate");
        }
        // Idempotent: same user/record, candidacy not duplicated.
        $this->assertSame(0, Artisan::call('mock:create-faculty-demo', ['tenant' => 'school-demo']));
        $this->assertSame(1, DB::table('users')->where('is_demo', true)->count());
        $this->assertSame($demoRecord, MockFacultyDemo::recordIdForTenant($tenant->id));
        $this->assertSame(1, count(array_filter(json_decode(DB::table('jee_mocks')->value('candidates'), true),
            fn ($id) => $id === $demoRecord)));

        // Login with username + password on the staff form.
        $this->post('/login', ['account_type' => 'staff', 'email' => 'studentadminsimplify',
            'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['account_type' => 'staff', 'email' => 'studentadminsimplify',
            'password' => 'studentadminsimplify'])->assertRedirect(route('jee.index'));
        $this->assertAuthenticatedAs($demo);

        // Lobby shows the closed exam; start bypasses entry_closed + date gate.
        $this->get('/jee')->assertOk()->assertSee('Faculty demo')->assertSee('JEE GT 10');
        $this->get("/jee/$jeeMock/$demoRecord")->assertOk()->assertSee('Start demo (no time limit)');
        $this->post("/jee/$jeeMock/$demoRecord/start", ['roll' => MockFacultyDemo::ROLL])
            ->assertRedirect(route('jee.attempt', [$jeeMock, $demoRecord]));
        // Console: no timer pressure, answers unlocked immediately.
        $this->get("/jee/$jeeMock/$demoRecord")->assertOk()->assertSee('Faculty demo · student view', false);
        $this->postJson("/jee/$jeeMock/$demoRecord", ['question' => 0, 'answer' => 'B', 'focus' => 0])
            ->assertOk()->assertJson(['submitted' => false]);
        // Violations never auto-submit demo; old started_at never expires.
        DB::table('jee_attempts')->where('student_record_id', $demoRecord)
            ->update(['started_at' => now()->timestamp - 10 * 86400]);
        foreach (['tab_hidden', 'window_blur', 'fullscreen_exit'] as $v) {
            $this->postJson("/jee/$jeeMock/$demoRecord", ['violation' => $v])->assertOk();
        }
        $attempt = DB::table('jee_attempts')->where('student_record_id', $demoRecord)->first();
        $this->assertNull($attempt->submitted_at, 'demo not auto-submitted');
        app(JeeMockAttempts::class)->finalizeExpired();
        $this->assertNull(DB::table('jee_attempts')->where('student_record_id', $demoRecord)->value('submitted_at'));
        $this->get("/jee/$jeeMock/$demoRecord")->assertOk() // still resumable (console)
            ->assertSee('data-inline-confirm="Reset this demo attempt and start fresh?"', false)
            ->assertDontSee('onsubmit="return confirm(', false);

        // Submit: result + solutions visible despite held result gate.
        $this->postJson("/jee/$jeeMock/$demoRecord", ['finish' => true])->assertOk();
        $this->get("/jee/$jeeMock/$demoRecord")->assertOk()->assertSee('Reset demo attempt')
            // In-page confirmation, never a native confirm() dialog.
            ->assertSee('data-inline-confirm="Reset this demo attempt and start fresh?"', false)
            ->assertSee('id="inline-confirm-yes">Confirm<', false)
            ->assertDontSee('onsubmit="return confirm(', false);
        $this->get("/jee/$jeeMock/$demoRecord/solutions.pdf")->assertOk();
        $this->get('/my-results')->assertOk()->assertSee('JEE GT 10');

        // Real student still blocked by entry_closed and held results.
        $this->actingAs($student);
        $this->post("/jee/$jeeMock/$jeeRecord/start", ['roll' => '12101'])->assertSessionHasErrors('roll');
        $this->assertSame(0, DB::table('jee_attempts')->where('student_record_id', $jeeRecord)->count());
        // Real student cannot reset demo attempt (record is not theirs: 404).
        $this->post("/jee/$jeeMock/$demoRecord/reset")->assertNotFound();

        // Demo reset works and re-entry is fresh.
        $this->actingAs($demo);
        $this->post("/jee/$jeeMock/$demoRecord/reset")->assertRedirect(route('jee.attempt', [$jeeMock, $demoRecord]));
        $this->assertSame(0, DB::table('jee_attempts')->where('student_record_id', $demoRecord)->count());
        $this->get("/jee/$jeeMock/$demoRecord")->assertOk()->assertSee('Start demo (no time limit)');
    }

    public function test_demo_excluded_from_results_monitor_and_rank(): void
    {
        [$tenant, $student, $jeeMock, $jeeRecord] = $this->setupAll();
        Artisan::call('mock:create-faculty-demo', ['tenant' => 'school-demo']);
        $demoRecord = MockFacultyDemo::recordIdForTenant($tenant->id);
        $now = now()->timestamp;
        // Real student 4/16, demo perfect 16/16 — demo must not affect anything.
        DB::table('jee_attempts')->insert([
            ['jee_mock_id' => $jeeMock, 'student_record_id' => $jeeRecord, 'started_at' => $now - 3600,
             'submitted_at' => $now - 60, 'paper_set' => 'O', 'score' => 4,
             'state' => json_encode(['answers' => [0 => 'B']])],
            ['jee_mock_id' => $jeeMock, 'student_record_id' => $demoRecord, 'started_at' => $now - 3600,
             'submitted_at' => $now - 30, 'paper_set' => 'O', 'score' => 16,
             'state' => json_encode(['answers' => [0 => 'B', 1 => 'B', 2 => 'B', 3 => 'B']])],
        ]);
        $exam = DB::table('jee_mocks')->find($jeeMock);
        $total = app(MockTotalResults::class)->build('jee', $exam);
        $this->assertSame(1, $total['kpi']['candidates']);
        $this->assertSame(1, $total['kpi']['finished']);
        $this->assertSame(4, $total['kpi']['highest']);
        $this->assertSame([$jeeRecord], array_column($total['rows'], 'id'));
        $this->assertSame([$jeeRecord], array_column($total['subject_wise']['Physics']['rows'], 'id'));
        $this->assertSame([$jeeRecord], array_column(app(MockLiveMonitor::class)->rows('jee', $exam), 'id'));
        // Student rank: 1 of 1 despite demo's higher score.
        $this->actingAs($student);
        // Result gate is held for real student; check cohort via service.
        $attempt = DB::table('jee_attempts')->where('student_record_id', $jeeRecord)->first();
        $data = app(\App\Services\MockStudentResult::class)->data('jee', $exam, $attempt);
        $this->assertSame(1, $data['rank']);
        $this->assertSame(1, $data['cohort']);
    }

    public function test_editor_only_admin_access(): void
    {
        [$tenant] = $this->setupAll();
        Artisan::call('mock:create-faculty-demo', ['tenant' => 'school-demo']);
        $demo = $this->demoUser();
        $this->actingAs($demo);
        // Editor list + edit + save work (mock source, JEE GT 10 Q1).
        $mockId = DB::table('jee_mocks')->value('id');
        $this->get("/t/school-demo/jee-mocks/questions")->assertOk();
        $this->get("/t/school-demo/neet-mocks/questions")->assertOk();
        $this->get("/t/school-demo/jee-mocks/questions/mock/$mockId/1")->assertOk();
        $this->post("/t/school-demo/jee-mocks/questions/mock/$mockId/1", [
            'subject' => 'Physics', 'grade' => 12, 'chapter' => 'GT 10', 'portion' => 'Question 1',
            'difficulty' => 'easy', 'kind' => 'mcq', 'question' => 'Q1 rectified?',
            'option_a' => 'a', 'option_b' => 'b', 'option_c' => 'c', 'option_d' => 'd',
            'answer' => 'B', 'solution' => 'Sol 1',
        ])->assertRedirect();
        $questions = json_decode(DB::table('jee_mocks')->value('questions'), true);
        $this->assertSame('Q1 rectified?', $questions[0]['question']);
        // Every other tenant admin surface denied.
        $this->get('/t/school-demo/jee-mocks')->assertForbidden();
        $this->get('/t/school-demo/neet-mocks')->assertForbidden();
        $this->get('/t/school-demo/records')->assertForbidden();
        $this->get('/t/school-demo/dashboard')->assertForbidden();
        $this->get("/t/school-demo/jee-mocks/exam/$mockId/results")->assertForbidden();
        $this->get("/t/school-demo/jee-mocks/exam/$mockId/live")->assertForbidden();
        $this->post("/t/school-demo/jee-mocks/exam/$mockId/settings", [])->assertForbidden();
        $this->post("/t/school-demo/jee-mocks/exam/$mockId/candidate", [])->assertForbidden();
        $this->post('/t/school-demo/jee-mocks/publish', [])->assertForbidden();
    }

    public function test_gt11_demo_only_hidden_then_full_publish_upgrade(): void
    {
        [$tenant, $student, $jeeMock, $jeeRecord, $neetMock, $neetRecord] = $this->setupAll();
        $recordOf = fn (string $username) => (int) DB::table('student_account_links as links')
            ->join('users', 'users.id', '=', 'links.user_id')
            ->where('users.username', $username)->value('links.student_record_id');
        // Demo-only without any faculty account fails clearly.
        $this->assertSame(1, Artisan::call('mock:publish-gt11', ['tenant' => 'school-demo', '--demo-only' => true]));
        Artisan::call('mock:create-faculty-demo', ['tenant' => 'school-demo']);
        Artisan::call('mock:seed-faculty-accounts', ['tenant' => 'school-demo', '--count' => 3]);
        $demoRecord = MockFacultyDemo::recordIdForTenant($tenant->id);
        $facultyRecords = [$demoRecord, $recordOf('faculty1'), $recordOf('faculty2'), $recordOf('faculty3')];
        sort($facultyRecords);

        $this->assertSame(0, Artisan::call('mock:publish-gt11',
            ['tenant' => 'school-demo', '--demo-only' => true, '--dry-run' => true]));
        $this->assertSame(0, DB::table('jee_mocks')->where('title', 'JEE GT 11')->count());

        $this->assertSame(0, Artisan::call('mock:publish-gt11', ['tenant' => 'school-demo', '--demo-only' => true]));
        foreach (['jee' => 75, 'neet' => 180] as $track => $count) {
            $mock = DB::table($track.'_mocks')->where('title', strtoupper($track).' GT 11')->first();
            $this->assertNotNull($mock, "$track GT 11 published");
            $this->assertCount($count, json_decode($mock->questions, true));
            // ALL faculty reviewers are candidates, zero real students.
            $candidates = json_decode($mock->candidates, true);
            sort($candidates);
            $this->assertSame($facultyRecords, $candidates, "$track all faculty only");
            $this->assertSame(4, count($candidates), "$track candidate count = faculty count");
            $this->assertTrue(app(\App\Services\MockExamSettings::class)->entryClosed($mock));
            $this->assertSame('abcde_roll',
                app(\App\Services\MockExamSettings::class)->get($mock)['order'], "$track sets A-E");
        }
        // Real A-JEE student sees no GT-11 anywhere.
        $this->actingAs($student);
        $this->get('/jee')->assertOk()->assertDontSee('JEE GT 11');
        $gt11 = DB::table('jee_mocks')->where('title', 'JEE GT 11')->first();
        $this->get("/jee/$gt11->id/$jeeRecord")->assertNotFound();
        // faculty1 sees GT-11 in the lobby and can open it.
        $this->actingAs(User::where('username', 'faculty1')->firstOrFail());
        $this->get('/jee')->assertOk()->assertSee('JEE GT 11');
        $this->get("/jee/$gt11->id/".$recordOf('faculty1'))->assertOk();
        // Demo sees and can start GT-11 (entry closed bypass).
        $this->actingAs($this->demoUser());
        $this->get('/jee')->assertOk()->assertSee('JEE GT 11');
        $this->post("/jee/$gt11->id/$demoRecord/start", ['roll' => MockFacultyDemo::ROLL])
            ->assertRedirect(route('jee.attempt', [$gt11->id, $demoRecord]));

        // Faculty created AFTER GT-11 exists join it: per-faculty create
        // and seed both add candidacy to every existing mock incl. GT-11.
        Artisan::call('mock:create-faculty-reviewer', ['tenant' => 'school-demo',
            '--username' => 'late.faculty', '--password' => 'late-secret',
            '--name' => 'Late Faculty', '--subject' => 'Biology']);
        Artisan::call('mock:seed-faculty-accounts', ['tenant' => 'school-demo', '--count' => 5]);
        foreach (['jee', 'neet'] as $track) {
            $candidates = json_decode(DB::table($track.'_mocks')
                ->where('title', strtoupper($track).' GT 11')->value('candidates'), true);
            foreach (['late.faculty', 'faculty4', 'faculty5'] as $username) {
                $this->assertContains($recordOf($username), $candidates,
                    "$track GT 11 includes $username");
            }
            $this->assertSame(7, count($candidates), "$track 7 faculty candidates");
        }
        // Idempotent demo-only re-run: same mock, candidates refreshed to
        // exactly the faculty set, questions/attempts untouched.
        $this->assertSame(0, Artisan::call('mock:publish-gt11', ['tenant' => 'school-demo', '--demo-only' => true]));
        $rerun = DB::table('jee_mocks')->where('title', 'JEE GT 11')->first();
        $this->assertSame($gt11->id, $rerun->id);
        $this->assertSame(7, count(json_decode($rerun->candidates, true)));
        $this->assertCount(75, json_decode($rerun->questions, true));
        $this->assertSame(1, DB::table('jee_attempts')->where('jee_mock_id', $gt11->id)
            ->where('student_record_id', $demoRecord)->count(), 'attempt kept on re-run');

        // Full publish upgrade: same mock id, A candidates + ALL faculty,
        // attempts kept.
        $this->assertSame(0, Artisan::call('mock:publish-gt11', ['tenant' => 'school-demo']));
        $upgraded = DB::table('jee_mocks')->where('title', 'JEE GT 11')->first();
        $this->assertSame($gt11->id, $upgraded->id);
        $candidates = json_decode($upgraded->candidates, true);
        $this->assertContains($jeeRecord, $candidates);
        foreach (['studentadminsimplify', 'faculty1', 'faculty5', 'late.faculty'] as $username) {
            $this->assertContains($recordOf($username), $candidates, "full publish keeps $username");
        }
        $neet = DB::table('neet_mocks')->where('title', 'NEET GT 11')->first();
        $this->assertContains($neetRecord, json_decode($neet->candidates, true));
        $this->assertContains($recordOf('faculty1'), json_decode($neet->candidates, true));
        $this->assertSame(1, DB::table('jee_attempts')->where('jee_mock_id', $gt11->id)
            ->where('student_record_id', $demoRecord)->count(), 'demo attempt kept');
    }

    public function test_per_faculty_reviewer_account_and_admin_list(): void
    {
        [$tenant] = $this->setupAll();
        Artisan::call('mock:create-faculty-demo', ['tenant' => 'school-demo']);
        $this->assertSame(0, Artisan::call('mock:create-faculty-reviewer', [
            'tenant' => 'school-demo', '--username' => 'physics.ravi',
            '--password' => 'ravi-secret-1', '--name' => 'Ravi Kumar', '--subject' => 'Physics']));
        $ravi = User::where('username', 'physics.ravi')->firstOrFail();
        $this->assertTrue((bool) $ravi->is_demo);
        $this->assertSame('Physics', $ravi->faculty_subject);
        $record = DB::table('student_account_links')->where('user_id', $ravi->id)->value('student_record_id');
        $this->assertContains((int) $record, json_decode(DB::table('jee_mocks')->value('candidates'), true));
        $this->assertContains((int) $record, json_decode(DB::table('neet_mocks')->value('candidates'), true));
        // Login by own username; editor works; admin surfaces denied.
        $this->post('/login', ['account_type' => 'staff', 'email' => 'physics.ravi',
            'password' => 'ravi-secret-1'])->assertRedirect(route('jee.index'));
        $this->get('/jee')->assertOk()->assertSee('JEE GT 10');
        $this->get('/t/school-demo/jee-mocks/questions')->assertOk();
        $this->get('/t/school-demo/faculty-reviewers')->assertForbidden();
        // Invalid subject / short password rejected.
        $this->assertSame(1, Artisan::call('mock:create-faculty-reviewer', [
            'tenant' => 'school-demo', '--username' => 'x.teacher', '--password' => 'long-enough',
            '--name' => 'X', '--subject' => 'English']));
        // Admin list page + command list, no passwords.
        $admin = User::factory()->create();
        DB::table('tenant_memberships')->insert(['tenant_id' => $tenant->id, 'user_id' => $admin->id,
            'role' => 'owner', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($admin)->get('/t/school-demo/faculty-reviewers')->assertOk()
            ->assertSee('Ravi Kumar')->assertSee('physics.ravi')->assertSee('studentadminsimplify')
            ->assertDontSee('ravi-secret-1');
        $this->assertSame(0, Artisan::call('mock:list-faculty-reviewers', ['tenant' => 'school-demo']));
        $this->assertStringNotContainsString('ravi-secret-1', Artisan::output());
    }

    public function test_question_error_reports_inbox_and_own_reports(): void
    {
        [$tenant, $student, $jeeMock] = $this->setupAll();
        Artisan::call('mock:create-faculty-reviewer', ['tenant' => 'school-demo',
            '--username' => 'chem.meena', '--password' => 'meena-secret', '--name' => 'Meena S',
            '--subject' => 'Chemistry']);
        $meena = User::where('username', 'chem.meena')->firstOrFail();
        $this->actingAs($meena);
        // Flag from editor context: subject auto-filled from question (Physics).
        $this->post('/t/school-demo/question-errors', ['track' => 'jee', 'source' => 'mock',
            'source_id' => $jeeMock, 'question_number' => 2, 'exam_title' => 'JEE GT 10',
            'note' => 'Option C wrong value'])->assertRedirect();
        $report = DB::table('mock_question_error_reports')->first();
        $this->assertSame('Physics', $report->subject);
        $this->assertSame('Meena S', $report->reporter_name);
        $this->assertSame('open', $report->status);
        // Faculty sees own reports; cannot mark fixed.
        $this->get('/t/school-demo/question-errors')->assertOk()->assertSee('Option C wrong value');
        $this->post("/t/school-demo/question-errors/$report->id/fixed")->assertForbidden();
        // Another reviewer does not see Meena's report.
        Artisan::call('mock:create-faculty-demo', ['tenant' => 'school-demo']);
        $this->actingAs($this->demoUser());
        $this->get('/t/school-demo/question-errors')->assertOk()->assertDontSee('Option C wrong value');
        // Admin inbox: filter, editor link, mark fixed, reopen.
        $admin = User::factory()->create();
        DB::table('tenant_memberships')->insert(['tenant_id' => $tenant->id, 'user_id' => $admin->id,
            'role' => 'org_admin', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($admin);
        $this->get('/t/school-demo/question-errors?status=open&subject=Physics')->assertOk()
            ->assertSee('Option C wrong value')->assertSee('Meena S')->assertSee('Open in editor');
        $this->get('/t/school-demo/question-errors?status=fixed')->assertOk()
            ->assertDontSee('Option C wrong value');
        $this->post("/t/school-demo/question-errors/$report->id/fixed")->assertRedirect();
        $this->assertSame('fixed', DB::table('mock_question_error_reports')->value('status'));
        $this->assertNotNull(DB::table('mock_question_error_reports')->value('fixed_at'));
        // Faculty sees status updated.
        $this->actingAs($meena)->get('/t/school-demo/question-errors')->assertOk()->assertSee('Fixed');
    }

    public function test_sets_a_to_e_by_roll_and_gt11_default(): void
    {
        [$tenant] = $this->setupAll();
        $settings = app(\App\Services\MockExamSettings::class);
        $candidates = [];
        $batch = DB::table('academic_batches')->where('name', 'A - JEE(2026-27)')->value('id');
        for ($i = 1; $i <= 10; $i++) {
            $candidates[] = DB::table('student_records')->insertGetId(
                ['academic_batch_id' => $batch, 'roll' => (string) (12110 + $i), 'name' => 'S'.$i]);
        }
        $mock = (object) ['candidates' => json_encode($candidates),
            'settings' => json_encode(['order' => 'abcde_roll'])];
        $sets = array_values(array_map(fn ($a) => $a['set'], $settings->abcAssignments($mock, 'ABCDE')));
        $this->assertSame(['A','B','C','D','E','A','B','C','D','E'], $sets);
        foreach ($candidates as $i => $recordId) {
            $this->assertSame('ABCDE'[$i % 5], $settings->paperSet($mock, (string) (12111 + $i), $recordId));
        }
        // Set E paper is a real seeded permutation with answers remapped.
        $questions = $this->questions(25);
        $paperE = app(\App\Services\JeeMockPaper::class)->forSet($questions, 'E', 'seed');
        $this->assertCount(25, $paperE);
        foreach ($paperE as $q) {
            $this->assertContains($q['answer'], ['A', 'B', 'C', 'D']);
            $this->assertSame('b', $q['options'][$q['answer']], 'answer follows option shuffle');
        }
        $paperE2 = app(\App\Services\JeeMockPaper::class)->forSet($questions, 'E', 'seed');
        $this->assertSame(array_column($paperE, 'source_number'), array_column($paperE2, 'source_number'),
            'set E deterministic');
        // GT-11 publish defaults to abcde_roll.
        Artisan::call('mock:create-faculty-demo', ['tenant' => 'school-demo']);
        Artisan::call('mock:publish-gt11', ['tenant' => 'school-demo', '--demo-only' => true]);
        foreach (['jee', 'neet'] as $track) {
            $gt11 = DB::table($track.'_mocks')->where('title', strtoupper($track).' GT 11')->first();
            $this->assertSame('abcde_roll', $settings->get($gt11)['order'], "$track GT-11 sets A-E");
        }
    }

    public function test_seed_faculty_50_admin_page_excel_upload_and_login(): void
    {
        [$tenant, $student] = $this->setupAll();
        Artisan::call('mock:create-faculty-demo', ['tenant' => 'school-demo']);
        $this->assertSame(0, Artisan::call('mock:seed-faculty-accounts',
            ['tenant' => 'school-demo', '--dry-run' => true]));
        $this->assertSame(0, DB::table('users')->where('username', 'like', 'faculty%')->count());

        $this->assertSame(0, Artisan::call('mock:seed-faculty-accounts', ['tenant' => 'school-demo']));
        $this->assertSame(50, DB::table('users')->where('username', 'like', 'faculty%')
            ->where('username', '!=', 'studentadminsimplify')->count());
        $f1 = User::where('username', 'faculty1')->firstOrFail();
        $this->assertTrue(Hash::check('faculty1@123', $f1->password));
        $f50 = User::where('username', 'faculty50')->firstOrFail();
        $this->assertTrue(Hash::check('faculty50@123', $f50->password));
        // Candidate in every mock.
        foreach (['jee', 'neet'] as $track) {
            $record = DB::table('student_account_links')->where('user_id', $f1->id)->value('student_record_id');
            $this->assertContains((int) $record, json_decode(DB::table($track.'_mocks')->value('candidates'), true));
        }
        // Admin edits faculty1, then re-seed must preserve password + edits.
        $admin = User::factory()->create();
        DB::table('tenant_memberships')->insert(['tenant_id' => $tenant->id, 'user_id' => $admin->id,
            'role' => 'owner', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($admin);
        $this->get('/t/school-demo/faculty-reviewers')->assertOk()
            ->assertSee('faculty50')->assertSee('studentadminsimplify')->assertDontSee('faculty1@123');
        $this->post("/t/school-demo/faculty-reviewers/$f1->id", [
            'name' => 'Real Name One', 'emp_id' => 'EMP001', 'school' => 'Simplify School',
            'subject' => 'Physics', 'status' => 'active'])->assertRedirect();
        $this->post("/t/school-demo/faculty-reviewers/$f1->id/reset-password",
            ['password' => 'changed-pass-1'])->assertRedirect();
        $this->assertSame(0, Artisan::call('mock:seed-faculty-accounts', ['tenant' => 'school-demo']));
        $f1->refresh();
        $this->assertSame('Real Name One', $f1->name);
        $this->assertSame('EMP001', $f1->emp_id);
        $this->assertTrue(Hash::check('changed-pass-1', $f1->password), 're-seed keeps password');
        $this->assertSame(50, DB::table('users')->where('username', 'like', 'faculty%')
            ->where('username', '!=', 'studentadminsimplify')->count());

        // Excel download: headers + 51 rows (50 faculty + demo), no passwords.
        $response = $this->get('/t/school-demo/faculty-reviewers.xlsx')->assertOk();
        $tmp = tempnam(sys_get_temp_dir(), 'faculty-').'.xlsx';
        file_put_contents($tmp, $response->getContent());
        $csv = app(\App\Services\JeeWorkbook::class)->csv($tmp);
        @unlink($tmp);
        $lines = array_values(array_filter(explode("\n", trim($csv))));
        $this->assertStringStartsWith('Username,Password,Name,"Emp ID",School,Subject,Status', trim($lines[0]));
        $this->assertCount(52, $lines, 'header + 50 faculty + demo');
        $this->assertStringNotContainsString('changed-pass-1', $csv);
        $this->assertStringContainsString('faculty50', $csv);

        // Upload preview + confirm updates fields; unknown username rejected.
        $upload = "Username,Password,Name,Emp ID,School,Subject,Status\n"
            ."faculty2,,Second Teacher,EMP002,Other School,Chemistry,active\n"
            ."faculty99,,Ghost,EMP099,Nowhere,Physics,active\n"
            ."faculty3,new-pass-3,Third Teacher,EMP003,Third School,Biology,inactive\n";
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('faculty.csv', $upload);
        $this->post('/t/school-demo/faculty-reviewers-upload', ['file' => $file])->assertRedirect();
        $this->get('/t/school-demo/faculty-reviewers')->assertOk()
            ->assertSee('unknown username')->assertSee('faculty2');
        $this->post('/t/school-demo/faculty-reviewers-upload/confirm')->assertRedirect();
        $f2 = User::where('username', 'faculty2')->firstOrFail();
        $this->assertSame('Second Teacher', $f2->name);
        $this->assertSame('EMP002', $f2->emp_id);
        $this->assertSame('Chemistry', $f2->faculty_subject);
        $this->assertTrue(Hash::check('faculty2@123', $f2->password), 'blank password column keeps password');
        $f3 = User::where('username', 'faculty3')->firstOrFail();
        $this->assertTrue(Hash::check('new-pass-3', $f3->password));
        $this->assertSame(0, DB::table('users')->where('username', 'faculty99')->count());

        // Non-admin denied; inactive faculty cannot login; active faculty can.
        $this->actingAs($student)->get('/t/school-demo/faculty-reviewers')->assertForbidden();
        $this->post('/logout');
        $this->post('/login', ['account_type' => 'staff', 'email' => 'faculty3',
            'password' => 'new-pass-3'])->assertSessionHasErrors('email');
        $this->post('/login', ['account_type' => 'staff', 'email' => 'faculty2',
            'password' => 'faculty2@123'])->assertRedirect(route('jee.index'));
        $this->get('/jee')->assertOk()->assertSee('JEE GT 10');
        $this->get('/t/school-demo/faculty-reviewers')->assertForbidden();
    }
    public function test_studentadmin_exact_student_all_exams_open_no_answers(): void
    {
        [$tenant, $student, $jeeMock, $jeeRecord, $neetMock] = $this->setupAll();
        $this->assertSame(0, Artisan::call('mock:create-faculty-demo', ['tenant' => 'school-demo']));
        $demoRecord = MockFacultyDemo::recordIdForTenant($tenant->id);
        // Not a candidate anywhere + every exam entry-locked: still open.
        foreach (['jee', 'neet'] as $track) {
            DB::table($track.'_mocks')->update(['candidates' => json_encode([])]);
        }
        $settings = json_encode(['order' => 'original', 'result_mode' => 'later', 'result_posted' => false,
            'entry_closed' => true, 'exam_date' => '2026-12-12', 'start_time' => '08:00']);
        $primeMock = DB::table('prime_mocks')->insertGetId(['tenant_id' => $tenant->id, 'title' => 'PRIME OT-08 Gr.6',
            'grade' => 6, 'seed' => 'seed', 'questions' => json_encode($this->questions()),
            'candidates' => json_encode([]), 'settings' => $settings, 'created_at' => now(), 'updated_at' => now()]);
        $simplifyBatch = DB::table('academic_batches')->insertGetId(['branch_id' =>
            DB::table('branches')->where('tenant_id', $tenant->id)->value('id'),
            'academic_year' => '2026-2027', 'name' => 'Simplify JEE']);

        // Student tab + Prime Foundation class.
        $this->post('/login', ['account_type' => 'student', 'class_id' => 'prime',
            'roll' => 'studentadminsimplify', 'password' => 'studentadminsimplify'])
            ->assertRedirect(route('prime.index'));
        $this->get('/prime')->assertOk()->assertSee('PRIME OT-08 Gr.6')
            ->assertSee('JEE')->assertSee('NEET')->assertSee('Prime Foundation')
            ->assertDontSee('Entry closed');
        $this->get('/jee')->assertOk()->assertSee('JEE GT 10')->assertDontSee('Entry closed');
        $this->get('/neet')->assertOk()->assertSee('NEET GT 10')->assertDontSee('Entry closed');
        // Locked Prime exam starts; exact student console + answer/solution.
        $this->post("/prime/$primeMock/$demoRecord/start")->assertRedirect(route('prime.attempt', [$primeMock, $demoRecord]));
        $this->get("/prime/$primeMock/$demoRecord")->assertOk()
            ->assertDontSee('Answer key')->assertDontSee('Sol 1')->assertDontSee('Skip reading');
        $this->post('/logout');

        // Student tab + Simplify JEE class.
        $this->post('/login', ['account_type' => 'student', 'class_id' => (string) $simplifyBatch,
            'roll' => 'studentadminsimplify', 'password' => 'studentadminsimplify'])
            ->assertRedirect(route('jee.index'));
        $this->post("/jee/$jeeMock/$demoRecord/start")->assertRedirect(route('jee.attempt', [$jeeMock, $demoRecord]));
        $this->get("/jee/$jeeMock/$demoRecord")->assertOk()
            ->assertDontSee('Answer key')->assertDontSee('Sol 1')->assertDontSee('Skip reading');
        $this->post("/neet/$neetMock/$demoRecord/start")->assertRedirect(route('neet.attempt', [$neetMock, $demoRecord]));
        $this->get("/neet/$neetMock/$demoRecord")->assertOk()->assertDontSee('Answer key')->assertDontSee('Sol 1');
    }
}
