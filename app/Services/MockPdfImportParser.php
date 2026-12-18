<?php

namespace App\Services;

/**
 * Converts text extracted from question-paper / answer-key / solutions /
 * teacher-copy PDFs into the row shape used by JeeMockPaper/NeetMockPaper.
 *
 * The parser never claims a paper is error-free: anything inferred, missing
 * or ambiguous is surfaced in the report, and `publishable` is only true when
 * the exact JEE/NEET distribution is present with answers and solutions.
 */
class MockPdfImportParser
{
    public const COLUMNS = ['subject', 'grade', 'chapter', 'portion', 'difficulty', 'kind', 'question',
        'option_a', 'option_b', 'option_c', 'option_d', 'answer', 'solution'];

    private const SUBJECT_ALIASES = [
        'physics' => 'Physics', 'chemistry' => 'Chemistry', 'mathematics' => 'Mathematics',
        'maths' => 'Mathematics', 'math' => 'Mathematics', 'biology' => 'Biology',
        'botany' => 'Biology', 'zoology' => 'Biology',
    ];

    /**
     * @param  array{question?:string,answer_key?:string,solutions?:string,teacher_copy?:string}  $texts
     * @return array{questions:array,report:array}
     */
    public function parse(string $track, int $grade, array $texts): array
    {
        $track = strtolower($track) === 'neet' ? 'neet' : 'jee';
        $warnings = [];
        $questions = $this->parseQuestions($texts['question'] ?? '', $track, $grade, $warnings);

        if (trim($texts['teacher_copy'] ?? '') !== '') {
            $teacherWarnings = [];
            $teacher = $this->parseQuestions($texts['teacher_copy'], $track, $grade, $teacherWarnings);
            $questions = $this->mergeTeacherCopy($questions, $teacher, $warnings);
        }
        if (trim($texts['solutions'] ?? '') !== '') {
            $questions = $this->mergeSolutions($questions, $this->parseSolutions($texts['solutions']), $warnings);
        }
        if (trim($texts['answer_key'] ?? '') !== '') {
            $entries = $this->parseAnswerKey($texts['answer_key']);
            if ($entries === []) {
                $warnings[] = 'The answer key contained no readable answers (numbered but blank, or an unsupported layout); answers must come from the solutions/teacher copy.';
            }
            $questions = $this->mergeAnswers($questions, $entries, $warnings);
        }

        foreach ($questions as &$question) {
            $this->finalizeRow($question, $track, $warnings);
        }
        unset($question);

        if (collect($questions)->contains(fn ($row) => $row['chapter'] === 'PDF import — needs review')) {
            $warnings[] = 'Chapter/portion tags were not found in the PDFs and were set to “PDF import — needs review”; set real syllabus tags in Excel or accept them at faculty review.';
        }
        $report = $this->validate($track, $questions);
        $report['warnings'] = array_values(array_unique(array_merge($warnings, $report['warnings'])));
        $report['publishable'] = $report['errors'] === [];
        $report['complete'] = $report['publishable'];
        $report['text_characters'] = array_map(fn ($text) => mb_strlen(trim((string) $text)), $texts);
        if (($report['text_characters']['question'] ?? 0) < 200) {
            $report['warnings'][] = 'Very little text was extracted from the question paper. It may be scanned/image-based and need OCR or manual Excel correction.';
        }

        return ['questions' => $questions, 'report' => $report];
    }

