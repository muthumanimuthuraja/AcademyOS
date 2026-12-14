<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\MockExamSettings;
use App\Services\MockFacultyDemo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MockGt11Gate1300Test extends TestCase
{
    use RefreshDatabase;
    protected function tearDown(): void { Carbon::setTestNow(); parent::tearDown(); }
    public function test_gate_1300_a_jee_only(): void
    {
        $tenant=Tenant::create(['name'=>'S','slug'=>'gate1300','type'=>'academy']);
        $branch=$tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
        $mk=function($batch,$roll) use ($branch){
            $b=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>$batch]);
            return DB::table('student_records')->insertGetId(['academic_batch_id'=>$b,'roll'=>$roll,'name'=>'Stu '.$roll]);
        };
        $aJee=$mk('A - JEE(2026-27)','12101'); $simplify=$mk('Simplify JEE','13001'); $aNeet=$mk('A - NEET(2026-27)','12201');
        foreach(['jee','neet'] as $t) DB::table($t.'_mocks')->insert(['tenant_id'=>$tenant->id,'title'=>strtoupper($t).' GT 11','grade'=>12,'seed'=>'seed',
            'questions'=>'[]','candidates'=>json_encode([$aJee,$simplify,$aNeet]),'settings'=>json_encode(['entry_closed'=>false,'exam_date'=>'2026-12-14','start_time'=>'08:00'])]);
        $this->assertSame(0,Artisan::call('mock:gt11-gate-1300',['tenant'=>'gate1300']));
        $s=app(MockExamSettings::class);
        $jee=DB::table('jee_mocks')->first(); $neet=DB::table('neet_mocks')->first();
        Carbon::setTestNow(Carbon::parse('2026-12-14 12:59','Asia/Kolkata'));
        $this->assertSame('upcoming',$s->entryStateForRecord($jee,$aJee)['state']);
        $this->assertFalse($s->entryOpenForRecord($jee,$aJee));
        $this->assertSame('closed',$s->entryStateForRecord($jee,$simplify)['state']);
        Carbon::setTestNow(Carbon::parse('2026-12-14 13:01','Asia/Kolkata'));
        $this->assertTrue($s->entryOpenForRecord($jee,$aJee),'A-JEE open after 1pm');
        $this->assertFalse($s->entryOpenForRecord($jee,$simplify),'Simplify still closed');
        $this->assertFalse($s->entryOpenForRecord($neet,$aNeet),'NEET closed');
        // Faculty/demo bypass is controller-side: demo record recognised.
        $this->assertFalse(MockFacultyDemo::isDemoRecord($aJee));
        // Reopen rest
        $this->assertSame(0,Artisan::call('mock:gt11-gate-1300',['tenant'=>'gate1300','--reopen-rest'=>true]));
        $jee=DB::table('jee_mocks')->first(); $neet=DB::table('neet_mocks')->first();
        $this->assertTrue($s->entryOpenForRecord($jee,$simplify));
        $this->assertTrue($s->entryOpenForRecord($neet,$aNeet));
    }
    public function test_only_simplify_jee_open_now_everything_else_closed(): void
    {
        $tenant=Tenant::create(['name'=>'S','slug'=>'gate1300s','type'=>'academy']);
        $branch=$tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
        $mk=function($batch,$roll) use ($branch){
            $b=DB::table('academic_batches')->where('branch_id',$branch->id)->where('name',$batch)->value('id')
                ?? DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>$batch]);
            return DB::table('student_records')->insertGetId(['academic_batch_id'=>$b,'roll'=>$roll,'name'=>'Stu '.$roll]);
        };
        $aJee=$mk('A - JEE(2026-27)','12101'); $simplify=$mk('Simplify JEE','13001'); $simplify30=$mk('Simplify JEE','13030'); $aNeet=$mk('A - NEET(2026-27)','12201');
        $ids=[$aJee,$simplify,$simplify30,$aNeet];
        foreach(['jee','neet'] as $t) DB::table($t.'_mocks')->insert(['tenant_id'=>$tenant->id,'title'=>strtoupper($t).' GT 11','grade'=>12,'seed'=>'seed',
            'questions'=>'[]','candidates'=>json_encode($ids),'settings'=>json_encode(['entry_closed'=>false,'exam_date'=>'2026-12-14','start_time'=>'08:00',
                'entry_batch_rules'=>['A - JEE(2026-27)'=>['opens_at'=>'2026-12-14T07:30:00+00:00']]])]);
        // Another exam that is currently open must be closed by the command.
        $otherId=DB::table('jee_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'JEE GT 10','grade'=>12,'seed'=>'seed','seed'=>'seed',
            'questions'=>'[]','candidates'=>json_encode($ids),'settings'=>json_encode(['entry_closed'=>false])]);
        $jeeId=DB::table('jee_mocks')->where('title','JEE GT 11')->value('id');
        DB::table('jee_attempts')->insert(['jee_mock_id'=>$jeeId,'student_record_id'=>$aJee,'paper_set'=>'A',
            'started_at'=>now()->timestamp-600,'submitted_at'=>null,'score'=>0,'state'=>'{}']);
        Carbon::setTestNow(Carbon::parse('2026-12-14 13:26','Asia/Kolkata'));
        $this->assertSame(0,Artisan::call('mock:gt11-gate-1300',['tenant'=>'gate1300s','--only-simplify-jee'=>true]));
        $s=app(MockExamSettings::class);
        $jee=DB::table('jee_mocks')->where('title','JEE GT 11')->first();
        $neet=DB::table('neet_mocks')->first();
        $other=DB::table('jee_mocks')->find($otherId);
        $this->assertTrue($s->entryOpenForRecord($jee,$simplify),'Simplify JEE 13001 open now');
        $this->assertTrue($s->entryOpenForRecord($jee,$simplify30),'Simplify JEE 13030 open now');
        $this->assertSame('closed',$s->entryStateForRecord($jee,$aJee)['state'],'A-JEE blocked');
        $this->assertFalse($s->entryOpenForRecord($jee,$aJee));
        $this->assertFalse($s->entryOpenForRecord($neet,$aNeet),'NEET closed');
        $this->assertTrue($s->entryClosed($other),'other exams closed');
        $this->assertFalse($s->entryOpenForRecord($other,$simplify),'Simplify JEE cannot enter other exams');
        // In-progress attempt untouched.
        $this->assertSame(1,DB::table('jee_attempts')->where('jee_mock_id',$jeeId)->count());
        $this->assertNull(DB::table('jee_attempts')->value('submitted_at'));
        // Conflicting flags rejected, state unchanged.
        $this->assertSame(1,Artisan::call('mock:gt11-gate-1300',['tenant'=>'gate1300s','--only-simplify-jee'=>true,'--reopen-rest'=>true]));
        $jee=DB::table('jee_mocks')->where('title','JEE GT 11')->first();
        $this->assertTrue($s->entryOpenForRecord($jee,$simplify));
    }
}
