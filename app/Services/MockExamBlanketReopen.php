<?php
namespace App\Services;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
/** Blanket today: reopen ALL submitted JEE+NEET attempts (saved answers kept),
 * in-progress + reopened get +extra minutes deadline, violation limit raised
 * to N total for next 3 hours. Idempotent grant key; audit in state.
 * Faculty/demo excluded. */
class MockExamBlanketReopen {
    public function run(int $tenantId,int $violations=10,int $extraMinutes=15,bool $dry=false): array {
        if($violations<3||$extraMinutes<0) throw new \InvalidArgumentException('Violations >=3, extra-minutes >=0.');
        $today=now('Asia/Kolkata')->toDateString();
        $start=Carbon::parse($today.' 00:00:00','Asia/Kolkata')->timestamp;
        $key="blanket-$today-{$extraMinutes}m-{$violations}v";
        $now=now()->timestamp; $until=$now+3*3600;
        $demoIds=MockFacultyDemo::demoRecordIds($tenantId);
        $out=['key'=>$key,'violations'=>$violations,'extra_minutes'=>$extraMinutes,'violation_limit_until'=>$until,'tracks'=>[]];
        $work=function() use($tenantId,$violations,$extraMinutes,$dry,$start,$key,$now,$until,$demoIds,&$out){
          foreach(['jee','neet'] as $track){
            $mocks=DB::table($track.'_mocks')->where('tenant_id',$tenantId)->get()->keyBy('id');
            $attempts=DB::table($track.'_attempts')->whereIn($track.'_mock_id',$mocks->keys()?:[0])
              ->whereBetween('started_at',[$start,$start+86399])
              ->when($demoIds,fn($q)=>$q->whereNotIn('student_record_id',$demoIds))->get();
            $c=['today'=>$attempts->count(),'submitted_reopened'=>0,'in_progress_extended'=>0,'already_applied'=>0,'answers_preserved'=>0,'mocks'=>0];
            $mockIds=[];
            foreach($attempts as $a){
              $state=json_decode($a->state?:'{}',true)?:[];
              $grants=$state['emergency_extensions']??[];
              if(collect($grants)->contains(fn($g)=>($g['key']??null)===$key)){$c['already_applied']++;continue;}
              $submitted=$a->submitted_at!==null;
              $deadline=(int)$a->started_at+15*60+180*60+MockExamEmergencyExtend::extensionSeconds($state);
              if($submitted){
                $remaining=max(0,$deadline-(int)$a->submitted_at);
                $granted=max($remaining+$extraMinutes*60,$extraMinutes*60);
                $newDeadline=$now+$granted;
                $state['emergency_extension_seconds']=MockExamEmergencyExtend::extensionSeconds($state)+max(0,$newDeadline-$deadline);
                $history=$state['reopen_history']??[];
                $history[]=['at'=>$now,'key'=>$key,'previous_submitted_at'=>(int)$a->submitted_at,'previous_score'=>$a->score,
                  'remaining_at_submit_seconds'=>$remaining,'extra_minutes'=>$extraMinutes,'granted_seconds'=>$granted,
                  'new_deadline'=>$newDeadline,'reason'=>'blanket_reopen'];
                $state['reopen_history']=$history;
                unset($state['auto_submitted_reason'],$state['emergency_paused_at']);
                $state['seen']=$now;
                $c['submitted_reopened']++;
              } else {
                $state['emergency_extension_seconds']=MockExamEmergencyExtend::extensionSeconds($state)+$extraMinutes*60;
                unset($state['emergency_paused_at']);
                $newDeadline=$deadline+$extraMinutes*60;
                $c['in_progress_extended']++;
              }
              $count=(int)($state['violation_count']??count($state['violations']??[]));
              $limit=max($violations,MockExamEmergencyExtend::violationLimit($state));
              if($count>=$limit) $limit=$count+1; // never instantly re-submit on next violation
              $state['violation_limit']=$limit;
              $state['violation_limit_until']=$until;
              $grants[]=['key'=>$key,'minutes'=>$extraMinutes,'violation_limit'=>$limit,'violation_limit_until'=>$until,
                'at'=>$now,'reason'=>'blanket_reopen','was_submitted'=>$submitted,'new_deadline'=>$newDeadline];
              $state['emergency_extensions']=$grants;
              $c['answers_preserved']+=count($state['answers']??[]);
              $mockIds[(int)$a->{$track.'_mock_id'}]=true;
              if(!$dry){
                $u=DB::table($track.'_attempts')->where('id',$a->id)
                  ->update(['submitted_at'=>null,'score'=>null,'state'=>json_encode($state,JSON_THROW_ON_ERROR)]);
                if($u!==1) throw new \RuntimeException('Attempt changed concurrently; blanket aborted.');
              }
            }
            foreach(array_keys($mockIds) as $mid){
              $s=json_decode($mocks[$mid]->settings??'{}',true)?:[];
              $grants=$s['emergency_extensions']??[];
              if(!collect($grants)->contains(fn($g)=>($g['key']??null)===$key)){
                $grants[]=['key'=>$key,'minutes'=>$extraMinutes,'violation_limit'=>$violations,'at'=>$now,'reason'=>'blanket_reopen'];
                $s['emergency_extensions']=$grants;
                $s['violation_limit']=max($violations,(int)($s['violation_limit']??3));
                $s['violation_limit_until']=$until;
                if(!$dry) DB::table($track.'_mocks')->where('id',$mid)->update(['settings'=>json_encode($s,JSON_THROW_ON_ERROR)]);
              }
            }
            $c['mocks']=count($mockIds);
            $out['tracks'][$track]=$c;
          }
        };
        $dry ? $work() : DB::transaction($work,3);
        return $out;
    }
}
