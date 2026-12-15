<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MockCloseAllGt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class MockCloseAllGtTest extends TestCase {
 use RefreshDatabase;
 public function test_close_all_gt_locks_only_gt_idempotent_and_panel_toggle(): void {
  $tenant=Tenant::create(['name'=>'S','slug'=>'gtlock','type'=>'academy']);
  $mk=function($track,$title,$settings=[]){
   return DB::table($track.'_mocks')->insertGetId(['tenant_id'=>1,'title'=>$title,'grade'=>12,
    'seed'=>'s','questions'=>'[]','candidates'=>'[]','settings'=>json_encode($settings)]);};
  // tenant id is 1 in fresh DB
  $j1=$mk('jee','JEE GT 01');
  $j12=$mk('jee','JEE GT-12',['exam_date'=>'2026-12-16','start_time'=>'08:00',
    'entry_batch_rules'=>['Simplify JEE'=>['opens_at'=>'2026-12-16T02:30:00Z']]]);
  $n5=$mk('neet','NEET GT 5',['entry_closed'=>true]);
  $practice=$mk('jee','JEE Practice Test');
  $branch=$tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
  $b=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>'Simplify JEE']);
  $rec=DB::table('student_records')->insertGetId(['academic_batch_id'=>$b,'roll'=>'13001','name'=>'A']);
  DB::table('jee_attempts')->insert(['jee_mock_id'=>$j1,'student_record_id'=>$rec,'paper_set'=>'A',
   'started_at'=>now()->timestamp-3600,'submitted_at'=>now()->timestamp-60,'score'=>44,'state'=>'{}']);

  $r=(new MockCloseAllGt())->run($tenant->id);
  $this->assertCount(3,$r['mocks']); $this->assertSame(2,$r['changed']);
  foreach([['jee',$j1],['jee',$j12],['neet',$n5]] as [$track,$id]){
   $s=json_decode(DB::table($track.'_mocks')->where('id',$id)->value('settings'),true);
   $this->assertTrue($s['entry_closed']);}
  $s12=json_decode(DB::table('jee_mocks')->where('id',$j12)->value('settings'),true);
  $this->assertSame('2026-12-16',$s12['exam_date']);
  $this->assertArrayHasKey('Simplify JEE',$s12['entry_batch_rules']);
  $sp=json_decode(DB::table('jee_mocks')->where('id',$practice)->value('settings'),true);
  $this->assertEmpty($sp['entry_closed']??null);
  $this->assertSame(44,(int)DB::table('jee_attempts')->where('jee_mock_id',$j1)->value('score'));
  // Idempotent second run + artisan command.
  $this->assertSame(0,(new MockCloseAllGt())->run($tenant->id)['changed']);
  $this->assertSame(0,Artisan::call('mock:close-all-gt',['tenant'=>'gtlock']));

  // Emergency Panel locks section + toggle open/lock with audit, admin only.
  $admin=User::factory()->create(['email'=>'a@gt.test','password'=>Hash::make('adminpass1')]);
  DB::table('tenant_memberships')->insert(['tenant_id'=>$tenant->id,'user_id'=>$admin->id,
   'role'=>'owner','active'=>true,'created_at'=>now(),'updated_at'=>now()]);
  $this->actingAs($admin)->get('/t/gtlock/emergency')->assertOk()
   ->assertSee('Exam Entry — JEE / NEET')->assertSee('JEE GT-12')->assertSee('Next:')
   ->assertSee('16.12.2026')->assertSee('2 locked')
   ->assertDontSee('Entry open / close per exam');
  $this->actingAs($admin)->get('/t/gtlock/emergency?track=jee')->assertOk()
   ->assertSee('Back to JEE / NEET')->assertSee('NEXT EXAM')
   ->assertSee('Locked — students cannot enter')->assertSee('Open all JEE');
  $this->actingAs($admin)->post('/t/gtlock/emergency/action',
   ['action'=>'gt_entry','track'=>'jee','mock_id'=>$j12,'open'=>1])->assertRedirect();
  $s12=json_decode(DB::table('jee_mocks')->where('id',$j12)->value('settings'),true);
  $this->assertFalse($s12['entry_closed']);
  $this->assertArrayHasKey('Simplify JEE',$s12['entry_batch_rules']); // preserved
  $this->actingAs($admin)->post('/t/gtlock/emergency/action',
   ['action'=>'gt_entry','track'=>'jee','mock_id'=>$j12,'open'=>0])->assertRedirect();
  $s12=json_decode(DB::table('jee_mocks')->where('id',$j12)->value('settings'),true);
  $this->assertTrue($s12['entry_closed']);
  $this->assertSame(2,DB::table('emergency_audit_logs')
   ->where('tenant_id',$tenant->id)->whereIn('action',['gt_entry_open','gt_entry_lock'])->count());
  Artisan::call('mock:seed-faculty-accounts',['tenant'=>'gtlock','--count'=>1]);
  $faculty=User::where('username','faculty1')->firstOrFail();
  $this->actingAs($faculty)->post('/t/gtlock/emergency/action',
   ['action'=>'gt_entry','track'=>'jee','mock_id'=>$j1,'open'=>1])->assertForbidden();
 }
}
