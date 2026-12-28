<?php
namespace App\Http\Controllers;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class SubjectiveMarksController {
 private function admin(Request $r): void { abort_unless(in_array($r->attributes->get('tenantMembership')->role,['owner','org_admin','branch_admin','faculty','teacher'],true),403); }
 public function index(Request $r, Tenant $tenant){ $this->admin($r);
  $marks=DB::table('subjective_marks as m')->join('student_records as s','s.id','=','m.student_record_id')
   ->where('m.tenant_id',$tenant->id)->orderByDesc('m.id')->limit(100)
   ->get(['m.*','s.name','s.roll']);
  return view('exams.subjective-admin',compact('tenant','marks')); }
 public function store(Request $r, Tenant $tenant){ $this->admin($r);
  $d=$r->validate(['roll'=>'required|string|max:50','title'=>'nullable|string|max:150',
   'exam_type'=>'required|in:Unit Test 1,Unit Test 2,Unit Test 3,Unit Test 4,Quarterly Exam,Annual Exam',
   'subject'=>'required|in:Physics,Chemistry,Biology,Computer Science,Mathematics,English,Physical Education',
   'marks'=>'required|numeric|min:0','max_marks'=>'required|numeric|min:1','exam_date'=>'nullable|date']);
  abort_if($d['marks']>$d['max_marks'],422,'Marks cannot exceed max marks.');
  $student=DB::table('student_records as s')->join('academic_batches as b','b.id','=','s.academic_batch_id')
   ->join('branches','branches.id','=','b.branch_id')->where('branches.tenant_id',$tenant->id)
   ->whereRaw('LOWER(s.roll)=?',[strtolower($d['roll'])])->first(['s.id']) ?? abort(422,'Roll number not found.');
  DB::table('subjective_marks')->insert(['tenant_id'=>$tenant->id,'student_record_id'=>$student->id,'title'=>$d['title']??$d['exam_type'],'exam_type'=>$d['exam_type'],
   'subject'=>$d['subject'],'marks'=>$d['marks'],'max_marks'=>$d['max_marks'],'exam_date'=>$d['exam_date']??null,
   'entered_by'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);
  return back()->with('status','Subjective marks saved.'); }
 public function feedbackIndex(Request $r, Tenant $tenant){ $this->admin($r);
  $items=DB::table('student_feedback as f')->join('student_records as s','s.id','=','f.student_record_id')
   ->where('f.tenant_id',$tenant->id)->orderByDesc('f.id')->limit(100)->get(['f.*','s.name','s.roll']);
  return view('exams.student-feedback-admin',compact('tenant','items')); }
 public function feedbackStore(Request $r, Tenant $tenant){ $this->admin($r);
  $d=$r->validate(['roll'=>'required|string|max:50','discipline_score'=>'nullable|integer|min:0|max:100','message'=>'required|string|max:2000']);
  $student=DB::table('student_records as s')->join('academic_batches as b','b.id','=','s.academic_batch_id')
   ->join('branches','branches.id','=','b.branch_id')->where('branches.tenant_id',$tenant->id)
   ->whereRaw('LOWER(s.roll)=?',[strtolower($d['roll'])])->first(['s.id']) ?? abort(422,'Roll number not found.');
  DB::table('student_feedback')->insert(['tenant_id'=>$tenant->id,'student_record_id'=>$student->id,'kind'=>'faculty',
   'author_name'=>$r->user()->name,'author_user_id'=>$r->user()->id,'discipline_score'=>$d['discipline_score']??null,
   'message'=>$d['message'],'created_at'=>now(),'updated_at'=>now()]);
  return back()->with('status','Faculty feedback saved.'); }
}
