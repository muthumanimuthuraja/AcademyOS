<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\MockExamEmergencyExtend;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MockExamEmergencyExtendTest extends TestCase {
 use RefreshDatabase;
 protected function tearDown(): void { Carbon::setTestNow(); parent::tearDown(); }
 public function test_powercut_extend_idempotent_submitted_untouched(): void {
  Carbon::setTestNow(Carbon::parse('2026-12-14 15:25','Asia/Kolkata'));
  $tenant=Tenant::create(['name'=>'S','slug'=>'emg','type'=>'academy']);
  $branch=$tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
  $b=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>'Simplify JEE']);
  $r1=DB::table('student_records')->insertGetId(['academic_batch_id'=>$b,'roll'=>'13001','name'=>'A']);
  $r2=DB::table('student_records')->insertGetId(['academic_batch_id'=>$b,'roll'=>'13002','name'=>'B']);
  foreach(['jee','neet'] as $t){
   $mid=DB::table($t.'_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>strtoupper($t).' GT 11','grade'=>12,'seed'=>'s','questions'=>'[]','candidates'=>json_encode([$r1,$r2]),'settings'=>'{}']);
   DB::table($t.'_attempts')->insert([''.$t.'_mock_id'=>$mid,'student_record_id'=>$r1,'paper_set'=>'A','started_at'=>now()->timestamp-3600,'submitted_at'=>null,'score'=>0,'state'=>json_encode(['answers'=>[0=>'B'],'violation_count'=>2])]);
   DB::table($t.'_attempts')->insert([''.$t.'_mock_id'=>$mid,'student_record_id'=>$r2,'paper_set'=>'A','started_at'=>now()->timestamp-3600,'submitted_at'=>now()->timestamp-60,'score'=>4,'state'=>json_encode(['answers'=>[0=>'A']])]);
  }
  $this->assertSame(0,Artisan::call('mock:exam-emergency-extend',['tenant'=>'emg','--minutes'=>5,'--violations'=>3]));
  $this->assertSame(0,Artisan::call('mock:exam-emergency-extend',['tenant'=>'emg','--minutes'=>5,'--violations'=>3]));
  foreach(['jee','neet'] as $t){
   $a=DB::table($t.'_attempts')->where('student_record_id',$r1)->first();
   $s=json_decode($a->state,true);
   $this->assertSame(300,$s['emergency_extension_seconds']);
   $this->assertSame(6,$s['violation_limit']);
   $this->assertSame('B',$s['answers'][0]);
   $this->assertCount(1,$s['emergency_extensions']);
   $sub=DB::table($t.'_attempts')->where('student_record_id',$r2)->first();
   $this->assertArrayNotHasKey('emergency_extension_seconds',json_decode($sub->state,true));
   $settings=json_decode(DB::table($t.'_mocks')->value('settings'),true);
   $this->assertSame(6,$settings['violation_limit']);
  }
  $this->assertSame(6,MockExamEmergencyExtend::violationLimit(['violation_limit'=>6]));
 }
}
