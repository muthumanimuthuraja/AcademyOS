<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
/** Power-cut emergency: extend today's in-progress attempts.
 * State keys: emergency_extension_seconds, violation_limit,
 * emergency_extensions[] audit with idempotent grant key. */
class MockExamEmergencyExtend {
    public static function extensionSeconds(array $state): int {
        $s=max(0,(int)($state['emergency_extension_seconds']??0));
        // Emergency pause: deadline freezes while paused (elapsed pause
        // time counts as extension until resume converts it permanently).
        if(!empty($state['emergency_paused_at'])) $s+=max(0,now()->timestamp-(int)$state['emergency_paused_at']);
        return $s;
    }
    /** Fold elapsed pause into extension and clear pause (no forever deadline). */
    public static function materialisePause(array &$state): void {
        if(!empty($state['emergency_paused_at'])){
            $state['emergency_extension_seconds']=max(0,(int)($state['emergency_extension_seconds']??0))
                +max(0,now()->timestamp-(int)$state['emergency_paused_at']);
            unset($state['emergency_paused_at']);
        }
    }
    public static function violationLimit(array $state): int { if(!empty($state['violation_limit_until']) && (int)$state['violation_limit_until'] < now()->timestamp) return 3; return max(3,(int)($state['violation_limit']??3)); }
    /** Per-student total (Muthu 2026-12-22): settings.violation_roll_limits
     *  = {roll: limit} raises that roll's auto-submit threshold on that
     *  mock only; emergency relief in state can still raise it further.
     *  Everyone else stays at the normal limit (3). */
    public static function violationLimitFor(array $state, ?object $mock = null, ?string $roll = null): int {
        $limit = self::violationLimit($state);
        if ($mock && $roll !== null && $roll !== '') {
            $settings = json_decode($mock->settings ?? '{}', true) ?: [];
            $map = $settings['violation_roll_limits'] ?? null;
            if (is_array($map) && isset($map[(string) $roll]))
                $limit = max($limit, (int) $map[(string) $roll]);
        }
        return $limit;
    }
    public function run(int $tenantId,int $minutes=5,int $violations=3,bool $dry=false): array {
        if($minutes<0||$violations<0||($minutes===0&&$violations===0)) throw new \InvalidArgumentException('Minutes/violations must be positive.');
        $today=now('Asia/Kolkata')->toDateString();
        $start=Carbon::parse($today.' 00:00:00','Asia/Kolkata')->timestamp;
        $end=$start+86400; $key="powercut-$today-{$minutes}m-{$violations}v";
        $out=['key'=>$key,'minutes'=>$minutes,'violations'=>$violations,'tracks'=>[]];
        DB::transaction(function() use($tenantId,$minutes,$violations,$dry,$start,$end,$key,&$out){
          foreach(['jee','neet'] as $track){
            $mocks=DB::table($track.'_mocks')->where('tenant_id',$tenantId)->get()->keyBy('id');
            $attempts=DB::table($track.'_attempts')->whereIn($track.'_mock_id',$mocks->keys()?:[0])
              ->whereNull('submitted_at')->whereBetween('started_at',[$start,$end-1])->get();
            $applied=0;$skipped=0;$mockIds=[];
            foreach($attempts as $a){
              $state=json_decode($a->state?:'{}',true)?:[];
              $grants=$state['emergency_extensions']??[];
              if(collect($grants)->contains(fn($g)=>($g['key']??null)===$key)){$skipped++;continue;}
              self::materialisePause($state);
              $state['emergency_extension_seconds']=self::extensionSeconds($state)+$minutes*60;
              $state['violation_limit']=self::violationLimit($state)+$violations;
              $grants[]=['key'=>$key,'minutes'=>$minutes,'violations'=>$violations,'at'=>now()->timestamp,'reason'=>'power_cut'];
              $state['emergency_extensions']=$grants;
              if(!$dry) DB::table($track.'_attempts')->where('id',$a->id)->whereNull('submitted_at')
                ->update(['state'=>json_encode($state,JSON_THROW_ON_ERROR)]);
              $applied++;$mockIds[(int)$a->{$track.'_mock_id'}]=true;
            }
            // Settings record for monitor/admin + future console default today.
            foreach(array_keys($mockIds) as $mid){
              $mock=$mocks[$mid];$s=json_decode($mock->settings??'{}',true)?:[];
              $grants=$s['emergency_extensions']??[];
              if(!collect($grants)->contains(fn($g)=>($g['key']??null)===$key)){
                $grants[]=['key'=>$key,'minutes'=>$minutes,'violations'=>$violations,'at'=>now()->timestamp];
                $s['emergency_extensions']=$grants;
                $s['violation_limit']=max(3,(int)($s['violation_limit']??3))+$violations;
                if(!$dry) DB::table($track.'_mocks')->where('id',$mid)->update(['settings'=>json_encode($s,JSON_THROW_ON_ERROR)]);
              }
            }
            $out['tracks'][$track]=['in_progress_today'=>$attempts->count(),'applied'=>$applied,'already_applied'=>$skipped,'mocks'=>count($mockIds)];
          }
        });
        return $out;
    }
}
