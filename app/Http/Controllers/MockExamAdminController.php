<?php
namespace App\Http\Controllers;
use App\Models\Tenant;
use App\Services\MockExamSettings;
use App\Services\MockSolutionPdf;
use App\Services\MockStudentResult;
use App\Services\MockTotalResults;
use App\Services\MockResultExport;
use App\Services\MockExamReportPdf;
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
    public function totalJee(Request $r,Tenant $tenant,int $mock){return $this->total($r,$tenant,'jee',$mock);}
    public function totalNeet(Request $r,Tenant $tenant,int $mock){return $this->total($r,$tenant,'neet',$mock);}
    public function totalCsvJee(Request $r,Tenant $tenant,int $mock){return $this->totalCsv($r,$tenant,'jee',$mock);}
    public function totalCsvNeet(Request $r,Tenant $tenant,int $mock){return $this->totalCsv($r,$tenant,'neet',$mock);}
    public function reportPdfJee(Request $r,Tenant $tenant,int $mock){return $this->reportPdf($r,$tenant,'jee',$mock);}
    public function reportPdfNeet(Request $r,Tenant $tenant,int $mock){return $this->reportPdf($r,$tenant,'neet',$mock);}
    public function previewJee(Request $r,Tenant $tenant,int $mock,int $record){return $this->preview($r,$tenant,'jee',$mock,$record);}
    public function setKeyJee(Request $r,Tenant $tenant,int $mock,?string $set=null){return $this->setKey($r,$tenant,'jee',$mock,$set);}
    public function liveJee(Request $r,Tenant $tenant,int $mock){return $this->live($r,$tenant,'jee',$mock);}
    public function liveNeet(Request $r,Tenant $tenant,int $mock){return $this->live($r,$tenant,'neet',$mock);}
    public function liveChangesJee(Request $r,Tenant $tenant,int $mock,int $record){return $this->liveChanges($r,$tenant,'jee',$mock,$record);}
    public function liveChangesNeet(Request $r,Tenant $tenant,int $mock,int $record){return $this->liveChanges($r,$tenant,'neet',$mock,$record);}
    public function previewNeet(Request $r,Tenant $tenant,int $mock,int $record){return $this->preview($r,$tenant,'neet',$mock,$record);}
    public function invalidJee(Request $r,Tenant $tenant,int $mock){return $this->invalid($r,$tenant,'jee',$mock);}
    public function invalidNeet(Request $r,Tenant $tenant,int $mock){return $this->invalid($r,$tenant,'neet',$mock);}
    public function settingsPrime(Request $r,Tenant $tenant,int $mock){return $this->settings($r,$tenant,'prime',$mock);}
    public function candidatePrime(Request $r,Tenant $tenant,int $mock){return $this->candidate($r,$tenant,'prime',$mock);}
    public function solutionsPrime(Request $r,Tenant $tenant,int $mock){return $this->solutions($r,$tenant,'prime',$mock);}
    public function totalPrime(Request $r,Tenant $tenant,int $mock){return $this->total($r,$tenant,'prime',$mock);}
    public function totalCsvPrime(Request $r,Tenant $tenant,int $mock){return $this->totalCsv($r,$tenant,'prime',$mock);}
    public function reportPdfPrime(Request $r,Tenant $tenant,int $mock){return $this->reportPdf($r,$tenant,'prime',$mock);}
    public function previewPrime(Request $r,Tenant $tenant,int $mock,int $record){return $this->preview($r,$tenant,'prime',$mock,$record);}
    public function setKeyPrime(Request $r,Tenant $tenant,int $mock,?string $set=null){return $this->setKey($r,$tenant,'prime',$mock,$set);}
    public function livePrime(Request $r,Tenant $tenant,int $mock){return $this->live($r,$tenant,'prime',$mock);}
    public function liveChangesPrime(Request $r,Tenant $tenant,int $mock,int $record){return $this->liveChanges($r,$tenant,'prime',$mock,$record);}
    public function invalidPrime(Request $r,Tenant $tenant,int $mock){return $this->invalid($r,$tenant,'prime',$mock);}
    /** Tick/untick a question invalid: +4 to every student, reversible. */
    private function invalid(Request $r,Tenant $tenant,string $track,int $mock){
        $role=$r->attributes->get('tenantMembership')->role;
        // +4-to-all is admin-only (Muthu rule: only a question he names).
        abort_unless(in_array($role,['owner','org_admin'],true),403);
        $data=$r->validate(['question_number'=>'required|integer|min:1|max:1000',
            'invalid'=>'sometimes|boolean','mode'=>'sometimes|in:all,attempted']);
        $out=app(\App\Services\MockInvalidQuestions::class)->set($track,$tenant->id,$mock,
            (int)$data['question_number']-1,!empty($data['invalid']),$r->user()?->id,$data['mode'] ?? 'all');
        $q=(int)$data['question_number'];
        return back()->with('status',!empty($data['invalid'])
            ? (($data['mode'] ?? 'all') === 'attempted'
                ? "Q$q marked wrong question/answer — +4 only to students who attempted it, skipped 0. Results recalculated."
                : "Q$q marked invalid — +4 marks given to every student (attempted, wrong or skipped). Results recalculated.")
            : "Q$q invalid/wrong mark removed — normal scoring restored. Results recalculated.");
    }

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
        // Entry start with no end time is allowed (entry stays open).
        if(!empty($data['post_now'])){ $patch['result_posted']=true; $patch['result_publish_at']=null; }
        // Any explicit result setting clears legacy same_day_16 mode.
        if(isset($data['result_mode']) || !empty($data['post_now']) || array_key_exists('result_publish_at',$data))
            $patch['result_publish_mode']=null;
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
    private function setKey(Request $r,Tenant $tenant,string $track,int $mock,?string $set=null){
        $this->auth($r); $exam=$this->exam($tenant,$track,$mock);
        if(!in_array($track,['jee','prime'],true)) abort(404);
        if($set!==null && !in_array(strtoupper($set),['A','B','C','D','E'],true)) abort(404);
        return app(\App\Services\MockSetAnswerKey::class)->download($exam,$set?strtoupper($set):null);
    }
    /** Live monitor page (polls ?format=json every 1s; ?marks=1 adds
     *  admin-only live correct/wrong/marks). Read-only. */
    private function live(Request $r,Tenant $tenant,string $track,int $mock){
        $this->auth($r); $exam=$this->exam($tenant,$track,$mock);
        $monitor=app(\App\Services\MockLiveMonitor::class);
        // Live marks ON by default (Muthu 2026-12-17); ?marks=0 hides.
        $withMarks=$r->query('marks','1')!=='0';
        $rows=$monitor->rows($track,$exam,$withMarks);
        $summary=$monitor->summary($rows,$withMarks);
        if($r->query('format')==='json'){
            $payload=['rows'=>$rows,'summary'=>$summary,'marks'=>$withMarks,'at'=>now()->toIso8601String()];
            $etag='"'.md5(json_encode([$rows,$summary])).'"';
            if($r->header('If-None-Match')===$etag)
                return response('',304)->header('ETag',$etag)->header('Cache-Control','private, no-cache');
            return response()->json($payload)->header('ETag',$etag)
                ->header('Cache-Control','private, no-cache');
        }
        $examBlocks=$this->examBlocks($tenant,$track,(int)$exam->id);
        return response()->view('mock-tests.live-monitor',compact('tenant','track','exam','rows','summary','examBlocks'))
            ->header('Cache-Control','private, no-store');
    }
    /** All JEE+NEET exams as compact blocks with in-progress counts:
     *  one grouped query per track. */
    private function examBlocks(Tenant $tenant,string $curTrack,int $curId): array{
        $out=[];
        foreach(['jee','neet','prime'] as $t){
            $rows=\Illuminate\Support\Facades\DB::table($t.'_mocks as m')
                ->leftJoin($t.'_attempts as a',function($j)use($t){
                    $j->on('a.'.$t.'_mock_id','=','m.id')->whereNull('a.submitted_at');})
                ->where('m.tenant_id',$tenant->id)
                ->groupBy('m.id','m.title')
                ->orderByDesc('m.id')
                ->get(['m.id','m.title',\Illuminate\Support\Facades\DB::raw('COUNT(a.id) as writing')]);
            foreach($rows as $m) $out[]=['track'=>$t,'id'=>(int)$m->id,'title'=>$m->title,
                'writing'=>(int)$m->writing,'current'=>$t===$curTrack && (int)$m->id===$curId];
        }
        return $out;
    }
    /** One student's answer-change timeline (admin only). */
    private function liveChanges(Request $r,Tenant $tenant,string $track,int $mock,int $record){
        $this->auth($r); $exam=$this->exam($tenant,$track,$mock);
        $student=DB::table('student_records')->find($record) ?? abort(404);
        $attempt=DB::table($track.'_attempts')->where($track.'_mock_id',$mock)
            ->where('student_record_id',$record)->first();
        $reading=$track==='jee'?\App\Services\JeeMockPaper::READING:($track==='prime'?\App\Services\PrimeMockPaper::READING:\App\Services\NeetMockPaper::READING);
        $writing=$track==='jee'?\App\Services\JeeMockPaper::WRITING:($track==='prime'?\App\Services\PrimeMockPaper::WRITING:\App\Services\NeetMockPaper::WRITING);
        $deadline=$attempt?(int)$attempt->started_at+$reading+$writing:null;
        $writingStart=$attempt?(int)$attempt->started_at+$reading:null;
        $changes=app(\App\Services\MockAnswerChangeLog::class)
            ->timeline($track,$mock,$record,$deadline,$writingStart);
        return response()->json(['student'=>['id'=>(int)$student->id,'roll'=>$student->roll,
            'name'=>$student->name],'changes'=>$changes,'count'=>count($changes)])
            ->header('Cache-Control','private, no-store');
    }
    private function solutions(Request $r,Tenant $tenant,string $track,int $mock){
        $this->auth($r);
        $exam=DB::table($track.'_mocks')->where('tenant_id',$tenant->id)->find($mock) ?? abort(404);
        return app(MockSolutionPdf::class)->download($track,$exam);
    }
    private function exam(Tenant $tenant,string $track,int $mock){
        return DB::table($track.'_mocks')->where('tenant_id',$tenant->id)->find($mock) ?? abort(404);
    }
    private function total(Request $r,Tenant $tenant,string $track,int $mock){
        $this->auth($r); $exam=$this->exam($tenant,$track,$mock);
        $data=app(MockTotalResults::class)->build($track,$exam,$r->boolean('include_earlier'));
        return response()->view('mock-tests.total-results',
            array_merge($data,['tenant'=>$tenant,'track'=>$track,'exam'=>$exam]))
            ->header('Cache-Control','private, no-store');
    }
    private function totalCsv(Request $r,Tenant $tenant,string $track,int $mock){
        $this->auth($r); $exam=$this->exam($tenant,$track,$mock);
        $data=app(MockTotalResults::class)->build($track,$exam,$r->boolean('include_earlier'));
        $subjects=$data['subject_names'];
        return response()->streamDownload(function() use ($data,$subjects){
            $out=fopen('php://output','w');
            fputcsv($out,array_merge(['Rank','Roll','Name','Batch','Status','Set','Score','Max','Percent'],
                array_map(fn($s)=>$s.' marks',$subjects),
                ['Correct','Wrong','Omitted','Answered','Started IST','Submitted IST','Duration','Violations']));
            foreach($data['rows'] as $row){
                fputcsv($out,array_merge([$row['rank'],$row['roll'],$row['name'],$row['batch'],
                    ['finished'=>'Finished','in_progress'=>'In progress','absent'=>'Absent / not started'][$row['status']],
                    $row['paper_set'],$row['score'],$row['max'],$row['percent']],
                    array_map(fn($s)=>$row['subject_marks'][$s],$subjects),
                    [$row['correct'],$row['wrong'],$row['omitted'],$row['answered'],
                     MockTotalResults::ist($row['started_at']),MockTotalResults::ist($row['submitted_at']),
                     MockTotalResults::duration($row['duration']),$row['violations']]));
            }
            fclose($out);
        },strtoupper($track).'-'.preg_replace('/[^A-Za-z0-9]+/','-',$exam->title).'-total-results.csv',
            ['Content-Type'=>'text/csv']);
    }
    private function reportPdf(Request $r,Tenant $tenant,string $track,int $mock){
        $this->auth($r); $exam=$this->exam($tenant,$track,$mock);
        $submitted=$r->boolean('options_submitted');
        return app(MockExamReportPdf::class)->download($track,$exam,[
            'include_non_participants'=>$r->boolean('include_non_participants'),
            'subject_detail'=>$submitted?$r->boolean('subject_detail'):true,
            'hardest'=>$submitted?$r->boolean('hardest'):true,
            'most_omitted'=>$submitted?$r->boolean('most_omitted'):true,
            'include_earlier'=>$r->boolean('include_earlier')]);
    }
    /** Exact student result view, admin bypassing the publish gate. */
    private function preview(Request $r,Tenant $tenant,string $track,int $mock,int $record){
        $this->auth($r); $exam=$this->exam($tenant,$track,$mock);
        $student=DB::table('student_records')->find($record) ?? abort(404);
        $attempt=DB::table($track.'_attempts')->where($track.'_mock_id',$mock)
            ->where('student_record_id',$record)->whereNotNull('submitted_at')->first() ?? abort(404);
        ['result'=>$result,'rank'=>$rank,'percentile'=>$percentile,'cohort'=>$cohort]
            =app(MockStudentResult::class)->data($track,$exam,$attempt);
        if($r->query('format')==='standings')
            return response()->json(compact('rank','cohort','percentile'))->header('Cache-Control','private, no-store');
        if($r->query('format')==='scorecard')
            return app(MockResultExport::class)->download(strtoupper($track),$exam,$attempt,$result,
                compact('rank','cohort','percentile'),false);
        return response()->view($track.'.result',compact('exam','result','attempt','rank','percentile','cohort','record')
            +['adminPreview'=>true,'tenant'=>$tenant,'previewStudent'=>$student])
            ->header('Cache-Control','private, no-store');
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
            $dayStart=$settings->examDayStart($m);
            $standingsQ=DB::table($track.'_attempts as a')
                ->join('student_records as s','s.id','=','a.student_record_id')
                ->where('a.'.$track.'_mock_id',$m->id)->whereNotNull('a.submitted_at')
                ->whereNotIn('a.student_record_id',\App\Services\MockFacultyDemo::demoRecordIds() ?: [0]);
            if($dayStart!==null) $standingsQ->where('a.started_at','>=',$dayStart);
            $standings=$standingsQ->orderByDesc('a.score')->orderBy('a.submitted_at')
                ->get(['s.id as student_record_id','s.roll','s.name','a.score','a.submitted_at','a.started_at']);
            $earlierStandings=$dayStart===null ? collect() : DB::table($track.'_attempts as a')
                ->join('student_records as s','s.id','=','a.student_record_id')
                ->where('a.'.$track.'_mock_id',$m->id)->where('a.started_at','<',$dayStart)
                ->whereNotIn('a.student_record_id',\App\Services\MockFacultyDemo::demoRecordIds() ?: [0])
                ->orderBy('a.started_at')
                ->get(['s.id as student_record_id','s.roll','s.name','a.score','a.submitted_at','a.started_at']);
            $out[$m->id]=['settings'=>$settings->get($m),'standings'=>$standings,
                'earlier_standings'=>$earlierStandings,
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
