<?php
namespace Tests\Feature;
use App\Models\Tenant; use App\Models\User;
use App\Services\MockContentSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB; use Tests\TestCase;
class MockContentSyncTest extends TestCase {
 use RefreshDatabase;
 public function test_stale_version_heartbeat_returns_updated_questions_without_answers(): void {
  $tenant=Tenant::create(['name'=>'School','slug'=>'school','type'=>'academy']);
  $user=User::factory()->create();
  $branch=DB::table('branches')->insertGetId(['tenant_id'=>$tenant->id,'code'=>'MAIN','name'=>'Main','active'=>true,'created_at'=>now(),'updated_at'=>now()]);
  $batch=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch,'academic_year'=>'2026-2027','name'=>'A - JEE(2026-27)']);
  $rec=DB::table('student_records')->insertGetId(['academic_batch_id'=>$batch,'roll'=>'A-12101','name'=>'STUDENT']);
  DB::table('student_account_links')->insert(['tenant_id'=>$tenant->id,'user_id'=>$user->id,'student_record_id'=>$rec,'verified_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
  $row=['subject'=>'Chemistry','grade'=>12,'chapter'=>'','portion'=>'','difficulty'=>'medium','kind'=>'mcq','question'=>'Old?','option_a'=>'1','option_b'=>'2','option_c'=>'3','option_d'=>'4','answer'=>'B','solution'=>'Two.','source_number'=>1];
  $mock=DB::table('jee_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'JEE GT 14','grade'=>12,'seed'=>'s','questions'=>json_encode(array_fill(0,75,$row)),'candidates'=>json_encode([$rec]),'settings'=>json_encode(['entry_closed'=>false]),'created_at'=>now(),'updated_at'=>now()]);
  $this->actingAs($user)->post(route('jee.start',[$mock,$rec]));
  DB::table('jee_attempts')->where('jee_mock_id',$mock)->update(['started_at'=>now()->timestamp-1000]);
  // Faculty corrects question mid-exam.
  $row['question']='Corrected with reagents?';
  DB::table('jee_mocks')->where('id',$mock)->update(['questions'=>json_encode(array_fill(0,75,$row))]);
  $exam=DB::table('jee_mocks')->find($mock);
  // Stale heartbeat (focus ping) returns new paper, no answer/solution leak.
  $res=$this->postJson(route('jee.save',[$mock,$rec]),['focus'=>0,'content_version'=>'stale'])->assertOk();
  $res->assertJsonPath('content_version',MockContentSync::version($exam));
  $qs=$res->json('questions');
  $this->assertCount(75,$qs);
  $this->assertStringContainsString('Corrected',json_encode($qs));
  $this->assertStringNotContainsString('solution',json_encode($qs));
  $this->assertArrayNotHasKey('answer',$qs[0]);
  // Current version: no questions payload resent.
  $this->postJson(route('jee.save',[$mock,$rec]),['focus'=>0,'content_version'=>MockContentSync::version($exam)])
       ->assertOk()->assertJsonMissingPath('questions');
  // Refresh button force-fetch: even with current version, questions return.
  $forced=$this->postJson(route('jee.save',[$mock,$rec]),
       ['focus'=>0,'content_version'=>MockContentSync::version($exam),'content_refresh'=>true])->assertOk();
  $this->assertCount(75,$forced->json('questions'));
  // Console ships poll/swap JS, initial version + Refresh button/toast.
  $this->get(route('jee.attempt',[$mock,$rec]))->assertOk()
       ->assertSee('contentVersion',false)->assertSee('Question updated by faculty',false)
       ->assertSee('jee-refresh-questions',false)->assertSee('Refresh questions',false)
       ->assertSee('Already up to date',false)->assertSee('content_refresh:true',false);
 }
}
