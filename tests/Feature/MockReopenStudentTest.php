<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\JeeMockPaper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MockReopenStudentTest extends TestCase {
 use RefreshDatabase;
 protected function tearDown(): void { Carbon::setTestNow(); parent::tearDown(); }
 public function test_reopen_13015_saved_answers_time_violations_others_untouched(): void {
  Carbon::setTestNow(Carbon::parse('2026-12-14 15:30','Asia/Kolkata'));
  $tenant=Tenant::create(['name'=>'S','slug'=>'reopen','type'=>'academy']);
  $branch=$tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
  $b=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>'Simplify JEE']);
  $r=DB::table('student_records')->insertGetId(['academic_batch_id'=>$b,'roll'=>'13015','name'=>'SUDHARSANAM K']);
  $other=DB::table('student_records')->insertGetId(['academic_batch_id'=>$b,'roll'=>'13002','name'=>'HARISH J']);
  $mid=DB::table('jee_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'JEE GT 11','grade'=>12,'seed'=>'s','questions'=>'[]','candidates'=>json_encode([$r,$other]),'settings'=>'{}']);
  $started=now()->timestamp-3600; // deadline = started+195min; submitted 10min ago => remaining 145min
  $state=['answers'=>[0=>'B',1=>'42'],'review'=>[0=>true],'violation_count'=>3,
    'violations'=>[['type'=>'blur','at'=>1],['type'=>'blur','at'=>2],['type'=>'blur','at'=>3]],
    'auto_submitted_reason'=>'cbt_lock_violations'];
  DB::table('jee_attempts')->insert(['jee_mock_id'=>$mid,'student_record_id'=>$r,'paper_set'=>'A','started_at'=>$started,'submitted_at'=>now()->timestamp-600,'score'=>10,'state'=>json_encode($state)]);
  DB::table('jee_attempts')->insert(['jee_mock_id'=>$mid,'student_record_id'=>$other,'paper_set'=>'A','started_at'=>$started,'submitted_at'=>now()->timestamp-600,'score'=>4,'state'=>json_encode(['answers'=>[0=>'A']])]);
  $this->assertSame(0,Artisan::call('mock:reopen-student',['tenant'=>'reopen','--roll'=>'13015','--violations'=>3,'--extra-minutes'=>10]));
  $a=DB::table('jee_attempts')->where('student_record_id',$r)->first();
  $s=json_decode($a->state,true);
  $this->assertNull($a->submitted_at); $this->assertNull($a->score);
  $this->assertSame([0=>'B',1=>'42'],$s['answers']); $this->assertTrue($s['review'][0]);
  $this->assertSame(6,$s['violation_limit']); $this->assertArrayNotHasKey('auto_submitted_reason',$s);
  $deadline=$started+JeeMockPaper::READING+JeeMockPaper::WRITING+$s['emergency_extension_seconds'];
  $this->assertSame(now()->timestamp+(145+10)*60,$deadline);
  $this->assertCount(1,$s['reopen_history']);
  $this->assertSame(8700,$s['reopen_history'][0]['remaining_at_submit_seconds']);
  // Idempotent second run, other untouched
  $this->assertSame(0,Artisan::call('mock:reopen-student',['tenant'=>'reopen','--roll'=>'13015','--violations'=>3,'--extra-minutes'=>10]));
  $this->assertCount(1,json_decode(DB::table('jee_attempts')->where('student_record_id',$r)->value('state'),true)['reopen_history']);
  $o=DB::table('jee_attempts')->where('student_record_id',$other)->first();
  $this->assertNotNull($o->submitted_at); $this->assertSame(4,$o->score);
  // Second roll same command: 13002 HARISH J
  $this->assertSame(0,Artisan::call('mock:reopen-student',['tenant'=>'reopen','--roll'=>'13002','--violations'=>3,'--extra-minutes'=>10]));
  $o=DB::table('jee_attempts')->where('student_record_id',$other)->first();
  $os=json_decode($o->state,true);
  $this->assertNull($o->submitted_at); $this->assertSame('A',$os['answers'][0]);
  $this->assertSame(3,$os['violation_limit']); $this->assertCount(1,$os['reopen_history']);
 }
}
