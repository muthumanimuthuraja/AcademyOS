<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\MockExamSettings;
use App\Services\MockFacultyDemo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MockGt11Gate1300Test extends TestCase
{
    use RefreshDatabase;
    protected function tearDown(): void { Carbon::setTestNow(); parent::tearDown(); }
    public function test_gate_1300_a_jee_only(): void
    {
        $tenant=Tenant::create(['name'=>'S','slug'=>'gate1300','type'=>'academy']);
        $branch=$tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
        $mk=function($batch,$roll) use ($branch){
            $b=DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>$batch]);
            return DB::table('student_records')->insertGetId(['academic_batch_id'=>$b,'roll'=>$roll,'name'=>'Stu '.$roll]);
        };
        $aJee=$mk('A - JEE(2026-27)','12101'); $simplify=$mk('Simplify JEE','13001'); $aNeet=$mk('A - NEET(2026-27)','12201');
        foreach(['jee','neet'] as $t) DB::table($t.'_mocks')->insert(['tenant_id'=>$tenant->id,'title'=>strtoupper($t).' GT 11','grade'=>12,
            'questions'=>'[]','candidates'=>json_encode([$aJee,$simplify,$aNeet]),'settings'=>json_encode(['entry_closed'=>false,'exam_date'=>'2026-12-14','start_time'=>'08:00'])]);
        $this->assertSame(0,Artisan::call('mock:gt11-gate-1300',['tenant'=>'gate1300']));
        $s=app(MockExamSettings::class);
        $jee=DB::table('jee_mocks')->first(); $neet=DB::table('neet_mocks')->first();
        Carbon::setTestNow(Carbon::parse('2026-12-14 12:59','Asia/Kolkata'));
        $this->assertSame('upcoming',$s->entryStateForRecord($jee,$aJee)['state']);
        $this->assertFalse($s->entryOpenForRecord($jee,$aJee));
        $this->assertSame('closed',$s->entryStateForRecord($jee,$simplify)['state']);
        Carbon::setTestNow(Carbon::parse('2026-12-14 13:01','Asia/Kolkata'));
        $this->assertTrue($s->entryOpenForRecord($jee,$aJee),'A-JEE open after 1pm');
        $this->assertFalse($s->entryOpenForRecord($jee,$simplify),'Simplify still closed');
        $this->assertFalse($s->entryOpenForRecord($neet,$aNeet),'NEET closed');
        // Faculty/demo bypass is controller-side: demo record recognised.
        $this->assertFalse(MockFacultyDemo::isDemoRecord($aJee));
        // Reopen rest
        $this->assertSame(0,Artisan::call('mock:gt11-gate-1300',['tenant'=>'gate1300','--reopen-rest'=>true]));
        $jee=DB::table('jee_mocks')->first(); $neet=DB::table('neet_mocks')->first();
        $this->assertTrue($s->entryOpenForRecord($jee,$simplify));
        $this->assertTrue($s->entryOpenForRecord($neet,$aNeet));
    }
}
