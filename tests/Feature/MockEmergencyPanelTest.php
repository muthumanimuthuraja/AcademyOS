<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MockEmergencyPanel;
use App\Services\MockExamEmergencyExtend;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class MockEmergencyPanelTest extends TestCase {
 use RefreshDatabase;
 protected function tearDown(): void { Carbon::setTestNow(); parent::tearDown(); }
 public function test_panel_actions_pause_resume_entry_audit_and_faculty_403(): void {
  Carbon::setTestNow(Carbon::parse('2026-12-14 15:45','Asia/Kolkata'));
  $tenant=Tenant::create(['name'=>'S','slug'=>'emg','type'=>'academy']);
  $branch=$tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
  $b=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>'Simplify JEE']);
  $r1=DB::table('student_records')->insertGetId(['academic_batch_id'=>$b,'roll'=>'13001','name'=>'A']);
  $r2=DB::table('student_records')->insertGetId(['academic_batch_id'=>$b,'roll'=>'13002','name'=>'B']);
  $mid=DB::table('jee_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'JEE GT 11','grade'=>12,'seed'=>'s','questions'=>'[]','candidates'=>json_encode([$r1,$r2]),'settings'=>'{}']);
  DB::table('jee_attempts')->insert(['jee_mock_id'=>$mid,'student_record_id'=>$r1,'paper_set'=>'A','started_at'=>now()->timestamp-3600,'submitted_at'=>null,'score'=>0,'state'=>json_encode(['answers'=>[0=>'B'],'violation_count'=>2])]);
  DB::table('jee_attempts')->insert(['jee_mock_id'=>$mid,'student_record_id'=>$r2,'paper_set'=>'A','started_at'=>now()->timestamp-3600,'submitted_at'=>now()->timestamp-300,'score'=>4,'state'=>json_encode(['answers'=>[0=>'A'],'violation_count'=>3])]);
  $admin=User::factory()->create(['email'=>'a@emg.test','password'=>Hash::make('adminpass1')]);
  DB::table('tenant_memberships')->insert(['tenant_id'=>$tenant->id,'user_id'=>$admin->id,'role'=>'owner','active'=>true,'created_at'=>now(),'updated_at'=>now()]);
  Artisan::call('mock:seed-faculty-accounts',['tenant'=>'emg','--count'=>1]);
  $faculty=User::where('username','faculty1')->firstOrFail();
  $this->actingAs($admin)->get('/t/emg/emergency')->assertOk()->assertSee('Emergency Panel')->assertSee('Backup note')->assertSee('id="emg-modal" hidden',false)->assertSee('display:none',false)->assertDontSee('z-index:9999;display:flex',false);
  $this->actingAs($faculty)->get('/t/emg/emergency')->assertForbidden();
  $this->actingAs($faculty)->post('/t/emg/emergency/action',['action'=>'extend','minutes'=>5])->assertForbidden();

  $panel=new MockEmergencyPanel();
  $panel->extend($tenant->id,10,$admin->id);
  $s=json_decode(DB::table('jee_attempts')->where('student_record_id',$r1)->value('state'),true);
  $this->assertSame(600,$s['emergency_extension_seconds']);
  $panel->violationLimit($tenant->id,999999,$admin->id);
  $s=json_decode(DB::table('jee_attempts')->where('student_record_id',$r1)->value('state'),true);
  $this->assertSame(999999,$s['violation_limit']);
  // Pause freezes deadline; resume shifts by paused duration.
  $panel->pause($tenant->id,$admin->id);
  Carbon::setTestNow(now()->addMinutes(7));
  $s=json_decode(DB::table('jee_attempts')->where('student_record_id',$r1)->value('state'),true);
  $this->assertSame(600+420,MockExamEmergencyExtend::extensionSeconds($s));
  $panel->resume($tenant->id,$admin->id);
  $s=json_decode(DB::table('jee_attempts')->where('student_record_id',$r1)->value('state'),true);
  $this->assertSame(1020,$s['emergency_extension_seconds']);
  $this->assertArrayNotHasKey('emergency_paused_at',$s);
  // Reopen one roll, answers kept.
  $out=$panel->reopenRoll($tenant->id,'13002',$admin->id);
  $this->assertSame(1,$out['answers']);
  $this->assertNull(DB::table('jee_attempts')->where('student_record_id',$r2)->value('submitted_at'));
  // Entry per batch then close exam.
  $panel->entry($tenant->id,'jee',$mid,true,'Simplify JEE',$admin->id);
  $set=json_decode(DB::table('jee_mocks')->where('id',$mid)->value('settings'),true);
  $this->assertArrayHasKey('Simplify JEE',$set['entry_batch_rules']);
  $panel->entry($tenant->id,'jee',$mid,false,null,$admin->id);
  $set=json_decode(DB::table('jee_mocks')->where('id',$mid)->value('settings'),true);
  $this->assertTrue($set['entry_closed']);
  $this->assertGreaterThanOrEqual(6,DB::table('emergency_audit_logs')->where('tenant_id',$tenant->id)->count());
 }
}
