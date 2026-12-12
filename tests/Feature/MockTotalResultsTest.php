<?php
namespace Tests\Feature;
use App\Models\Tenant; use App\Models\User;
use App\Services\MockExamSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MockTotalResultsTest extends TestCase {
 use RefreshDatabase;
 private function setupAll(): array {
  $tenant=Tenant::create(['name'=>'School','slug'=>'school-y','type'=>'academy']);
  $owner=User::factory()->create(); $tenant->memberships()->create(['user_id'=>$owner->id,'role'=>'owner']);
  $branch=$tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
  $batch=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>'A - JEE(2026-27)']);
  $cvm=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>'CVM-JEE-(2026-2027)']);
  $recs=[];
  foreach([['12103','Cara',$batch],['12101','Asha',$batch],['12102','Bala',$batch],['12102','Bina',$cvm],['12104','Dev',$batch],['12105','Esha',$batch],['12106','Fara',$batch]] as [$roll,$name,$b])
   $recs[$name]=DB::table('student_records')->insertGetId(['academic_batch_id'=>$b,'roll'=>$roll,'name'=>$name]);
  $stu=User::factory()->create(['password'=>'secret-pass']);
  DB::table('student_account_links')->insert(['student_record_id'=>$recs['Asha'],'tenant_id'=>$tenant->id,'user_id'=>$stu->id,'verified_at'=>now()]);
  $rows=[];
  foreach(['Physics','Chemistry','Mathematics'] as $sub) for($i=1;$i<=2;$i++)
   $rows[]=['subject'=>$sub,'grade'=>12,'chapter'=>'GT','portion'=>'Question '.count($rows)+1,'difficulty'=>'easy','kind'=>'mcq',
    'question'=>'Q'.count($rows).'?','option_a'=>'a','option_b'=>'b','option_c'=>'c','option_d'=>'d','answer'=>'B','solution'=>'Sol','source_number'=>count($rows)+1];
  $mock=DB::table('jee_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'JEE GT 10','grade'=>12,'seed'=>'seed',
   'questions'=>json_encode($rows),'candidates'=>json_encode(array_values($recs)),'created_at'=>now(),'updated_at'=>now()]);
  $nrows=[];
  foreach(['Physics','Chemistry','Biology'] as $sub) for($i=1;$i<=2;$i++)
   $nrows[]=['subject'=>$sub,'grade'=>12,'chapter'=>'GT','portion'=>'Question '.count($nrows)+1,'difficulty'=>'easy','kind'=>'mcq',
    'question'=>'NQ?','option_a'=>'a','option_b'=>'b','option_c'=>'c','option_d'=>'d','answer'=>'B','solution'=>'Sol','source_number'=>count($nrows)+1];
  $nmock=DB::table('neet_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'NEET GT 10','grade'=>12,'seed'=>'seed',
   'questions'=>json_encode($nrows),'candidates'=>json_encode(array_values($recs)),'created_at'=>now(),'updated_at'=>now()]);
  return [$tenant,$owner,$recs,$stu,$mock,$nmock];
 }
 private function attempt($track,$mock,$rec,$answers,$submitted=true,$score=null,$started=null){
  DB::table($track.'_attempts')->insert([$track.'_mock_id'=>$mock,'student_record_id'=>$rec,'paper_set'=>'O',
   'started_at'=>$started ?? now()->timestamp-3600,'submitted_at'=>$submitted?($started!==null?$started+3600:now()->timestamp):null,'score'=>$score,
   'state'=>json_encode(['answers'=>$answers,'violation_count'=>1])]);
 }
 public function test_admin_preview_matches_student_and_bypasses_gate(): void {
  [$tenant,$owner,$recs,$stu,$mock]=$this->setupAll();
  $this->attempt('jee',$mock,$recs['Asha'],[0=>'B',1=>'A'],true,3);
  $this->attempt('jee',$mock,$recs['Bala'],[0=>'B'],true,4);
  // Result held from students
  app(MockExamSettings::class)->update('jee',$tenant->id,$mock,['result_mode'=>'later','result_posted'=>false]);
  $this->actingAs($stu)->get("/jee/$mock/{$recs['Asha']}")->assertOk()->assertSee('Exam submitted')->assertDontSee('Scorecard');
  // Admin preview: same result rendering + banner, gate bypassed
  $this->actingAs($owner)->get(route('tenant.jee.exam.results.preview',[$tenant,$mock,$recs['Asha']]))
   ->assertOk()->assertSee('Admin preview — student view')->assertSee('Scorecard')
   ->assertSee('3 / 300')->assertSee('Subject performance')->assertSee('Download solutions PDF');
  // Scorecard PDF + standings JSON via preview
  $this->actingAs($owner)->get(route('tenant.jee.exam.results.preview',[$tenant,$mock,$recs['Asha'],'format'=>'standings']))
   ->assertOk()->assertJson(['rank'=>2,'cohort'=>2]);
  // Unauthorized: student user has no tenant membership role
  $this->actingAs($stu)->get(route('tenant.jee.exam.results.preview',[$tenant,$mock,$recs['Asha']]))->assertForbidden();
  $this->actingAs($stu)->get(route('tenant.jee.exam.results',[$tenant,$mock]))->assertForbidden();
 }
 public function test_total_results_dashboard_and_csv(): void {
  [$tenant,$owner,$recs,$stu,$mock]=$this->setupAll();
  $this->attempt('jee',$mock,$recs['Asha'],[0=>'B',1=>'B'],true,8);
  $this->attempt('jee',$mock,$recs['Bala'],[0=>'A'],true,-1);
  $this->attempt('jee',$mock,$recs['Cara'],[0=>'B'],false);
  $this->actingAs($owner)->get(route('tenant.jee.exam.results',[$tenant,$mock]))
   ->assertOk()->assertSee('TOTAL RESULTS')->assertSee('Attendance')->assertSee('Top 5')
   ->assertSee('Subject analytics')->assertSee('Score bands')->assertSee('Hardest questions')
   ->assertSee('Most omitted')->assertSee('Asha')->assertSee('View as student')->assertSee('Export CSV');
  $csv=$this->actingAs($owner)->get(route('tenant.jee.exam.results.csv',[$tenant,$mock]))->assertOk();
  $content=$csv->streamedContent();
  $this->assertStringContainsString('Rank,Roll,Name,Batch,Status',$content);
  $this->assertStringContainsString('Asha',$content);
  $this->assertStringContainsString('Absent / not started',$content);
 }
 public function test_earlier_test_attempts_excluded_by_default(): void {
  [$tenant,$owner,$recs,$stu,$mock]=$this->setupAll();
  $examDate=now('Asia/Kolkata')->toDateString();
  $dayStart=\Illuminate\Support\Carbon::createFromFormat('Y-m-d',$examDate,'Asia/Kolkata')->startOfDay()->timestamp;
  app(MockExamSettings::class)->update('jee',$tenant->id,$mock,['exam_date'=>$examDate]);
  // Exam day: Asha 8, Bala -1 => finished 2, average 3.5
  $this->attempt('jee',$mock,$recs['Asha'],[0=>'B',1=>'B'],true,8,$dayStart+3600);
  $this->attempt('jee',$mock,$recs['Bala'],[0=>'A'],true,-1,$dayStart+3700);
  // Earlier test attempts: Cara finished 24 (would top rank/avg), Dev in progress
  $this->attempt('jee',$mock,$recs['Cara'],[0=>'B',1=>'B',2=>'B',3=>'B',4=>'B',5=>'B'],true,24,$dayStart-86400);
  $this->attempt('jee',$mock,$recs['Dev'],[0=>'B'],false,null,$dayStart-80000);
  $page=$this->actingAs($owner)->get(route('tenant.jee.exam.results',[$tenant,$mock]))->assertOk();
  $page->assertSee('Earlier test attempts (2)')->assertSee('exam-day attempts only')
   ->assertSee('Include earlier test attempts');
  $data=app(\App\Services\MockTotalResults::class)->build('jee',DB::table('jee_mocks')->find($mock));
  $this->assertSame(2,$data['kpi']['finished']);
  $this->assertSame(2,$data['kpi']['started']);
  $this->assertSame(3.5,$data['kpi']['average']);
  $this->assertSame(8,$data['kpi']['highest']);
  $this->assertSame(2,$data['earlier_count']);
  $this->assertSame('Asha',$data['top5'][0]['name']);
  $cara=collect($data['rows'])->firstWhere('name','Cara');
  $this->assertSame('absent',$cara['status']); $this->assertNull($cara['rank']);
  // CSV default excludes Cara's finished score; toggle includes everything
  $csv=$this->actingAs($owner)->get(route('tenant.jee.exam.results.csv',[$tenant,$mock]))->streamedContent();
  $this->assertStringNotContainsString('Cara,CVM', $csv);
  $this->assertMatchesRegularExpression('/Cara,[^\n]*Absent \/ not started/',$csv);
  $all=app(\App\Services\MockTotalResults::class)->build('jee',DB::table('jee_mocks')->find($mock),true);
  $this->assertSame(3,$all['kpi']['finished']); $this->assertSame(0,$all['earlier_count']);
  $this->assertSame('Cara',$all['top5'][0]['name']);
  $this->actingAs($owner)->get(route('tenant.jee.exam.results',[$tenant,$mock,'include_earlier'=>1]))
   ->assertOk()->assertSee('Including earlier test attempts')->assertDontSee('Earlier test attempts (2)');
  // Standings (exam controls) + student rank cohort exclude earlier
  $ctl=\App\Http\Controllers\MockExamAdminController::controlsData($tenant,'jee',
   new \Illuminate\Pagination\LengthAwarePaginator([DB::table('jee_mocks')->find($mock)],1,10),null);
  $this->assertCount(2,$ctl['examControls'][$mock]['standings']);
  $this->assertCount(2,$ctl['examControls'][$mock]['earlier_standings']);
  $this->actingAs($owner)->get(route('tenant.jee.exam.results.preview',[$tenant,$mock,$recs['Asha'],'format'=>'standings']))
   ->assertOk()->assertJson(['rank'=>1,'cohort'=>2]);
  // View as student still works for an earlier attempt
  $this->actingAs($owner)->get(route('tenant.jee.exam.results.preview',[$tenant,$mock,$recs['Cara']]))
   ->assertOk()->assertSee('Admin preview — student view');
 }
 public function test_subject_wise_marks_ranking(): void {
  [$tenant,$owner,$recs,$stu,$mock]=$this->setupAll();
  // Paper order (set O): 0,1 Physics · 2,3 Chemistry · 4,5 Mathematics; answer B.
  // Asha: Physics 8/8 only, total 8. Bala: Chemistry+Mathematics 8+8, Physics omitted, total 16.
  $this->attempt('jee',$mock,$recs['Asha'],[0=>'B',1=>'B'],true,8);
  $this->attempt('jee',$mock,$recs['Bala'],[2=>'B',3=>'B',4=>'B',5=>'B'],true,16);
  $this->attempt('jee',$mock,$recs['Cara'],[0=>'B'],false); // in progress, not ranked
  $data=app(\App\Services\MockTotalResults::class)->build('jee',DB::table('jee_mocks')->find($mock));
  $physics=$data['subject_wise']['Physics'];
  // Physics-strong Asha ranks 1 in Physics even though Bala has the higher total.
  $this->assertSame('Asha',$physics['rows'][0]['name']);
  $this->assertSame(1,$physics['rows'][0]['subject_rank']);
  $this->assertSame(8,$physics['rows'][0]['marks']); $this->assertSame(8,$physics['rows'][0]['max']);
  $this->assertSame(2,$physics['rows'][0]['correct']); $this->assertSame(0,$physics['rows'][0]['wrong']);
  $this->assertSame(8,$physics['rows'][0]['score']); $this->assertSame(2,$physics['rows'][0]['rank']);
  $this->assertSame('Bala',$physics['rows'][1]['name']);
  $this->assertSame(2,$physics['rows'][1]['subject_rank']);
  $this->assertSame(0,$physics['rows'][1]['marks']); $this->assertSame(2,$physics['rows'][1]['omitted']);
  $this->assertSame(16,$physics['rows'][1]['score']); $this->assertSame(1,$physics['rows'][1]['rank']);
  $this->assertSame('Bala',$data['subject_wise']['Chemistry']['rows'][0]['name']);
  $this->assertSame('Bala',$data['subject_wise']['Mathematics']['rows'][0]['name']);
  // Subject marks match the rank table's subject_marks exactly (same source).
  foreach($data['subject_wise'] as $subject=>$table)
   foreach($table['rows'] as $entry){
    $row=collect($data['rows'])->firstWhere('id',$entry['id']);
    $this->assertSame($row['subject_marks'][$subject],$entry['marks']);
   }
  // Absent / in-progress are counted, not ranked: 7 candidates, 2 finished, 1 in progress, 4 absent.
  $this->assertCount(2,$physics['rows']);
  $this->assertSame(2,$physics['finished']); $this->assertSame(1,$physics['in_progress']);
  $this->assertSame(4,$physics['absent']);
  $page=$this->actingAs($owner)->get(route('tenant.jee.exam.results',[$tenant,$mock]))
   ->assertOk()->assertSee('Subject-wise marks')->assertSee('Physics rank')
   ->assertSee('2 submitted · 1 in progress · 4 absent / not started');
  $section=substr($page->getContent(),strpos($page->getContent(),'Subject-wise marks'));
  $this->assertLessThan(strpos($section,'Bala'),strpos($section,'Asha')); // Physics card: Asha first
 }
 public function test_abc_sets_by_roll_and_gt10_command(): void {
  [$tenant,$owner,$recs,$stu,$mock,$nmock]=$this->setupAll();
  $svc=app(MockExamSettings::class);
  $m=DB::table('jee_mocks')->find($mock);
  $map=$svc->abcAssignments($m);
  // Sorted rolls: 12101 Asha=A, 12102 Bala=B, 12102 Bina=C (name tiebreak), 12103 Cara=A, 12104 Dev=B, 12105 Esha=C, 12106 Fara=A
  $this->assertSame('A',$map[$recs['Asha']]['set']);
  $this->assertSame('B',$map[$recs['Bala']]['set']);
  $this->assertSame('C',$map[$recs['Bina']]['set']);
  $this->assertSame('A',$map[$recs['Cara']]['set']);
  $this->assertSame('B',$map[$recs['Dev']]['set']);
  // Dry run writes nothing
  Artisan::call('mock:set-gt10-abc-sets',['tenant'=>'school-y','--dry-run'=>true]);
  $this->assertStringContainsString('A=3 B=2 C=2',Artisan::output());
  $this->assertSame('original',$svc->get(DB::table('jee_mocks')->find($mock))['order']);
  // Real run sets both tracks
  Artisan::call('mock:set-gt10-abc-sets',['tenant'=>'school-y']);
  $this->assertSame('abc_roll',$svc->get(DB::table('jee_mocks')->find($mock))['order']);
  $this->assertSame('abc_roll',$svc->get(DB::table('neet_mocks')->find($nmock))['order']);
  // Attempt start stores assigned set; existing attempt unchanged
  $this->attempt('jee',$mock,$recs['Asha'],[],true,0);
  app(\App\Services\JeeMockAttempts::class)->start(DB::table('jee_mocks')->find($mock),$recs['Bina'],'12102');
  $this->assertSame('C',DB::table('jee_attempts')->where('student_record_id',$recs['Bina'])->value('paper_set'));
  $this->assertSame('O',DB::table('jee_attempts')->where('student_record_id',$recs['Asha'])->value('paper_set'));
  // Order button label renders + AJAX accepts abc_roll
  $this->actingAs($owner)->postJson(route('tenant.jee.exam.settings',[$tenant,$mock]),['order'=>'abc_roll'])
   ->assertOk()->assertJson(['active_order'=>'abc_roll']);
 }
}
