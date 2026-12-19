<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
/** Super Admin panel: owner/org_admin only, real counts, read-only. */
class SuperAdminPanelTest extends TestCase {
 use RefreshDatabase;
 protected function tearDown(): void { Carbon::setTestNow(); parent::tearDown(); }
 private function member(Tenant $t,string $role,string $email): User {
  $u=User::factory()->create(['email'=>$email,'password'=>Hash::make('pass12345')]);
  DB::table('tenant_memberships')->insert(['tenant_id'=>$t->id,'user_id'=>$u->id,
   'role'=>$role,'active'=>true,'created_at'=>now(),'updated_at'=>now()]);
  return $u;
 }
 public function test_super_admin_gate_and_counts(): void {
  Carbon::setTestNow(Carbon::parse('2026-12-19 22:30','Asia/Kolkata'));
  $tenant=Tenant::create(['name'=>'S','slug'=>'sup','type'=>'academy']);
  $branch=$tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
  $b=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>'Simplify JEE']);
  $r1=DB::table('student_records')->insertGetId(['academic_batch_id'=>$b,'roll'=>'13022','name'=>'A']);
  // GT-02 style: upcoming, roll-restricted, immediate results.
  DB::table('jee_mocks')->insert(['tenant_id'=>$tenant->id,'title'=>'JEE GT 02','grade'=>12,'seed'=>'s',
   'questions'=>json_encode([['question'=>'q']]),'candidates'=>json_encode([$r1]),
   'settings'=>json_encode(['exam_date'=>'2026-12-20','start_time'=>'08:00','entry_closed'=>false,
    'result_mode'=>'immediate','result_posted'=>true,
    'entry_roll_rules'=>['rolls'=>[13022],'record_ids'=>[$r1],'batch'=>'Simplify JEE',
     'opens_at'=>'2026-12-20T02:30:00+00:00']])]);
  // GT-13 style: upcoming but entry locked, results post-later.
  DB::table('jee_mocks')->insert(['tenant_id'=>$tenant->id,'title'=>'JEE GT 13','grade'=>12,'seed'=>'s',
   'questions'=>'[]','candidates'=>json_encode([$r1]),
   'settings'=>json_encode(['exam_date'=>'2026-12-21','start_time'=>'13:00','entry_closed'=>true,
    'result_mode'=>'later','result_posted'=>false,'result_publish_at'=>'2026-12-21T12:30:00+00:00'])]);
  DB::table('staff_members')->insert(['tenant_id'=>$tenant->id,'emp_id'=>'SES013','name'=>'Raj',
   'is_proofreader'=>true,'status'=>'active','created_at'=>now(),'updated_at'=>now()]);

  $owner=$this->member($tenant,'owner','o@sup.test');
  $orgAdmin=$this->member($tenant,'org_admin','oa@sup.test');
  $student=$this->member($tenant,'student','st@sup.test');
  // Staff administrator (linked staff row) without owner/org_admin role.
  $staffAdmin=$this->member($tenant,'faculty','sa@sup.test');
  DB::table('staff_members')->where('emp_id','SES013')->update(['user_id'=>$staffAdmin->id]);
  Artisan::call('mock:seed-faculty-accounts',['tenant'=>'sup','--count'=>1]);
  $faculty=User::where('username','faculty1')->firstOrFail();

  $this->actingAs($owner)->get('/t/sup/super-admin')->assertOk()
   ->assertSee('Super Admin')->assertSee('JEE GT 02')->assertSee('JEE GT 13')
   ->assertSee('Only rolls 13022')->assertSee('entry locked')
   ->assertSee('Simplify JEE')->assertSee('Emergency Panel');
  $this->actingAs($orgAdmin)->get('/t/sup/super-admin')->assertOk();
  $this->actingAs($faculty)->get('/t/sup/super-admin')->assertForbidden();
  $this->actingAs($student)->get('/t/sup/super-admin')->assertForbidden();
  $this->actingAs($staffAdmin)->get('/t/sup/super-admin')->assertForbidden();
  // Read-only: settings untouched after viewing.
  $s=json_decode(DB::table('jee_mocks')->where('title','JEE GT 02')->value('settings'),true);
  $this->assertSame([13022],$s['entry_roll_rules']['rolls']);
  $s=json_decode(DB::table('jee_mocks')->where('title','JEE GT 13')->value('settings'),true);
  $this->assertTrue($s['entry_closed']);
 }
}
