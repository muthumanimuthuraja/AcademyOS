<?php
namespace Tests\Feature;
use App\Models\Tenant; use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB; use Tests\TestCase;
class MockCrossTrackTest extends TestCase {
 use RefreshDatabase;
 public function test_neet_student_a12209_can_enter_jee_gt14(): void {
  $tenant=Tenant::create(['name'=>'School','slug'=>'school','type'=>'academy']);
  $user=User::factory()->create(['password'=>'A-12209']);
  $branch=DB::table('branches')->insertGetId(['tenant_id'=>$tenant->id,'code'=>'MAIN','name'=>'Main','active'=>true,'created_at'=>now(),'updated_at'=>now()]);
  $batch=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch,'academic_year'=>'2026-2027','name'=>'A - NEET(2026-27)']);
  $rec=DB::table('student_records')->insertGetId(['academic_batch_id'=>$batch,'roll'=>'A-12209','name'=>'NIRANJAN R M']);
  DB::table('student_account_links')->insert(['tenant_id'=>$tenant->id,'user_id'=>$user->id,'student_record_id'=>$rec,'verified_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
  $row=['subject'=>'Physics','grade'=>12,'chapter'=>'','portion'=>'','difficulty'=>'medium','kind'=>'mcq','question'=>'2+2?','option_a'=>'3','option_b'=>'4','option_c'=>'5','option_d'=>'6','answer'=>'B','solution'=>'Four.','source_number'=>1];
  $mock=DB::table('jee_mocks')->insertGetId(['tenant_id'=>$tenant->id,'title'=>'JEE GT 14','grade'=>12,'seed'=>'s','questions'=>json_encode(array_fill(0,75,$row)),'candidates'=>json_encode([$rec]),'settings'=>json_encode(['entry_closed'=>false,'entry_batch_rules'=>['A - JEE(2026-27)'=>['opens_at'=>null],'A - NEET(2026-27)'=>['opens_at'=>null]]]),'created_at'=>now(),'updated_at'=>now()]);
  // NEET lobby has JEE switch; JEE lobby lists GT14 for NEET-side candidate.
  $this->actingAs($user)->get(route('neet.index'))->assertOk()->assertSee('/jee"',false);
  $this->get(route('jee.index'))->assertOk()->assertSee('JEE GT 14');
  $this->post(route('jee.start',[$mock,$rec]))->assertRedirect(route('jee.attempt',[$mock,$rec]));
  $this->assertDatabaseHas('jee_attempts',['jee_mock_id'=>$mock,'student_record_id'=>$rec]);
  // Grade still enforced cross-track.
  $this->assertFalse(app(\App\Support\MockClassEligibility::class)->matchesPublishedMock('A-12209','JEE',11));
 }
}
