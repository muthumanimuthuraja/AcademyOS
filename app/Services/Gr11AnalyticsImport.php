<?php
namespace App\Services;
use Illuminate\Support\Facades\DB; use Illuminate\Support\Facades\Schema;
class Gr11AnalyticsImport {
 public function run(int $tenantId,bool $dry=false): array {
  $students=app(Gr11Analytics::class)->students(); $obj=0;$subj=0;$missing=[];
  $records=DB::table('student_records as s')->join('academic_batches as b','b.id','=','s.academic_batch_id')
   ->join('branches','branches.id','=','b.branch_id')->where('branches.tenant_id',$tenantId)
   ->pluck('s.id','s.roll');
  foreach($students as $s){ $id=$records[$s['roll']]??null; if(!$id){$missing[]=$s['roll'];continue;}
   foreach($s['objective'] as $o){$obj++; if(!$dry&&Schema::hasTable('objective_marks'))
    DB::table('objective_marks')->updateOrInsert(['tenant_id'=>$tenantId,'student_record_id'=>$id,'track'=>$s['track'],'label'=>$o['label']],
     ['exam_date'=>$o['date']?date('Y-m-d',strtotime($o['date'])):null,'subjects'=>json_encode($o['subjects']),'total'=>$o['total'],
      'max_marks'=>$o['max'],'rank'=>$o['rank'],'absent'=>$o['absent']?1:0,'created_at'=>now(),'updated_at'=>now()]);}
   foreach($s['subjective'] as $e){ if($e['label']==='Half-Yearly / Annual')continue; // incomplete in Excel, pending
    // All entered UT/Quarterly subject marks fill the student database, even if that exam is incomplete.
    $type=$e['label']==='Half-Yearly / Annual'?'Annual Exam':$e['label'];
    foreach($e['subjects'] as $name=>$v){$name=['Maths'=>'Mathematics','Pet'=>'Physical Education'][$name]??$name;{$subj++; if(!$dry)
     DB::table('subjective_marks')->updateOrInsert(['tenant_id'=>$tenantId,'student_record_id'=>$id,'exam_type'=>$type,'subject'=>$name],
      ['title'=>$e['label'],'marks'=>$v['marks'],'max_marks'=>$v['max'],'created_at'=>now(),'updated_at'=>now()]);}}}
  }
  return ['students'=>count($students)-count($missing),'objective'=>$obj,'subjective'=>$subj,'missing'=>$missing];
 }
}
