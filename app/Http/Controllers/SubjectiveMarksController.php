<?php
namespace App\Http\Controllers;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class SubjectiveMarksController {
 private function admin(Request $r): void { abort_unless(in_array($r->attributes->get('tenantMembership')->role,['owner','org_admin'],true),403); }
 public function index(Request $r, Tenant $tenant){ $this->admin($r);
  $marks=DB::table('subjective_marks as m')->join('student_records as s','s.id','=','m.student_record_id')
   ->where('m.tenant_id',$tenant->id)->orderByDesc('m.id')->limit(100)
   ->get(['m.*','s.name','s.roll']);
  return view('exams.subjective-admin',compact('tenant','marks')); }
 public function store(Request $r, Tenant $tenant){ $this->admin($r);
  $d=$r->validate(['roll'=>'required|string|max:50','title'=>'required|string|max:150','subject'=>'required|string|max:80',
   'marks'=>'required|numeric|min:0','max_marks'=>'required|numeric|min:1','exam_date'=>'nullable|date']);
  abort_if($d['marks']>$d['max_marks'],422,'Marks cannot exceed max marks.');
  $student=DB::table('student_records as s')->join('academic_batches as b','b.id','=','s.academic_batch_id')
   ->join('branches','branches.id','=','b.branch_id')->where('branches.tenant_id',$tenant->id)
   ->whereRaw('LOWER(s.roll)=?',[strtolower($d['roll'])])->first(['s.id']) ?? abort(422,'Roll number not found.');
  DB::table('subjective_marks')->insert(['tenant_id'=>$tenant->id,'student_record_id'=>$student->id,'title'=>$d['title'],
   'subject'=>$d['subject'],'marks'=>$d['marks'],'max_marks'=>$d['max_marks'],'exam_date'=>$d['exam_date']??null,
   'entered_by'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);
  return back()->with('status','Subjective marks saved.'); }
}