    /** Structured JSON rows (e.g. converted GT packages) with optional rich *_html fields. */
    public function fromRows(string $track, int $grade, array $rows): array
    {
        $track = strtolower($track) === 'neet' ? 'neet' : 'jee';
        $warnings = [];
        $questions = [];
        foreach (array_values($rows) as $index => $row) {
            $row = is_array($row) ? $row : [];
            $subject = self::SUBJECT_ALIASES[strtolower(trim((string) ($row['subject'] ?? '')))] ?? (string) ($row['subject'] ?? '');
            $question = [
                'subject' => $subject, 'grade' => (int) ($row['grade'] ?? $grade),
                'chapter' => (string) ($row['chapter'] ?? ''), 'portion' => (string) ($row['portion'] ?? ''),
                'difficulty' => (string) ($row['difficulty'] ?? ''), 'kind' => (string) ($row['kind'] ?? ''),
                'question' => (string) ($row['question'] ?? ''),
                'option_a' => (string) ($row['option_a'] ?? ''), 'option_b' => (string) ($row['option_b'] ?? ''),
                'option_c' => (string) ($row['option_c'] ?? ''), 'option_d' => (string) ($row['option_d'] ?? ''),
                'answer' => (string) ($row['answer'] ?? ''), 'solution' => (string) ($row['solution'] ?? ''),
                'source_number' => (int) ($row['source_number'] ?? ($index + 1)),
            ];
            foreach (MockRichContent::FIELDS as $field) {
                if (!empty($row[$field.'_html'])) {
                    $question[$field.'_html'] = (string) $row[$field.'_html'];
                }
            }
            $questions[] = $question;
        }
        foreach ($questions as &$question) {
            $kind = $question['kind'];
            $this->finalizeRow($question, $track, $warnings);
            if (in_array($kind, ['mcq', 'numerical'], true)) {
                $question['kind'] = $kind;
            }
        }
        unset($question);
        $report = $this->validate($track, $questions);
        $report['warnings'] = array_values(array_unique(array_merge($warnings, $report['warnings'])));

        return ['questions' => $questions, 'report' => $report];
    }

    /** Re-validate stored rows before publishing (never trust a stored report). */
    public function validate(string $track, array $questions): array
    {
        $track = strtolower($track) === 'neet' ? 'neet' : 'jee';
        $errors = [];
        $warnings = [];
        $bySubject = [];
        $byKind = [];
        $distribution = [];
        foreach ($questions as $index => $row) {
            $label = 'Question '.($row['source_number'] ?? ($index + 1)).' ('.($row['subject'] ?: 'subject unknown').')';
            $subject = (string) ($row['subject'] ?? '');
            $kind = (string) ($row['kind'] ?? '');
            $bySubject[$subject ?: 'Unknown'] = ($bySubject[$subject ?: 'Unknown'] ?? 0) + 1;
            $byKind[$kind ?: 'Unknown'] = ($byKind[$kind ?: 'Unknown'] ?? 0) + 1;
            $distribution[$subject][$kind] = ($distribution[$subject][$kind] ?? 0) + 1;

            if (!in_array($subject, $this->subjects($track), true)) {
                $errors[] = "$label: subject is missing or not valid for ".strtoupper($track).'.';
            }
            if (trim((string) ($row['question'] ?? '')) === '') {
                $errors[] = "$label: question text is missing.";
            }
            if (mb_strlen((string) ($row['question'] ?? '')) > 10000) {
                $errors[] = "$label: question text is too long; check for merged questions/formulas.";
            }
            if ($kind === 'mcq') {
                $options = array_map(fn ($key) => trim((string) ($row['option_'.$key.'_html'] ?? $row['option_'.$key] ?? '')), ['a', 'b', 'c', 'd']);
                if (in_array('', $options, true)) {
                    $errors[] = "$label: one or more options A–D are missing.";
                } elseif (count(array_unique($options)) !== 4) {
                    $warnings[] = "$label: options A–D are not distinct in the source; faculty must verify (e.g. NEET GT-10 Q115).";
                }
                if (!in_array(strtoupper(trim((string) ($row['answer'] ?? ''))), ['A', 'B', 'C', 'D'], true)) {
                    $errors[] = "$label: answer key letter A–D is missing or invalid.";
                }
            } elseif ($kind === 'numerical') {
                if ($track === 'neet') {
                    $errors[] = "$label: NEET questions must be multiple-choice.";
                }
                if (!preg_match('/\A-?\d{1,9}(?:\.\d{1,6})?\z/D', trim((string) ($row['answer'] ?? '')))) {
                    $errors[] = "$label: numerical answer must be an integer in the answer key/teacher copy.";
                }
            } else {
                $errors[] = "$label: question type could not be determined.";
            }
            $solution = trim((string) ($row['solution'] ?? ''));
            if ($solution === '' || str_starts_with($solution, 'Solution not provided')) {
                $errors[] = "$label: solution is missing.";
            }
            if (str_contains((string) ($row['question'] ?? ''), '�')) {
                $warnings[] = "$label: extracted text contains replacement characters; check formulas/symbols in Excel.";
            }
        }

        if ($questions === []) {
            $errors[] = 'No numbered questions were detected in the question paper PDF.';
        }
        foreach ($this->expected($track) as $subject => $expected) {
            $actual = $distribution[$subject] ?? [];
            $ok = false;
            foreach ($expected as $layout) {
                $matches = true;
                foreach (['mcq', 'numerical'] as $kind) {
                    if (($actual[$kind] ?? 0) !== ($layout[$kind] ?? 0)) {
                        $matches = false;
                    }
                }
                $ok = $ok || $matches;
            }
            if (!$ok) {
                $found = collect($actual)->map(fn ($count, $kind) => "$count $kind")->implode(', ') ?: 'none';
                $want = collect($expected)->map(fn ($layout) => collect($layout)
                    ->map(fn ($count, $kind) => "$count $kind")->implode(' + '))->implode(' OR ');
                $errors[] = "$subject distribution is incomplete: found $found; expected $want.";
            }
        }

        return [
            'total' => count($questions),
            'expected_total' => $track === 'jee' ? 75 : 180,
            'by_subject' => $bySubject,
            'by_kind' => $byKind,
            'errors' => array_values(array_unique($errors)),
            'warnings' => array_values(array_unique($warnings)),
            'publishable' => $errors === [],
            'complete' => $errors === [],
        ];
    }

