<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\MockExamSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MockGt11Publish1800Test extends TestCase
{
    use RefreshDatabase;
    protected function tearDown(): void { Carbon::setTestNow(); parent::tearDown(); }
    public function test_publish_1800_post_later_entry_unchanged(): void
    {
        $tenant=Tenant::create(['name'=>'S','slug'=>'pub1800','type'=>'academy']);
        $entry=['entry_closed'=>false,'exam_date'=>'2026-12-14','start_time'=>'08:00','end_time'=>null,
            'entry_batch_rules'=>['Simplify JEE'=>['opens_at'=>null]]];
        foreach(['jee','neet'] as $t) DB::table($t.'_mocks')->insert(['tenant_id'=>$tenant->id,
            'title'=>strtoupper($t).' GT 11','grade'=>12,'seed'=>'seed','questions'=>'[]','candidates'=>'[]',
            'settings'=>json_encode(array_merge($entry,['result_mode'=>'later','result_posted'=>false,
                'result_publish_at'=>'2026-12-14T10:30:00+00:00']))]);
        Carbon::setTestNow(Carbon::parse('2026-12-14 16:15','Asia/Kolkata'));
        $this->assertSame(0,Artisan::call('mock:gt11-publish-1800',['tenant'=>'pub1800']));
        $s=app(MockExamSettings::class);
        foreach(['jee','neet'] as $t){
            $mock=DB::table($t.'_mocks')->first(); $set=$s->get($mock);
            $this->assertSame('later',$set['result_mode']);
            $this->assertFalse($set['result_posted']);
            $this->assertNull($set['result_publish_mode']);
            $this->assertSame('2026-12-14T12:30:00+00:00',$set['result_publish_at'],'18:00 IST');
            $this->assertSame('later',$s->activeResultMode($set));
            foreach($entry as $k=>$v) $this->assertSame($v,$set[$k],"entry $k unchanged");
            $this->assertFalse($s->resultVisible($mock),'student hidden before 18:00');
        }
        Carbon::setTestNow(Carbon::parse('2026-12-14 18:00','Asia/Kolkata'));
        foreach(['jee','neet'] as $t) $this->assertTrue($s->resultVisible(DB::table($t.'_mocks')->first()),'student visible 18:00');
        // Idempotent
        $this->assertSame(0,Artisan::call('mock:gt11-publish-1800',['tenant'=>'pub1800']));
    }
}
