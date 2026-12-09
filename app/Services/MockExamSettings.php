<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/** Per-exam settings stored in jee_mocks/neet_mocks.settings JSON.
 * Defaults: original question/option order, immediate result. */
class MockExamSettings {
    public const ORDERS=['original','set_a','set_b','set_c','set_d','shuffle'];
    public function get(object $mock): array {
        $s=[];
        if (isset($mock->settings) && $mock->settings) $s=json_decode($mock->settings,true)?:[];
        return array_merge(['order'=>'original','result_mode'=>'immediate','result_posted'=>true,
            'solutions_path'=>null,'solutions_name'=>null],$s);
    }
    public function paperSet(object $mock,string $roll): string {
        return match($this->get($mock)['order']) {
            'set_a'=>'A','set_b'=>'B','set_c'=>'C','set_d'=>'D',
            'shuffle'=>'ABCD'[hexdec(substr(hash('sha256',trim($roll)),0,2))%4],
            default=>'O',
        };
    }
    public function resultVisible(object $mock): bool {
        $s=$this->get($mock);
        return $s['result_mode']==='immediate' || !empty($s['result_posted']);
    }
    public function update(string $track,int $tenantId,int $mockId,array $patch): array {
        $mock=DB::table($track.'_mocks')->where('tenant_id',$tenantId)->find($mockId) ?? abort(404);
        $s=array_merge($this->get($mock),$patch);
        if (Schema::hasColumn($track.'_mocks','settings')) {
            DB::table($track.'_mocks')->where('id',$mockId)->update(['settings'=>json_encode($s),'updated_at'=>now()]);
        }
        return $s;
    }
}