    /** Group by subject (preserving in-subject order) so paper sets slice correctly. */
    public function orderedForPaper(string $track, array $questions): array
    {
        $ordered = [];
        foreach ($this->subjects($track) as $subject) {
            foreach ($questions as $row) {
                if (($row['subject'] ?? null) === $subject) {
                    $rich = array_map(fn ($field) => $field.'_html', MockRichContent::FIELDS);
                    $ordered[] = array_intersect_key($row, array_flip(array_merge(self::COLUMNS, $rich, ['source_number'])));
                }
            }
        }

        return $ordered;
    }

    public function subjects(string $track): array
    {
        return strtolower($track) === 'neet' ? NeetMockPaper::SUBJECTS : JeeMockPaper::SUBJECTS;
    }

    private function expected(string $track): array
    {
        if (strtolower($track) === 'neet') {
            return ['Physics' => [['mcq' => 45]], 'Chemistry' => [['mcq' => 45]], 'Biology' => [['mcq' => 90]]];
        }

        return collect(JeeMockPaper::SUBJECTS)->mapWithKeys(fn ($subject) => [
            $subject => [['mcq' => 20, 'numerical' => 5], ['mcq' => 25]],
        ])->all();
    }

    private function parseQuestions(string $text, string $track, int $grade, array &$warnings): array
    {
        $questions = [];
        $subject = null;
        $current = null;
        $field = 'question';
        $inferredSubject = false;

        $flush = function () use (&$questions, &$current) {
            if ($current !== null) {
                $questions[] = $current;
                $current = null;
            }
        };

        foreach ($this->lines($text) as $line) {
            if ($this->isNoise($line)) {
                continue;
            }
            $heading = $this->subjectHeading($line);
            if ($heading !== null) {
                // Teacher copies repeat the subject heading inside the
                // solution block; do not flush the question being solved.
                if (!($current !== null && $field === 'solution')) {
                    $flush();
                }
                $subject = $heading;
                continue;
            }
            if (preg_match('/\A(?:section|part)\s+[A-Z0-9]+\s*[:\-.]?\s*(.*)\z/i', $line, $match)
                && ($inner = $this->subjectHeading($match[1])) !== null) {
                if (!($current !== null && $field === 'solution')) {
                    $flush();
                }
                $subject = $inner;
                continue;
            }
            if (preg_match('/\A(?:Q(?:uestion)?\.?\s*)?(\d{1,3})\s*[.)\]:\-]\s*(.*)\z/i', $line, $match)
                && !$this->looksLikeAnswerLine($line)) {
                $flush();
                $number = (int) $match[1];
                $rowSubject = $subject;
                if ($rowSubject === null) {
                    $rowSubject = $this->inferSubject($track, $number);
                    $inferredSubject = $inferredSubject || $rowSubject !== null;
                }
                $current = [
                    'subject' => $rowSubject ?? '', 'grade' => $grade, 'chapter' => '', 'portion' => '',
                    'difficulty' => '', 'kind' => '', 'question' => '', 'option_a' => '', 'option_b' => '',
                    'option_c' => '', 'option_d' => '', 'answer' => '', 'solution' => '',
                    'source_number' => $number,
                ];
                $field = 'question';
                $line = trim($match[2]);
                if ($line === '') {
                    continue;
                }
            }
            if ($current === null) {
                continue;
            }
            $field = $this->consumeLine($current, $line, $field);
        }
        $flush();
        if ($inferredSubject) {
            $warnings[] = 'No subject headings were found for some questions; subjects were inferred from question-number ranges. Verify them in the preview/Excel.';
        }

        return $questions;
    }

