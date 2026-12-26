<?php
namespace Tests\Feature;
use App\Models\Tenant; use App\Services\JeeMockAttempts; use App\Services\MockFacultyDemo;
use Illuminate\Foundation\Testing\RefreshDatabase; use Illuminate\Support\Facades\Artisan; use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class PrincipalDashboardTest extends TestCase{use RefreshDatabase;
 public function test_principal_view_only_a_scope_and_demo_skip_reading():void{
  $t=Tenant::create(['name'=>'S','slug'=>'simplify','type'=>'academy']);
  $br=$t->branches()->create(['code'=>'MAIN','name'=>'Main']);
  $a=DB::table('academic_batches')->insertGetId(['branch_id'=>$br->id,'academic_year'=>'2026-2027','name'=>'A - JEE(2026-27)']);
  $b=DB::table('academic_batches')->insertGetId(['branch_id'=>$br->id,'academic_year'=>'2026-2027','name'=>'MVM-2 -JEE-(2026-2027)']);
  $ra=DB::table('student_records')->insertGetId(['academic_batch_id'=>$a,'roll'=>'A-12101','name'=>'Asha']);
  $rb=DB::table('student_records')->insertGetId(['academic_batch_id'=>$b,'roll'=>'B-12101','name'=>'Bala']);
  $q=[['subject'=>'Physics','kind'=>'mcq','question'=>'Q?','option_a'=>'a','option_b'=>'b','option_c'=>'c','option_d'=>'d','answer'=>'B','source_number'=>1]];
  $mock=DB::table('jee_mocks')->insertGetId(['tenant_id'=>$t->id,'title'=>'JEE GT 14','grade'=>12,'seed'=>'s','questions'=>json_encode($q),'candidates'=>json_encode([$ra,$rb]),'settings'=>'{}','created_at'=>now(),'updated_at'=>now()]);
  foreach([$ra,$rb] as $r)DB::table('jee_attempts')->insert(['jee_mock_id'=>$mock,'student_record_id'=>$r,'started_at'=>time()-60,'paper_set'=>'A','state'=>'{}','submitted_at'=>time(),'score'=>100]);
  $this->assertSame(0,Artisan::call('mock:create-principal',['tenant'=>'simplify']));
  $this->post('/login',['account_type'=>'staff','email'=>'mvmprincipal','password'=>'mvmprincipal'])->assertRedirect('/t/simplify/principal');
  $this->get('/t/simplify/principal')->assertOk()->assertSee('Asha')->assertDontSee('Bala')->assertSee('Certificates');
  // Any non-principal route redirects to the dashboard, never a 403
  // page; writes are blocked the same way. Logout stays allowed.
  foreach(['/t/simplify/super-admin','/t/simplify/dashboard','/dashboard','/login','/jee','/my-results'] as $url)
   $this->get($url)->assertRedirect('/t/simplify/principal');
  $this->post('/t/simplify/emergency/action',['action'=>'open_all'])->assertRedirect('/t/simplify/principal');
  $this->get('/t/simplify/principal')->assertOk();
  $this->post('/logout')->assertRedirect('/login');
  $this->get('/t/simplify/principal')->assertRedirect('/login');
  // demo skip reading
  Artisan::call('mock:create-faculty-demo',['tenant'=>'simplify']);
  $demoRec=MockFacultyDemo::recordIdForTenant($t->id);
  DB::table('jee_attempts')->insert(['jee_mock_id'=>$mock,'student_record_id'=>$demoRec,'started_at'=>time(),'paper_set'=>'O','state'=>'{}']);
  $m=DB::table('jee_mocks')->find($mock);
  try{app(JeeMockAttempts::class)->update($m,$demoRec,['question'=>0,'answer'=>'B']);$this->fail('reading should lock');}
  catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(409,$e->getStatusCode());}
  app(JeeMockAttempts::class)->update($m,$demoRec,['skip_reading'=>true]);
  $att=app(JeeMockAttempts::class)->update($m,$demoRec,['question'=>0,'answer'=>'B']);
  $this->assertStringContainsString('"B"', $att->state);
 }
}
