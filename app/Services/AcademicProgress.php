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
  return compact('slots','objective','att','subjective');
 }
 private function slot(string $type,int $n,array $results): array {
  $match=null;
  foreach($results as $r){ $t=strtoupper($r['title']);
   $hit = $type==='CT' ? preg_match('/\bCT[-\s]?0?'.$n.'\b/',$t) : (preg_match('/\b(?:OT|GT)[-\s]?0?'.$n.'\b/',$t) && !preg_match('/\bCT\b/',$t));
   if($hit){$match=$r;break;} }
  return ['label'=>$type.' '.$n,'type'=>$type,'number'=>$n,'result'=>$match];
 }
}
