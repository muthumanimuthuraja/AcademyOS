<?php

namespace App\Services;

/**
 * Per-question error detection for the faculty question editor.
 * Returns exact, faculty-readable reasons; an empty array means no
 * detected error (not a guarantee the question is correct).
 */
class MockQuestionValidator
{
    public function errors(array $row, string $track): array
    {
        $track = strtolower($track) === 'neet' ? 'neet' : 'jee';
        $errors = [];
        $subjects = $track === 'neet'
            ? ['Physics', 'Chemistry', 'Biology']
            : ['Physics', 'Chemistry', 'Mathematics'];
        $subject = trim((string) ($row['subject'] ?? ''));
        $kind = trim((string) ($row['kind'] ?? ''));

        if (!in_array($subject, $subjects, true)) {
            $errors[] = 'Subject is missing or invalid for '.strtoupper($track).'.';
        }
        if (!in_array($kind, ['mcq', 'numerical'], true)) {
            $errors[] = 'Question type (kind) is missing or invalid.';
        }
        if ($track === 'neet' && $kind === 'numerical') {
            $errors[] = 'NEET questions must be multiple-choice.';
        }

        foreach (['question' => 'Question text', 'solution' => 'Solution'] as $field => $label) {
            $value = trim((string) ($row[$field] ?? ''));
            $html = trim(strip_tags((string) ($row[$field.'_html'] ?? '')));
            if ($value === '' && $html === '') {
                $errors[] = $label.' is missing/blank.';
            }
        }
        if (str_starts_with(trim((string) ($row['solution'] ?? '')), 'Solution not provided')) {
            $errors[] = 'Solution is a placeholder, not a worked solution.';
        }

        if ($kind === 'mcq') {
            $options = [];
            foreach (['a', 'b', 'c', 'd'] as $letter) {
                $plain = trim((string) ($row['option_'.$letter] ?? ''));
                $html = trim((string) ($row['option_'.$letter.'_html'] ?? ''));
                $options[$letter] = $plain !== '' ? $plain : trim(strip_tags($html));
                if (preg_match_all('/<img[^>]+src="([^"]+)"/i', $html, $imgs)) {
                    // Image options share the [Image] placeholder text; the
                    // asset path is what makes them distinct.
                    $options[$letter] .= ' '.implode(' ', $imgs[1]);
                }
                if ($options[$letter] === '' && !str_contains($html, '<img')) {
                    $errors[] = 'Option '.strtoupper($letter).' is missing/blank.';
                }
            }
            $present = array_filter($options, fn ($value) => $value !== '');
            $normalized = array_map(fn ($value) => mb_strtolower(preg_replace('/\s+/', ' ', trim($value, " \t\n\r\0\x0B."))), $present);
            if (count($normalized) !== count(array_unique($normalized))) {
                $errors[] = 'Two or more options are identical (duplicate options).';
            }
            if (!in_array(strtoupper(trim((string) ($row['answer'] ?? ''))), ['A', 'B', 'C', 'D'], true)) {
                $errors[] = 'Answer key is missing or not one of A-D.';
            }
        } elseif ($kind === 'numerical') {
            if (!preg_match('/\A-?\d{1,9}\z/D', trim((string) ($row['answer'] ?? '')))) {
                $errors[] = 'Numerical answer is missing or not an integer.';
            }
        }

        foreach (MockRichContent::FIELDS as $field) {
            $label = $field === 'question' ? 'Question' : ucwords(str_replace('_', ' ', $field));
            $value = (string) ($row[$field] ?? '');
            $html = (string) ($row[$field.'_html'] ?? '');
            foreach ($this->latexErrors($value) as $reason) {
                $errors[] = $label.': '.$reason;
            }
            if (str_contains($value, '�') || str_contains($html, '�')) {
                $errors[] = $label.' contains replacement characters (broken formula/symbol extraction).';
            }
            if (preg_match('/\[\[(?:IMAGE|image|table):[^\]]*\]\]/', $value)
                || preg_match('/\[\[(?:IMAGE|image|table):/', $value)) {
                $errors[] = $label.' still contains an unresolved image/table placeholder token.';
            }
            if ((str_contains($value, '[Image]') || str_contains($value, '[Table]'))
                && !str_contains($html, '<img') && !str_contains($html, '<table')) {
                $errors[] = $label.' references an image/table that is missing from the rendered content.';
            }
            if (preg_match('/\b(?:TODO|TBD|XXX|Lorem ipsum|placeholder|Solution not provided|Answer not provided)\b/i', $value)) {
                $errors[] = $label.' contains suspicious placeholder text.';
            }
            if (preg_match_all('/<img[^>]+src="([^"]+)"/i', $html, $matches)) {
                foreach ($matches[1] as $src) {
                    if (!preg_match('#\A/mock-assets/(?:gt09|gt10)/(?:jee|neet)/[A-Za-z0-9_.-]+\z#', $src)
                        && !preg_match('#\A/mock-assets/\d+/[0-9a-f-]{36}/[A-Za-z0-9_.-]+\z#i', $src)) {
                        $errors[] = $label.' has an image with an unknown/broken asset path: '.$src;
                    }
                }
            }
        }

        // Standing format rules: fixed Assertion/Reason options, logical match display.
        $normalizer = app(MockQuestionNormalizer::class);
        if (!empty($row['_normalization_error'])) {
            $errors[] = (string) $row['_normalization_error'];
        }
        if ($kind === 'mcq' && $normalizer->isAssertionReason($row)) {
            foreach (MockQuestionNormalizer::ASSERTION_REASON_OPTIONS as $letter => $fixed) {
                if (trim((string) ($row['option_'.$letter] ?? '')) !== $fixed) {
                    $errors[] = 'Assertion/Reason options must be the fixed A/B/C/D options; option '
                        .strtoupper($letter).' differs.';
                    break;
                }
            }
        }
        if ($kind === 'mcq' && $normalizer->isMatch($row)) {
            foreach (['a', 'b', 'c', 'd'] as $letter) {
                if ($normalizer->normalizeMappingOption((string) ($row['option_'.$letter] ?? '')) === null) {
                    $errors[] = 'Match-the-following option '.strtoupper($letter)
                        .' is a broken/incomplete mapping; show the full (A)-(I), (B)-(II) style mapping.';
                }
            }
            $stem = (string) ($row['question'] ?? '');
            $html = (string) ($row['question_html'] ?? '');
            $hasStructure = str_contains($html, '<table') || str_contains($html, '<img')
                || str_contains($stem, '[Table]') || str_contains($stem, '[Image]')
                || preg_match('/\(A\).*\(I\)/s', $stem)
                || preg_match('/list\s*-?\s*i\b.*list\s*-?\s*ii\b/is', $stem) && preg_match('/\([A-D]\)/', $stem);
            if (!$hasStructure) {
                $errors[] = 'Match-the-following question has no List-I/List-II table, image or list structure to match.';
            }
        }

        return array_values(array_unique($errors));
    }

