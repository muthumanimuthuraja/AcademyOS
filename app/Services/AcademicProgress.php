<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class AcademicProgress {
 public function forUser($user): array {
  $results = app(MockResultsCertificates::class)->studentResults($user);
  $objective = array_values(array_filter($results, fn($r)=>in_array($r['track_key']??'', ['jee','neet'], true)));
  $slots=[]; foreach(range(1,16) as $n){ $slots[]=$this->slot('OT',$n,$objective); if($n%4===0) $slots[]=$this->slot('CT',intdiv($n,4),$objective); }
  $links=DB::table('student_account_links')->where('user_id',$user->id)->pluck('student_record_id');
  $att=['present'=>0,'absent'=>0,'total'=>0,'percent'=>null,'recent'=>[]];
  if(Schema::hasTable('daily_attendance') && $links->isNotEmpty()){
   $rows=DB::table('daily_attendance')->whereIn('student_record_id',$links)->orderByDesc('attendance_date')->get();
   $att['total']=$rows->count(); $att['present']=$rows->whereIn('status',['present','late'])->count(); $att['absent']=$rows->where('status','absent')->count();
   $att['percent']=$att['total']?round($att['present']*100/$att['total'],1):null; $att['recent']=$rows->take(30)->all();
  }
  $subjective=[];
  if(Schema::hasTable('subjective_marks') && $links->isNotEmpty())
   $subjective=DB::table('subjective_marks')->whereIn('student_record_id',$links)->orderByDesc('exam_date')->orderByDesc('id')->get()->all();
  $examTypes=['Unit Test 1','Unit Test 2','Unit Test 3','Unit Test 4','Quarterly Exam','Annual Exam'];
  $subjects=['Physics','Chemistry','Biology','Computer Science','Mathematics','English','Physical Education'];
  $subjectiveExams=[];
  foreach($examTypes as $type){ $rows=array_values(array_filter($subjective,fn($m)=>($m->exam_type??$m->title)===$type));
   $subjectiveExams[]=['label'=>$type,'rows'=>$rows,'percent'=>$rows?round(collect($rows)->sum('marks')*100/max(1,collect($rows)->sum('max_marks')),1):null]; }
  $feedback=[];
  if(Schema::hasTable('student_feedback') && $links->isNotEmpty())
   $feedback=DB::table('student_feedback')->whereIn('student_record_id',$links)->orderByDesc('id')->get()->all();
  $objPct=collect($objective)->filter(fn($r)=>($r['max']??0)>0)->map(fn($r)=>$r['score']*100/$r['max']);
  $subPct=collect($subjectiveExams)->pluck('percent')->filter(fn($v)=>$v!==null);
  $disc=collect($feedback)->where('kind','faculty')->pluck('discipline_score')->filter(fn($v)=>$v!==null);
  $overall=[
   ['label'=>'Objective','percent'=>$objPct->isNotEmpty()?round($objPct->avg(),1):null,'color'=>'#3b82f6'],
   ['label'=>'Subjective','percent'=>$subPct->isNotEmpty()?round($subPct->avg(),1):null,'color'=>'#a855f7'],
   ['label'=>'Attendance','percent'=>$att['percent'],'color'=>'#22c55e'],
   ['label'=>'Discipline','percent'=>$disc->isNotEmpty()?round($disc->avg(),1):null,'color'=>'#f59e0b'],
  ];
  $vals=collect($overall)->pluck('percent')->filter(fn($v)=>$v!==null);
  $overallPercent=$vals->isNotEmpty()?round($vals->avg(),1):null;
  return compact('slots','objective','att','subjective','subjectiveExams','subjects','feedback','overall','overallPercent');
 }
 private function slot(string $type,int $n,array $results): array {
  $match=null;
  foreach($results as $r){ $t=strtoupper($r['title']);
   $hit = $type==='CT' ? preg_match('/\bCT[-\s]?0?'.$n.'\b/',$t) : (preg_match('/\b(?:OT|GT)[-\s]?0?'.$n.'\b/',$t) && !preg_match('/\bCT\b/',$t));
   if($hit){$match=$r;break;} }
  return ['label'=>$type.' '.$n,'type'=>$type,'number'=>$n,'result'=>$match];
 }
}
