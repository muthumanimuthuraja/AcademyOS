<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/** Muthu 2026-12-15: keep ALL GT01-12 JEE+NEET entries closed; admin
 * opens one-by-one from Emergency Panel Exam Entry Locks. Sets only
 * settings.entry_closed=true on GT mocks (title GT 1..12 / GT-01..12).
 * Attempts, results, candidates, schedules, batch rules untouched.
 * Faculty/demo proofread preview bypasses entry_closed already.
 * Idempotent: second run changes nothing. */
class MockCloseAllGt {
 public static function gtNumber(string $title): ?int {
  if(!preg_match('/\bGT[-\s]?0?(\d{1,2})\b/i',$title,$m)) return null;
  $n=(int)$m[1];
  return ($n>=1 && $n<=12) ? $n : null;
 }
 public function run(int $tenantId,bool $dryRun=false): array {
  $report=['dry_run'=>$dryRun,'mocks'=>[],'changed'=>0];
  $work=function()use($tenantId,$dryRun,&$report){
   foreach(['jee','neet'] as $track){
    foreach(DB::table($track.'_mocks')->where('tenant_id',$tenantId)->orderBy('id')->get() as $mock){
     $gt=self::gtNumber((string)$mock->title);
     if($gt===null) continue;
     $s=json_decode($mock->settings??'{}',true)?:[];
     $was=!empty($s['entry_closed']);
     $report['mocks'][]=['track'=>$track,'id'=>(int)$mock->id,'title'=>$mock->title,'gt'=>$gt,
      'attempts'=>DB::table($track.'_attempts')->where($track.'_mock_id',$mock->id)->count(),
      'entry_closed_before'=>$was,'changed'=>!$was];
     if(!$was){
      $report['changed']++;
      if(!$dryRun && Schema::hasColumn($track.'_mocks','settings'))
       DB::table($track.'_mocks')->where('id',$mock->id)->update([
        'settings'=>json_encode(array_merge($s,['entry_closed'=>true])),
        'updated_at'=>now()]);
     }
    }
   }
  };
  if($dryRun) $work(); else DB::transaction($work,3);
  return $report;
 }
}
