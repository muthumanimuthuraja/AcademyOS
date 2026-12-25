<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
/** MVM Principal view-only (Muthu 2026-12-25). Scope: A school (MVM-1)
 *  + Prime Foundation A batches only. Never B/BB/E. See
 *  docs/PRINCIPAL-DASHBOARD-CRAFT-STAR.md */
class PrincipalDashboard {
    public const USERNAME='mvmprincipal'; public const ROLE='principal_view';
    public const BATCHES=['A - JEE(2026-27)','A - NEET(2026-27)','11-JEE-(2026-2027)','11-NEET-2026-2027',
        '6F (2026-2027)','7F (2026-2027)','8F (2026-2027)','9F (2026-2027)','10 F (2026-2027)'];
    public static function isPrincipal($u):bool{return $u && $u->username===self::USERNAME;}
    public function seed(int $tenantId,bool $dry=false):array{
        $u=DB::table('users')->where('username',self::USERNAME)->first();
        if($u && !empty($u->is_demo)) throw new \RuntimeException('mvmprincipal exists as demo account');
        if(!$dry){
            if(!$u){$id=DB::table('users')->insertGetId(['name'=>'MVM Principal','email'=>self::USERNAME.'@simplify.invalid',
                'username'=>self::USERNAME,'password'=>Hash::make(self::USERNAME),'must_change_password'=>false,
                'is_demo'=>false,'created_at'=>now(),'updated_at'=>now()]);$u=DB::table('users')->find($id);}
            else DB::table('users')->where('id',$u->id)->update(['name'=>'MVM Principal','password'=>Hash::make(self::USERNAME),'updated_at'=>now()]);
            DB::table('tenant_memberships')->updateOrInsert(['tenant_id'=>$tenantId,'user_id'=>$u->id],
                ['role'=>self::ROLE,'active'=>true,'updated_at'=>now(),'created_at'=>now()]);
        }
        return ['user_id'=>$u?(int)$u->id:null,'created'=>!$u];
    }
    public function data(object $tenant):array{
        $records=DB::table('student_records as s')->join('academic_batches as b','b.id','=','s.academic_batch_id')
            ->join('branches as br','br.id','=','b.branch_id')->where('br.tenant_id',$tenant->id)
            ->whereIn('b.name',self::BATCHES)->get(['s.id','s.name','s.roll','b.name as batch']);
        $ids=$records->pluck('id')->all(); $byId=$records->keyBy('id');
        $tracks=['jee'=>['jee_mocks','jee_attempts','jee_mock_id',900],'neet'=>['neet_mocks','neet_attempts','neet_mock_id',900],
                 'prime'=>['prime_mocks','prime_attempts','prime_mock_id',300]];
        $exams=[];$live=[];$certs=[];$subjAgg=[];
        foreach($tracks as $track=>[$mt,$at,$fk,$reading]){
            if(!Schema::hasTable($mt)) continue;
            $mocks=DB::table($mt)->where('tenant_id',$tenant->id)->orderByDesc('id')->limit(30)->get();
            foreach($mocks as $m){
                $atts=DB::table($at)->where($fk,$m->id)->whereIn('student_record_id',$ids?:[0])->get();
                if(!$atts->count()) continue;
                $qs=json_decode($m->questions??'[]',true)?:[]; $subjOf=[];
                foreach($qs as $i=>$q)$subjOf[(int)($q['source_number']??$i+1)]=$q['subject']??'Unknown';
                $changes=Schema::hasTable('mock_answer_changes')?DB::table('mock_answer_changes')
                    ->where('track',$track)->where('mock_id',$m->id)->whereIn('student_record_id',$ids?:[0])
                    ->orderBy('changed_at_ts')->get()->groupBy('student_record_id'):collect();
                $rows=[];$scores=[];
                foreach($atts as $a){$stu=$byId[$a->student_record_id]??null;if(!$stu)continue;
                    $st=json_decode($a->state??'{}',true)?:[];$ans=$st['answers']??[];
                    $per=[];$prev=(int)$a->started_at+$reading;$first=null;
                    foreach($changes[$a->student_record_id]??[] as $c){$s=$subjOf[(int)$c->question_number]??'Unknown';
                        $first??=$s;$per[$s]=($per[$s]??0)+max(0,(int)$c->changed_at_ts-$prev);$prev=(int)$c->changed_at_ts;}
                    foreach($per as $s=>$sec){$subjAgg[$s]['seconds']=($subjAgg[$s]['seconds']??0)+$sec;$subjAgg[$s]['n']=($subjAgg[$s]['n']??0)+1;}
                    $status=$a->submitted_at?'submitted':(time()<(int)$a->started_at+$reading?'reading':'writing');
                    $row=['roll'=>$stu->roll,'name'=>$stu->name,'batch'=>$stu->batch,'status'=>$status,
                        'answered'=>count(array_filter($ans,fn($v)=>$v!==null&&$v!=='')),'total'=>count($qs),
                        'score'=>$a->score,'violations'=>(int)($st['violation_count']??0),
                        'review'=>count(array_filter($st['review']??[])),'first_subject'=>$first,
                        'changes'=>isset($changes[$a->student_record_id])?count($changes[$a->student_record_id]):0,
                        'subject_seconds'=>$per,'started_at'=>(int)$a->started_at,'submitted_at'=>$a->submitted_at];
                    $rows[]=$row; if($a->submitted_at&&$a->score!==null)$scores[]=(float)$a->score;
                    if($status!=='submitted')$live[]=$row+['exam'=>$m->title,'track'=>strtoupper($track)];
                }
                usort($rows,fn($x,$y)=>($y['score']??-999)<=>($x['score']??-999));
                $top=$rows[0]??null;
                if($top&&$top['submitted_at'])$certs[]=['exam'=>$m->title,'track'=>strtoupper($track)]+$top;
                $exams[]=['track'=>strtoupper($track),'title'=>$m->title,'students'=>count($rows),
                    'submitted'=>collect($rows)->where('status','submitted')->count(),
                    'writing'=>collect($rows)->where('status','writing')->count(),
                    'reading'=>collect($rows)->where('status','reading')->count(),
                    'average'=>$scores?round(array_sum($scores)/count($scores),1):null,
                    'top'=>$top,'rows'=>array_slice($rows,0,25)];
            }
        }
        $insights=[];
        foreach($subjAgg as $s=>$v)$insights[]=['subject'=>$s,'avg_minutes'=>round($v['seconds']/max(1,$v['n'])/60,1)];
        usort($insights,fn($a,$b)=>$b['avg_minutes']<=>$a['avg_minutes']);
        return ['students'=>count($records),'batches'=>collect(self::BATCHES),
            'live'=>$live,'exams'=>$exams,'certificates'=>$certs,'subject_time'=>$insights,
            'suggestions'=>['Slowest subject first: timed practice sets for that subject.',
                'High answer-changes = doubt: teach elimination + first-instinct review.',
                'Many review flags = time planning: subject order and per-question cap.',
                'Low answered count = attempt strategy: easy questions first pass.']];
    }
}
