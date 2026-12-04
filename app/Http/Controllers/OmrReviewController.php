<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\OmrReview;
use App\Services\StudentRosterSheet;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OmrReviewController
{
    public function index(Request $request, Tenant $tenant, OmrReview $reader)
    {
        $this->authorizeExam($request);

        $sampleAvailable = str_starts_with($tenant->slug, 'demo-workspace-');
        $view = compact('tenant', 'sampleAvailable');
        if ($sampleAvailable && $request->query('sample') === '1') {
            $questions = array_map(fn ($number) => [
                'question' => $number,
                'marked' => match ($number) { 1 => [], 2 => ['A', 'C'], default => ['ABCD'[($number - 1) % 4]] },
                'uncertain' => $number === 1 ? ['B'] : [],
                'status' => match ($number) { 1 => 'review', 2 => 'multiple', default => 'single' },
            ], range(1, OmrReview::QUESTIONS));
            $view['questions'] = $reader->read(json_encode([
                'matched_registration_marks' => 72, 'questions' => $questions,
            ], JSON_THROW_ON_ERROR));
        }

        return response()->view('exams.omr-review', $view)->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request, Tenant $tenant, OmrReview $reader)
    {
        $this->authorizeExam($request);
        $data = $request->validate(['scan' => 'required|file|max:100']);
        $questions = $reader->read($data['scan']->get());

        return response()->view('exams.omr-review', compact('tenant', 'questions'))->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $request, Tenant $tenant)
    {
        $this->authorizeExam($request);
        $data = $request->validate([
            'roll' => ['required', 'string', 'max:40', 'regex:/\A[A-Za-z0-9][A-Za-z0-9._\/-]*\z/'],
            'answers' => 'required|array|size:'.OmrReview::QUESTIONS,
            'answers.*' => ['required', 'string', 'regex:/\A(?:blank|A?B?C?D?)\z/'],
            'reviewed' => 'accepted',
        ]);
        if (array_diff(range(1, OmrReview::QUESTIONS), array_keys($data['answers']))) {
            throw ValidationException::withMessages(['answers' => 'Review every question in order before exporting.']);
        }

        $answers = array_map(function ($number) use ($data) {
            $answer = $data['answers'][$number];

            return $answer === 'blank' ? '' : implode(',', str_split($answer));
        }, range(1, OmrReview::QUESTIONS));

        return response()->streamDownload(function () use ($answers, $data) {
            $output = fopen('php://output', 'w');
            fputcsv($output, [OmrReview::HEADER, ...range(1, OmrReview::QUESTIONS)], ',', '"', '');
            fputcsv($output, [$data['roll'], ...$answers], ',', '"', '');
            fclose($output);
        }, 'academyos-reviewed-omr.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function analysis(Request $request, Tenant $tenant, StudentRosterSheet $sheets)
    {
        $this->authorizeExam($request);
        $file = $request->validate(['file' => 'required|file|max:2048|extensions:xlsx,xls,csv'])['file'];
        $rows = $sheets->analysisRows($file);
        $headers = array_map(fn ($value) => strtolower(trim($value)), array_shift($rows) ?? []);
        $columns = array_flip($headers);
        $required = ['questionnumber', 'correctanswer', 'incorrectanswer', 'unattempted', 'partialcorrect'];
        if (array_diff($required, $headers) || count($rows) < 1 || count($rows) > 180) {
            throw ValidationException::withMessages(['file' => 'Use the EvalBee question analysis export with 1–180 question rows.']);
        }
        $analysis = [];
        foreach ($rows as $index => $row) {
            $values = [];
            foreach ($required as $field) {
                $value = trim((string) ($row[$columns[$field]] ?? ''));
                if (!preg_match('/\A[0-9]{1,6}\z/', $value)) {
                    throw ValidationException::withMessages(['file' => 'Check the question number and counts in row '.($index + 2).'.']);
                }
                $values[] = (int) $value;
            }
            [$number, $correct, $wrong, $omitted, $partial] = $values;
            if ($number < 1 || $number > 180 || isset($analysis[$number])) {
                throw ValidationException::withMessages(['file' => 'Question numbers must be unique and between 1 and 180.']);
            }
            $analysis[$number] = compact('correct', 'wrong', 'omitted', 'partial');
        }
        ksort($analysis);

        return response()->view('exams.omr-analysis', compact('tenant', 'analysis'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function authorizeExam(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin'], true), 403);
    }
}
