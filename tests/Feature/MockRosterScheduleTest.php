<?php
namespace Tests\Feature;
use App\Models\Tenant; use App\Models\User;
use App\Services\MockExamSettings; use App\Services\MockRosterFix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MockRosterScheduleTest extends TestCase {
 use RefreshDatabase;
 private function setupAll(): array {
  $tenant=Tenant::create(['name'=>'School','slug'=>'school-y','type'=>'academy','timezone'=>'Asia/Kolkata']);
  $owner=User::factory()->create(); $tenant->memberships()->create(['user_id'=>$owner->id,'role'=>'owner']);
  $branch=$tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
  $jeeBatch=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>'A - JEE(2026-27)']);
  $neetBatch=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>'A - NEET(2026-27)']);
  $jee12109=DB::table('student_records')->insertGetId(['academic_batch_id'=>$jeeBatch,'roll'=>'12109','name'=>'DHANUSH KUMAR R']);
  $neet12109=DB::table('student_records')->insertGetId(['academic_batch_id'=>$neetBatch,'roll'=>'12109','name'=>'Niranjan M']);
  $neetStu=User::factory()->create(['password'=>'secret-pass']);
  DB::table('student_account_links')->insert(['student_record_id'=>$neet12109,'tenant_id'=>$tenant->id,'user_id'=>$neetStu->id,'verified_at'=>now()]);
  $rows=[['subject'=>'Physics','grade'=>12,'chapter'=>'GT','portion'=>'Question 1','difficulty'=>'easy','kind'=>'mcq','question'=>'Q1?','option_a'=>'a','option_b'=>'b','option_c'=>'c','option_d'=>'d','answer'=>'B','solution'=>'Sol','source_number'=>1]];
  $mocks=[];
  foreach(['jee'=>[$jee12109],'neet'=>[$neet12109]] as $track=>$cand){
   foreach(['GT 09','GT 10'] as $gt){
    $mocks[$track][]=DB::table($track.'_mocks')->insertGetId(['tenant_id'=>$tenant->id,
     'title'=>strtoupper($track).' '.$gt,'grade'=>12,'seed'=>'s','questions'=>json_encode($rows),
     'candidates'=>json_encode($cand),'created_at'=>now(),'updated_at'=>now()]);
   }
  }
  return [$tenant,$owner,$jeeBatch,$neetBatch,$jee12109,$neet12109,$mocks];
 }
 public function test_fix_a_rosters_dry_run_real_idempotent(): void {
  // Exercise regular access outside the Simplify-only exam day.
  $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-13 09:00', 'Asia/Kolkata'));
  [$tenant,$owner,$jeeBatch,$neetBatch,$jee12109,$neet12109,$mocks]=$this->setupAll();
  $dry=app(MockRosterFix::class)->run($tenant->id,true);
  $this->assertSame(1,$dry['removed_neet_12109']); $this->assertSame(10,$dry['added']['jee']);
  $this->assertDatabaseHas('student_records',['id'=>$neet12109]);
  $this->assertSame(1,DB::table('student_records')->where('academic_batch_id',$jeeBatch)->count());
  $r=app(MockRosterFix::class)->run($tenant->id);
  $this->assertSame(1,$r['removed_neet_12109']);
  $this->assertDatabaseMissing('student_records',['id'=>$neet12109]);
  $this->assertDatabaseHas('student_records',['id'=>$jee12109,'roll'=>'12109']);
  $this->assertSame(11,DB::table('student_records')->where('academic_batch_id',$jeeBatch)->count());
  $this->assertSame(10,DB::table('student_records')->where('academic_batch_id',$neetBatch)->count());
  $this->assertDatabaseHas('student_records',['academic_batch_id'=>$jeeBatch,'roll'=>'12178','name'=>'SIMPLIFY - 10']);
  $this->assertDatabaseHas('student_records',['academic_batch_id'=>$neetBatch,'roll'=>'12233','name'=>'SIMPLIFY - 1']);
  foreach($mocks['jee'] as $id) $this->assertCount(11,json_decode(DB::table('jee_mocks')->where('id',$id)->value('candidates'),true));
  foreach($mocks['neet'] as $id){
   $c=json_decode(DB::table('neet_mocks')->where('id',$id)->value('candidates'),true);
   $this->assertCount(10,$c); $this->assertNotContains($neet12109,$c);
  }
  // login password = roll (hashed), works directly, no must-change
  $new=DB::table('student_records')->where('roll','12169')->first();
  $link=DB::table('student_account_links')->where('student_record_id',$new->id)->first();
  $user=User::find($link->user_id);
  $this->assertTrue(\Illuminate\Support\Facades\Hash::check('12169',$user->password));
  $this->assertFalse((bool)$user->must_change_password);
  $this->assertNotSame('12169',$user->password);
  // idempotent
  $r2=app(MockRosterFix::class)->run($tenant->id);
  $this->assertSame(0,$r2['removed_neet_12109']); $this->assertSame(0,$r2['added']['jee']);
  $this->assertSame(10,$r2['existing']['neet']);
  $this->assertSame(11,DB::table('student_records')->where('academic_batch_id',$jeeBatch)->count());
  $this->assertSame(0,$r2['repaired']['jee']); $this->assertSame(0,$r2['repaired']['neet']);
  // simulate production bug: plain password + must-change on 12170 (JEE) and 12233 (NEET)
  foreach(['12170','12233'] as $roll){
   $rec=DB::table('student_records')->where('roll',$roll)->first();
   $uid=DB::table('student_account_links')->where('student_record_id',$rec->id)->value('user_id');
   DB::table('users')->where('id',$uid)->update(['password'=>$roll,'must_change_password'=>true]);
  }
  $dry2=app(MockRosterFix::class)->run($tenant->id,true);
  $this->assertSame(1,$dry2['repaired']['jee']); $this->assertSame(1,$dry2['repaired']['neet']);
  $rec=DB::table('student_records')->where('roll','12170')->first();
  $uid=DB::table('student_account_links')->where('student_record_id',$rec->id)->value('user_id');
  $this->assertSame('12170',DB::table('users')->where('id',$uid)->value('password')); // dry-run wrote nothing
  $r3=app(MockRosterFix::class)->run($tenant->id);
  $this->assertSame(1,$r3['repaired']['jee']); $this->assertSame(1,$r3['repaired']['neet']);
  $u=User::find($uid);
  $this->assertTrue(\Illuminate\Support\Facades\Hash::check('12170',$u->password));
  $this->assertFalse((bool)$u->must_change_password);
  // rerun repairs nothing (idempotent)
  $r4=app(MockRosterFix::class)->run($tenant->id);
  $this->assertSame(0,$r4['repaired']['jee']); $this->assertSame(0,$r4['repaired']['neet']);
  // portal access 12170/12170 reaches JEE lobby
  $this->post('/mock-tests/access',['track'=>'jee','batch_id'=>$jeeBatch,'roll'=>'12170','password'=>'12170'])
   ->assertRedirect('/jee');
  $this->get('/jee')->assertOk()->assertSee('JEE GT 09');
  // artisan command dry-run
  $this->artisan('mock:fix-a-rosters',['tenant'=>'school-y','--dry-run'=>true])->assertExitCode(0);
 }
 public function test_roster_edit_student_profile(): void {
  [$tenant,$owner,$jeeBatch,$neetBatch,$jee12109]=$this->setupAll();
  $this->actingAs($owner)->get(route('tenant.records.show',[$tenant,$jeeBatch]))
   ->assertOk()->assertSee('12109')->assertSee('DHANUSH KUMAR R')->assertSee('Edit');
  $this->get(route('tenant.records.student.edit',[$tenant,$jeeBatch,$jee12109]))
   ->assertOk()->assertSee('Edit student')->assertSee('Preferred name')->assertSee('Date of birth');
  $this->post(route('tenant.records.student.update',[$tenant,$jeeBatch,$jee12109]),[
   'name'=>'DHANUSH KUMAR R','roll'=>'12109','academic_batch_id'=>$jeeBatch,
   'phone'=>'9999999999','email'=>'D@Example.com','preferred_name'=>'Dhanush',
   'date_of_birth'=>'2008-01-02','contact_phone'=>'8888888888'])->assertRedirect();
  $this->assertDatabaseHas('student_records',['id'=>$jee12109,'phone'=>'9999999999','email'=>'d@example.com']);
  // duplicate roll rejected
  $other=DB::table('student_records')->insertGetId(['academic_batch_id'=>$jeeBatch,'roll'=>'12110','name'=>'Other']);
  $this->post(route('tenant.records.student.update',[$tenant,$jeeBatch,$other]),[
   'name'=>'Other','roll'=>'12109','academic_batch_id'=>$jeeBatch])->assertSessionHasErrors('roll');
  // cross-tenant batch rejected
  $this->post(route('tenant.records.student.update',[$tenant,$jeeBatch,$other]),[
   'name'=>'Other','roll'=>'12110','academic_batch_id'=>99999])->assertNotFound();
 }
 public function test_schedule_band_and_result_publish(): void {
  [$tenant,$owner,$jeeBatch,$neetBatch,$jee12109,$neet12109,$mocks]=$this->setupAll();
  $mock=$mocks['jee'][0];
  $stu=User::factory()->create(['password'=>'secret-pass']);
  DB::table('student_account_links')->insert(['student_record_id'=>$jee12109,'tenant_id'=>$tenant->id,'user_id'=>$stu->id,'verified_at'=>now()]);
  // confirmed GT09 schedule via command defaults: 2026-12-10 09:00-13:00, results 16:00 IST
  $this->artisan('mock:set-gt09-schedule',['tenant'=>'school-y'])->assertExitCode(0);
  $m=DB::table('jee_mocks')->find($mock);
  $s=app(MockExamSettings::class)->get($m);
  $this->assertSame('2026-12-10',$s['exam_date']);
  $this->assertSame('09:00',$s['start_time']); $this->assertSame('13:00',$s['end_time']);
  $this->assertSame('later',$s['result_mode']);
  $this->assertStringContainsString('2026-12-10T10:30:00', $s['result_publish_at']); // 16:00 IST in UTC
  $mn=DB::table('neet_mocks')->find($mocks['neet'][0]);
  $this->assertSame('09:00',app(MockExamSettings::class)->get($mn)['start_time']);
  $this->assertStringContainsString('10 Dec 2026',app(MockExamSettings::class)->scheduleLabel($m));
  // entry blocked before exam date (travel to 2026-12-09)
  $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-09 10:00','Asia/Kolkata'));
  $this->actingAs($stu)->get("/jee/$mock/$jee12109")->assertOk()->assertSee('Exam date');
  $this->post("/jee/$mock/$jee12109/start",['roll'=>'12109'])->assertSessionHasErrors('roll');
  $this->assertDatabaseMissing('jee_attempts',['jee_mock_id'=>$mock]);
  // on the day: entry open
  $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-10 10:00','Asia/Kolkata')); // inside 09:00-13:00 band
  $this->actingAs($stu)->post("/jee/$mock/$jee12109/start",['roll'=>'12109'])->assertRedirect("/jee/$mock/$jee12109");
  $this->assertDatabaseHas('jee_attempts',['jee_mock_id'=>$mock,'student_record_id'=>$jee12109]);
  // time band + result publish via admin settings
  $this->actingAs($owner)->post(route('tenant.jee.exam.settings',[$tenant,$mock]),[
   'exam_date'=>'2026-12-10','start_time'=>'09:00','end_time'=>'09:30',
   'result_publish_at'=>'2026-12-10T16:00'])->assertRedirect();
  $m=DB::table('jee_mocks')->find($mock);
  // Admin input is IST; the stored instant remains 10:30 UTC.
  $this->assertStringContainsString('2026-12-10T10:30:00',
   app(MockExamSettings::class)->get($m)['result_publish_at']);
  $this->assertFalse(app(MockExamSettings::class)->entryOpen($m,'Asia/Kolkata')); // 10:00 outside band
  $this->assertFalse(app(MockExamSettings::class)->resultVisible($m));
  // existing attempt can continue
  $this->actingAs($stu)->get("/jee/$mock/$jee12109")->assertOk();
  // after publish time result visible
  $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-10 16:01','Asia/Kolkata'));
  $this->assertTrue(app(MockExamSettings::class)->resultVisible(DB::table('jee_mocks')->find($mock)));
  // admin controls render schedule fields
  $this->actingAs($owner)->get(route('tenant.jee.index',$tenant))->assertOk()
   ->assertSee('Exam date')->assertSee('Publish results at (IST)')->assertSee('Save schedule')
   ->assertSee('value="2026-12-10T16:00"',false)
   ->assertDontSee('value="2026-12-10T10:30"',false)
   ->assertSee('Results / standings (admin');
  // Saving the displayed IST value round-trips to the same stored instant.
  $this->post(route('tenant.jee.exam.settings',[$tenant,$mock]),[
   'exam_date'=>'2026-12-10','start_time'=>'09:00','end_time'=>'09:30',
   'result_publish_at'=>'2026-12-10T16:00'])->assertRedirect();
  $this->assertStringContainsString('2026-12-10T10:30:00',
   app(MockExamSettings::class)->get(DB::table('jee_mocks')->find($mock))['result_publish_at']);
  // student still gated before 16:00 even though admin sees standings
  $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-10 15:00','Asia/Kolkata'));
  DB::table('jee_attempts')->where('jee_mock_id',$mock)->update(['submitted_at'=>now()->timestamp,'score'=>4]);
  $this->actingAs($owner)->get(route('tenant.jee.index',$tenant))->assertOk()->assertSee('DHANUSH KUMAR R');
  $this->actingAs($stu)->get("/jee/$mock/$jee12109")->assertOk()->assertSee('Exam submitted')->assertDontSee('Sol');
  $this->get("/jee/$mock/$jee12109/solutions.pdf")->assertForbidden();
  $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-10 16:00','Asia/Kolkata'));
  $this->actingAs($stu)->get("/jee/$mock/$jee12109/solutions.pdf")->assertOk();
 }
}
