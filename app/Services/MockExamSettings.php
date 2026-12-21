<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;
/** Per-exam settings stored in jee_mocks/neet_mocks.settings JSON.
 * Defaults: original question/option order, immediate result. */
class MockExamSettings {
    public const ORDERS=['original','set_a','set_b','set_c','set_d','set_e','shuffle','abc_roll','abcde_roll'];
    /** Sat 2026-12-12 only: ONLY the Simplify JEE mock is available to
     *  students (GT-09/GT-10/other mocks hidden that day, not deleted;
     *  normal visibility returns after the date). */
    public const SIMPLIFY_ONLY_DATE = '2026-12-12';
    public static function simplifyOnlyToday(): bool {
        return now('Asia/Kolkata')->toDateString() === self::SIMPLIFY_ONLY_DATE;
    }
    public static function isSimplifyMock(object $mock): bool {
        return ($mock->title ?? '') === \App\Services\MockSimplifyJee::MOCK_TITLE;
    }
    public function get(object $mock): array {
        $s=[];
        if (isset($mock->settings) && $mock->settings) $s=json_decode($mock->settings,true)?:[];
        return array_merge(['order'=>'original','result_mode'=>'immediate','result_posted'=>true,
            'solutions_path'=>null,'solutions_name'=>null,'result_publish_mode'=>null,
            'exam_date'=>null,'start_time'=>null,'end_time'=>null,'result_publish_at'=>null,
            'entry_closed'=>false,'entry_batch_rules'=>null,'entry_roll_rules'=>null,'invalid_questions'=>[],
            'reading_minutes'=>null,'writing_minutes'=>null,'correct_marks'=>null,'wrong_marks'=>null,'track'=>null],$s);
    }
    /** Safe defaults for a NEWLY published/imported exam: entry locked,
     * results post-later. Existing exams keep get() defaults untouched. */
    public static function newExamSettings(): array {
        return ['order'=>'original','result_mode'=>'later','result_posted'=>false,
            'entry_closed'=>true,'entry_batch_rules'=>null,'invalid_questions'=>[]];
    }
    /** True once the scheduled result-publish instant has passed. */
    public function resultsPublishPassed(object $mock): bool {
        $at=$this->get($mock)['result_publish_at'] ?? null;
        return !empty($at) && now()->greaterThanOrEqualTo(Carbon::parse($at));
    }
    public function paperSet(object $mock,string $roll,?int $recordId=null): string {
        $order=$this->get($mock)['order'];
        if($order==='abc_roll' || $order==='abcde_roll'){
            $map=$this->abcAssignments($mock, $order==='abcde_roll' ? 'ABCDE' : 'ABC');
            if($recordId!==null && isset($map[$recordId])) return $map[$recordId]['set'];
            foreach($map as $a) if((string)$a['roll']===trim($roll)) return $a['set'];
            return 'A';
        }
        return match($order) {
            'set_a'=>'A','set_b'=>'B','set_c'=>'C','set_d'=>'D','set_e'=>'E',
            'shuffle'=>'ABCD'[hexdec(substr(hash('sha256',trim($roll)),0,2))%4],
            default=>'O',
        };
    }
    /** Sets A/B/C by consecutive roll numbers: candidates sorted by numeric
     *  roll (name, then id, tiebreak for duplicate rolls), 1st=A,2nd=B,3rd=C,4th=A… */
    public function abcAssignments(object $mock, string $letters = 'ABC'): array {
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
        foreach($list as $i=>$stu) $out[(int)$stu->id]=['set'=>$letters[$i%strlen($letters)],'roll'=>$stu->roll,'name'=>$stu->name,'position'=>$i+1];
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
        return $this->resultVisibleFor($mock, null);
    }
    /** Student gate. result_publish_mode=same_day_16: a submitted attempt
     *  becomes visible at 16:00 IST on its submit day (admin bypasses this
     *  via preview/Total Results, which never call this method). */
    public function resultVisibleFor(object $mock, ?int $submittedAt = null): bool {
        $s=$this->get($mock);
        // Explicit publish instant / posted flag wins over same_day_16.
        if(!empty($s['result_publish_at'])){
            // Scheduled publish: hidden before, visible from that moment
            // (acts as posting even in later mode). Post-now clears it.
            return now()->greaterThanOrEqualTo(Carbon::parse($s['result_publish_at']));
        }
        if(!empty($s['result_posted'])) return true;
        if(($s['result_publish_mode'] ?? null)==='same_day_16' && ($s['result_mode'] ?? null)!=='immediate'){
            if($submittedAt===null) return false;
            $unlock=Carbon::createFromTimestamp($submittedAt,'Asia/Kolkata')->setTime(16,0,0);
            return now('Asia/Kolkata')->greaterThanOrEqualTo($unlock);
        }
        return $s['result_mode']==='immediate';
    }
    /** Muthu 2026-12-13: reversible entry-closed flag. When true, no NEW
     *  attempt can start regardless of date/time; existing in-progress
     *  attempts continue and submitted results stay visible (result
     *  settings are never touched by this flag). */
    public function entryClosed(object $mock): bool {
        return !empty($this->get($mock)['entry_closed']);
    }
    /** Entry band: no date = always open; date only = open that day;
     *  date+start+end = open only inside the time band (tenant timezone).
     *  entry_closed overrides every band. */
    public function entryOpen(object $mock,string $timezone='Asia/Kolkata'): bool {
        $s=$this->get($mock);
        if(!empty($s['entry_closed'])) return false;
        // No NEW start at/after results publish (solutions leak). Faculty
        // bypass in controllers; in-progress attempts never gated here.
        if($this->resultsPublishPassed($mock)) return false;
        if(empty($s['exam_date']) && empty($s['start_time'])) return true;
        $now=now($timezone);
        $date=$s['exam_date'] ?: $now->toDateString();
        if($now->toDateString()!==$date) return false;
        // Start-only (no end): open from the start time onwards that day.
        // End-only (no start): open until the end time that day.
        $t=$now->format('H:i');
        if(!empty($s['start_time']) && empty($s['end_time'])) return $t>=substr($s['start_time'],0,5);
        if(empty($s['start_time']) && !empty($s['end_time'])) return $t<=substr($s['end_time'],0,5);
        return $t>=substr($s['start_time'],0,5) && $t<=substr($s['end_time'],0,5);
    }
    /** Entry state for student lobby/waiting countdown (all exams):
     *  upcoming (future entry start, target epoch for HH:MM:SS ticking),
     *  open, or closed (entry_closed flag, past date, or past end time).
     *  Server time is authoritative: server_now epoch is embedded in the
     *  page and the client ticks from that offset. */
    public function entryState(object $mock,string $timezone='Asia/Kolkata'): array {
        $s=$this->get($mock);
        $now=now($timezone);
        $base=['server_now'=>$now->timestamp,'target'=>null,'opens_label'=>null];
        if(!empty($s['entry_closed'])) return array_merge($base,['state'=>'closed']);
        if($this->resultsPublishPassed($mock)) return array_merge($base,['state'=>'closed']);
        if(empty($s['exam_date']) && empty($s['start_time'])) return array_merge($base,['state'=>'open']);
        $date=$s['exam_date'] ?: $now->toDateString();
        $start=!empty($s['start_time']) ? substr($s['start_time'],0,5) : '00:00';
        try { $opens=Carbon::createFromFormat('Y-m-d H:i',$date.' '.$start,$timezone); }
        catch (\Throwable) { return array_merge($base,['state'=>$this->entryOpen($mock,$timezone)?'open':'closed']); }
        if($now->lessThan($opens)) return array_merge($base,['state'=>'upcoming','target'=>$opens->timestamp,
            'opens_label'=>$opens->format('D d M Y, h:i A')]);
        return array_merge($base,['state'=>$this->entryOpen($mock,$timezone)?'open':'closed',
            'opens_label'=>$opens->format('D d M Y, h:i A')]);
    }

