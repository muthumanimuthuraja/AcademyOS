<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PrimeMockPaper
{
    public const SUBJECTS = ['Mathematics', 'Physics', 'Chemistry', 'Biology'];
    public const SCIENCE = ['Physics', 'Chemistry', 'Biology'];
    // Shuffle v2 (Muthu 2026-12-23): Maths 20 shuffled within Maths, then
    // Science 30 (Physics+Chemistry+Biology combined) shuffled within Science.
    // Attempts started before this carry no marker and keep the legacy
    // per-subject-block order, so their saved answers never remap.
    public const SHUFFLE_V2 = 'maths20-science30';
    public const DISTRIBUTION = ['Mathematics' => 20, 'Physics' => 10, 'Chemistry' => 10, 'Biology' => 10];
    public const BATCHES = [6 => '6F (2026-2027)', 7 => '7F (2026-2027)', 8 => '8F (2026-2027)', 9 => '9F (2026-2027)', 10 => '10 F (2026-2027)'];
    public const READING = 5 * 60;
    public const WRITING = 75 * 60;

    public function import(string $input, bool $csv, ExamScorer $csvReader): array
    {
        if (!mb_check_encoding($input, 'UTF-8')) {
            throw ValidationException::withMessages(['questions' => 'Save the question bank as UTF-8.']);
        }
        if ($csv) {
            $lines = $csvReader->rows($input);
            $header = array_shift($lines);
            $expected = ['subject', 'grade', 'chapter', 'portion', 'difficulty', 'kind', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'answer', 'solution'];
            if ($header !== $expected) {
                throw ValidationException::withMessages(['questions' => 'Use the template column names and order.']);
            }
            $input = [];
            foreach ($lines as $i => $cells) {
                if (count($cells) !== count($expected)) {
                    throw ValidationException::withMessages(['questions' => "CSV data row ".($i + 1)." has the wrong number of columns."]);
                }
                $input[] = array_combine($expected, $cells);
            }
        } else {
            $input = json_decode($input, true);
        }
        if (!is_array($input) || !array_is_list($input) || count($input) < 1 || count($input) > 500) {
            throw ValidationException::withMessages(['questions' => 'Provide between 1 and 500 question rows per import.']);
        }

        return array_map(function ($row, $index) {
            $validator = Validator::make(is_array($row) ? $row : [], [
                'subject' => ['required', Rule::in(self::SUBJECTS)],
                'grade' => 'required|integer|in:6,7,8,9,10',
                'chapter' => 'required|string|max:120',
                'portion' => 'required|string|max:120',
                'difficulty' => 'required|in:easy,medium,hard',
                'kind' => 'required|in:mcq',
                'question' => 'required|string|max:10000',
                'option_a' => 'required_if:kind,mcq|nullable|string|max:2000',
                'option_b' => 'required_if:kind,mcq|nullable|string|max:2000',
                'option_c' => 'required_if:kind,mcq|nullable|string|max:2000',
                'option_d' => 'required_if:kind,mcq|nullable|string|max:2000',
                'answer' => 'required',
                'solution' => 'required|string|max:20000',
            ]);
            if ($validator->fails()) {
                throw ValidationException::withMessages(['questions' => 'Question row '.($index + 1).'. '.$validator->errors()->first()]);
            }
            $data = $validator->validated();
            $answer = $data['answer'];
            $answer = is_string($answer) || is_int($answer) ? strtoupper(trim((string) $answer)) : '';
            if (($data['kind'] === 'mcq' && !in_array($answer, ['A', 'B', 'C', 'D'], true))
                || ($data['kind'] === 'numerical' && !preg_match('/\A-?\d{1,9}(?:\.\d{1,6})?\z/D', $answer))) {
                throw ValidationException::withMessages(['questions' => 'Question row '.($index + 1).' needs an option letter or an integer answer matching its type.']);
            }
            $data['answer'] = $data['kind'] === 'numerical' ? (str_contains($answer, '.') ? rtrim(rtrim($answer, '0'), '.') : $answer) : $answer;

            return app(MockQuestionNormalizer::class)->normalizeRow($data);
        }, $input, array_keys($input));
    }

    public function generate(array $bank, string $seed, bool $numerical = true): array
    {
        $paper = [];
        foreach (self::DISTRIBUTION as $subject => $count) {
            $eligible = array_values(array_filter($bank, fn ($q) => $q['subject'] === $subject && $q['kind'] === 'mcq'));
            if (count($eligible) < $count) {
                throw ValidationException::withMessages(['grade' => "Add at least $count mcq questions for $subject at this grade."]);
            }
            array_push($paper, ...array_slice($this->permutation($eligible, $seed.$subject), 0, $count));
        }
        return $paper;
    }

    public function forSet(array $paper, string $set, string $seed, bool $legacy = false): array
    {
        foreach ($paper as $oi => &$oq) $oq['_original_index'] = $oi; unset($oq);
        if ($set === 'O') { // Original order given: questions and options unchanged.
            foreach ($paper as &$q) { if (($q['kind'] ?? '') === 'mcq') { $q['options'] = array_combine(['A','B','C','D'], array_map(fn ($k) => $q['option_'.$k], ['a','b','c','d'])); $q['options_html'] = array_combine(['A','B','C','D'], array_map(fn ($k) => $q['option_'.$k.'_html'] ?? null, ['a','b','c','d'])); } } unset($q); return $paper; }
        $items = [];
        $groups = [];
        foreach ($paper as $q) $groups[$q['subject']][] = $q;
        if ($legacy) {
            // Pre-2026-12-23 attempts: each subject block shuffled separately.
            foreach (self::SUBJECTS as $subject) {
                if (!empty($groups[$subject])) array_push($items, ...$this->permutation($groups[$subject], "$seed:$set:$subject:mcq"));
            }
        } else {
            // Maths 20 within Maths (same seed as before), then Science 30
            // (Physics+Chemistry+Biology combined, original relative order
            // as the permutation base) shuffled together within Science.
            if (!empty($groups['Mathematics'])) array_push($items, ...$this->permutation($groups['Mathematics'], "$seed:$set:Mathematics:mcq"));
            $science = array_values(array_filter($paper, fn ($q) => in_array($q['subject'], self::SCIENCE, true)));
            if ($science) array_push($items, ...$this->permutation($science, "$seed:$set:Science:mcq"));
        }
        foreach ($groups as $subject => $group) {
            if (!in_array($subject, self::SUBJECTS, true)) array_push($items, ...$this->permutation($group, "$seed:$set:$subject:mcq"));
        }
        foreach ($items as $index => &$question) {
            if ($question['kind'] === 'mcq') {
                $source = array_combine(['A','B','C','D'], array_map(fn ($key) => $question['option_'.$key], ['a','b','c','d']));
                $ids = $this->permutation(array_keys($source), "$seed:$set:options:$index");
                $question['options'] = array_combine(['A','B','C','D'], array_map(fn ($key) => $source[$key], $ids));
                if (isset($question['option_a_html']) || isset($question['option_b_html'])
                    || isset($question['option_c_html']) || isset($question['option_d_html'])) {
                    $htmlSource = array_combine(['A','B','C','D'], array_map(
                        fn ($key) => $question['option_'.$key.'_html'] ?? null, ['a','b','c','d']));
                    $question['options_html'] = array_combine(['A','B','C','D'], array_map(fn ($key) => $htmlSource[$key], $ids));
                }
                $question['answer'] = ['A','B','C','D'][array_search($question['answer'], $ids, true)];
            }
        }
        unset($question);

        return $items;
    }

    public function setForRoll(string $roll): string
    {
        return 'ABCDE'[hexdec(substr(hash('sha256', trim($roll)), 0, 2)) % 5];
    }

    private function permutation(array $values, string $seed): array
    {
        $ordered = array_keys($values);
        usort($ordered, fn ($a, $b) => strcmp(hash('sha256', $seed.':'.$a), hash('sha256', $seed.':'.$b)));

        return array_map(fn ($key) => $values[$key], $ordered);
    }

    public function results(array $paper, array $state, array $invalidQuestions = []): array
    {
        $subjects = $topics = $review = [];
        $counts = ['correct' => 0, 'wrong' => 0, 'omitted' => 0, 'invalid' => 0, 'marks' => 0, 'seconds' => 0];
        $invalidModes = [];
        foreach ($invalidQuestions as $ik => $iv) {
            if (is_string($iv) && in_array($iv, ['all', 'attempted'], true)) $invalidModes[(int) $ik] = $iv;
            elseif (is_array($iv)) $invalidModes[(int) ($iv['index'] ?? $ik)] = ($iv['mode'] ?? 'all') === 'attempted' ? 'attempted' : 'all';
            else $invalidModes[(int) $iv] = 'all';
        }
        foreach ($paper as $index => $question) {
            $selected = $state['answers'][$index] ?? null;
            $invalidMode = $invalidModes[(int) ($question['_original_index'] ?? $index)] ?? null;
            // Prime: +1 correct/invalid, 0 wrong/omitted (no negative).
            $isInvalid = $invalidMode === 'all' || ($invalidMode === 'attempted' && $selected !== null);
            $outcome = $isInvalid ? 'invalid'
                : ($selected === null ? 'omitted' : ((is_numeric($selected) && is_numeric($question['answer']) ? abs((float) $selected - (float) $question['answer']) < 1e-9 : $selected === $question['answer']) ? 'correct' : 'wrong'));
            $marks = ['correct' => 1, 'wrong' => 0, 'omitted' => 0, 'invalid' => 1][$outcome];
            $seconds = (int) ($state['seconds'][$index] ?? 0);
            $topicKey = json_encode([$question['subject'], $question['grade'], $question['chapter'], $question['portion']], JSON_THROW_ON_ERROR);
            $subjects[$question['subject']] ??= $counts;
            $topics[$topicKey] ??= $counts + ['label' => $question['chapter'], 'portion' => $question['portion'],
                'grade' => $question['grade'], 'subject' => $question['subject'], 'missed' => [], 'questions' => []];
            foreach (['outcome' => 1, 'marks' => $marks, 'seconds' => $seconds] as $metric => $amount) {
                $key = $metric === 'outcome' ? $outcome : $metric;
                $subjects[$question['subject']][$key] += $amount;
                $topics[$topicKey][$key] += $amount;
            }
            if ($outcome !== 'correct' && $outcome !== 'invalid') {
                $topics[$topicKey]['missed'][] = $index;
            }
            $topics[$topicKey]['questions'][] = ['index' => $index, 'outcome' => $outcome];
            $review[] = $question + ['selected' => $selected, 'outcome' => $outcome, 'marks' => $marks, 'invalid' => $isInvalid, 'invalid_mode' => $invalidMode];
        }
        // Wrong answers first (active mistakes to fix), then omitted, then total missed.
        usort($topics, fn ($a, $b) => ($b['wrong'] <=> $a['wrong'])
            ?: ($b['omitted'] <=> $a['omitted'])
            ?: (count($b['missed']) <=> count($a['missed'])));
        $total = array_map(fn ($metric) => array_sum(array_column($subjects, $metric)), array_keys($counts));

        return ['totals' => array_combine(array_keys($counts), $total), 'subjects' => $subjects, 'topics' => $topics, 'review' => $review];
    }
}
