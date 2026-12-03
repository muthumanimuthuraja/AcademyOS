<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class ExamScorer
{
    public function score(array $key, string|array $roster, string $responses, array $marks, bool $acceptMultipleMarks = false): array
    {
        $students = [];
        $errors = [];
        $rosterRows = is_string($roster) ? $this->rows($roster) : array_slice([null, ...$roster], 1, null, true);
        foreach ($rosterRows as $line => $row) {
            [$roll, $name] = array_pad($row, 2, '');
            if (count($row) !== 2 || $roll === '' || $name === '' || isset($students[$roll])) {
                $errors[] = "Roster row $line needs a unique roll number and a student name.";
                continue;
            }
            $students[$roll] = $name;
        }

        $questions = [];
        foreach ($key as $index => $entry) {
            [$subject, $answer] = $entry;
            $questions[$index] = ['number' => $index + 1, 'subject' => $subject,
                'answer' => $answer, 'correct' => 0, 'wrong' => 0, 'skipped' => 0] + ($entry[2] ?? []);
        }

        $results = [];
        $seen = [];
        foreach ($this->rows($responses) as $line => $row) {
            $roll = array_shift($row);
            if (!isset($students[$roll]) || isset($seen[$roll]) || count($row) !== count($key)) {
                $errors[] = "Response row $line has an unknown or duplicate roll number, or the wrong number of answers.";
                continue;
            }
            $seen[$roll] = true;
            $result = ['roll' => (string) $roll, 'name' => $students[$roll], 'score' => 0,
                'correct' => 0, 'wrong' => 0, 'skipped' => 0, 'subjects' => [], 'answers' => []];
            foreach ($row as $index => $value) {
                $value = strtoupper($value);
                [$subject, $answer] = $key[$index];
                $multipleMarks = $acceptMultipleMarks && preg_match('/\A[A-D](?:,[A-D]){1,3}\z/', $value)
                    && count(array_unique(explode(',', $value))) === substr_count($value, ',') + 1;
                if ($value !== '' && !$multipleMarks && !preg_match('/^(?:[A-D]|-?\d{1,8}(?:\.\d{1,6})?)$/D', $value)) {
                    $errors[] = 'Invalid answer in response row '.$line.', question '.($index + 1).'.';
                    continue;
                }
                $correct = $value === $answer || (is_numeric($value) && is_numeric($answer) && (float) $value === (float) $answer);
                $status = $value === '' ? 'skipped' : ($correct ? 'correct' : 'wrong');
                $result['subjects'][$subject] ??= ['correct' => 0, 'wrong' => 0, 'skipped' => 0, 'score' => 0];
                $result[$status]++;
                $result['score'] += $marks[$status];
                $result['subjects'][$subject][$status]++;
                $result['subjects'][$subject]['score'] += $marks[$status];
                $result['answers'][] = ['value' => $value, 'status' => $status];
                $questions[$index][$status]++;
            }
            $results[] = $result;
        }

        if ($errors || !$results) {
            throw ValidationException::withMessages(['responses' => $errors ?: ['Add at least one response row.']]);
        }
        usort($results, fn ($a, $b) => ($b['score'] <=> $a['score']) ?: strnatcmp($a['roll'], $b['roll']));
        $priorScore = null;
        foreach ($results as $index => &$student) {
            if ($student['score'] !== $priorScore) {
                $rank = $index + 1;
                $priorScore = $student['score'];
            }
            $student['rank'] = $rank;
        }
        unset($student);

        $hardest = $questions;
        usort($hardest, fn ($a, $b) => (($b['wrong'] + $b['skipped']) <=> ($a['wrong'] + $a['skipped']))
            ?: ($a['number'] <=> $b['number']));

        return ['maximum' => count($key) * $marks['correct'], 'marks' => $marks,
            'students' => $results, 'questions' => $questions, 'hardest' => array_slice($hardest, 0, 5)];
    }

    public function rows(string $csv): array
    {
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, preg_replace('/^\xEF\xBB\xBF/', '', $csv));
        rewind($stream);
        $rows = [];
        for ($row = 1; ($cells = fgetcsv($stream, 0, ',', '"', '')) !== false; $row++) {
            $cells = array_map(fn ($cell) => trim((string) $cell), $cells);
            if ($cells !== ['']) {
                $rows[$row] = $cells;
            }
        }
        fclose($stream);
        return $rows;
    }
}
