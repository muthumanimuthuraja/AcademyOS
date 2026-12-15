<?php
namespace App\Services;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/** Admin Emergency Panel actions (Muthu 2026-12-14): instant, no deploy.
 * Reuses emergency state keys; every action audit-logged. */
class MockEmergencyPanel {
 public function audit(int $tenantId,?int $userId,string $action,array $details): void {
  if(Schema::hasTable('emergency_audit_logs'))
   DB::table('emergency_audit_logs')->insert(['tenant_id'=>$tenantId,'user_id'=>$userId,'action'=>$action,
    'details'=>json_encode($details),'created_at_ts'=>now()->timestamp]);
 }
 public function recentAudit(int $tenantId,int $limit=30): array {
  if(!Schema::hasTable('emergency_audit_logs')) return [];
  return DB::table('emergency_audit_logs')->where('tenant_id',$tenantId)
   ->orderByDesc('id')->limit($limit)->get()->map(fn($r)=>[
    'action'=>$r->action,'details'=>json_decode($r->details??'{}',true)?:[],
    'at'=>Carbon::createFromTimestamp($r->created_at_ts)->setTimezone('Asia/Kolkata')->format('d M h:i:s A'),
    'user_id'=>$r->user_id])->all();
 }
 private function todayAttempts(int $tenantId,bool $submittedOnly=false,bool $inProgressOnly=false): array {
  $today=now('Asia/Kolkata')->toDateString();
  $start=Carbon::parse($today.' 00:00:00','Asia/Kolkata')->timestamp;
  $demo=MockFacultyDemo::demoRecordIds($tenantId); $out=[];
  foreach(['jee','neet'] as $track){
   $mocks=DB::table($track.'_mocks')->where('tenant_id',$tenantId)->get()->keyBy('id');
   $q=DB::table($track.'_attempts')->whereIn($track.'_mock_id',$mocks->keys()?:[0])
     ->whereBetween('started_at',[$start,$start+86399])
     ->when($demo,fn($x)=>$x->whereNotIn('student_record_id',$demo));
   if($submittedOnly)$q->whereNotNull('submitted_at');
   if($inProgressOnly)$q->whereNull('submitted_at');
   foreach($q->get() as $a)$out[]=[$track,$a,$mocks];
  }
  return $out;
 }
 public function counts(int $tenantId): array {
  $all=$this->todayAttempts($tenantId);
  $in=0;$sub=0;$paused=false;
  foreach($all as [, $a]){ $a->submitted_at===null?$in++:$sub++;
   $s=json_decode($a->state?:'{}',true)?:[]; if(!empty($s['emergency_paused_at']))$paused=true; }
  return ['in_progress'=>$in,'submitted'=>$sub,'paused'=>$paused];
 }
 /** +minutes to every in-progress attempt today. Each click is a new grant. */
 public function extend(int $tenantId,int $minutes,?int $userId=null): array {
  if(!in_array($minutes,[5,10,15],true)) throw new \InvalidArgumentException('Minutes must be 5, 10 or 15.');
  $n=0;$key='panel-'.now()->timestamp."-{$minutes}m";
  DB::transaction(function()use($tenantId,$minutes,$key,&$n){
   foreach($this->todayAttempts($tenantId,false,true) as [$track,$a]){
    $s=json_decode($a->state?:'{}',true)?:[];
    $s['emergency_extension_seconds']=max(0,(int)($s['emergency_extension_seconds']??0))+$minutes*60;
    $g=$s['emergency_extensions']??[];$g[]=['key'=>$key,'minutes'=>$minutes,'at'=>now()->timestamp,'reason'=>'emergency_panel'];
    $s['emergency_extensions']=$g;
    DB::table($track.'_attempts')->where('id',$a->id)->whereNull('submitted_at')
      ->update(['state'=>json_encode($s,JSON_THROW_ON_ERROR)]); $n++;
   }});
  $this->audit($tenantId,$userId,'extend_minutes',['minutes'=>$minutes,'attempts'=>$n,'key'=>$key]);
  return ['attempts'=>$n,'minutes'=>$minutes];
 }
 /** Violation limit 6 / 10 / unlimited (999999) for next 3 hours, in-progress today. */
 public function violationLimit(int $tenantId,int $limit,?int $userId=null): array {
  if(!in_array($limit,[6,10,999999],true)) throw new \InvalidArgumentException('Limit must be 6, 10 or unlimited.');
  $n=0;$until=now()->timestamp+3*3600;
  DB::transaction(function()use($tenantId,$limit,$until,&$n){
   foreach($this->todayAttempts($tenantId,false,true) as [$track,$a]){
    $s=json_decode($a->state?:'{}',true)?:[];
    $count=(int)($s['violation_count']??count($s['violations']??[]));
    $s['violation_limit']=max($limit,$count+1); $s['violation_limit_until']=$until;
    DB::table($track.'_attempts')->where('id',$a->id)->whereNull('submitted_at')
      ->update(['state'=>json_encode($s,JSON_THROW_ON_ERROR)]); $n++;
   }});
  $this->audit($tenantId,$userId,'violation_limit',['limit'=>$limit,'attempts'=>$n,'until'=>$until]);
  return ['attempts'=>$n,'limit'=>$limit,'until'=>$until];
 }
 /** Reopen all submitted today (answers kept, remaining-at-submit restored). */
 public function reopenSubmitted(int $tenantId,?int $userId=null): array {
  $r=(new MockExamBlanketReopen())->run($tenantId,10,0);
  // Blanket key is idempotent per day; if already applied today, reopen any
  // newly-submitted directly so panel always works in a second emergency.
  $extra=0;$now=now()->timestamp;
  foreach($this->todayAttempts($tenantId,true) as [$track,$a]){
   $s=json_decode($a->state?:'{}',true)?:[];
   $deadline=(int)$a->started_at+195*60+MockExamEmergencyExtend::extensionSeconds($s);
   $remaining=max(600,$deadline-(int)$a->submitted_at);
   $s['emergency_extension_seconds']=max(0,(int)($s['emergency_extension_seconds']??0))+max(0,$now+$remaining-$deadline);
   $count=(int)($s['violation_count']??count($s['violations']??[]));
   $s['violation_limit']=max(10,$count+1); $s['violation_limit_until']=$now+3*3600;
   unset($s['auto_submitted_reason']); $s['seen']=$now;
   $h=$s['reopen_history']??[];$h[]=['at'=>$now,'reason'=>'emergency_panel','previous_submitted_at'=>(int)$a->submitted_at];
   $s['reopen_history']=$h;
   DB::table($track.'_attempts')->where('id',$a->id)->whereNotNull('submitted_at')
     ->update(['submitted_at'=>null,'score'=>null,'state'=>json_encode($s,JSON_THROW_ON_ERROR)]); $extra++;
  }
  $this->audit($tenantId,$userId,'reopen_submitted',['blanket'=>$r['tracks'],'extra_reopened'=>$extra]);
  return ['tracks'=>$r['tracks'],'extra_reopened'=>$extra];
 }
 /** Reopen one roll (any batch/track, latest attempt today). */
 public function reopenRoll(int $tenantId,string $roll,?int $userId=null): array {
  $records=DB::table('student_records as sr')->join('academic_batches as b','b.id','=','sr.academic_batch_id')
   ->join('branches as br','br.id','=','b.branch_id')->where('br.tenant_id',$tenantId)->where('sr.roll',$roll)
   ->get(['sr.id','sr.name','b.name as batch']);
  if($records->isEmpty()) throw new \RuntimeException("Roll $roll not found.");
  $today=now('Asia/Kolkata')->toDateString();
  $start=Carbon::parse($today.' 00:00:00','Asia/Kolkata')->timestamp; $now=now()->timestamp;
  foreach(['jee','neet'] as $track){
   $mocks=DB::table($track.'_mocks')->where('tenant_id',$tenantId)->pluck('id');
   $a=DB::table($track.'_attempts')->whereIn($track.'_mock_id',$mocks?:[0])
     ->whereIn('student_record_id',$records->pluck('id'))
     ->whereBetween('started_at',[$start,$start+86399])->orderByDesc('started_at')->first();
   if(!$a) continue;
   if($a->submitted_at===null) throw new \RuntimeException("Roll $roll is already in progress.");
   $s=json_decode($a->state?:'{}',true)?:[];
   $deadline=(int)$a->started_at+195*60+MockExamEmergencyExtend::extensionSeconds($s);
   $remaining=max(600,$deadline-(int)$a->submitted_at);
   $s['emergency_extension_seconds']=max(0,(int)($s['emergency_extension_seconds']??0))+max(0,$now+$remaining-$deadline);
   $count=(int)($s['violation_count']??count($s['violations']??[]));
   $s['violation_limit']=$count+3; $s['violation_limit_until']=$now+3*3600;
   unset($s['auto_submitted_reason']); $s['seen']=$now;
   $h=$s['reopen_history']??[];$h[]=['at'=>$now,'reason'=>'emergency_panel_roll','roll'=>$roll];
   $s['reopen_history']=$h;
   DB::table($track.'_attempts')->where('id',$a->id)->whereNotNull('submitted_at')
     ->update(['submitted_at'=>null,'score'=>null,'state'=>json_encode($s,JSON_THROW_ON_ERROR)]);
   $rec=$records->firstWhere('id',$a->student_record_id);
   $this->audit($tenantId,$userId,'reopen_roll',['roll'=>$roll,'track'=>$track,'name'=>$rec->name??null]);
   return ['roll'=>$roll,'name'=>$rec->name??null,'batch'=>$rec->batch??null,'track'=>$track,
     'answers'=>count($s['answers']??[]),'violation_limit'=>$s['violation_limit'],'remaining_seconds'=>$remaining];
  }
  throw new \RuntimeException("No attempt today for roll $roll.");
 }
 /** Pause timer all in-progress today; deadline freezes via extensionSeconds. */
 public function pause(int $tenantId,?int $userId=null): array {
  $n=0;$now=now()->timestamp;
  foreach($this->todayAttempts($tenantId,false,true) as [$track,$a]){
   $s=json_decode($a->state?:'{}',true)?:[];
   if(!empty($s['emergency_paused_at'])) continue;
   $s['emergency_paused_at']=$now;
   DB::table($track.'_attempts')->where('id',$a->id)->whereNull('submitted_at')
     ->update(['state'=>json_encode($s,JSON_THROW_ON_ERROR)]); $n++;
  }
  $this->audit($tenantId,$userId,'pause_timer',['attempts'=>$n]);
  return ['attempts'=>$n,'paused_at'=>$now];
 }
 /** Resume: paused duration becomes extension (deadline shifts by pause length). */
 public function resume(int $tenantId,?int $userId=null): array {
  $n=0;$now=now()->timestamp;$maxShift=0;
  foreach($this->todayAttempts($tenantId,false,true) as [$track,$a]){
   $s=json_decode($a->state?:'{}',true)?:[];
   if(empty($s['emergency_paused_at'])) continue;
   $shift=max(0,$now-(int)$s['emergency_paused_at']); $maxShift=max($maxShift,$shift);
   $s['emergency_extension_seconds']=max(0,(int)($s['emergency_extension_seconds']??0))+$shift;
   unset($s['emergency_paused_at']);
   DB::table($track.'_attempts')->where('id',$a->id)->whereNull('submitted_at')
     ->update(['state'=>json_encode($s,JSON_THROW_ON_ERROR)]); $n++;
  }
  $this->audit($tenantId,$userId,'resume_timer',['attempts'=>$n,'shift_seconds'=>$maxShift]);
  return ['attempts'=>$n,'shift_seconds'=>$maxShift];
 }
 /** Entry open/close per exam, optionally only one batch (batch rules). */
 public function entry(int $tenantId,string $track,int $mockId,bool $open,?string $batch=null,?int $userId=null): array {
  if(!in_array($track,['jee','neet'],true)) throw new \InvalidArgumentException('Track jee/neet.');
  $mock=DB::table($track.'_mocks')->where('tenant_id',$tenantId)->find($mockId);
  if(!$mock) throw new \RuntimeException('Exam not found.');
  $s=json_decode($mock->settings??'{}',true)?:[];
  if($batch){
   $rules=is_array($s['entry_batch_rules']??null)?$s['entry_batch_rules']:[];
   if($open){$rules[$batch]=['opens_at'=>null]; $s['entry_closed']=false;}
   else unset($rules[$batch]);
   $s['entry_batch_rules']=$rules;
  } else {
   $s['entry_closed']=!$open;
   if($open) $s['entry_batch_rules']=null;
  }
  DB::table($track.'_mocks')->where('id',$mockId)->update(['settings'=>json_encode($s,JSON_THROW_ON_ERROR)]);
  $this->audit($tenantId,$userId,'entry_'.($open?'open':'close'),
    ['track'=>$track,'mock_id'=>$mockId,'title'=>$mock->title,'batch'=>$batch]);
  return ['track'=>$track,'mock_id'=>$mockId,'open'=>$open,'batch'=>$batch];
 }
 /** Exam Entry Locks: GT01-12 grouped JEE/NEET, GT12 first highlighted. */
 public function gtExams(int $tenantId): array {
  $out=['jee'=>[],'neet'=>[]];
  foreach(['jee','neet'] as $track)
   foreach(DB::table($track.'_mocks')->where('tenant_id',$tenantId)->get() as $m){
    $gt=MockCloseAllGt::gtNumber((string)$m->title);
    if($gt===null) continue;
    $s=json_decode($m->settings??'{}',true)?:[];
    $out[$track][]=['track'=>$track,'id'=>$m->id,'title'=>$m->title,'gt'=>$gt,
      'entry_closed'=>!empty($s['entry_closed']),
      'exam_date'=>$s['exam_date']??null,'start_time'=>$s['start_time']??null,
      'batch_rules'=>$s['entry_batch_rules']??null,
      'upcoming'=>$gt===12];
   }
  foreach($out as $track=>$rows)
   usort($out[$track],fn($a,$b)=>$b['gt']<=>$a['gt'] ?: $a['id']<=>$b['id']);
  return $out;
 }
 /** Lock toggle: tick=open, untick=lock. Preserves schedule + batch rules
  * (GT-12 opening still honours 16.12 08:00 + Simplify JEE batch rule). */
 public function gtEntry(int $tenantId,string $track,int $mockId,bool $open,?int $userId=null): array {
  if(!in_array($track,['jee','neet'],true)) throw new \InvalidArgumentException('Track jee/neet.');
  $mock=DB::table($track.'_mocks')->where('tenant_id',$tenantId)->find($mockId);
  if(!$mock || MockCloseAllGt::gtNumber((string)$mock->title)===null)
   throw new \RuntimeException('GT exam not found.');
  $s=json_decode($mock->settings??'{}',true)?:[];
  $was=!empty($s['entry_closed']);
  $s['entry_closed']=!$open;
  DB::table($track.'_mocks')->where('id',$mockId)
    ->update(['settings'=>json_encode($s,JSON_THROW_ON_ERROR),'updated_at'=>now()]);
  $this->audit($tenantId,$userId,'gt_entry_'.($open?'open':'lock'),
    ['track'=>$track,'mock_id'=>$mockId,'title'=>$mock->title,
     'was_closed'=>$was,'now_closed'=>!$open]);
  return ['track'=>$track,'mock_id'=>$mockId,'title'=>$mock->title,'open'=>$open];
 }
 public function exams(int $tenantId): array {
  $out=[];
  foreach(['jee','neet'] as $track)
   foreach(DB::table($track.'_mocks')->where('tenant_id',$tenantId)->orderByDesc('id')->get() as $m){
    $s=json_decode($m->settings??'{}',true)?:[];
    $out[]=['track'=>$track,'id'=>$m->id,'title'=>$m->title,
      'entry_closed'=>!empty($s['entry_closed']),'batch_rules'=>$s['entry_batch_rules']??null];
   }
  return $out;
 }
 public function batches(int $tenantId): array {
  return DB::table('academic_batches as b')->join('branches as br','br.id','=','b.branch_id')
   ->where('br.tenant_id',$tenantId)->orderBy('b.name')->pluck('b.name')->unique()->values()->all();
 }
}