    /** Append one line to a question row; returns the field continuations belong to. */
    private function consumeLine(array &$row, string $line, string $field): string
    {
        if ($field === 'solution') {
            // Teacher-copy solutions start with the correct option, e.g. "(d) ...".
            // Never treat solution text as options.
            if (preg_match('/\A\(([A-Da-d])\)\s*(.*)\z/', $line, $match)) {
                if ($row['answer'] === '') {
                    $row['answer'] = strtoupper($match[1]);
                }
                $line = trim($match[2]);
                if ($line === '') {
                    return 'solution';
                }
            }
            $this->append($row, 'solution', $line);

            return 'solution';
        }
        if (preg_match('/\A(?:chapter|topic)\s*[:\-]\s*(.+)\z/i', $line, $match)) {
            $row['chapter'] = trim($match[1]);
            return $field;
        }
        if (preg_match('/\A(?:portion|syllabus(?:\s+portion)?)\s*[:\-]\s*(.+)\z/i', $line, $match)) {
            $row['portion'] = trim($match[1]);
            return $field;
        }
        if (preg_match('/\Adifficulty\s*[:\-]\s*(easy|medium|hard)\b/i', $line, $match)) {
            $row['difficulty'] = strtolower($match[1]);
            return $field;
        }
        if (preg_match('/\A(?:correct\s+)?(?:answer|ans|key)\s*[:\-]?\s*\(?([A-D]|-?\d{1,9})\)?\b\.?\s*(.*)\z/i', $line, $match)) {
            $row['answer'] = strtoupper($match[1]);
            if (trim($match[2]) !== '') {
                $row['solution'] = trim($row['solution'].' '.trim($match[2]));
                return 'solution';
            }
            return $field;
        }
        if (preg_match('/\A(?:(?:solution|explanation)\b|sol\s*[:\-])\s*(?:[:\-]\s*)?(.*)\z/i', $line, $match)) {
            $row['solution'] = trim($row['solution'].' '.$match[1]);
            return 'solution';
        }
        // Inline "... Ans: B" / "... Solution: ..." at the end of a line.
        if (preg_match('/^(.*?)\s+(?:correct\s+)?(?:answer|ans)\s*[:\-]\s*\(?([A-D]|-?\d{1,9})\)?\s*\.?\s*$/i', $line, $match)
            && trim($match[1]) !== '') {
            $row['answer'] = strtoupper($match[2]);
            $line = trim($match[1]);
        }

        $options = $this->splitOptions($line);
        if ($options !== null) {
            [$prefix, $found] = $options;
            if ($prefix !== '') {
                $this->append($row, $field, $prefix);
            }
            foreach ($found as $letter => $value) {
                $row['option_'.strtolower($letter)] = trim($row['option_'.strtolower($letter)].' '.$value);
                $field = 'option_'.strtolower($letter);
            }
            return $field;
        }

        $this->append($row, $field, $line);

        return $field;
    }

