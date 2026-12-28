<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use RuntimeException;
/** 2026-12-28 urgent: FP OT 1 batch opens_at was stored 13:00 UTC
 *  (=18:30 IST) so students saw countdown. Clear every batch/roll
 *  gate to opens_at=null (immediate), keep allowed batch keys,
 *  entry open, start 00:00 today IST, no reading, 3h writing. */
class MockOpenFpot1Now {
 public static function clearRules($rules) {
  if (!is_array($rules)) return $rules;
  foreach ($rules as $batch => $rule) {
   $rules[$batch] = array_merge(is_array($rule) ? $rule : [], ['opens_at' => null]);
  }
  return $rules;
 }
 public function run(int $tenantId, bool $dry = false): array {
  $out = [];
  foreach ([['jee','JEE FP OT 1'],['neet','NEET FP OT 1']] as [$track,$title]) {
   $mock = DB::table($track.'_mocks')->where('tenant_id',$tenantId)
    ->where('title',$title)->where('grade',11)->orderBy('id')->first();
   if (!$mock) throw new RuntimeException("$title not found");
   $s = app(MockExamSettings::class)->get($mock);
   $before = $s['entry_batch_rules'] ?? null;
   $roll = $s['entry_roll_rules'] ?? null;
   if (is_array($roll) && array_key_exists('opens_at',$roll)) $roll['opens_at'] = null;
   $patch = [
    'entry_closed' => false,
    'exam_date' => now('Asia/Kolkata')->toDateString(),
    'start_time' => '00:00',
    'end_time' => null,
    'entry_batch_rules' => self::clearRules($before),
    'entry_roll_rules' => $roll,
    'reading_minutes' => 0,
    'writing_minutes' => 180,
   ];
   if (!$dry) app(MockExamSettings::class)->update($track,$tenantId,(int)$mock->id,$patch);
   $out[] = ['track'=>$track,'title'=>$title,'id'=>(int)$mock->id,
    'before'=>json_encode($before),'after'=>json_encode($patch['entry_batch_rules']),
    'candidates'=>count(json_decode($mock->candidates ?? '[]',true) ?: [])];
  }
  return $out;
 }
}
