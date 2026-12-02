<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class EvalBeeResponseImport
{
    public function normalize(string $csv, array $key, ?string $paperSet, ExamScorer $scorer): ?string
    {
        $rows = $scorer->rows($csv);
        $header = reset($rows);
        if (!$header || array_slice(array_map('strtolower', $header), 0, 4) !== ['exam', 'exam set', 'roll no', 'name']) {
            return null;
        }

        $columns = [];
        foreach ($header as $column => $label) {
            if (preg_match('/\AQ\s*(\d+)\s+(Options|Key|Marks)\z/i', $label, $matches)) {
                $question = (int) $matches[1];
                $field = strtolower($matches[2]);
                if (isset($columns[$question][$field])) {
                    $this->reject("EvalBee repeats the $field column for question $question.");
                }
                $columns[$question][$field] = $column;
            }
        }

        if (count($columns) !== count($key)) {
            $this->reject('The EvalBee report and the approved key have different question counts.');
        }
        foreach ($key as $index => [, $answer]) {
            $question = $index + 1;
            if (count($columns[$question] ?? []) !== 3 || !in_array($answer, ['A', 'B', 'C', 'D'], true)) {
                $this->reject("Question $question needs EvalBee options, key and marks columns and a single approved answer from A to D.");
            }
        }

        unset($rows[array_key_first($rows)]);
        $scoreColumn = array_search('total marks', array_map('strtolower', $header), true);
        if ($scoreColumn === false) {
            $this->reject('The EvalBee report must include the Total Marks column.');
        }

        $output = fopen('php://temp', 'w+');
        $exportExam = $exportSet = null;
        try {
            foreach ($rows as $line => $row) {
                $responses = [];
                $scoresPresent = false;
                foreach ($columns as $positions) {
                    $scoresPresent = $scoresPresent || ($row[$positions['marks']] ?? '') !== '';
                }

                if (!$scoresPresent && ($row[$scoreColumn] ?? '') === '') {
                    continue; // EvalBee lists registered candidates even when their sheets were never scanned.
                }

                [$exam, $rowSet, $roll] = array_pad($row, 3, '');
                $rowSet = strtoupper($rowSet);
                $exportExam ??= $exam;
                $exportSet ??= $rowSet;
                if ($exam === '' || $roll === '' || !$scoresPresent || !is_numeric($row[$scoreColumn] ?? '')
                    || $exam !== $exportExam || $rowSet !== $exportSet || ($paperSet && $rowSet !== '' && $rowSet !== $paperSet)) {
                    $this->reject("Check the exam, paper set, roll number and score on EvalBee row $line. Import one exam and set at a time.");
                }

                foreach ($key as $index => [, $answer]) {
                    $question = $index + 1;
                    $positions = $columns[$question];
                    if (strtoupper($row[$positions['key']] ?? '') !== $answer) {
                        $this->reject("The EvalBee key differs from the approved answer at row $line, question $question.");
                    }
                    if (!array_key_exists($positions['options'], $row) || !is_numeric($row[$positions['marks']] ?? '')) {
                        $this->reject("EvalBee row $line is incomplete at question $question.");
                    }
                    $marked = strtoupper($row[$positions['options']]);
                    $responses[] = preg_replace('/\s*,\s*/', ',', $marked);
                }

                fputcsv($output, [$roll, ...$responses], ',', '"', '');
            }

            rewind($output);

            return stream_get_contents($output);
        } finally {
            fclose($output);
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['responses' => $message]);
    }
}
