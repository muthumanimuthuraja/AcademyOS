<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\ExamScorer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class QuestionPaperController
{
    public function index(Request $request, Tenant $tenant)
    {
        $this->authorizeStaff($request);

        return response()->view('exams.paper-builder', compact('tenant'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function render(Request $request, Tenant $tenant, ExamScorer $scorer)
    {
        $this->authorizeStaff($request);

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:120',
            'duration' => 'required|integer|min:1|max:600',
            'questions' => 'required|string|max:250000',
            'output' => 'required|in:paper,key,solutions,teacher,scoring',
            'class_label' => 'nullable|string|max:80',
            'sets' => 'sometimes|required|integer|min:1|max:4',
            'scoring_set' => 'sometimes|required|in:A,B,C,D',
        ]);
        $questions = [];
        $validator->after(function ($validator) use ($scorer, &$questions) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $rows = $scorer->rows($validator->getData()['questions']);
            $header = ['subject', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'answer'];
            if (in_array(reset($rows), [$header, [...$header, 'solution']], true)) {
                unset($rows[array_key_first($rows)]);
            }
            if (count($rows) < 1 || count($rows) > 180) {
                $validator->errors()->add('questions', 'Enter between 1 and 180 questions.');

                return;
            }

            foreach ($rows as $line => $cells) {
                $subject = ucfirst($cells[0]);
                if (!in_array(count($cells), [7, 8], true)
                    || !preg_match('/\A[\pL\pN][\pL\pN .&-]{0,59}\z/u', $subject)
                    || in_array('', array_slice($cells, 1, 5), true)
                    || !in_array(strtoupper($cells[6]), ['A', 'B', 'C', 'D'], true)) {
                    $validator->errors()->add('questions', "CSV row $line needs a subject, question, four options and an answer from A to D.");

                    return;
                }

                $questions[] = [
                    'number' => count($questions) + 1,
                    'subject' => $subject,
                    'prompt' => $cells[1],
                    'options' => array_slice($cells, 2, 4),
                    'answer' => strtoupper($cells[6]),
                    'solution' => $cells[7] ?? '',
                ];
            }
        });

        if ($validator->fails()) {
            return response()->view('exams.paper-builder', [
                'tenant' => $tenant,
                'errors' => $validator->errors(),
            ], 422)->header('Cache-Control', 'private, no-store');
        }

        $data = $validator->validated();
        $count = (int) ($data['sets'] ?? 1);
        $papers = ['A' => $questions];
        if ($count > 1) {
            $bySubject = collect($questions)->groupBy('subject')->all();
            for ($index = 0; $index < $count; $index++) {
                $label = chr(65 + $index);
                $ordered = [];
                foreach ($bySubject as $group) {
                    $items = $group->all();
                    usort($items, fn ($a, $b) => strcmp(
                        hash('sha256', "$label:".$a['number']), hash('sha256', "$label:".$b['number'])
                    ));
                    foreach ($items as $question) {
                        $question['number'] = count($ordered) + 1;
                        $options = $question['options'];
                        $question['options'] = [...array_slice($options, $index), ...array_slice($options, 0, $index)];
                        $question['answer'] = 'ABCD'[(strpos('ABCD', $question['answer']) - $index + 4) % 4];
                        $ordered[] = $question;
                    }
                }
                $papers[$label] = $ordered;
            }
        }
        if ($data['output'] === 'scoring') {
            $scoringSet = $data['scoring_set'] ?? 'A';
            if (!isset($papers[$scoringSet])) {
                return response()->view('exams.paper-builder', [
                    'tenant' => $tenant, 'errors' => new \Illuminate\Support\MessageBag([
                        'scoring_set' => ['Choose an answer key for a set included in this paper.'],
                    ]),
                ], 422)->header('Cache-Control', 'private, no-store');
            }
            $csv = implode("\n", array_map(fn ($question) => $question['subject'].','.$question['answer'], $papers[$scoringSet]));

            return response($csv."\n", 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="academyos-scoring-key.csv"',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        return response()->view('exams.paper-print', [
            'tenant' => $tenant,
            'title' => $data['title'],
            'duration' => (int) $data['duration'],
            'papers' => $papers,
            'classLabel' => $data['class_label'] ?? null,
            'output' => $data['output'],
        ])->header('Cache-Control', 'private, no-store');
    }

    private function authorizeStaff(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin'], true), 403);
    }
}