    /** Paper-level count/distribution errors for a mock or import. */
    public function paperErrors(array $questions, string $track): array
    {
        $report = app(MockPdfImportParser::class)->validate($track, $questions);
        $distribution = array_filter($report['errors'], fn ($error) => str_contains($error, 'distribution')
            || str_contains($error, 'No numbered questions'));

        return array_values($distribution);
    }

    private function latexErrors(string $value): array
    {
        $errors = [];
        if (substr_count($value, '\\(') !== substr_count($value, '\\)')) {
            $errors[] = 'unbalanced inline LaTeX delimiters \\( ... \\).';
        }
        if (substr_count($value, '\\[') !== substr_count($value, '\\]')) {
            $errors[] = 'unbalanced display LaTeX delimiters \\[ ... \\].';
        }
        $withoutDisplay = str_replace('$$', '', $value);
        if (substr_count($value, '$$') % 2 !== 0) {
            $errors[] = 'unbalanced $$ display-math delimiters.';
        } elseif (substr_count($withoutDisplay, '$') % 2 !== 0) {
            $errors[] = 'unbalanced $ inline-math delimiters.';
        }
        // Brace balance inside math segments (escaped braces ignored).
        if (preg_match_all('/\\\\\((.*?)\\\\\)|\\\\\[(.*?)\\\\\]|\$\$(.*?)\$\$|\$([^$\n]+?)\$/s', $value, $segments)) {
            foreach ($segments[0] as $segment) {
                $clean = str_replace(['\\{', '\\}'], '', $segment);
                if (substr_count($clean, '{') !== substr_count($clean, '}')) {
                    $errors[] = 'unbalanced braces inside a LaTeX formula.';
                    break;
                }
            }
        }

        return $errors;
    }
}
