<?php
namespace Tests\Feature;
use App\Models\Tenant; use App\Models\User; use App\Services\MockExamReportPdf;
use Illuminate\Foundation\Testing\RefreshDatabase; use Illuminate\Support\Facades\DB; use Tests\TestCase;
class MockExamReportPdfTest extends TestCase { use RefreshDatabase;
 public function test_a4_pdf_checkbox_and_subject_metrics(): void {
  $tenant=Tenant::create(['name'=>'School','slug'=>'school-r','type'=>'academy']);
  $owner=User::factory()->create(); $tenant->memberships()->create(['user_id'=>$owner->id,'role'=>'owner']);
  $branch=$tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
  $batch=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>'A - JEE(2026-27)']);
  $recs=[]; foreach([['12101','Asha'],['12102','Bala'],['12103','AbsentOne']] as [$roll,$name])
   $recs[$name]=DB::table('student_records')->insertGetId(['academic_batch_id'=>$batch,'roll'=>$roll,'name'=>$name]);
  $rows=[]; foreach(['Physics','Chemistry','Mathematics'] as $sub) for($i=1;$i<=2;$i++)
   $rows[]=['subject'=>$sub,'grade'=>12,'chapter'=>'GT','portion'=>'Question '.(count($rows)+1),'difficulty'=>'easy','kind'=>'mcq','question'=>'Q?','option_a'=>'a','option_b'=>'b','option_c'=>'c','option_d'=>'d','answer'=>'B','solution'=>'S','source_number'=>count($rows)+1];
  $mock=DB::table('jee_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'JEE GT 11','grade'=>12,'seed'=>'s','questions'=>json_encode($rows),'candidates'=>json_encode(array_values($recs)),'created_at'=>now(),'updated_at'=>now()]);
  // Asha Physics 2 correct, Chemistry 1 wrong; Bala Maths 1 correct
  foreach([['Asha',[0=>'B',1=>'B',2=>'A']],['Bala',[4=>'B']]] as [$name,$ans])
   DB::table('jee_attempts')->insert(['jee_mock_id'=>$mock,'student_record_id'=>$recs[$name],'paper_set'=>'O','started_at'=>now()->timestamp-3600,'submitted_at'=>now()->timestamp,'state'=>json_encode(['answers'=>$ans])]);
  $exam=DB::table('jee_mocks')->find($mock);
  $html=MockExamReportPdf::htmlForTest('jee',$exam);
  $this->assertStringContainsString('Asha',$html); $this->assertStringNotContainsString('AbsentOne',$html);
  $this->assertStringContainsString('Non-participants excluded',$html);
  // Logo in white rounded box on right of blue header, embedded (no remote/file fetch)
  $this->assertStringContainsString('class="logo-box"',$html);
  $this->assertStringContainsString('background:#ffffff;border-radius:12px',$html);
  $this->assertMatchesRegularExpression('/<img src="data:image\/png;base64,[A-Za-z0-9+\/=]{1000,}"/',$html);
  $this->assertStringContainsString('alt="Simplify Educational Services',$html);
  // Rank table starts on next page after dashboard, for every exam
  $this->assertStringContainsString('.rank-section{page-break-before:always',$html);
  $this->assertStringContainsString('class="section rank-section"',$html);
  $this->assertLessThan(strpos($html,'Rank table'),strpos($html,'Subject analytics'));
  $this->assertMatchesRegularExpression('/8\s*<span class="small">· 2\/0\/0<\/span>/',$html); // Asha Physics marks C/W/O
  $html2=MockExamReportPdf::htmlForTest('jee',$exam,['include_non_participants'=>true]);
  $this->assertStringContainsString('AbsentOne',$html2); $this->assertStringContainsString('Non-participants — absent',$html2);
  $this->assertLessThan(strpos($html2,'Non-participants — absent'),strpos($html2,'Rank table')); // non-participants after rank table
  $res=$this->actingAs($owner)->get(route('tenant.jee.exam.report.pdf',[$tenant,$mock]))->assertOk();
  $res->assertHeader('Content-Type','application/pdf');
  $this->assertStringStartsWith('%PDF',$res->getContent());
  $this->assertStringContainsString('report.pdf',$res->headers->get('Content-Disposition'));
  $page=$this->actingAs($owner)->get(route('tenant.jee.exam.results',[$tenant,$mock]))->assertOk();
  $page->assertSee('Download A4 PDF Report')->assertSee('Include non-participants');
  $this->assertMatchesRegularExpression('/name="include_non_participants" value="1">/',$page->getContent()); // unchecked default
  $this->actingAs($owner)->get(route('tenant.exam-results.index',$tenant))->assertOk()->assertSee('Download A4 PDF Report');
 }
}
