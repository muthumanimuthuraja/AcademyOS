<?php
namespace Tests\Feature;
use App\Models\Tenant; use App\Models\User;
use App\Services\JeeMockPaper; use App\Services\MockBatchRename; use App\Services\MockExamSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MockExamUpdatesTest extends TestCase {
 use RefreshDatabase;
 private function setupAll(): array {
  $tenant=Tenant::create(['name'=>'School','slug'=>'school-x','type'=>'academy']);
  $owner=User::factory()->create(); $tenant->memberships()->create(['user_id'=>$owner->id,'role'=>'owner']);
  $branch=$tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
  $batch=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>'12JEE(2026-27)']);
  $cvm=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>'CVM-JEE-(2026-2027)']);
  $rec=DB::table('student_records')->insertGetId(['academic_batch_id'=>$cvm,'roll'=>'12101','name'=>'Cvm Learner']);
  $stu=User::factory()->create(['password'=>'secret-pass']);
  DB::table('student_account_links')->insert(['student_record_id'=>$rec,'tenant_id'=>$tenant->id,'user_id'=>$stu->id,'verified_at'=>now()]);
  $rows=[]; for($i=1;$i<=3;$i++) $rows[]=['subject'=>'Physics','grade'=>12,'chapter'=>'GT','portion'=>'Question '.$i,'difficulty'=>'easy','kind'=>'mcq','question'=>'Q'.$i.'?','option_a'=>'a'.$i,'option_b'=>'b'.$i,'option_c'=>'c'.$i,'option_d'=>'d'.$i,'answer'=>'B','solution'=>'Sol '.$i,'source_number'=>$i];
  $mock=DB::table('jee_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'JEE GT 09','grade'=>12,'seed'=>'seed','questions'=>json_encode($rows),'candidates'=>json_encode([$rec]),'created_at'=>now(),'updated_at'=>now()]);
  return [$tenant,$owner,$branch,$batch,$cvm,$rec,$stu,$mock,$rows];
 }
 public function test_rename_and_portal_only_a_batch_cvm_enters(): void {
  // Exercise regular access outside the Simplify-only exam day.
  $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-13 09:00', 'Asia/Kolkata'));
  [$tenant,$owner,$branch,$batch,$cvm,$rec]= $this->setupAll();
  $dry=app(MockBatchRename::class)->run($tenant->id,true);
  $this->assertSame(1,$dry['12JEE(2026-27)']['batches']);
  $this->assertSame('12JEE(2026-27)',DB::table('academic_batches')->where('id',$batch)->value('name'));
  app(MockBatchRename::class)->run($tenant->id);
  app(MockBatchRename::class)->run($tenant->id); // idempotent
  $this->assertSame('A - JEE(2026-27)',DB::table('academic_batches')->where('id',$batch)->value('name'));
  $this->get('/mock-tests?track=jee')->assertOk()->assertSee('A - JEE(2026-27)')
    ->assertDontSee('CVM-JEE')->assertDontSee('12JEE');
  $this->post('/mock-tests/access',['track'=>'jee','batch_id'=>$batch,'roll'=>'12101','password'=>'secret-pass'])
    ->assertRedirect('/jee');
 }
 public function test_original_order_default_and_set_setting(): void {
  [$tenant,$owner,,,,,,$mock,$rows]=$this->setupAll();
  $paper=app(JeeMockPaper::class)->forSet($rows,'O','seed');
  $this->assertSame(['Q1?','Q2?','Q3?'],array_column($paper,'question'));
  $this->assertSame(['A'=>'a1','B'=>'b1','C'=>'c1','D'=>'d1'],$paper[0]['options']);
  $m=DB::table('jee_mocks')->find($mock);
  $this->assertSame('O',app(MockExamSettings::class)->paperSet($m,'12101'));
  $this->actingAs($owner)->post(route('tenant.jee.exam.settings',[$tenant,$mock]),['order'=>'set_b'])->assertRedirect();
  $m=DB::table('jee_mocks')->find($mock);
  $this->assertSame('B',app(MockExamSettings::class)->paperSet($m,'12101'));
 }
 public function test_result_later_gates_and_solution_pdf(): void {
  [$tenant,$owner,,,,$rec,$stu,$mock]=$this->setupAll();
  DB::table('jee_attempts')->insert(['jee_mock_id'=>$mock,'student_record_id'=>$rec,'paper_set'=>'O','started_at'=>now()->timestamp-1000,'submitted_at'=>now()->timestamp,'score'=>4,'state'=>'{}']);
  $this->actingAs($owner)->post(route('tenant.jee.exam.settings',[$tenant,$mock]),['result_mode'=>'later']);
  $this->actingAs($stu)->get("/jee/$mock/$rec")->assertOk()->assertSee('Exam submitted')->assertDontSee('Sol 1');
  $this->get("/jee/$mock/$rec/solutions.pdf")->assertForbidden();
  $this->actingAs($owner)->post(route('tenant.jee.exam.settings',[$tenant,$mock]),['post_now'=>1]);
  $this->actingAs($stu)->get("/jee/$mock/$rec/solutions.pdf")->assertOk()
    ->assertHeader('Content-Type','application/pdf');
  // admin anytime
  $this->actingAs($owner)->get(route('tenant.jee.exam.solutions',[$tenant,$mock]))->assertOk();
 }
 public function test_exam_control_buttons_active_ajax_and_patch_isolation(): void {
  [$tenant,$owner,,,,,,$mock]=$this->setupAll();
  $publish=now()->addDay()->utc()->toIso8601String();
  $settings=['order'=>'set_b','result_mode'=>'immediate','result_posted'=>true,
    'exam_date'=>'2026-12-10','start_time'=>'09:00','end_time'=>'13:00',
    'result_publish_at'=>$publish];
  DB::table('jee_mocks')->where('id',$mock)->update(['settings'=>json_encode($settings)]);
  // Future publish => Post result later is the active button, visibly.
  $this->actingAs($owner)->get(route('tenant.jee.index',$tenant))->assertOk()
    ->assertSee('✓ Set B')->assertSee('✓ Post result later')
    ->assertSee('data-value="set_b"',false)->assertSee('aria-pressed="true"',false)
    ->assertSee('exam-ctl-btn is-active',false)->assertSee('exam-ctl-status',false);
  // AJAX order patch preserves schedule + result publish.
  $this->postJson(route('tenant.jee.exam.settings',[$tenant,$mock]),['order'=>'shuffle'])
    ->assertOk()->assertJson(['ok'=>true,'active_order'=>'shuffle','active_result_mode'=>'later']);
  $s=json_decode(DB::table('jee_mocks')->where('id',$mock)->value('settings'),true);
  $this->assertSame('2026-12-10',$s['exam_date']);
  $this->assertSame('09:00',$s['start_time']);
  $this->assertSame($publish,$s['result_publish_at']);
  // Post later keeps publish; Immediate clears it, order/schedule untouched.
  $this->postJson(route('tenant.jee.exam.settings',[$tenant,$mock]),['result_mode'=>'later'])
    ->assertOk()->assertJson(['active_result_mode'=>'later']);
  $s=json_decode(DB::table('jee_mocks')->where('id',$mock)->value('settings'),true);
  $this->assertSame($publish,$s['result_publish_at']);
  $this->postJson(route('tenant.jee.exam.settings',[$tenant,$mock]),['result_mode'=>'immediate'])
    ->assertOk()->assertJson(['active_order'=>'shuffle','active_result_mode'=>'immediate']);
  $s=json_decode(DB::table('jee_mocks')->where('id',$mock)->value('settings'),true);
  $this->assertNull($s['result_publish_at']);
  $this->assertTrue($s['result_posted']);
  $this->assertSame('shuffle',$s['order']);
  $this->assertSame('2026-12-10',$s['exam_date']);
  // Non-JS fallback redirects back to this mock's section anchor.
  $this->from(route('tenant.jee.index',$tenant))
    ->post(route('tenant.jee.exam.settings',[$tenant,$mock]),['order'=>'set_a'])
    ->assertRedirect(route('tenant.jee.index',$tenant)."#exam-jee-$mock");
 }
 public function test_candidate_add_remove_and_editor_image_prev_next(): void {
  [$tenant,$owner,$branch,$batch,,,,$mock,$rows]=$this->setupAll();
  $new=DB::table('student_records')->insertGetId(['academic_batch_id'=>$batch,'roll'=>'12102','name'=>'New One']);
  $this->actingAs($owner)->post(route('tenant.jee.exam.candidate',[$tenant,$mock]),
    ['action'=>'add','student_record_id'=>$new])->assertRedirect();
  $this->assertContains($new,json_decode(DB::table('jee_mocks')->where('id',$mock)->value('candidates'),true));
  $this->post(route('tenant.jee.exam.candidate',[$tenant,$mock]),
    ['action'=>'remove','student_record_id'=>$new])->assertRedirect();
  $this->assertNotContains($new,json_decode(DB::table('jee_mocks')->where('id',$mock)->value('candidates'),true));
  $this->get(route('tenant.jee.index',$tenant))->assertOk()->assertSee('exam-box',false)->assertSee('candidates')->assertSee('Original order')->assertSee('Shuffle sets')->assertSee('Post result later');
  // Admin mock pages (all tracks): import/publish/analytics sections hidden,
  // exam list + controls kept. Routes/data untouched.
  $neetMock=DB::table('neet_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'NEET GT 09','grade'=>12,'seed'=>'seed','questions'=>json_encode($rows),'candidates'=>'[]','created_at'=>now(),'updated_at'=>now()]);
  $primeMock=DB::table('prime_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'PRIME OT-08 Gr.6','grade'=>6,'seed'=>'seed','questions'=>json_encode($rows),'candidates'=>'[]','settings'=>json_encode(['entry_closed'=>true]),'created_at'=>now(),'updated_at'=>now()]);
  $mockByTrack=['jee'=>$mock,'neet'=>$neetMock,'prime'=>$primeMock];
  foreach(['jee'=>'JEE Question Paper Editor','neet'=>'NEET Question Paper Editor','prime'=>'Prime Foundation Question Paper Editor'] as $track=>$editorLabel){
    $this->get(route("tenant.$track.index",$tenant))->assertOk()
      ->assertSee($editorLabel)
      ->assertSee(route("tenant.$track.questions.index",$tenant),false)
      // Simple ✎ Edit Questions box in the expanded exam, near the
      // Locked/Entry-open badge, opening this exam at Q1.
      ->assertSee('✎ Edit Questions')
      ->assertSee(route("tenant.$track.questions.edit",[$tenant,'source'=>'mock','id'=>$mockByTrack[$track],'number'=>1]),false)
      ->assertSee('Exams — tap one to open its controls')
      ->assertDontSee('Publish a mock')->assertDontSee('Participation analytics')
      ->assertDontSee('Available bank coverage')->assertDontSee('Import from PDF / DOCX')
      ->assertDontSee('Question editor — rectify')->assertDontSee('Question bank file')
      ->assertDontSee('Publishing health');
  }
  // Edit Questions opens student-view rendering + faculty Change/Save.
  $this->get(route('tenant.jee.questions.edit',[$tenant,'mock',$mock,1]))
    ->assertOk()->assertSee('Preview (as students see it)')
    ->assertSee('✎ Change')->assertSee('Save rectified');
  // prev/next
  $this->get(route('tenant.jee.questions.edit',[$tenant,'mock',$mock,2]))
    ->assertOk()->assertSee('Previous question (Q1)')->assertSee('Next question (Q3)');
  // image upload (1x1 png)
  $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII=');
  $file=UploadedFile::fake()->createWithContent('paste.png',$png);
  $this->post(route('tenant.jee.questions.image',$tenant),['image'=>$file])
    ->assertOk()->assertJsonStructure(['url','token']);
 }
}
