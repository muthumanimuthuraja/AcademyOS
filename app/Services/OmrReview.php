<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use JsonException;

class OmrReview
{
    public const QUESTIONS = 180;
    public const HEADER = 'AcademyOS-OMR';

    public function read(string $json): array
    {
        try {
            $report = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages(['scan' => 'Upload a valid JSON report from the AcademyOS OMR reader.']);
        }

        $questions = $report['questions'] ?? null;
        $matched = $report['matched_registration_marks'] ?? null;
        if (!is_int($matched) || $matched < 65 || $matched > 72
            || !is_array($questions) || !array_is_list($questions) || count($questions) !== self::QUESTIONS) {
            throw ValidationException::withMessages(['scan' => 'The report must contain an aligned 180-question sheet.']);
        }

        $review = [];
        foreach ($questions as $index => $question) {
            $number = $index + 1;
            $marked = $question['marked'] ?? null;
            $uncertain = $question['uncertain'] ?? null;
            $status = $question['status'] ?? null;
            if (($question['question'] ?? null) !== $number || !$this->validLetters($marked)
                || !$this->validLetters($uncertain) || array_intersect($marked, $uncertain)
                || $status !== $this->status($marked, $uncertain)) {
                throw ValidationException::withMessages(['scan' => "Check the reader report for question $number."]);
            }

            sort($marked);
            $review[$number] = [
                'detected' => implode(', ', $marked),
                'uncertain' => implode(', ', $uncertain),
                'resolution' => $uncertain ? '' : ($marked ? implode('', $marked) : 'blank'),
            ];
        }

        return $review;
    }

    public function responses(string $csv, array $key, ExamScorer $scorer): ?string
    {
        $first = strtok(ltrim($csv, "\xEF\xBB\xBF"), "\r\n");
        if ($first !== self::HEADER && !str_starts_with($first ?: '', self::HEADER.',')) {
            return null;
        }

        $rows = $scorer->rows($csv);
        if (array_shift($rows) !== [self::HEADER, ...array_map('strval', range(1, self::QUESTIONS))]
            || count($key) !== self::QUESTIONS || collect($key)->contains(
                fn ($entry) => !in_array($entry[1], ['A', 'B', 'C', 'D'], true)
            )) {
            throw ValidationException::withMessages(['responses' => 'Use the reviewed OMR CSV with an approved 180-question single-choice key.']);
        }

        $output = fopen('php://temp', 'w+');
        try {
            foreach ($rows as $row) {
                if (count($row) !== self::QUESTIONS + 1
                    || !preg_match('/\A[A-Za-z0-9][A-Za-z0-9._\/-]{0,39}\z/', $row[0])) {
                    throw ValidationException::withMessages(['responses' => 'Each OMR row needs a roll number and 180 answers.']);
                }
                foreach (array_slice($row, 1) as $answer) {
                    $letters = $answer === '' ? [] : explode(',', $answer);
                    if (!$this->validLetters($letters)) {
                        throw ValidationException::withMessages(['responses' => 'Export OMR answers from the review screen.']);
                    }
                }
                fputcsv($output, $row, ',', '"', '');
            }
            rewind($output);

            return stream_get_contents($output);
        } finally {
            fclose($output);
        }
    }

    private function validLetters(mixed $letters): bool
    {
        return is_array($letters) && array_is_list($letters)
            && count($letters) <= 4
            && count(array_filter($letters, fn ($letter) => in_array($letter, ['A', 'B', 'C', 'D'], true))) === count($letters)
            && count(array_unique($letters)) === count($letters);
    }

    private function status(array $marked, array $uncertain): string
    {
        return match (true) {
            $uncertain !== [] => 'review',
            count($marked) > 1 => 'multiple',
            $marked !== [] => 'single',
            default => 'blank',
        };
    }
}
