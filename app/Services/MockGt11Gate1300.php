<?php
namespace App\Services;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
/** Muthu 2026-12-14 09:13 IST: close all GT-11 entry until 13:00 today;
 *  from 13:00 ONLY A - JEE(2026-27) may enter JEE GT 11. Simplify JEE
 *  and NEET GT 11 (and every other exam) stay entry-closed until Muthu
 *  tells admin to reopen (--reopen-rest).
 *  Muthu 2026-12-14 13:26 IST (--only-simplify-jee): supersede that —
 *  open JEE GT 11 entry immediately ONLY for the Simplify JEE batch
 *  (rolls 13001-13030); A-JEE, NEET GT 11 and every other exam/batch
 *  stay entry-closed until Muthu tells admin to reopen.
 *  Faculty/demo unaffected, in-progress attempts unaffected
 *  (only new starts gated). */
class MockGt11Gate1300 {
    public const OPENS = '2026-12-14 13:00';
    public const A_JEE = 'A - JEE(2026-27)';
    public const SIMPLIFY_JEE = 'Simplify JEE';

    public function run(int $tenantId, bool $dryRun=false, bool $reopenRest=false, bool $onlySimplifyJee=false): array {
        if($reopenRest && $onlySimplifyJee) throw new RuntimeException('--reopen-rest and --only-simplify-jee cannot be combined.');
        $settings=app(MockExamSettings::class); $report=['dry_run'=>$dryRun,'reopen_rest'=>$reopenRest,'only_simplify_jee'=>$onlySimplifyJee,'tracks'=>[]];
        $work=function() use ($tenantId,$dryRun,$reopenRest,$onlySimplifyJee,$settings,&$report){
            foreach (['jee','neet'] as $track) {
                $exam=DB::table($track.'_mocks')->where('tenant_id',$tenantId)
                    ->where('title',strtoupper($track).' GT 11')->where('grade',12)->orderBy('id')->first();
                if(!$exam) throw new RuntimeException(strtoupper($track).' GT 11 not found.');
                $before=$settings->get($exam);
                if ($reopenRest) {
                    $patch=['entry_closed'=>false,'entry_batch_rules'=>null,'exam_date'=>null,'start_time'=>null,'end_time'=>null];
                } elseif ($track==='jee' && $onlySimplifyJee) {
                    // opens_at null = this batch may enter immediately;
                    // every batch not listed (incl. A-JEE) stays closed.
                    $patch=['entry_closed'=>false,'exam_date'=>'2026-12-14','start_time'=>'08:00','end_time'=>null,
                        'entry_batch_rules'=>[self::SIMPLIFY_JEE=>['opens_at'=>null]]];
                } elseif ($track==='jee') {
                    $patch=['entry_closed'=>false,'exam_date'=>'2026-12-14','start_time'=>'08:00','end_time'=>null,
                        'entry_batch_rules'=>[self::A_JEE=>['opens_at'=>Carbon::parse(self::OPENS,'Asia/Kolkata')->utc()->toIso8601String()]]];
                } else {
                    $patch=['entry_closed'=>true,'entry_batch_rules'=>[]];
                }
                $report['tracks'][$track]=['mock_id'=>(int)$exam->id,'attempts'=>DB::table($track.'_attempts')->where($track.'_mock_id',$exam->id)->count(),
                    'before'=>array_intersect_key($before,$patch),'after'=>$patch];
                if(!$dryRun) DB::table($track.'_mocks')->where('id',$exam->id)->update([
                    'settings'=>json_encode(array_merge($before,$patch)),'updated_at'=>now()]);
            }
            if(!$reopenRest){
                foreach(['jee','neet'] as $track) foreach(DB::table($track.'_mocks')->where('tenant_id',$tenantId)->get() as $m){
                    if($m->title===strtoupper($track).' GT 11') continue;
                    $s=$settings->get($m);
                    if(empty($s['entry_closed']) && !$dryRun) DB::table($track.'_mocks')->where('id',$m->id)
                        ->update(['settings'=>json_encode(array_merge($s,['entry_closed'=>true])),'updated_at'=>now()]);
                }
            }
        };
        if($dryRun) $work(); else DB::transaction($work,3);
        return $report;
    }
}
