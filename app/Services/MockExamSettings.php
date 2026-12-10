<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;
/** Per-exam settings stored in jee_mocks/neet_mocks.settings JSON.
 * Defaults: original question/option order, immediate result. */
class MockExamSettings {
    public const ORDERS=['original','set_a','set_b','set_c','set_d','shuffle','abc_roll'];
    public function get(object $mock): array {
        $s=[];
        if (isset($mock->settings) && $mock->settings) $s=json_decode($mock->settings,true)?:[];
        return array_merge(['order'=>'original','result_mode'=>'immediate','result_posted'=>true,
            'solutions_path'=>null,'solutions_name'=>null,
            'exam_date'=>null,'start_time'=>null,'end_time'=>null,'result_publish_at'=>null],$s);
    }
    public function paperSet(object $mock,string $roll,?int $recordId=null): string {
        $order=$this->get($mock)['order'];
        if($order==='abc_roll'){
            $map=$this->abcAssignments($mock);
            if($recordId!==null && isset($map[$recordId])) return $map[$recordId]['set'];
            foreach($map as $a) if((string)$a['roll']===trim($roll)) return $a['set'];
            return 'A';
        }
        return match($order) {
            'set_a'=>'A','set_b'=>'B','set_c'=>'C','set_d'=>'D',
            'shuffle'=>'ABCD'[hexdec(substr(hash('sha256',trim($roll)),0,2))%4],
            default=>'O',
        };
    }
    /** Sets A/B/C by consecutive roll numbers: candidates sorted by numeric
     *  roll (name, then id, tiebreak for duplicate rolls), 1st=A,2nd=B,3rd=C,4th=A… */
    public function abcAssignments(object $mock): array {
        $ids=array_map('intval',json_decode($mock->candidates??'[]',true)?:[]);
        $students=DB::table('student_records')->whereIn('id',$ids?:[0])
            ->get(['id','name','roll'])->keyBy('id');
        $list=[];
        foreach($ids as $id) if(isset($students[$id])) $list[]=$students[$id];
        usort($list,function($x,$y){
            $rx=preg_match('/\d+/',$x->roll,$m)?(int)$m[0]:PHP_INT_MAX;
            $ry=preg_match('/\d+/',$y->roll,$m)?(int)$m[0]:PHP_INT_MAX;
            return [$rx,$x->roll,$x->name,$x->id]<=>[$ry,$y->roll,$y->name,$y->id];
        });
        $out=[];
        foreach($list as $i=>$stu) $out[(int)$stu->id]=['set'=>'ABC'[$i%3],'roll'=>$stu->roll,'name'=>$stu->name,'position'=>$i+1];
        return $out;
    }
    /** Which Result button is active: a future scheduled publish means
     *  "Post result later" even if the stored mode says immediate. */
    public function activeResultMode(array $s): string {
        if(!empty($s['result_publish_at'])
            && now()->lessThan(Carbon::parse($s['result_publish_at']))) return 'later';
        return ($s['result_mode'] ?? 'immediate') === 'later' ? 'later' : 'immediate';
    }
    public function resultVisible(object $mock): bool {
        $s=$this->get($mock);
        if(!empty($s['result_publish_at'])){
            // Scheduled publish: hidden before, visible from that moment
            // (acts as posting even in later mode). Post-now clears it.
            return now()->greaterThanOrEqualTo(Carbon::parse($s['result_publish_at']));
        }
        return $s['result_mode']==='immediate' || !empty($s['result_posted']);
    }
    /** Entry band: no date = always open; date only = open that day;
     *  date+start+end = open only inside the time band (tenant timezone). */
    public function entryOpen(object $mock,string $timezone='Asia/Kolkata'): bool {
        $s=$this->get($mock);
        if(empty($s['exam_date']) && empty($s['start_time'])) return true;
        $now=now($timezone);
        $date=$s['exam_date'] ?: $now->toDateString();
        if($now->toDateString()!==$date) return false;
        if(empty($s['start_time']) || empty($s['end_time'])) return true;
        $t=$now->format('H:i');
        return $t>=substr($s['start_time'],0,5) && $t<=substr($s['end_time'],0,5);
    }
    /** Start-of-exam-day timestamp (Asia/Kolkata), or null if no exam_date.
     *  Attempts started before this are earlier test attempts. */
    public function examDayStart(object $mock): ?int {
        $date=$this->get($mock)['exam_date'] ?? null;
        if(empty($date)) return null;
        try { return Carbon::createFromFormat('Y-m-d',$date,'Asia/Kolkata')->startOfDay()->timestamp; }
        catch (\Throwable) { return null; }
    }
    public function scheduleLabel(object $mock): ?string {
        $s=$this->get($mock);
        if(empty($s['exam_date']) && empty($s['start_time']) && empty($s['result_publish_at'])) return null;
        $parts=[];
        if(!empty($s['exam_date'])) $parts[]='Exam date: '.Carbon::parse($s['exam_date'])->format('D d M Y');
        if(!empty($s['start_time']) && !empty($s['end_time']))
            $parts[]='Entry time: '.substr($s['start_time'],0,5).' – '.substr($s['end_time'],0,5);
        if(!empty($s['result_publish_at']))
            $parts[]='Results publish: '.Carbon::parse($s['result_publish_at'])->setTimezone('Asia/Kolkata')->format('D d M Y, h:i A');
        return implode(' · ',$parts);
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
