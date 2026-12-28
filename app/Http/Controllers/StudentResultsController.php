<?php

namespace App\Http\Controllers;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Services\MockResultsCertificates;
use App\Services\StudentExamProgress;
use App\Services\AcademicProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentResultsController
{
    private function publications(Request $request)
    {
        return DB::table('exam_result_publications as publications')
            ->join('exam_runs', 'exam_runs.id', '=', 'publications.exam_run_id')
            ->join('student_account_links as links', 'links.student_record_id', '=', 'publications.student_record_id')
            ->join('student_records', 'student_records.id', '=', 'links.student_record_id')
            ->join('academic_batches', 'academic_batches.id', '=', 'student_records.academic_batch_id')
            ->join('branches', 'branches.id', '=', 'academic_batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'branches.tenant_id')
            ->where('links.user_id', $request->user()->id)
            ->whereColumn('links.tenant_id', 'tenants.id')
            ->whereColumn('exam_runs.tenant_id', 'tenants.id')
            ->whereIn('tenants.status', ['trial', 'active'])
            ->whereNull('publications.withdrawn_at')
            ->where('publications.published_at', '<=', now());
    }

    public function index(Request $request)
    {
        $publications = $this->publications($request)
            ->orderByDesc('publications.published_at')->orderByDesc('publications.id')
            ->paginate(20, ['publications.id', 'exam_runs.title', 'exam_runs.batch', 'tenants.name as institution']);
        $mockResults = $this->mockResults($request);

        return response()->view('exams.published', compact('publications', 'mockResults') + app(AcademicProgress::class)->forUser($request->user()))
            ->header('Cache-Control', 'private, no-store');
    }

    /**
     * Submitted JEE/NEET mock attempts of the signed-in student's linked
     * records, listed only once the mock's own result gate allows it.
     * Reuses MockExamSettings::resultVisibleFor() exactly — same_day_16
     * (16:00 IST on the submit day, visible afterwards), result_publish_at
     * and result_mode included — so nothing here invents a publish time.
     * Each tile links to the existing student result page (jee/neet.attempt),
     * whose show() gate still shows the waiting view before publish time.
     */
    private function mockResults(Request $request): array
    {
        return app(MockResultsCertificates::class)->studentResults($request->user());
    }

    public function academic(Request $request, AcademicProgress $progress)
    {
        // One place only (audit 2026-12-28): Academic Progress lives
        // inside My Exam Results; old URL redirects there.
        return redirect()->route('student.results.index');
    }

    public function parentSuggestion(Request $request)
    {
        $d=$request->validate(['parent_name'=>'required|string|max:100','message'=>'required|string|max:2000']);
        $link=DB::table('student_account_links')->where('user_id',$request->user()->id)->first() ?? abort(422,'Student record not linked.');
        DB::table('student_feedback')->insert(['tenant_id'=>$link->tenant_id??null,'student_record_id'=>$link->student_record_id,
            'kind'=>'parent','author_name'=>$d['parent_name'],'author_user_id'=>$request->user()->id,'message'=>$d['message'],
            'created_at'=>now(),'updated_at'=>now()]);
        return back()->with('status','Parent suggestion saved. Thank you.');
    }

    public function progress(Request $request, StudentExamProgress $progress)
    {
        $publications = $this->publications($request)
            ->whereNull('exam_runs.report->written_moderation')
            ->orderByDesc('publications.published_at')->orderByDesc('publications.id')
            ->limit(12)->get([
                'publications.id', 'publications.published_at', 'publications.student_record_id', 'publications.result_index',
                'exam_runs.title', 'exam_runs.report', 'tenants.name as institution',
            ]);

        return response()->view('exams.progress', ['groups' => $progress->summarize($publications)])
            ->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $publication)
    {
        $published = $this->publications($request)->where('publications.id', $publication)
            ->first(['publications.*', 'exam_runs.tenant_id']) ?? abort(404);
        $tenant = Tenant::findOrFail($published->tenant_id);
        $exam = ExamRun::where('tenant_id', $tenant->id)->findOrFail($published->exam_run_id);
        $result = $exam->report['students'][$published->result_index] ?? abort(404);
        abort_unless((int) ($result['student_record_id'] ?? 0) === (int) $published->student_record_id, 404);

        if ($exam->isWrittenReview()) {
            $written = $exam->report['written_moderation'];
            abort_unless(isset($written['summary']['eligible_total']), 404);

            return response()->view('exams.written-published', [
                'exam' => $exam, 'result' => $result, 'written' => $written, 'institutionName' => $tenant->name,
            ])->header('Cache-Control', 'private, no-store');
        }

        return response()->view('exams.student', compact('exam', 'result') + ['institutionName' => $tenant->name])
            ->header('Cache-Control', 'private, no-store');
    }
}