    private function append(array &$row, string $field, string $text): void
    {
        $row[$field] = trim(($row[$field] ?? '').' '.$text);
    }

    /** @return ?array{0:string,1:array<string,string>} prefix text and options found */
    private function splitOptions(string $line): ?array
    {
        if (!preg_match_all('/(?:\A|\s)(?:\(([A-D])\)|([A-D])\s*[.)]|\[([A-D])\]|([A-D])\s*:)\s+/',
            $line, $matches, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $markers = [];
        foreach ($matches[0] as $i => [$full, $offset]) {
            $letter = $matches[1][$i][0] ?: ($matches[2][$i][0] ?: ($matches[3][$i][0] ?: $matches[4][$i][0]));
            $markers[] = ['letter' => strtoupper($letter), 'start' => $offset, 'end' => $offset + strlen($full)];
        }
        // A single mid-sentence "B." is probably prose, not an option.
        if (count($markers) === 1 && $markers[0]['start'] > 0) {
            return null;
        }
        $letters = array_column($markers, 'letter');
        if (count($letters) !== count(array_unique($letters))) {
            return null;
        }
        $prefix = trim(substr($line, 0, $markers[0]['start']));
        $found = [];
        foreach ($markers as $i => $marker) {
            $end = $markers[$i + 1]['start'] ?? strlen($line);
            $found[$marker['letter']] = trim(substr($line, $marker['end'], $end - $marker['end']));
        }

        return [$prefix, $found];
    }

    private function parseAnswerKey(string $text): array
    {
        $entries = [];
        $subject = null;
        foreach ($this->lines($text) as $line) {
            $heading = $this->subjectHeading($line);
            if ($heading !== null) {
                $subject = $heading;
                continue;
            }
            // 1-A  1. A  Q1: A  1) (A)  21 = 42  | 1 | A |
            if (preg_match_all('/(?:\A|[\s|;,])(?:Q(?:uestion)?\.?\s*)?(\d{1,3})\s*(?:[-–—.:)=]|\|)\s*\(?([A-Da-d]|-?\d{1,9})\)?(?=\z|[\s|;,])/',
                $line, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $entries[] = ['subject' => $subject, 'number' => (int) $match[1], 'answer' => strtoupper($match[2])];
                }
                continue;
            }
            // Table pairs without punctuation: "1 A 2 B 3 C"
            if (preg_match_all('/\b(\d{1,3})\s+([A-Da-d])\b/', $line, $matches, PREG_SET_ORDER)
                && count($matches) >= 2) {
                foreach ($matches as $match) {
                    $entries[] = ['subject' => $subject, 'number' => (int) $match[1], 'answer' => strtoupper($match[2])];
                }
            }
        }

        return $entries;
    }

    private function parseSolutions(string $text): array
    {
        $entries = [];
        $subject = null;
        $current = null;
        $flush = function () use (&$entries, &$current) {
            if ($current !== null) {
                $current['solution'] = trim($current['solution']);
                $entries[] = $current;
                $current = null;
            }
        };
        foreach ($this->lines($text) as $line) {
            $heading = $this->subjectHeading($line);
            if ($heading !== null) {
                $flush();
                $subject = $heading;
                continue;
            }
            if (preg_match('/\A(?:Q(?:uestion)?\.?\s*)?(\d{1,3})\s*[.)\]:\-]\s*(.*)\z/i', $line, $match)) {
                $flush();
                $current = ['subject' => $subject, 'number' => (int) $match[1], 'solution' => '', 'answer' => ''];
                $line = trim($match[2]);
                if ($line === '') {
                    continue;
                }
            }
            if ($current === null || $this->isNoise($line)) {
                continue;
            }
            if (preg_match('/\A(?:correct\s+)?(?:answer|ans|key)\s*[:\-]?\s*\(?([A-D]|-?\d{1,9})\)?\b\.?\s*(.*)\z/i', $line, $match)) {
                $current['answer'] = strtoupper($match[1]);
                $line = trim($match[2]);
                if ($line === '') {
                    continue;
                }
            }
            if (preg_match('/\A\(([A-Da-d])\)\s*(.*)\z/', $line, $match)) {
                if ($current['answer'] === '') {
                    $current['answer'] = strtoupper($match[1]);
                }
                $line = trim($match[2]);
                if ($line === '') {
                    continue;
                }
            }
            $line = preg_replace('/\A(?:solution|explanation|sol)\s*[:\-]\s*/i', '', $line) ?? $line;
            $current['solution'] = trim($current['solution'].' '.$line);
        }
        $flush();

        return $entries;
    }

    private function mergeAnswers(array $questions, array $entries, array &$warnings): array
    {
        $used = [];
        foreach ($entries as $position => $entry) {
            $index = $this->matchIndex($questions, $entry['subject'], $entry['number'], $position, $used);
            if ($index === null) {
                $warnings[] = "Answer key entry {$entry['number']} could not be matched to a question.";
                continue;
            }
            $used[$index] = true;
            if ($questions[$index]['answer'] !== '' && $questions[$index]['answer'] !== $entry['answer']) {
                $warnings[] = "Question {$entry['number']}: answer key ({$entry['answer']}) differs from the teacher/question copy ({$questions[$index]['answer']}); the answer key was used.";
            }
            $questions[$index]['answer'] = $entry['answer'];
        }

        return $questions;
    }

    private function mergeSolutions(array $questions, array $entries, array &$warnings): array
    {
        $used = [];
        foreach ($entries as $position => $entry) {
            $index = $this->matchIndex($questions, $entry['subject'], $entry['number'], $position, $used);
            if ($index === null) {
                $warnings[] = "Solution {$entry['number']} could not be matched to a question.";
                continue;
            }
            $used[$index] = true;
            if ($entry['solution'] !== '') {
                $questions[$index]['solution'] = $entry['solution'];
            }
            if (($entry['answer'] ?? '') !== '' && $questions[$index]['answer'] === '') {
                $questions[$index]['answer'] = $entry['answer'];
            }
        }

        return $questions;
    }

    private function mergeTeacherCopy(array $questions, array $teacher, array &$warnings): array
    {
        if ($questions === []) {
            $warnings[] = 'No questions were detected in the question paper; the teacher copy was used as the question source.';

            return $teacher;
        }
        $used = [];
        foreach ($teacher as $position => $row) {
            $index = $this->matchIndex($questions, $row['subject'] ?: null, (int) $row['source_number'], $position, $used);
            if ($index === null) {
                $warnings[] = "Teacher-copy question {$row['source_number']} could not be matched to the question paper.";
                continue;
            }
            $used[$index] = true;
            foreach (['question', 'option_a', 'option_b', 'option_c', 'option_d', 'chapter', 'portion', 'difficulty', 'solution'] as $key) {
                if (trim((string) $questions[$index][$key]) === '' && trim((string) $row[$key]) !== '') {
                    $questions[$index][$key] = $row[$key];
                }
            }
            if ($questions[$index]['answer'] === '' && $row['answer'] !== '') {
                $questions[$index]['answer'] = $row['answer'];
            }
        }

        return $questions;
    }

    private function matchIndex(array $questions, ?string $subject, int $number, int $position, array $used): ?int
    {
        $candidates = [];
        foreach ($questions as $index => $row) {
            if (isset($used[$index]) || (int) ($row['source_number'] ?? 0) !== $number) {
                continue;
            }
            if ($subject !== null && ($row['subject'] ?? '') === $subject) {
                return $index;
            }
            $candidates[] = $index;
        }
        if (count($candidates) === 1) {
            return $candidates[0];
        }
        // Numbering resets per subject with no headings: fall back to order.
        if ($candidates !== [] && isset($questions[$position]) && !isset($used[$position])
            && in_array($position, $candidates, true)) {
            return $position;
        }

        return $candidates[0] ?? null;
    }

    private function finalizeRow(array &$row, string $track, array &$warnings): void
    {
        foreach (['question', 'option_a', 'option_b', 'option_c', 'option_d', 'solution'] as $key) {
            $row[$key] = trim(preg_replace('/\s+/', ' ', (string) $row[$key]) ?? '');
        }
        $hasOptions = collect(['a', 'b', 'c', 'd'])->contains(fn ($key) => $row['option_'.$key] !== '');
        $row['kind'] = $hasOptions || $track === 'neet' ? 'mcq' : 'numerical';
        if (!$hasOptions && $track === 'jee') {
            $warnings[] = "Question {$row['source_number']} ({$row['subject']}) has no options and was treated as numerical; verify this is intended.";
        }
        if ($row['chapter'] === '') {
            $row['chapter'] = 'PDF import — needs review';
        }
        if ($row['portion'] === '') {
            $row['portion'] = 'PDF import — needs review';
        }
        if (!in_array($row['difficulty'], ['easy', 'medium', 'hard'], true)) {
            $row['difficulty'] = 'medium';
        }
        if ($row['solution'] === '') {
            $row['solution'] = 'Solution not provided in PDF import — faculty review required.';
        }
        $row['answer'] = strtoupper(trim((string) $row['answer']));
        $row = app(MockQuestionNormalizer::class)->normalizeRow($row);
        $row = MockRichContent::buildHtml($row);
    }

    private function inferSubject(string $track, int $number): ?string
    {
        if ($track === 'neet') {
            return $number <= 45 ? 'Physics' : ($number <= 90 ? 'Chemistry' : ($number <= 180 ? 'Biology' : null));
        }

        return $number <= 25 ? 'Physics' : ($number <= 50 ? 'Chemistry' : ($number <= 75 ? 'Mathematics' : null));
    }

    private function subjectHeading(string $line): ?string
    {
        $clean = trim(preg_replace('/[^A-Za-z ]+/', ' ', $line) ?? '');
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? '');
        if (preg_match('/\A(?:section|part|subject)?\s*(physics|chemistry|mathematics|maths|math|biology|botany|zoology)(?:\s*(?:section\s*[a-z0-9]?|questions?|paper))?\z/i', $clean, $match)) {
            return self::SUBJECT_ALIASES[strtolower($match[1])];
        }

        return null;
    }

    private function looksLikeAnswerLine(string $line): bool
    {
        return (bool) preg_match('/\A(?:Q\.?\s*)?\d{1,3}\s*[-.:)]\s*\(?[A-D]\)?\s*\z/', $line);
    }

    private function isNoise(string $line): bool
    {
        return (bool) preg_match('/\A(?:page\s+\d+(?:\s+of\s+\d+)?|\d{1,3})\z/i', $line)
            || (bool) preg_match('/\A(?:section|part)\s*[- ]?[A-Z0-9]+\z/i', $line)
            || (bool) preg_match('/\Asingle correct(?: mcq)?\z/i', $line)
            || (bool) preg_match('/\A(?:instructions?|general instructions?)\b/i', $line);
    }

    private function lines(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        return array_values(array_filter(array_map(
            fn ($line) => trim(preg_replace('/[ \t]+/', ' ', $line) ?? ''),
            explode("\n", $text)
        ), fn ($line) => $line !== ''));
    }
}
