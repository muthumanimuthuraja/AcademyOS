<?php

namespace App\Http\Controllers;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Services\ExamScorer;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ExamController
{
    private function authorizeExam(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin'], true), 403);
    }

    public function index(Request $request, Tenant $tenant)
    {
        $this->authorizeExam($request);
        $runs = ExamRun::where('tenant_id', $tenant->id)->latest()->paginate(20);

        return view('exams.index', compact('tenant', 'runs'));
    }

    public function store(Request $request, Tenant $tenant, ExamScorer $scorer)
    {
        $this->authorizeExam($request);
        $data = $request->validate([
            'title' => 'required|string|max:120', 'batch' => 'required|string|max:80',
            'key' => 'required|string|max:25000', 'roster' => 'required|string|max:100000',
            'responses' => 'nullable|string|max:500000',
            'file' => 'nullable|file|mimes:csv,txt|max:488',
            'correct' => 'required|integer|min:1|max:20', 'wrong' => 'required|integer|min:-20|max:0',
            'skipped' => 'required|integer|min:-20|max:0', 'action' => 'required|in:preview,save',
        ]);
        $key = [];
        foreach ($scorer->rows($data['key']) as $line => $cells) {
            if (count($cells) !== 2 || !preg_match('/^[\pL\pN][\pL\pN .&-]{0,39}$/uD', $cells[0])
                || !preg_match('/^(?:[A-D]|-?\d{1,8}(?:\.\d{1,6})?)$/D', strtoupper($cells[1]))) {
                throw ValidationException::withMessages(['key' => "Invalid answer key at row $line."]);
            }
            $key[] = [$cells[0], strtoupper($cells[1])];
        }
        if (!$key || count($key) > 250) {
            throw ValidationException::withMessages(['key' => 'Enter between 1 and 250 questions.']);
        }
        $responses = $request->file('file')?->get() ?? ($data['responses'] ?? '');
        if (!mb_check_encoding($responses, 'UTF-8')) {
            throw ValidationException::withMessages(['responses' => 'Save the response sheet as CSV UTF-8.']);
        }
        $report = $scorer->score($key, $data['roster'], $responses, [
            'correct' => (int) $data['correct'], 'wrong' => (int) $data['wrong'], 'skipped' => (int) $data['skipped'],
        ]);
        $title = $data['title'];
        $batch = $data['batch'];
        if ($data['action'] === 'preview') {
            return view('exams.report', compact('tenant', 'title', 'batch', 'report'));
        }
        $fingerprint = hash('sha256', json_encode([$title, $batch, $report], JSON_THROW_ON_ERROR));
        $run = ExamRun::firstOrCreate(['tenant_id' => $tenant->id, 'fingerprint' => $fingerprint],
            compact('title', 'batch', 'report'));

        return redirect()->route('tenant.exams.show', [$tenant, $run->id]);
    }

    public function show(Request $request, Tenant $tenant, int $run)
    {
        $this->authorizeExam($request);
        $exam = ExamRun::where('tenant_id', $tenant->id)->findOrFail($run);
        $title = $exam->title;
        $batch = $exam->batch;
        $report = $exam->report;

        return view('exams.report', compact('tenant', 'exam', 'title', 'batch', 'report'));
    }

    public function student(Request $request, Tenant $tenant, int $run, int $student)
    {
        $this->authorizeExam($request);
        $exam = ExamRun::where('tenant_id', $tenant->id)->findOrFail($run);
        $result = $exam->report['students'][$student] ?? abort(404);

        return view('exams.student', compact('tenant', 'exam', 'result'));
    }
}
