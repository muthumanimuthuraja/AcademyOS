<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
/** NEET FP OT 1 Q42 match fix (Muthu 2026-12-28, live exam):
 *  List-II (iv) corrected to attached wording; answer B unchanged.
 *  Only live mock question + bank row change. Attempts/answers/
 *  settings untouched. MockContentSync hashes questions, so student
 *  refresh/heartbeat swaps corrected question in place. */
class MockNeetFpot1Q42Fix {
 public static function fixedRow(array $row): array {
  $row['question'] = str_replace(
   '(iv) Superposition of waves travelling in same direction',
   '(iv) Superposition of two waves of slightly different frequencies travelling in the same direction',
   (string)($row['question'] ?? ''));
  $row['answer'] = 'B';
  return $row;
 }
 private static function isQ42(array $r): bool {
  return (int)($r['source_number'] ?? 0) === 42
   && str_contains((string)($r['question'] ?? ''), 'Transverse wave')
   && str_contains((string)($r['question'] ?? ''), 'Stationary waves');
 }
 public function run(int $tenantId, bool $dry=false): array {
  return DB::transaction(function() use ($tenantId,$dry) {
   $mock = DB::table('neet_mocks')->where('tenant_id',$tenantId)
    ->where('title','NEET FP OT 1')->where('grade',11)->orderBy('id')->first();
   if (!$mock) throw new RuntimeException('NEET FP OT 1 not found');
   $qs = json_decode($mock->questions ?? '[]', true) ?: [];
   $idx = null;
   foreach ($qs as $i=>$r) if (self::isQ42($r)) { $idx=$i; break; }
   if ($idx===null) throw new RuntimeException('NEET FP OT 1 Q42 not found');
   if (trim((string)($qs[$idx]['option_b'] ?? '')) !== '$A - (ii),B - (i),C - (iv),D - (iii)$')
    throw new RuntimeException('Q42 option B mismatch; refusing');
   $fixed = self::fixedRow($qs[$idx]);
   $mockChanged = $fixed !== $qs[$idx];
   $bank = DB::table('neet_questions')->where('tenant_id',$tenantId)
    ->where('grade',11)->where('chapter','FP OT 1')->get()
    ->filter(fn($rec)=>self::isQ42(json_decode($rec->content ?? '{}',true) ?: []));
   $bankChanged = 0;
   foreach ($bank as $rec) {
    $c = json_decode($rec->content ?? '{}',true) ?: [];
    if (self::fixedRow($c) !== $c) $bankChanged++;
   }
   if (!$dry && ($mockChanged || $bankChanged)) {
    if ($mockChanged) {
     $qs[$idx] = $fixed;
     DB::table('neet_mocks')->where('id',$mock->id)->update([
      'questions'=>json_encode($qs, JSON_THROW_ON_ERROR),'updated_at'=>now()]);
    }
    foreach ($bank as $rec) {
     $c = json_decode($rec->content ?? '{}',true) ?: []; $f=self::fixedRow($c);
     if ($f!==$c) DB::table('neet_questions')->where('id',$rec->id)->update([
      'fingerprint'=>MockQuestionEditor::fingerprint($f),
      'content'=>json_encode($f, JSON_THROW_ON_ERROR),'updated_at'=>now()]);
    }
    if (Schema::hasTable('audit_logs')) DB::table('audit_logs')->insert([
     'tenant_id'=>$tenantId,'actor_user_id'=>null,
     'action'=>'mock.neet_fpot1_q42_fix','entity_type'=>'neet_mock',
     'entity_id'=>(string)$mock->id,
     'metadata'=>json_encode(['exam'=>'NEET FP OT 1','question'=>42,'answer'=>'B',
      'mock_changed'=>$mockChanged,'bank_rows_changed'=>$bankChanged,
      'attempts_touched'=>false,'approved_by'=>'Muthu 2026-12-28']),
     'ip_address'=>null,'created_at'=>now(),'updated_at'=>now()]);
   }
   return ['mock_id'=>(int)$mock->id,'mock_changed'=>$mockChanged,
    'bank_changed'=>$bankChanged,'already_fixed'=>!$mockChanged && $bankChanged===0];
  });
 }
}
