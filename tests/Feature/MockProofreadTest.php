<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MockFacultyDemo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
/** Faculty proofread: tick done + auto-advance data, mention error,
 *  change inline on student-view console. Students never see it. */
class MockProofreadTest extends TestCase
{
    use RefreshDatabase;
    private function setupAll(): array
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-pr', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'A - JEE(2026-27)']);
        $student = User::factory()->create();
        $record = DB::table('student_records')->insertGetId(['academic_batch_id' => $batch,
            'roll' => '12101', 'name' => 'Asha']);
        DB::table('student_account_links')->insert(['tenant_id' => $tenant->id,
            'student_record_id' => $record, 'user_id' => $student->id, 'verified_at' => now(),
            'created_at' => now(), 'updated_at' => now()]);
        $rows = [];
        for ($i = 1; $i <= 4; $i++) {
            $rows[] = ['subject' => 'Physics', 'grade' => 12, 'chapter' => 'GT 11',
                'portion' => 'Question '.$i, 'difficulty' => 'easy', 'kind' => 'mcq',
                'question' => 'Q'.$i.'?', 'option_a' => 'a'.$i, 'option_b' => 'b'.$i,
                'option_c' => 'c'.$i, 'option_d' => 'd'.$i, 'answer' => 'B',
                'solution' => 'Sol '.$i, 'source_number' => $i];
        }
        $settings = json_encode(['order' => 'original', 'entry_closed' => true]);
        $mock = DB::table('jee_mocks')->insertGetId(['tenant_id' => $tenant->id,
            'title' => 'JEE GT 11', 'grade' => 12, 'seed' => 'seed',
            'questions' => json_encode($rows), 'candidates' => json_encode([$record]),
            'settings' => $settings, 'created_at' => now(), 'updated_at' => now()]);
        // Bank copy of Q2 for sync check.
        DB::table('jee_questions')->insert(['tenant_id' => $tenant->id, 'grade' => 12,
            'subject' => 'Physics', 'kind' => 'mcq', 'chapter' => 'GT 11',
            'portion' => 'Question 2', 'difficulty' => 'easy',
            'content' => json_encode($rows[1]),
            'fingerprint' => \App\Services\MockQuestionEditor::fingerprint($rows[1]),
            'created_at' => now(), 'updated_at' => now()]);
        Artisan::call('mock:create-faculty-demo', ['tenant' => 'school-pr']);
        $demo = User::where('email', MockFacultyDemo::EMAIL)->firstOrFail();
        $demoRecord = MockFacultyDemo::recordIdForTenant($tenant->id);
        return [$tenant, $student, $record, $mock, $demo, $demoRecord];
    }

    public function test_faculty_tick_error_change_and_student_denied(): void
    {
        [$tenant, $student, $record, $mock, $demo, $demoRecord] = $this->setupAll();

        // Faculty console shows proofread bar; tick persists.
        $this->actingAs($demo)->post("/jee/$mock/$demoRecord/start", ['roll' => MockFacultyDemo::ROLL]);
        $this->get("/jee/$mock/$demoRecord")->assertOk()
            ->assertSee('✓ Proof read done', false)->assertSee('⚠ Mention error', false)
            ->assertSee('✎ Change', false)->assertSee('Faculty proofread', false)
            ->assertSee('Proofread not done', false)
            ->assertSee('<kbd>Ctrl+Enter</kbd>', false)->assertSee('<kbd>Ctrl+E</kbd>', false)
            ->assertSee('<kbd>Ctrl+K</kbd>', false)->assertSee('<kbd>Ctrl+S</kbd>', false)
            ->assertSee('data-shortcut="Ctrl+Enter"', false)
            ->assertSee('title="Shortcut: Ctrl+S', false)
            ->assertSee('button[data-shortcut]:hover::after', false)
            ->assertDontSee('<kbd>P</kbd>', false)
            ->assertSee('Keyboard shortcuts (faculty proofread only, 2-key)', false)
            ->assertSee("target.tagName === 'TEXTAREA'", false)
            ->assertSee('__prSaveNext', false);
        $this->postJson("/jee/$mock/$demoRecord/proofread/done", ['question_number' => 1])
            ->assertOk()->assertJson(['ok' => true, 'my_done' => 1, 'overall_done' => 1, 'total' => 4]);
        // Idempotent tick.
        $this->postJson("/jee/$mock/$demoRecord/proofread/done", ['question_number' => 1])
            ->assertOk()->assertJson(['my_done' => 1]);
        $this->assertDatabaseHas('mock_question_proofreads', ['tenant_id' => $tenant->id,
            'track' => 'jee', 'mock_id' => $mock, 'question_number' => 1,
            'faculty_user_id' => $demo->id]);
        // Reload: tick state in payload (map tick rendered by JS from this).
        $this->get("/jee/$mock/$demoRecord")->assertOk()->assertSee('prDone', false);

        // Mention error saves to inbox with type.
        $this->postJson("/jee/$mock/$demoRecord/proofread/error", ['question_number' => 2,
            'error_type' => 'Answer key error', 'note' => 'Answer should be C'])
            ->assertOk()->assertJson(['ok' => true]);
        $this->assertDatabaseHas('mock_question_error_reports', ['track' => 'jee',
            'source_id' => $mock, 'question_number' => 2,
            'error_type' => 'Answer key error', 'note' => 'Answer should be C',
            'reporter_user_id' => $demo->id, 'status' => 'open']);

        // Change inline: question/options/answer/solution sync mock+bank.
        $this->postJson("/jee/$mock/$demoRecord/proofread/change", ['question_number' => 2,
            'question' => 'Q2 corrected?', 'option_a' => 'a2', 'option_b' => 'b2',
            'option_c' => 'c2 fixed', 'option_d' => 'd2', 'answer' => 'C',
            'solution' => 'Sol 2 corrected'])->assertOk()->assertJson(['ok' => true]);
        $q = json_decode(DB::table('jee_mocks')->where('id', $mock)->value('questions'), true)[1];
        $this->assertSame('Q2 corrected?', $q['question']);
        $this->assertSame('C', $q['answer']);
        $this->assertSame('Sol 2 corrected', $q['solution']);
        $bank = json_decode(DB::table('jee_questions')->value('content'), true);
        $this->assertSame('C', $bank['answer'], 'bank synced');
        $this->assertDatabaseHas('audit_logs', ['action' => 'mock.question.proofread_change',
            'actor_user_id' => $demo->id]);

        // Real attempt exists: change needs explicit confirm.
        DB::table('jee_attempts')->insert(['jee_mock_id' => $mock, 'student_record_id' => $record,
            'paper_set' => 'O', 'state' => '{}', 'started_at' => now()->timestamp]);
        $this->postJson("/jee/$mock/$demoRecord/proofread/change", ['question_number' => 3,
            'question' => 'Q3?', 'option_a' => 'a3', 'option_b' => 'b3', 'option_c' => 'c3',
            'option_d' => 'd3', 'answer' => 'B', 'solution' => 'Sol 3'])
            ->assertStatus(422)->assertJson(['needs_confirm' => true, 'real_attempts' => 1]);

        // Real student: no bar, endpoints 403.
        $this->actingAs($student);
        DB::table('jee_mocks')->where('id', $mock)->update(['settings' => json_encode(['order' => 'original'])]);
        $this->post("/jee/$mock/$record/start", ['roll' => '12101']);
        $this->get("/jee/$mock/$record")->assertOk()->assertDontSee('Proof read done')
            ->assertDontSee('proofread-bar', false)
            ->assertDontSee('<kbd>Ctrl+Enter</kbd>', false)
            ->assertDontSee('Keyboard shortcuts (faculty proofread only, 2-key)', false);
        $this->postJson("/jee/$mock/$record/proofread/done", ['question_number' => 1])->assertForbidden();
        $this->postJson("/jee/$mock/$record/proofread/error", ['question_number' => 1,
            'error_type' => 'Other', 'note' => 'x'])->assertForbidden();
        $this->postJson("/jee/$mock/$record/proofread/change", ['question_number' => 1,
            'question' => 'x', 'option_a' => 'a', 'option_b' => 'b', 'option_c' => 'c',
            'option_d' => 'd', 'answer' => 'A', 'solution' => 's'])->assertForbidden();
    }

    public function test_admin_progress_in_error_inbox(): void
    {
        [$tenant, $student, $record, $mock, $demo, $demoRecord] = $this->setupAll();
        $this->actingAs($demo)->postJson("/jee/$mock/$demoRecord/proofread/done", ['question_number' => 1])->assertOk();
        $this->postJson("/jee/$mock/$demoRecord/proofread/done", ['question_number' => 2])->assertOk();
        $admin = User::factory()->create();
        DB::table('tenant_memberships')->insert(['tenant_id' => $tenant->id, 'user_id' => $admin->id,
            'role' => 'owner', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($admin)->get("/t/{$tenant->slug}/question-errors")->assertOk()
            ->assertSee('Faculty proofread progress')->assertSee('JEE GT 11')
            ->assertSee('2/4', false)->assertSee($demo->name);
    }
}