    /** Per-batch entry rules (Muthu 2026-12-14): settings.entry_batch_rules
     *  = {"Batch name": {"opens_at": ISO|null}} — batch listed with null
     *  opens immediately, future opens_at = upcoming until then, batch
     *  NOT listed = entry closed indefinitely until admin reopens.
     *  Faculty/demo bypass in controllers. In-progress unaffected
     *  (controllers only gate NEW starts). */
    public function batchNameForRecord(int $recordId): ?string {
        return DB::table('student_records as s')
            ->join('academic_batches as b','b.id','=','s.academic_batch_id')
            ->where('s.id',$recordId)->value('b.name');
    }
    /** Per-roll entry restriction (Muthu 2026-12-19, GT-02 seven
     *  students): settings.entry_roll_rules = {"rolls":[...],
     *  "record_ids":[...], "batch":"...", "opens_at":ISO|null}.
     *  AND-combined with batch rules: record must match (id listed, or
     *  roll listed in the named batch) or entry is closed for them.
     *  Faculty/demo bypass in controllers; in-progress unaffected. */
    public function rollAllowed(object $mock, int $recordId): bool {
        $rr=$this->get($mock)['entry_roll_rules'] ?? null;
        if (!is_array($rr) || empty($rr['rolls'])) return true;
        if (in_array($recordId, array_map('intval',(array)($rr['record_ids'] ?? [])), true)) return true;
        $rec=DB::table('student_records')->where('id',$recordId)->first(['roll']);
        if (!$rec || !in_array((string)$rec->roll, array_map('strval',(array)$rr['rolls']), true)) return false;
        return empty($rr['batch']) || $this->batchNameForRecord($recordId)===$rr['batch'];
    }
    public function entryStateForRecord(object $mock, ?int $recordId, string $timezone='Asia/Kolkata'): array {
        $s=$this->get($mock); $rules=$s['entry_batch_rules'] ?? null;
        $rollRules=$s['entry_roll_rules'] ?? null;
        if ($recordId===null) return $this->entryState($mock,$timezone);
        if (!is_array($rules) && !is_array($rollRules)) return $this->entryState($mock,$timezone);
        $now=now($timezone); $base=['server_now'=>$now->timestamp,'target'=>null,'opens_label'=>null];
        if (!empty($s['entry_closed'])) return array_merge($base,['state'=>'closed']);
        if (is_array($rollRules) && !empty($rollRules['rolls'])) {
            if (!$this->rollAllowed($mock,$recordId)) return array_merge($base,['state'=>'closed']);
            $opensAt=$rollRules['opens_at'] ?? null;
            if ($opensAt) {
                $opens=Carbon::parse($opensAt)->setTimezone($timezone);
                if ($now->lessThan($opens)) return array_merge($base,['state'=>'upcoming','target'=>$opens->timestamp,
                    'opens_label'=>$opens->format('D d M Y, h:i A')]);
            }
            if (!is_array($rules)) return array_merge($base,['state'=>$this->entryOpen($mock,$timezone)?'open':'closed']);
        }
        $batch=$this->batchNameForRecord($recordId);
        if ($batch===null || !array_key_exists($batch,$rules)) return array_merge($base,['state'=>'closed']);
        $opensAt=$rules[$batch]['opens_at'] ?? null;
        if ($opensAt) {
            $opens=Carbon::parse($opensAt)->setTimezone($timezone);
            if ($now->lessThan($opens)) return array_merge($base,['state'=>'upcoming','target'=>$opens->timestamp,
                'opens_label'=>$opens->format('D d M Y, h:i A')]);
        }
        return array_merge($base,['state'=>$this->entryOpen($mock,$timezone)?'open':'closed']);
    }
    public function entryOpenForRecord(object $mock, ?int $recordId, string $timezone='Asia/Kolkata'): bool {
        return $this->entryStateForRecord($mock,$recordId,$timezone)['state']==='open';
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
        if(empty($s['entry_closed']) && empty($s['exam_date']) && empty($s['start_time']) && empty($s['result_publish_at'])) return null;
        $parts=[];
        if(!empty($s['entry_closed'])) $parts[]='Entry closed';
        if(!empty($s['exam_date'])) $parts[]='Exam date: '.Carbon::parse($s['exam_date'])->format('D d M Y');
        if(!empty($s['start_time']) && !empty($s['end_time']))
            $parts[]='Entry time: '.substr($s['start_time'],0,5).' – '.substr($s['end_time'],0,5);
        elseif(!empty($s['start_time']))
            $parts[]='Entry from: '.substr($s['start_time'],0,5).' onwards';
        if(!empty($s['result_publish_at']))
            $parts[]='Results publish: '.Carbon::parse($s['result_publish_at'])->setTimezone('Asia/Kolkata')->format('D d M Y, h:i A');
        return implode(' · ',$parts);
    }
    /** Invalid/wrong questions: original (pre-shuffle) index => mode.
     *  'all' = invalid question, +4 every student; 'attempted' = wrong
     *  question/answer, +4 only students who selected it, skipped 0.
     *  Legacy plain list of indexes means 'all'. */
    public function invalidQuestions(object $mock): array {
        $out = [];
        foreach ((array) ($this->get($mock)['invalid_questions'] ?? []) as $k => $v) {
            if (is_array($v)) { $out[(int) ($v['index'] ?? $k)] = ($v['mode'] ?? 'all') === 'attempted' ? 'attempted' : 'all'; }
            elseif (is_string($v) && in_array($v, ['all', 'attempted'], true)) { $out[(int) $k] = $v; }
            else { $out[(int) $v] = 'all'; }
        }
        ksort($out);
        return $out;
    }
    /** Timing/marks from settings; null = track defaults (JEE/NEET unchanged). */
    public function timing(object $mock, int $defaultReading, int $defaultWriting): array {
        $s=$this->get($mock);
        return [isset($s['reading_minutes']) ? (int)$s['reading_minutes']*60 : $defaultReading,
                isset($s['writing_minutes']) ? (int)$s['writing_minutes']*60 : $defaultWriting];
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
