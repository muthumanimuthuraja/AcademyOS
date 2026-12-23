<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FacultyQuestionEditorHubTest extends TestCase
{
    use RefreshDatabase;

    public function test_faculty_hub_select_exam_edit_audit_admin_sees_who_student_blocked(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-hub', 'type' => 'academy']);
        $owner = User::factory()->create(['name' => 'Owner']);
        $tenant->memberships()->create(['user_id' => $owner->id, 'role' => 'owner']);
        $faculty = User::factory()->create(['name' => 'Faculty One', 'username' => 'ses014', 'is_demo' => true]);
        $tenant->memberships()->create(['user_id' => $faculty->id, 'role' => 'faculty_demo']);
        DB::table('staff_members')->insert(['tenant_id' => $tenant->id, 'emp_id' => 'SES014',
            'name' => 'Faculty One', 'user_id' => $faculty->id, 'status' => 'active',
            'is_proofreader' => false, 'created_at' => now(), 'updated_at' => now()]);
        $row = ['subject' => 'Physics', 'grade' => 12, 'chapter' => '', 'portion' => '',
            'difficulty' => 'medium', 'kind' => 'mcq', 'question' => '2+2?',
            'option_a' => '3', 'option_b' => '4', 'option_c' => '5', 'option_d' => '6',
            'answer' => 'B', 'solution' => 'Four.', 'source_number' => 1];
        foreach (['jee' => 'JEE GT 14', 'neet' => 'NEET GT 12', 'prime' => 'PRIME OT-08 Gr.6'] as $t => $title) {
            DB::table($t.'_mocks')->insert(['tenant_id' => $tenant->id, 'title' => $title,
                'grade' => $t === 'prime' ? 6 : 12, 'seed' => 's',
                'questions' => json_encode([$row]), 'candidates' => '[]',
                'created_at' => now(), 'updated_at' => now()]);
        }
        $jeeId = DB::table('jee_mocks')->value('id');

        // Faculty landing/nav + hub lists all three tracks, select exam.
        $this->actingAs($faculty)->get(route('tenant.question-editor.index', $tenant))
            ->assertOk()->assertSee('Question Paper Editor')
            ->assertSee('JEE GT 14')->assertSee('NEET GT 12')->assertSee('PRIME OT-08 Gr.6')
            ->assertSee('Prime Foundation')->assertSee('Edit Questions');
        // Prime editor reachable for faculty (was blocked before).
        $primeId = DB::table('prime_mocks')->value('id');
        $this->get(route('tenant.prime.questions.edit', [$tenant, 'mock', $primeId, 1]))->assertOk();
        // Faculty edits + saves.
        $this->post(route('tenant.jee.questions.update', [$tenant, 'mock', $jeeId, 1]),
            array_merge($row, ['question' => '2+2 = ?', 'grade' => 12]))
            ->assertRedirect();
        $meta = json_decode(DB::table('audit_logs')
            ->where('action', 'mock.question.editor_change')->value('metadata'), true);
        $this->assertSame('SES014', $meta['emp_id']);
        $this->assertSame('Faculty One', $meta['faculty']);
        $this->assertSame(1, $meta['question_number']);
        $this->assertNotEmpty($meta['changes']); // old -> new
        // Admin sees who edited what.
        $this->actingAs($owner)->get(route('tenant.question-errors.index', $tenant))
            ->assertOk()->assertSee('Faculty Edit Activity')
            ->assertSee('Faculty One')->assertSee('SES014')->assertSee('JEE GT 14');
        $this->get(route('tenant.question-editor.index', $tenant))
            ->assertOk()->assertSee('Faculty Edit Activity');

        // Edit Questions -> SAME student console proofread view, even when
        // faculty record is NOT a candidate (Prime/new exams).
        $branch = DB::table('branches')->insertGetId(['tenant_id' => $tenant->id, 'name' => 'Main', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch, 'academic_year' => '2026-2027', 'name' => 'Faculty Demo']);
        $rec = DB::table('student_records')->insertGetId(['academic_batch_id' => $batch, 'roll' => 'FAC-SES014', 'name' => 'Faculty One']);
        DB::table('student_account_links')->insert(['tenant_id' => $tenant->id, 'user_id' => $faculty->id, 'student_record_id' => $rec, 'created_at' => now(), 'updated_at' => now()]);
        foreach (['jee' => $jeeId, 'neet' => DB::table('neet_mocks')->value('id'), 'prime' => $primeId] as $t => $mid) {
            $this->actingAs($faculty)->get(route('tenant.question-editor.console', [$tenant, $t, $mid]))
                ->assertRedirect(route($t.'.attempt', [$mid, $rec]));
            $this->get(route($t.'.attempt', [$mid, $rec]))->assertOk()
                ->assertSee('Proof read done')->assertSee('Mention error');
        }
        // Student blocked.
        $student = User::factory()->create();
        $tenant->memberships()->create(['user_id' => $student->id, 'role' => 'student']);
        $this->actingAs($student)->get(route('tenant.question-editor.index', $tenant))->assertForbidden();
        $this->get(route('tenant.jee.questions.index', $tenant))->assertForbidden();
    }

    public function test_faculty_login_options_card_exam_list_exam_name_console_no_403(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-login', 'type' => 'academy']);
        // HOD faculty: previously landed on Staff Management -> 403,
        // logo/Overview -> 403, dashboard -> Student essentials.
        $faculty = User::factory()->create(['name' => 'HOD Faculty', 'username' => 'ses005',
            'is_demo' => true, 'password' => 'ses005']);
        $tenant->memberships()->create(['user_id' => $faculty->id, 'role' => 'faculty_demo']);
        DB::table('staff_members')->insert(['tenant_id' => $tenant->id, 'emp_id' => 'SES005',
            'name' => 'HOD Faculty', 'user_id' => $faculty->id, 'status' => 'active',
            'is_hod' => true, 'created_at' => now(), 'updated_at' => now()]);
        $branch = DB::table('branches')->insertGetId(['tenant_id' => $tenant->id, 'name' => 'Main', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch, 'academic_year' => '2026-2027', 'name' => 'Faculty Demo']);
        $rec = DB::table('student_records')->insertGetId(['academic_batch_id' => $batch, 'roll' => 'FAC-SES005', 'name' => 'HOD Faculty']);
        DB::table('student_account_links')->insert(['tenant_id' => $tenant->id, 'user_id' => $faculty->id, 'student_record_id' => $rec, 'created_at' => now(), 'updated_at' => now()]);

        $row = ['subject' => 'Physics', 'grade' => 12, 'chapter' => '', 'portion' => '',
            'difficulty' => 'medium', 'kind' => 'mcq', 'question' => '2+2?',
            'option_a' => '3', 'option_b' => '4', 'option_c' => '5', 'option_d' => '6',
            'answer' => 'B', 'solution' => 'Four.', 'source_number' => 1];
        DB::table('jee_mocks')->insert(['tenant_id' => $tenant->id, 'title' => 'JEE GT 14',
            'grade' => 12, 'seed' => 's', 'questions' => json_encode([$row]),
            'candidates' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        $jeeId = DB::table('jee_mocks')->value('id');
        $hub = route('tenant.question-editor.index', $tenant);
        // Login -> options dashboard (correct per Muthu), JEE & NEET
        // card -> all exams list, exam name -> proofread console.
        $this->post('/login', ['email' => 'ses005', 'password' => 'ses005'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk()->assertSee('Faculty options')
            ->assertSee('JEE & NEET mock tests')->assertSee('Prime Foundation mock tests')
            ->assertSee($hub.'#jee', false)->assertSee($hub.'#prime', false)
            ->assertDontSee('Student essentials')->assertDontSee('My exam results')
            ->assertDontSee('Staff Management');
        $console = route('tenant.question-editor.console', [$tenant, 'jee', $jeeId]);
        $this->get($hub)->assertOk()->assertSee('Question Paper Editor')
            ->assertSee('JEE GT 14')->assertSee('href="'.$console.'"', false)
            ->assertSee('Error reports')->assertSee('My Staff')
            ->assertDontSee('Staff Management')->assertDontSee('Student essentials')
            ->assertDontSee('>Overview<', false);
        $this->get($console)->assertRedirect(route('jee.attempt', [$jeeId, $rec]));
        // Old bookmarks redirect, never 403.
        $this->get(route('tenant.dashboard', $tenant))->assertRedirect(route('dashboard'));
        $this->get(route('tenant.staff.index', $tenant))
            ->assertRedirect(route('tenant.my-staff.index', $tenant));
        $this->get(route('tenant.my-staff.index', $tenant))->assertOk();
    }
}
