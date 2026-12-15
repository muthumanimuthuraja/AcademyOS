<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MockEmergencyPanel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
/** Emergency Panel redesign: JEE/NEET cards -> inside list, one section. */
class MockEmergencyEntryRedesignTest extends TestCase {
 use RefreshDatabase;
 public function test_cards_inside_list_open_close_all_and_selected_batches(): void {
  $tenant=Tenant::create(['name'=>'S','slug'=>'emg2','type'=>'academy']);
  $branch=$tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
  $mkBatch=fn($name)=>DB::table('academic_batches')->insertGetId(
   ['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>$name]);
  $bA=$mkBatch('A - JEE(2026-27)'); $bS=$mkBatch('Simplify JEE'); $bN=$mkBatch('A - NEET(2026-27)');
  $rec=fn($b,$roll)=>DB::table('student_records')->insertGetId(
   ['academic_batch_id'=>$b,'roll'=>$roll,'name'=>'S'.$roll]);
  $rA=$rec($bA,'12101'); $rS=$rec($bS,'13001'); $rN=$rec($bN,'12201');
  $mk=function($track,$title,$cands,$settings=[]){
   return DB::table($track.'_mocks')->insertGetId(['tenant_id'=>1,'title'=>$title,'grade'=>12,
    'seed'=>'s','questions'=>'[]','candidates'=>json_encode($cands),
    'settings'=>json_encode($settings)]);};
  $j12=$mk('jee','JEE GT-12',[$rA,$rS],['entry_closed'=>true,'exam_date'=>'2026-12-16',
   'start_time'=>'08:00','entry_batch_rules'=>['Simplify JEE'=>['opens_at'=>'2026-12-16T02:30:00Z']]]);
  $j10=$mk('jee','JEE GT 10',[$rA],['entry_closed'=>true]);
  $j10s=$mk('jee','JEE GT-10 — Simplify JEE',[$rS],['entry_closed'=>true]);
  $j1=$mk('jee','JEE GT 01',[$rA],['entry_closed'=>true]);
  $practice=$mk('jee','Class 12 JEE practice',[$rA],['entry_closed'=>true]);
  $n12=$mk('neet','NEET GT-12',[$rN],['entry_closed'=>true,'exam_date'=>'2026-12-16']);
  $admin=User::factory()->create(['email'=>'a@emg2.test','password'=>Hash::make('adminpass1')]);
  DB::table('tenant_memberships')->insert(['tenant_id'=>$tenant->id,'user_id'=>$admin->id,
   'role'=>'owner','active'=>true,'created_at'=>now(),'updated_at'=>now()]);
  $settings=fn($track,$id)=>json_decode(
   DB::table($track.'_mocks')->where('id',$id)->value('settings'),true);

  // Top: two big cards with counts + GT12 next, no duplicate sections.
  $this->actingAs($admin)->get('/t/emg2/emergency')->assertOk()
   ->assertSee('Exam Entry — JEE / NEET')->assertSee('5 locked')->assertSee('1 locked')
   ->assertSee('Next:')->assertSee('JEE GT-12')->assertSee('NEET GT-12')
   ->assertDontSee('Entry open / close per exam')->assertDontSee('Open all JEE');
  // Inside JEE: GT12..GT01, duplicate GT10, practice last; back link.
  $panel=new MockEmergencyPanel();
  $jee=$panel->trackExams($tenant->id)['jee'];
  $this->assertSame(['JEE GT-12','JEE GT 10','JEE GT-10 — Simplify JEE','JEE GT 01','Class 12 JEE practice'],
   array_column($jee['exams'],'title'));
  $this->assertSame(5,$jee['locked']); $this->assertSame(0,$jee['open']);
  $this->assertSame(['A - JEE(2026-27)','Simplify JEE'],$jee['exams'][0]['candidate_batches']);
  $this->actingAs($admin)->get('/t/emg2/emergency?track=jee')->assertOk()
   ->assertSee('Back to JEE / NEET')->assertSee('Open all JEE')->assertSee('Close all JEE')
   ->assertSee('Selected batches only')->assertSee('Open selected batches only')
   ->assertDontSee('NEET GT-12');
  $this->actingAs($admin)->get('/t/emg2/emergency?track=neet')->assertOk()
   ->assertSee('NEET GT-12')->assertDontSee('JEE GT-12');

  // Open all JEE only; NEET stays locked; GT12 schedule/batch preserved.
  $this->actingAs($admin)->post('/t/emg2/emergency/action',
   ['action'=>'exam_entry_all','track'=>'jee','open'=>1])
   ->assertRedirect(route('tenant.emergency.index',['tenant'=>'emg2','track'=>'jee']));
  foreach([$j12,$j10,$j10s,$j1,$practice] as $id) $this->assertFalse($settings('jee',$id)['entry_closed']);
  $this->assertTrue($settings('neet',$n12)['entry_closed']);
  $this->assertSame('2026-12-16',$settings('jee',$j12)['exam_date']);
  $this->assertArrayHasKey('Simplify JEE',$settings('jee',$j12)['entry_batch_rules']);
  // Close all JEE.
  $this->actingAs($admin)->post('/t/emg2/emergency/action',
   ['action'=>'exam_entry_all','track'=>'jee','open'=>0])->assertRedirect();
  foreach([$j12,$j10,$j10s,$j1,$practice] as $id) $this->assertTrue($settings('jee',$id)['entry_closed']);

  // Selected batches: open ONLY Simplify JEE on GT12.
  $this->actingAs($admin)->post('/t/emg2/emergency/action',
   ['action'=>'exam_batches','track'=>'jee','mock_id'=>$j12,'open'=>1,
    'batches'=>['Simplify JEE']])->assertRedirect();
  $s=$settings('jee',$j12);
  $this->assertFalse($s['entry_closed']);
  $this->assertSame(['Simplify JEE'],array_keys($s['entry_batch_rules']));
  $this->assertSame('2026-12-16T02:30:00Z',$s['entry_batch_rules']['Simplify JEE']['opens_at']);
  // Open both batches, then close A-JEE -> only Simplify remains.
  $panel->examBatches($tenant->id,'jee',$j12,['A - JEE(2026-27)','Simplify JEE'],true,$admin->id);
  $panel->examBatches($tenant->id,'jee',$j12,['A - JEE(2026-27)'],false,$admin->id);
  $this->assertSame(['Simplify JEE'],array_keys($settings('jee',$j12)['entry_batch_rules']));
  // Close last allowed batch -> exam locks.
  $panel->examBatches($tenant->id,'jee',$j12,['Simplify JEE'],false,$admin->id);
  $s=$settings('jee',$j12);
  $this->assertTrue($s['entry_closed']); $this->assertNull($s['entry_batch_rules']);
  // Close selected from all-open: GT10 open all, close A-JEE (only batch) -> locks.
  $panel->examEntry($tenant->id,'jee',$j10,true,$admin->id);
  $panel->examBatches($tenant->id,'jee',$j10,['A - JEE(2026-27)'],false,$admin->id);
  $this->assertTrue($settings('jee',$j10)['entry_closed']);
  // Unknown / empty batch rejected, nothing changes.
  try { $panel->examBatches($tenant->id,'jee',$j12,['Nope'],true,$admin->id);
   $this->fail('unknown batch accepted'); }
  catch (\InvalidArgumentException $e) { $this->assertTrue($settings('jee',$j12)['entry_closed']); }
  // Audit: open-all, close-all, batch open/close recorded.
  $actions=DB::table('emergency_audit_logs')->where('tenant_id',$tenant->id)
   ->pluck('action')->all();
  foreach(['exam_entry_open_all','exam_entry_lock_all','exam_batches_open','exam_batches_close']
   as $a) $this->assertContains($a,$actions);
  // Faculty 403 on new actions.
  Artisan::call('mock:seed-faculty-accounts',['tenant'=>'emg2','--count'=>1]);
  $faculty=User::where('username','faculty1')->firstOrFail();
  $this->actingAs($faculty)->post('/t/emg2/emergency/action',
   ['action'=>'exam_entry_all','track'=>'jee','open'=>1])->assertForbidden();
  $this->actingAs($faculty)->post('/t/emg2/emergency/action',
   ['action'=>'exam_batches','track'=>'jee','mock_id'=>$j12,'open'=>1,
    'batches'=>['Simplify JEE']])->assertForbidden();
 }
}
