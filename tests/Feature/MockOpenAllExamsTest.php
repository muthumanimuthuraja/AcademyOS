<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MockExamSettings;
use App\Services\MockOpenAllExams;
use App\Services\MockQuestionNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MockOpenAllExamsTest extends TestCase
{
    use RefreshDatabase;
    private function setupAll(): array
    {
        $tenant = Tenant::create(['name'=>'School','slug'=>'school-o','type'=>'academy']);
        $owner = User::factory()->create(); $tenant->memberships()->create(['user_id'=>$owner->id,'role'=>'owner']);
        $branch = $tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
        $mk = function (string $batch, array $students) use ($branch) {
            $bid = DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>$batch]);
            $ids = [];
            foreach ($students as [$roll,$name]) $ids[] = DB::table('student_records')
                ->insertGetId(['academic_batch_id'=>$bid,'roll'=>$roll,'name'=>$name]);
            return $ids;
        };
        $jee = $mk('A - JEE(2026-27)', [['12101','Asha'],['12102','Bala']]);
        $neet = $mk('A - NEET(2026-27)', [['12201','Chitra']]);
        $simplify = $mk('Simplify JEE', [['13001','Dharsan']]);
        $q = [['subject'=>'Physics','kind'=>'mcq','question'=>'Q?','option_a'=>'a','option_b'=>'b',
            'option_c'=>'c','option_d'=>'d','answer'=>'A','solution'=>'S']];
        $gated = json_encode(['order'=>'abc_roll','exam_date'=>'2026-12-12','start_time'=>'08:00',
            'end_time'=>'13:00','result_mode'=>'later','result_posted'=>false,
            'result_publish_at'=>'2026-12-12T10:30:00Z','result_publish_mode'=>null]);
        $jeeMock = DB::table('jee_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'JEE GT 09','grade'=>12,
            'seed'=>'s','questions'=>json_encode($q),'candidates'=>'[]','settings'=>$gated,
            'created_at'=>now(),'updated_at'=>now()]);
        $simplifyMock = DB::table('jee_mocks')->insertGetId(['tenant_id'=>$tenant->id,
            'title'=>'JEE GT-10 — Simplify JEE','grade'=>12,'seed'=>'s','questions'=>json_encode($q),
            'candidates'=>json_encode($simplify),
            'settings'=>json_encode(['order'=>'abc_roll','exam_date'=>'2026-12-12','start_time'=>'08:00',
                'result_mode'=>'later','result_posted'=>false,'result_publish_mode'=>'same_day_16']),
            'created_at'=>now(),'updated_at'=>now()]);
        $neetMock = DB::table('neet_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'NEET GT 09','grade'=>12,
            'seed'=>'s','questions'=>json_encode($q),'candidates'=>'[]','settings'=>$gated,
            'created_at'=>now(),'updated_at'=>now()]);
        $neetKept = DB::table('neet_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'NEET GT 10','grade'=>12,
            'seed'=>'s','questions'=>json_encode($q),'candidates'=>json_encode([999]),
            'created_at'=>now(),'updated_at'=>now()]);
        DB::table('jee_attempts')->insert(['jee_mock_id'=>$simplifyMock,'student_record_id'=>$simplify[0],
            'paper_set'=>'A','started_at'=>now()->timestamp,'submitted_at'=>now()->timestamp,'score'=>4,'state'=>'{}']);
        return [$tenant,$owner,$jee,$neet,$simplify,$jeeMock,$simplifyMock,$neetMock,$neetKept];
    }
    public function test_open_all_exams_clears_gates_restores_candidates_idempotent(): void
    {
        [$tenant,$owner,$jee,$neet,$simplify,$jeeMock,$simplifyMock,$neetMock,$neetKept] = $this->setupAll();
        // Dry run writes nothing.
        $dry = app(MockOpenAllExams::class)->run($tenant->id, true);
        $this->assertSame([], json_decode(DB::table('jee_mocks')->find($jeeMock)->candidates, true));
        $byId = collect($dry['mocks'])->keyBy(fn ($m) => $m['track'].$m['id']);
        $this->assertSame(2, $byId['jee'.$jeeMock]['candidates_after']);
        $this->assertSame(1, $byId['neet'.$neetMock]['candidates_after']);
        $this->assertContains('result_publish_mode', $byId['jee'.$simplifyMock]['gates_cleared']);

        $this->assertSame(0, Artisan::call('mock:open-all-exams', ['tenant'=>'school-o']));
        $settings = app(MockExamSettings::class);
        foreach ([['jee',$jeeMock,$jee],['jee',$simplifyMock,$simplify],['neet',$neetMock,$neet]] as [$track,$id,$expected]) {
            $mock = DB::table($track.'_mocks')->find($id);
            $this->assertSame($expected, json_decode($mock->candidates, true), "$track #$id candidates");
            $s = $settings->get($mock);
            $this->assertNull($s['exam_date']); $this->assertNull($s['start_time']); $this->assertNull($s['end_time']);
            $this->assertSame('immediate', $s['result_mode']); $this->assertTrue($s['result_posted']);
            $this->assertNull($s['result_publish_at']); $this->assertNull($s['result_publish_mode']);
            $this->assertTrue($settings->entryOpen($mock));
            $this->assertTrue($settings->resultVisibleFor($mock, now()->timestamp));
        }
        // Mock that already had candidates keeps them; attempts untouched.
        $this->assertSame([999], json_decode(DB::table('neet_mocks')->find($neetKept)->candidates, true));
        $this->assertSame(1, DB::table('jee_attempts')->count());
        // Idempotent: second run restores 0, clears no gates.
        $again = app(MockOpenAllExams::class)->run($tenant->id);
        foreach ($again['mocks'] as $m) {
            $this->assertSame(0, $m['restored']);
            $this->assertSame([], $m['gates_cleared']);
        }
    }
    public function test_login_shows_all_batches_after_dec_12(): void
    {
        $this->setupAll();
        Carbon::setTestNow(Carbon::create(2026, 12, 13, 10, 0, 0, 'Asia/Kolkata'));
        $this->assertFalse(MockExamSettings::simplifyOnlyToday());
        $this->get('/login')->assertOk()
            ->assertSee('A - JEE(2026-27)')->assertSee('A - NEET(2026-27)')->assertSee('Simplify JEE');
        Carbon::setTestNow();
    }
    public function test_trailing_backslash_cleanup_preserves_latex_and_answer(): void
    {
        [$tenant] = $this->setupAll();
        $row = ['subject'=>'Physics','kind'=>'mcq',
            'question'=>'Matrix $\\begin{pmatrix} a \\\\ b \\end{pmatrix}$ value is :\\',
            'option_a'=>'Torque and energy\\','option_b'=>'b \\','option_c'=>'c','option_d'=>'d',
            'answer'=>'A','solution'=>'Cost is \\$5 and done\\'];
        DB::table('jee_questions')->insert(['tenant_id'=>$tenant->id,'grade'=>12,'subject'=>'Physics',
            'kind'=>'mcq','chapter'=>'GT','portion'=>'Q','difficulty'=>'medium','fingerprint'=>'x',
            'content'=>json_encode($row),'created_at'=>now(),'updated_at'=>now()]);
        $mock = DB::table('jee_mocks')->where('title','JEE GT 09')->value('id');
        DB::table('jee_mocks')->where('id',$mock)->update(['questions'=>json_encode([$row])]);
        // Dry run writes nothing.
        $this->assertSame(0, Artisan::call('mock:clean-trailing-backslashes',
            ['tenant'=>'school-o','--dry-run'=>true]));
        $this->assertStringEndsWith('\\', json_decode(DB::table('jee_mocks')->find($mock)->questions,true)[0]['question']);
        $this->assertSame(0, Artisan::call('mock:clean-trailing-backslashes', ['tenant'=>'school-o']));
        $after = json_decode(DB::table('jee_mocks')->find($mock)->questions,true)[0];
        $this->assertSame('Matrix $\\begin{pmatrix} a \\\\ b \\end{pmatrix}$ value is :', $after['question']);
        $this->assertSame('Torque and energy', $after['option_a']);
        $this->assertSame('b', $after['option_b']);
        $this->assertSame('Cost is \\$5 and done', $after['solution']);
        $this->assertSame('A', $after['answer']);
        $bank = json_decode(DB::table('jee_questions')->first()->content,true);
        $this->assertSame($after['question'], $bank['question']);
        // Idempotent: second run changes 0 fields.
        $r = app(MockQuestionNormalizer::class)->cleanTrailingBackslashesTenant($tenant->id);
        $this->assertSame(0, $r['tracks']['jee']['bank_fields']);
        $this->assertSame([], $r['tracks']['jee']['mocks']);
        // normalizeRow also strips (future imports/editor saves).
        [$cleaned,$changed] = app(MockQuestionNormalizer::class)->cleanTrailingBackslashesRow($row);
        $this->assertSame(4, $changed);
    }
    public function test_neet_admin_list_and_live_monitor_load(): void
    {
        [$tenant,$owner,,,,,$neetMock] = $this->setupAll();
        $this->actingAs($owner)->get(route('tenant.neet.index', $tenant))->assertOk();
        $this->actingAs($owner)->get(route('tenant.neet.exam.live', [$tenant,$neetMock]))
            ->assertOk()->assertSee('Live monitor');
        $this->actingAs($owner)->get(route('tenant.neet.exam.live', [$tenant,$neetMock]).'?format=json')
            ->assertOk()->assertJsonStructure(['rows','at']);
    }
}
