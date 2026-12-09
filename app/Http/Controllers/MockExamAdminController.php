<?php
namespace App\Http\Controllers;
use App\Models\Tenant;
use App\Services\MockExamSettings;
use App\Services\MockSolutionPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
/** Per-exam admin: order set, result posting, add/remove candidates, solution PDF. */
class MockExamAdminController {
    public function settingsJee(Request $r,Tenant $tenant,int $mock){return $this->settings($r,$tenant,'jee',$mock);}
    public function settingsNeet(Request $r,Tenant $tenant,int $mock){return $this->settings($r,$tenant,'neet',$mock);}
    public function candidateJee(Request $r,Tenant $tenant,int $mock){return $this->candidate($r,$tenant,'jee',$mock);}
    public function candidateNeet(Request $r,Tenant $tenant,int $mock){return $this->candidate($r,$tenant,'neet',$mock);}
    public function solutionsJee(Request $r,Tenant $tenant,int $mock){return $this->solutions($r,$tenant,'jee',$mock);}
    public function solutionsNeet(Request $r,Tenant $tenant,int $mock){return $this->solutions($r,$tenant,'neet',$mock);}

    private function settings(Request $r,Tenant $tenant,string $track,int $mock){
        $this->auth($r);
        $data=$r->validate(['order'=>['sometimes',Rule::in(MockExamSettings::ORDERS)],
            'result_mode'=>'sometimes|in:immediate,later','post_now'=>'sometimes|boolean',
            'exam_date'=>'sometimes|nullable|date_format:Y-m-d',
            'start_time'=>'sometimes|nullable|date_format:H:i',
            'end_time'=>'sometimes|nullable|date_format:H:i|after:start_time',
            'result_publish_at'=>'sometimes|nullable|date']);
        $patch=[];
        if(isset($data['order'])) $patch['order']=$data['order'];
        if(isset($data['result_mode'])){ $patch['result_mode']=$data['result_mode'];
            $patch['result_posted']=$data['result_mode']==='immediate';
            // Immediate clears any scheduled publish; Post later keeps it.
            if($data['result_mode']==='immediate') $patch['result_publish_at']=null; }
        foreach(['exam_date','start_time','end_time','result_publish_at'] as $k)
            if(array_key_exists($k,$data)) $patch[$k]=$data[$k]?:null;
        if(!empty($patch['result_publish_at']))
            $patch['result_publish_at']=\Illuminate\Support\Carbon::parse(
                $patch['result_publish_at'],'Asia/Kolkata')->utc()->toIso8601String();
        if(!empty($patch['start_time']) xor !empty($patch['end_time']))
            throw \Illuminate\Validation\ValidationException::withMessages(
                ['start_time'=>'Set both start and end time, or clear both.']);
        if(!empty($data['post_now'])){ $patch['result_posted']=true; $patch['result_publish_at']=null; }
        $svc=app(MockExamSettings::class);
        $saved=$svc->update($track,$tenant->id,$mock,$patch);
        if($r->expectsJson() || $r->ajax()){
            return response()->json(['ok'=>true,'message'=>'Saved ✓','settings'=>$saved,
                'active_order'=>$saved['order'] ?? 'original',
                'active_result_mode'=>$svc->activeResultMode($saved)]);
        }
        return back()->with('status','Exam settings saved. Existing attempts keep their paper order.')
            ->withFragment("exam-$track-$mock");
    }
    private function candidate(Request $r,Tenant $tenant,string $track,int $mock){
        $this->auth($r);
        $data=$r->validate(['action'=>'required|in:add,remove','student_record_id'=>'required|integer']);
        $exam=DB::table($track.'_mocks')->where('tenant_id',$tenant->id)->find($mock) ?? abort(404);
        // Student must belong to this tenant (any batch).
        $exists=DB::table('student_records as s')->join('academic_batches as b','b.id','=','s.academic_batch_id')
            ->join('branches as br','br.id','=','b.branch_id')
            ->where('br.tenant_id',$tenant->id)->where('s.id',$data['student_record_id'])->exists();
        abort_unless($exists,404);
        $candidates=array_map('intval',json_decode($exam->candidates,true)?:[]);
        if($data['action']==='add' && !in_array((int)$data['student_record_id'],$candidates,true))
            $candidates[]=(int)$data['student_record_id'];
        if($data['action']==='remove')
            $candidates=array_values(array_diff($candidates,[(int)$data['student_record_id']]));
        DB::table($track.'_mocks')->where('id',$mock)->update([
            'candidates'=>json_encode(array_values($candidates)),'updated_at'=>now()]);
        return back()->with('status','Candidate '.($data['action']==='add'?'added':'removed').'. Attempts untouched.');
    }
    private function solutions(Request $r,Tenant $tenant,string $track,int $mock){
        $this->auth($r);
        $exam=DB::table($track.'_mocks')->where('tenant_id',$tenant->id)->find($mock) ?? abort(404);
        return app(MockSolutionPdf::class)->download($track,$exam);
    }
    private function auth(Request $r): void {
        abort_unless(in_array($r->attributes->get('tenantMembership')->role,['owner','org_admin'],true),403);
    }
    /** Data for admin exam-controls partial. */
    public static function controlsData(Tenant $tenant,string $track,$mocks,?string $search): array {
        $settings=app(MockExamSettings::class); $out=[];
        $allIds=collect($mocks->items())->flatMap(fn($m)=>json_decode($m->candidates??'[]',true)?:[])->unique();
        $students=DB::table('student_records')->whereIn('id',$allIds)->get(['id','name','roll'])->keyBy('id');
        foreach($mocks as $m){
            $ids=array_map('intval',json_decode($m->candidates??'[]',true)?:[]);
            // Admin/faculty see submitted results immediately, even before
            // the student result publish time.
            $standings=DB::table($track.'_attempts as a')
                ->join('student_records as s','s.id','=','a.student_record_id')
                ->where('a.'.$track.'_mock_id',$m->id)->whereNotNull('a.submitted_at')
                ->orderByDesc('a.score')->orderBy('a.submitted_at')
                ->get(['s.roll','s.name','a.score','a.submitted_at']);
            $out[$m->id]=['settings'=>$settings->get($m),'standings'=>$standings,
                'candidates'=>collect($ids)->map(fn($id)=>$students[$id]??null)->filter()->values()];
        }
        $results=collect();
        if($search){
            $results=DB::table('student_records as s')->join('academic_batches as b','b.id','=','s.academic_batch_id')
                ->join('branches as br','br.id','=','b.branch_id')->where('br.tenant_id',$tenant->id)
                ->where(fn($q)=>$q->where('s.name','like','%'.$search.'%')->orWhere('s.roll','like','%'.$search.'%'))
                ->limit(20)->get(['s.id','s.name','s.roll','b.name as batch']);
        }
        return ['examControls'=>$out,'candidateSearch'=>$search,'candidateResults'=>$results];
    }
}
