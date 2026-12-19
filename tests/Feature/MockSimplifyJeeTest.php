<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MockExamSettings;
use App\Services\MockLiveMonitor;
use App\Services\MockSetAnswerKey;
use App\Services\MockSimplifyJee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class MockSimplifyJeeTest extends TestCase
{
    use RefreshDatabase;
    private function setupAll(): array
    {
        $tenant = Tenant::create(['name'=>'School','slug'=>'school-y','type'=>'academy']);
        $owner = User::factory()->create(); $tenant->memberships()->create(['user_id'=>$owner->id,'role'=>'owner']);
        $branch = $tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
        DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>'A - JEE(2026-27)']);
        $rows = [];
        foreach (['Physics','Chemistry','Mathematics'] as $sub) for ($i=1;$i<=25;$i++)
            $rows[] = ['subject'=>$sub,'grade'=>12,'chapter'=>'GT 10','portion'=>'Question '.count($rows)+1,'difficulty'=>'easy',
                'kind'=> $i>20 ? 'numerical':'mcq','question'=>'Q'.(count($rows)+1).'?','option_a'=>'a','option_b'=>'b','option_c'=>'c','option_d'=>'d',
                'answer'=> $i>20 ? '4':'B','solution'=>'Sol','source_number'=>count($rows)+1];
        $gt10 = DB::table('jee_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'JEE GT 10','grade'=>12,'seed'=>'seed123',
            'questions'=>json_encode($rows),'candidates'=>json_encode([]),'created_at'=>now(),'updated_at'=>now()]);
        $practice = DB::table('jee_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'Class 12 JEE practice','grade'=>12,'seed'=>'seed',
            'questions'=>json_encode(array_slice($rows,0,3)),'candidates'=>json_encode([999]),'created_at'=>now(),'updated_at'=>now()]);
        return [$tenant,$owner,$gt10,$practice,$rows];
    }
    public function test_roster_mock_sets_and_practice_deletion_idempotent(): void
    {
        [$tenant,$owner,$gt10,$practice] = $this->setupAll();
        $r1 = app(MockSimplifyJee::class)->run($tenant->id);
        $this->assertSame(30,$r1['added']); $this->assertSame(0,$r1['existing']);
        $this->assertSame(75,$r1['mock_questions']); $this->assertSame(30,$r1['candidates']);
        $this->assertSame(['A'=>10,'B'=>10,'C'=>10],$r1['sets']);
        $this->assertSame('deleted',$r1['practice']['action']);
        $this->assertNull(DB::table('jee_mocks')->find($practice));
        $mock = DB::table('jee_mocks')->find($r1['mock_id']);
        $this->assertSame('JEE GT-10 — Simplify JEE',$mock->title);
        $this->assertSame('seed123',$mock->seed);
        $this->assertSame(json_decode(DB::table('jee_mocks')->find($gt10)->questions,true),json_decode($mock->questions,true));
        $s = app(MockExamSettings::class)->get($mock);
        $this->assertSame('abc_roll',$s['order']); $this->assertSame('2026-12-12', $s['exam_date']);
        $this->assertSame('08:00', $s['start_time']); $this->assertNull($s['end_time']);
        $this->assertSame('later',$s['result_mode']); $this->assertSame('same_day_16',$s['result_publish_mode']);
        Carbon::setTestNow(Carbon::create(2026, 12, 12, 8, 30, 0, 'Asia/Kolkata'));
        $this->assertTrue(app(MockExamSettings::class)->entryOpen($mock));
        // Sets rotate by consecutive roll: 13001=A, 13002=B, 13003=C, 13030=C
        $settings = app(MockExamSettings::class);
        $this->assertSame('A',$settings->paperSet($mock,'13001'));
        $this->assertSame('B',$settings->paperSet($mock,'13002'));
        $this->assertSame('C',$settings->paperSet($mock,'13003'));
        $this->assertSame('C',$settings->paperSet($mock,'13030'));
        // Password = roll, idempotent second run
        $rec = DB::table('student_records')->where('roll','13001')->first();
        $link = DB::table('student_account_links')->where('student_record_id',$rec->id)->first();
        $user = DB::table('users')->find($link->user_id);
        $this->assertTrue(Hash::check('13001',$user->password));
        $this->assertFalse((bool)$user->must_change_password);
        $r2 = app(MockSimplifyJee::class)->run($tenant->id);
        $this->assertSame(0,$r2['added']); $this->assertSame(30,$r2['existing']); $this->assertSame($r1['mock_id'],$r2['mock_id']);
        $this->assertSame('not_found',$r2['practice']['action']);
    }
    public function test_practice_mock_with_attempts_is_hidden_not_deleted(): void
    {
        [$tenant,$owner,$gt10,$practice] = $this->setupAll();
        $stu = DB::table('student_records')->insertGetId(['academic_batch_id'=>DB::table('academic_batches')->first()->id,'roll'=>'12101','name'=>'Asha']);
        DB::table('jee_attempts')->insert(['jee_mock_id'=>$practice,'student_record_id'=>$stu,'paper_set'=>'O','started_at'=>now()->timestamp,'submitted_at'=>now()->timestamp,'score'=>4,'state'=>'{}']);
        $r = app(MockSimplifyJee::class)->run($tenant->id);
        $this->assertSame('hidden_candidates_cleared',$r['practice']['action']);
        $this->assertNotNull(DB::table('jee_mocks')->find($practice));
        $this->assertSame([],json_decode(DB::table('jee_mocks')->find($practice)->candidates,true));
        $this->assertSame(1,DB::table('jee_attempts')->where('jee_mock_id',$practice)->count());
    }
    public function test_same_day_16_result_gate_and_admin_immediate(): void
    {
        [$tenant,$owner,$gt10,$practice] = $this->setupAll();
        $r = app(MockSimplifyJee::class)->run($tenant->id);
        $mock = DB::table('jee_mocks')->find($r['mock_id']);
        $rec = DB::table('student_records')->where('roll','13001')->first();
        $submitted = Carbon::create(2026,12,11,10,0,0,'Asia/Kolkata')->timestamp;
        DB::table('jee_attempts')->insert(['jee_mock_id'=>$mock->id,'student_record_id'=>$rec->id,'paper_set'=>'A',
            'started_at'=>$submitted-3600,'submitted_at'=>$submitted,'score'=>8,'state'=>json_encode(['answers'=>[0=>'B']])]);
        Carbon::setTestNow(Carbon::create(2026,12,11,15,0,0,'Asia/Kolkata'));
        $this->assertFalse(app(MockExamSettings::class)->resultVisibleFor($mock,$submitted));
        Carbon::setTestNow(Carbon::create(2026,12,11,16,30,0,'Asia/Kolkata'));
        $this->assertTrue(app(MockExamSettings::class)->resultVisibleFor($mock,$submitted));
        // Admin preview bypasses the gate at 15:00
        Carbon::setTestNow(Carbon::create(2026,12,11,15,0,0,'Asia/Kolkata'));
        $this->actingAs($owner)->get(route('tenant.jee.exam.results.preview',[$tenant,$mock->id,$rec->id]))->assertOk()->assertSee('Admin preview');
        Carbon::setTestNow();
    }
    public function test_set_key_matches_student_paper_and_live_monitor(): void
    {
        [$tenant,$owner,$gt10,$practice] = $this->setupAll();
        $r = app(MockSimplifyJee::class)->run($tenant->id);
        $mock = DB::table('jee_mocks')->find($r['mock_id']);
        $attempt = (object)['paper_set'=>'B'];
        $studentPaper = app(\App\Services\JeeMockAttempts::class)->paper($mock,$attempt);
        $keyPaper = app(MockSetAnswerKey::class)->paperForSet($mock,'B');
        $this->assertSame($studentPaper,$keyPaper);
        $this->assertSame(75,count($keyPaper));
        // Live monitor: in-progress, current question from focus
        $rec = DB::table('student_records')->where('roll','13002')->first();
        DB::table('jee_attempts')->insert(['jee_mock_id'=>$mock->id,'student_record_id'=>$rec->id,'paper_set'=>'B',
            'started_at'=>now()->timestamp-600,'submitted_at'=>null,'score'=>null,
            'state'=>json_encode(['answers'=>[0=>'B',1=>'A',2=>'C'],'focus'=>4,'current_question'=>4,'seen'=>now()->timestamp-30,'violation_count'=>1])]);
        $rows = app(MockLiveMonitor::class)->rows('jee',$mock);
        $this->assertCount(30,$rows);
        $row = collect($rows)->firstWhere('roll','13002');
        $this->assertSame('in_progress',$row['status']); $this->assertSame('B',$row['set']);
        $this->assertSame(3,$row['answered']); $this->assertSame(5,$row['current_question']); $this->assertSame(1,$row['violations']);
        $this->assertSame('not_started',collect($rows)->firstWhere('roll','13001')['status']);
        // Live page + JSON poll (admin)
        $this->actingAs($owner)->get(route('tenant.jee.exam.live',[$tenant,$mock->id]))->assertOk()->assertSee('Live monitor');
        $this->actingAs($owner)->get(route('tenant.jee.exam.live',[$tenant,$mock->id,'format'=>'json']))->assertOk()->assertJsonPath('rows.1.roll','13002');
        // Set-key PDF (admin)
        $this->actingAs($owner)->get(route('tenant.jee.exam.set-key',[$tenant,$mock->id,'A']))->assertOk()->assertHeader('Content-Type','application/pdf');
    }
    public function test_a_batch_student_keeps_gt10_and_never_sees_simplify_mock(): void
    {
        // Exercise regular access outside the Simplify-only exam day.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-13 09:00', 'Asia/Kolkata'));
        [$tenant,$owner,$gt10,$practice] = $this->setupAll();
        $r = app(MockSimplifyJee::class)->run($tenant->id);
        $aBatch = DB::table('academic_batches')->where('name','A - JEE(2026-27)')->first();
        $aRec = DB::table('student_records')->insertGetId(['academic_batch_id'=>$aBatch->id,'roll'=>'12101','name'=>'Asha']);
        $aUser = User::factory()->create(['password'=>\Illuminate\Support\Facades\Hash::make('12101')]);
        DB::table('student_account_links')->insert(['tenant_id'=>$tenant->id,'student_record_id'=>$aRec,'user_id'=>$aUser->id,'verified_at'=>now()]);
        DB::table('jee_mocks')->where('id',$gt10)->update(['candidates'=>json_encode([$aRec])]);
        $resp = $this->post('/mock-tests/access',['track'=>'jee','batch_id'=>$aBatch->id,'roll'=>'12101','password'=>'12101']);
        $resp->assertRedirect(route('jee.index'));
        $this->get('/jee')->assertOk()->assertSee('JEE GT 10')->assertDontSee('JEE GT-10 — Simplify JEE');
    }
    public function test_simplify_only_day_hides_gt10_and_blocks_a_batch_start(): void
    {
        [$tenant,$owner,$gt10,$practice] = $this->setupAll();
        $r = app(MockSimplifyJee::class)->run($tenant->id);
        $aBatch = DB::table('academic_batches')->where('name','A - JEE(2026-27)')->first();
        $aRec = DB::table('student_records')->insertGetId(['academic_batch_id'=>$aBatch->id,'roll'=>'12101','name'=>'Asha']);
        $aUser = User::factory()->create(['password'=>Hash::make('12101')]);
        DB::table('student_account_links')->insert(['tenant_id'=>$tenant->id,'student_record_id'=>$aRec,'user_id'=>$aUser->id,'verified_at'=>now()]);
        DB::table('jee_mocks')->where('id',$gt10)->update(['candidates'=>json_encode([$aRec])]);
        Carbon::setTestNow(Carbon::create(2026,12,12,9,0,0,'Asia/Kolkata'));
        // A-batch portal login fails that day (no Simplify mock assigned to them)
        $this->post('/mock-tests/access',['track'=>'jee','batch_id'=>$aBatch->id,'roll'=>'12101','password'=>'12101'])->assertSessionHasErrors('roll');
        // A-batch lobby (logged-in path) shows no GT-10 that day
        $this->actingAs($aUser)->get('/jee')->assertOk()->assertDontSee('JEE GT 10');
        // A-batch cannot start GT-10 that day even by direct URL
        $this->actingAs($aUser)->post("/jee/$gt10/$aRec/start",['roll'=>'12101'])->assertSessionHasErrors('roll');
        // Simplify student still sees and can start ONLY the new mock that day
        $this->post('/mock-tests/access',['track'=>'jee','batch_id'=>$r['batch_id'],'roll'=>'13001','password'=>'13001'])->assertRedirect(route('jee.index'));
        $this->get('/jee')->assertOk()->assertSee('JEE GT-10 — Simplify JEE')->assertDontSee('JEE GT 10');
        $sRec = DB::table('student_records')->where('roll','13001')->first();
        $this->post("/jee/{$r['mock_id']}/{$sRec->id}/start",['roll'=>'13001'])->assertRedirect(route('jee.attempt',[$r['mock_id'],$sRec->id]));
        // Next day normal visibility returns
        Carbon::setTestNow(Carbon::create(2026,12,13,9,0,0,'Asia/Kolkata'));
        $this->actingAs($aUser)->get('/jee')->assertOk()->assertSee('JEE GT 10');
        Carbon::setTestNow();
    }
    public function test_simplify_student_portal_login_sees_only_new_mock(): void
    {
        [$tenant,$owner,$gt10,$practice] = $this->setupAll();
        $r = app(MockSimplifyJee::class)->run($tenant->id);
        $batchId = $r['batch_id'];
        // Portal class list includes Simplify JEE
        $this->get('/mock-tests?track=jee')->assertOk()->assertSee('Simplify JEE');
        // Portal enter as 13001 / password 13001
        $resp = $this->post('/mock-tests/access',['track'=>'jee','batch_id'=>$batchId,'roll'=>'13001','password'=>'13001']);
        $resp->assertRedirect(route('jee.index'));
        $this->get('/jee')->assertOk()->assertSee('JEE GT-10 — Simplify JEE')->assertDontSee('JEE GT 10');
    }
}
