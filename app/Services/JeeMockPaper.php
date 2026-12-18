<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class JeeMockPaper
{
    public const SUBJECTS = ['Physics', 'Chemistry', 'Mathematics'];
    public const READING = 15 * 60;
    public const WRITING = 180 * 60;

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
                'grade' => 'required|integer|in:11,12',
                'chapter' => 'required|string|max:120',
                'portion' => 'required|string|max:120',
                'difficulty' => 'required|in:easy,medium,hard',
                'kind' => 'required|in:mcq,numerical',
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
        $layout = $numerical ? ['mcq' => 20, 'numerical' => 5] : ['mcq' => 25];
        foreach (self::SUBJECTS as $subject) {
            foreach ($layout as $kind => $count) {
                $eligible = array_filter($bank, fn ($q) => $q['subject'] === $subject && $q['kind'] === $kind);
                if (count($eligible) < $count) {
                    throw ValidationException::withMessages(['grade' => "Add at least $count $kind questions for $subject at this grade."]);
                }
                // Split selection among the available difficulty groups before any group gets a second turn.
                $groups = [];
                foreach ($this->permutation(array_values($eligible), $seed.$subject.$kind) as $question) {
                    $groups[$question['difficulty']][] = $question;
                }
                for ($chosen = 0; $chosen < $count;) {
                    foreach ($groups as &$group) {
                        if ($group && $chosen < $count) {
                            $paper[] = array_shift($group);
                            $chosen++;
                        }
                    }
                    unset($group);
                }
            }
        }

        return $paper;
    }

    public function forSet(array $paper, string $set, string $seed): array
    {
        foreach ($paper as $oi => &$oq) $oq['_original_index'] = $oi; unset($oq);
        if ($set === 'O') { // Original order given: questions and options unchanged.
            foreach ($paper as &$q) { if (($q['kind'] ?? '') === 'mcq') { $q['options'] = array_combine(['A','B','C','D'], array_map(fn ($k) => $q['option_'.$k], ['a','b','c','d'])); $q['options_html'] = array_combine(['A','B','C','D'], array_map(fn ($k) => $q['option_'.$k.'_html'] ?? null, ['a','b','c','d'])); } } unset($q); return $paper; }
        $items = [];
        foreach (array_chunk($paper, 25) as $i => $subject) {
            $sections = array_filter($subject, fn ($question) => $question['kind'] === 'numerical');
            $choiceCount = count($subject) - count($sections);
            array_push($items, ...$this->permutation(array_slice($subject, 0, $choiceCount), "$seed:$set:$i:mcq"),
                ...$this->permutation(array_slice($subject, $choiceCount), "$seed:$set:$i:numerical"));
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
        return 'ABCD'[hexdec(substr(hash('sha256', trim($roll)), 0, 2)) % 4];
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
            // Mode 'all' (invalid question): +4 EVERY student. Mode
            // 'attempted' (wrong question/answer): +4 only if selected,
            // skipped stays omitted 0. -1 removed either way.
            $isInvalid = $invalidMode === 'all' || ($invalidMode === 'attempted' && $selected !== null);
            $outcome = $isInvalid ? 'invalid'
                : ($selected === null ? 'omitted' : ((is_numeric($selected) && is_numeric($question['answer']) ? abs((float) $selected - (float) $question['answer']) < 1e-9 : $selected === $question['answer']) ? 'correct' : 'wrong'));
            $marks = ['correct' => 4, 'wrong' => -1, 'omitted' => 0, 'invalid' => 4][$outcome];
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
