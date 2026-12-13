<?php

namespace App\Http\Controllers;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Services\MockExamSettings;
use App\Services\MockFacultyDemo;
use App\Services\StudentExamProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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

        return response()->view('exams.published', compact('publications', 'mockResults'))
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
        $recordIds = DB::table('student_account_links')
            ->where('user_id', $request->user()->id)
            ->pluck('student_record_id');
        if ($recordIds->isEmpty()) return [];

        $settings = app(MockExamSettings::class);
        $results = [];
        foreach (['jee' => 'JEE', 'neet' => 'NEET'] as $track => $label) {
            $rows = DB::table($track.'_attempts as a')
                ->join($track.'_mocks as m', 'm.id', '=', 'a.'.$track.'_mock_id')
                ->join('student_records as s', 's.id', '=', 'a.student_record_id')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->whereIn('a.student_record_id', $recordIds)
                ->whereNotNull('a.submitted_at')
                ->orderByDesc('a.submitted_at')
                ->get(['a.'.$track.'_mock_id as mock_id', 'a.student_record_id as record_id',
                    'a.submitted_at', 'a.score', 'm.title', 'm.questions', 'm.settings', 'b.name as batch']);
            foreach ($rows as $row) {
                $mock = (object) ['title' => $row->title, 'settings' => $row->settings, 'questions' => $row->questions];
                if (!MockFacultyDemo::isDemoUser($request->user()) && !$settings->resultVisibleFor($mock, (int) $row->submitted_at)) continue;
                $results[] = [
                    'track' => $label,
                    'title' => $row->title,
                    'batch' => $row->batch,
                    'submitted_at' => (int) $row->submitted_at,
                    'submitted_label' => Carbon::createFromTimestamp((int) $row->submitted_at, 'Asia/Kolkata')
                        ->format('D d M Y, h:i A'),
                    'score' => $row->score,
                    'max' => 4 * count(json_decode($row->questions, true) ?: []),
                    'url' => route($track.'.attempt', [(int) $row->mock_id, (int) $row->record_id]),
                ];
            }
        }
        usort($results, fn ($a, $b) => $b['submitted_at'] <=> $a['submitted_at']);

        return $results;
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
