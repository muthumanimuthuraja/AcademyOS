<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\ExamScorer;
use App\Services\JeeMockPaper;
use App\Support\MockClassEligibility;
use App\Services\JeeWorkbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class JeeMockAdminController
{
    public function index(Request $request, Tenant $tenant)
    {
        $batches = $this->batches($request, $tenant)->get(['academic_batches.id', 'academic_batches.name', 'branches.name as campus']);
        $counts = DB::table('jee_questions')->where('tenant_id', $tenant->id)
            ->selectRaw('grade, subject, kind, COUNT(*) as total')->groupBy('grade', 'subject', 'kind')->get();
        $mocks = DB::table('jee_mocks')->where('tenant_id', $tenant->id)->orderByDesc('id')->paginate(20, ['id', 'title', 'grade', 'candidates', 'settings']);
        $mockIds = $mocks->getCollection()->pluck('id');
        $assignedStudents = $mocks->getCollection()->sum(fn ($mock) => count(json_decode($mock->candidates ?? '[]', true) ?: []));
        $attemptSummary = DB::table('jee_attempts')->whereIn('jee_mock_id', $mockIds)
            ->selectRaw('COUNT(*) as attempts, SUM(CASE WHEN submitted_at IS NOT NULL THEN 1 ELSE 0 END) as submitted, AVG(CASE WHEN submitted_at IS NOT NULL THEN score END) as average_score')->first();

        $pdfImports = DB::table('mock_pdf_imports')->where('tenant_id', $tenant->id)->where('track', 'jee')
            ->orderByDesc('id')->limit(10)->get(['id', 'title', 'grade', 'status']);
        return response()->view('jee.admin', compact('tenant', 'batches', 'counts', 'mocks', 'attemptSummary', 'assignedStudents', 'pdfImports') + \App\Http\Controllers\MockExamAdminController::controlsData($tenant, 'jee', $mocks, $request->query('candidate_search')))->header('Cache-Control', 'private, no-store');
    }

    public function import(Request $request, Tenant $tenant, JeeMockPaper $paper, ExamScorer $csv, JeeWorkbook $workbook)
    {
        $this->batches($request, $tenant);
        $file = $request->validate(['questions' => 'required|file|max:2048'])['questions'];
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['csv', 'xlsx', 'json'], true)) {
            throw ValidationException::withMessages(['questions' => 'Choose a CSV, XLSX or JSON file.']);
        }
        $input = $extension === 'xlsx' ? $workbook->csv($file->getRealPath()) : $file->get();
        $questions = $paper->import($input, $extension !== 'json', $csv);
        $added = DB::transaction(function () use ($tenant, $questions) {
            $new = 0;
            foreach ($questions as $row) {
                $new += DB::table('jee_questions')->insertOrIgnore([
                    'tenant_id' => $tenant->id, 'grade' => $row['grade'], 'subject' => $row['subject'],
                    'kind' => $row['kind'], 'chapter' => $row['chapter'], 'portion' => $row['portion'],
                    'difficulty' => $row['difficulty'], 'fingerprint' => hash('sha256', strtolower(trim($row['subject'].' '.$row['question']))),
                    'content' => json_encode($row, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            return $new;
        }, 3);

        return back()->with('status', "$added questions added. ".(count($questions) - $added).' duplicates skipped.');
    }

    public function publish(Request $request, Tenant $tenant, JeeMockPaper $paper)
    {
        $batches = $this->batches($request, $tenant);
        $data = $request->validate([
            'title' => 'required|string|max:120', 'grade' => 'required|integer|in:11,12',
            'batches' => 'required|array|min:1|max:20', 'batches.*' => 'required|integer|distinct',
            'numerical' => 'sometimes|required|boolean',
            'review_confirmed' => 'accepted',
        ]);
        $ids = $batches->whereIn('academic_batches.id', $data['batches'])->pluck('academic_batches.id');
        abort_unless($ids->count() === count($data['batches']), 404);
        $eligibility = app(MockClassEligibility::class);
        $batchNames = DB::table('academic_batches')->whereIn('id', $ids)->pluck('name', 'id');
        $candidates = DB::table('student_records')->whereIn('academic_batch_id', $ids)->orderBy('id')->limit(10001)
            ->get(['id', 'academic_batch_id', 'roll'])
            ->filter(fn ($student) => (int) $data['grade'] === 12
                ? $eligibility->eligibleRestricted($batchNames[$student->academic_batch_id] ?? '', $student->roll, 'JEE')
                : $eligibility->eligible($batchNames[$student->academic_batch_id] ?? '', $student->roll, 'JEE', $data['grade']))
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (!$candidates || count($candidates) > 2000) {
            throw ValidationException::withMessages(['batches' => 'Choose batches with a combined roster of 1–2,000 students.']);
        }
        $bank = DB::table('jee_questions')->where('tenant_id', $tenant->id)->where('grade', $data['grade'])
            ->orderBy('id')->pluck('content')->map(fn ($json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR))->all();
        if ((int) $data['grade'] === 12 && (bool) ($data['numerical'] ?? true)) {
            $needsPreparedBank = collect(JeeMockPaper::SUBJECTS)->contains(function ($subject) use ($bank) {
                $subjectBank = array_filter($bank, fn ($item) => $item['subject'] === $subject);
                return count(array_filter($subjectBank, fn ($item) => $item['kind'] === 'mcq')) < 20
                    || count(array_filter($subjectBank, fn ($item) => $item['kind'] === 'numerical')) < 5;
            });
            if ($needsPreparedBank) {
                $prepared = $paper->import(
                    file_get_contents(resource_path('question-banks/jee-class-12-original.json')),
                    false,
                    app(ExamScorer::class)
                );
                $fingerprints = array_fill_keys(array_map(
                    fn ($item) => hash('sha256', strtolower(trim($item['subject'].' '.$item['question']))),
                    $bank
                ), true);
                foreach ($prepared as $item) {
                    $fingerprint = hash('sha256', strtolower(trim($item['subject'].' '.$item['question'])));
                    if (!isset($fingerprints[$fingerprint])) {
                        $bank[] = $item;
                        $fingerprints[$fingerprint] = true;
                    }
                }
            }
        }
        $seed = Str::random(32);
        $questions = $paper->generate($bank, $seed, (bool) ($data['numerical'] ?? true));
        DB::table('jee_mocks')->insert([
            'settings' => json_encode(\App\Services\MockExamSettings::newExamSettings(), JSON_THROW_ON_ERROR),
            'tenant_id' => $tenant->id, 'title' => $data['title'], 'grade' => $data['grade'], 'seed' => $seed,
            'questions' => json_encode($questions, JSON_THROW_ON_ERROR), 'candidates' => json_encode($candidates, JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('status', 'Mock published to the selected batch rosters.');
    }

    public function template(Request $request, Tenant $tenant)
    {
        $this->batches($request, $tenant);
        $csv = "subject,grade,chapter,portion,difficulty,kind,question,option_a,option_b,option_c,option_d,answer,solution\n"
            ."Physics,11,Kinematics,Uniform motion,easy,mcq,Which SI unit measures speed?,m/s,m/s²,s,m,A,Speed is distance divided by time.\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="jee-question-template.csv"',
        ]);
    }

    public function sample(Request $request, Tenant $tenant)
    {
        $this->batches($request, $tenant);
        $grade = (int) $request->validate(['grade' => 'required|integer|in:11,12'])['grade'];
        $questions = [];
        foreach (JeeMockPaper::SUBJECTS as $subject) {
            for ($i = 1; $i <= 25; $i++) {
                [$chapter, $portion, $question, $solution, $answer] = match ($subject) {
                    'Physics' => ['Kinematics', 'Speed and distance', "A cart travels ".(6 * $i)." m in 6 s at constant speed. Find its speed in m/s.",
                        "Divide distance by time, giving $i m/s.", $i],
                    'Chemistry' => ['Mole concept', 'Avogadro constant', "How many moles of carbon are in ".(12 * $i)." g of carbon? Use a molar mass of 12 g/mol.",
                        "Divide the mass by the molar mass, giving $i mol.", $i],
                    default => ['Linear equations', 'Solving for x', "Find the integer x that satisfies \(3x + 2 = ".(3 * $i + 2)."\).",
                        "Subtract 2 from both sides and divide by 3, giving x = $i.", $i],
                };
                $kind = $i <= 20 ? 'mcq' : 'numerical';
                $questions[] = [
                    'subject' => $subject, 'grade' => $grade, 'chapter' => $chapter, 'portion' => $portion,
                    'difficulty' => 'easy', 'kind' => $kind, 'question' => $question,
                    'option_a' => (string) ($answer + 3), 'option_b' => (string) $answer,
                    'option_c' => (string) ($answer + 1), 'option_d' => (string) ($answer + 2),
                    'answer' => $kind === 'mcq' ? 'B' : (string) $answer, 'solution' => $solution,
                ];
            }
        }

        return response()->json($questions)->header('Content-Disposition', "attachment; filename=jee-sandbox-class-$grade.json");
    }

    private function batches(Request $request, Tenant $tenant)
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin'], true), 403);

        return DB::table('academic_batches')->join('branches', 'branches.id', '=', 'academic_batches.branch_id')
            ->where('branches.tenant_id', $tenant->id)->where('branches.active', true)->orderBy('academic_batches.name');
    }
}
