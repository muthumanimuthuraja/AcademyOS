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
        $track = in_array(strtolower($track), ['neet', 'prime'], true) ? strtolower($track) : 'jee';
        $errors = [];
        $subjects = $track === 'neet' ? ['Physics', 'Chemistry', 'Biology']
            : ($track === 'prime' ? ['Mathematics', 'Physics', 'Chemistry', 'Biology']
            : ['Physics', 'Chemistry', 'Mathematics']);
        $subject = trim((string) ($row['subject'] ?? ''));
        $kind = trim((string) ($row['kind'] ?? ''));

        if (!in_array($subject, $subjects, true)) {
            $errors[] = 'Subject is missing or invalid for '.strtoupper($track).'.';
        }
        if (!in_array($kind, ['mcq', 'numerical'], true)) {
            $errors[] = 'Question type (kind) is missing or invalid.';
        }
        if (in_array($track, ['neet', 'prime'], true) && $kind === 'numerical') {
            $errors[] = strtoupper($track).' questions must be multiple-choice.';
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
            // Case matters for short letter-only options (genotypes aa vs AA).
            $normalized = array_map(function ($value) {
                $clean = preg_replace('/\s+/', ' ', trim($value, " \t\n\r\0\x0B."));

                return preg_match('/\A[A-Za-z]{1,6}\z/', $clean) || str_contains($clean, '$') || str_contains($clean, '\\(')
                    || preg_match('/\A(?:[A-Z][a-z]+ [A-Z]?[a-z]+|[a-z]+ [a-z]+|[A-Z]+ [A-Z]+)\z/', $clean)
                    ? $clean : mb_strtolower($clean);
            }, $present);
            if (count($normalized) !== count(array_unique($normalized))) {
                $errors[] = 'Two or more options are identical (duplicate options).';
            }
            if (!in_array(strtoupper(trim((string) ($row['answer'] ?? ''))), ['A', 'B', 'C', 'D'], true)) {
                $errors[] = 'Answer key is missing or not one of A-D.';
            }
        } elseif ($kind === 'numerical') {
            if (!preg_match('/\A-?\d{1,9}(?:\.\d{1,6})?\z/D', trim((string) ($row['answer'] ?? '')))) {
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
            // Display-breaking pandoc artifacts (raw backslash shown to
            // students): stray "\ " line-breaks, \' quotes, \- dashes,
            // blank-fill \$, \text{~...~} tildes, raw ASCII grid tables.
            $outsideMath = preg_replace('/\\\\\(.*?\\\\\)|\\\\\[.*?\\\\\]|\$\$.*?\$\$|\$[^$]+?\$/s', ' ', $value) ?? $value;
            $outsideMath = preg_replace('/\[\[(?:IMAGE|image|table):[^\]]+\]\]/', ' ', $outsideMath) ?? $outsideMath;
            if (preg_match('/\\\\(?=[\s\'"<>+\-_%&#\[\](){}.,;:!?])/', $outsideMath)) {
                $errors[] = $label.' contains a stray backslash artifact outside math (shown raw to students); clean the text.';
            }
            if (str_contains($value, '\\text{~') || str_contains($value, '~}')) {
                $errors[] = $label.' contains \\text{~...~} tilde artifacts inside math.';
            }
            if (preg_match('/\+[-=]{3,}\+/', $value) && !str_contains($html, '<table')) {
                $errors[] = $label.' contains a raw ASCII grid table that does not render as a table.';
            }
            if (preg_match('/\+[-=]{3,}\+/', $html)) {
                $errors[] = $label.' rendered content contains a raw ASCII grid table (stale html); rebuild it from the text.';
            }
            if (str_contains($html, '$$')) {
                $errors[] = $label.' rendered content contains literal $$ (stale html); rebuild it from the text.';
            }
            if (MockRichContent::hasKatexFragments($value)) {
                $errors[] = $label.' contains KaTeX-breaking fragments (\\mspace spacing command, stray # inside math, or nested \\( \\[ delimiters, shown as red error text); clean the formula.';
            }
            if (MockRichContent::hasKatexFragments($html)) {
                $errors[] = $label.' rendered content contains KaTeX-breaking fragments (\\mspace, stray # in math, or nested delimiters, stale html); rebuild it from the text.';
            }
            if (MockRichContent::hasPipeArtifacts($value)) {
                $errors[] = $label.' contains stray pipe artifacts (| | | / trailing | outside math and tables, shown raw to students); clean the text.';
            }
            if (MockRichContent::hasPipeArtifacts($html)) {
                $errors[] = $label.' rendered content contains stray pipe artifacts (| | | before the table, stale html); rebuild it from the text.';
            }
            if (MockRichContent::hasInlineStatementLabels($value)) {
                $errors[] = $label.' has Assertion/Reason/statement labels inline; each must start on a new line.';
            }
            if (MockRichContent::hasInlineStatementLabels($html)) {
                $errors[] = $label.' rendered content has Assertion/Reason/statement labels inline (stale html); rebuild it from the text.';
            }
            if (str_starts_with($field, 'option_')
                && (preg_match('/\+[-=]{3,}\+/', $value) || preg_match('/^\s*\|/m', $value))) {
                $errors[] = $label.' contains raw ASCII grid-table fragments instead of clean option text; restore the option from the source.';
            }
            if (str_contains($html, '[Image]') || str_contains($html, '[Table]')) {
                $errors[] = $label.' rendered content contains a literal [Image]/[Table] placeholder (figure dropped on rebuild); restore the figure.';
            }
            if (preg_match('/\b(?:TODO|TBD|XXX|Lorem ipsum|placeholder|Solution not provided|Answer not provided)\b/i', $value)) {
                $errors[] = $label.' contains suspicious placeholder text.';
            }
            if (preg_match_all('/<img[^>]+src="([^"]+)"/i', $html, $matches)) {
                foreach ($matches[1] as $src) {
                    if (preg_match('#\A/mock-assets/(gt01|gt02|gt03|gt04|gt05|gt06|gt07|gt08|gt09|gt10|gt11|gt12|gt13|gt14|gt15|gt16|gt17|fpot1|fpot2)/(jee|neet)/([A-Za-z0-9_.-]+)(?:\?v=\d+)?\z#', $src, $asset)) {
                        // Bundled GT figure must exist on disk, otherwise
                        // students see a broken-image error (GT-11 shipped
                        // 18 referenced figures that were never copied).
                        $path = resource_path('question-banks/'.$asset[1].'/media/'.$asset[2].'/'.$asset[3]);
                        if (!is_file($path) || filesize($path) === 0) {
                            $errors[] = $label.' figure file is missing from the bundled media: '.$src;
                        }
                    } elseif (!preg_match('#\A/mock-assets/\d+/[0-9a-f-]{36}/[A-Za-z0-9_.-]+\z#i', $src)) {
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
            // Match options are NOT fixed: keep exactly as given. Only flag
            // broken/truncated mapping options (e.g. "-(III),").
            foreach (['a', 'b', 'c', 'd'] as $letter) {
                $option = trim((string) ($row['option_'.$letter] ?? ''));
                if (preg_match('/\A-\s*\(/', $option)
                    || ($option !== '' && $normalizer->normalizeMappingOption($option) === null
                        && preg_match('/\(\s*[A-D]\s*\)\s*-|-\s*\(\s*(?:iv|iii|ii|i|v|[p-s])\s*\)/i', $option))) {
                    $errors[] = 'Match-the-following option '.strtoupper($letter)
                        .' is a broken/incomplete mapping; restore the full mapping option from the source.';
                }
            }
            $stem = (string) ($row['question'] ?? '');
            $html = (string) ($row['question_html'] ?? '');
            $imageOnly = (str_contains($stem, '[Image]') || preg_match('/\[\[(?:IMAGE|image):/', $stem))
                && str_contains($html, '<img');
            // Figure holds both lists and spans the two columns under
            // List-I/List-II headers: display is correct even when the
            // plain stem kept table-ish text around the figure.
            $figureTable = str_contains($html, 'class="match-table"')
                && str_contains($html, '<img')
                && preg_match('/colspan\s*=\s*"?2"?/', $html)
                && preg_match('/list\s*-?\s*ii/i', strip_tags($html));
            $twoColumn = (bool) preg_match('/^\|\s*(list|column)\s*-?\s*i\s*\|\s*(list|column)\s*-?\s*ii\s*\|\s*$/im', $stem)
                && (bool) preg_match('/^\|---\|---\|\s*$/m', $stem)
                && preg_match_all('/^\|\s*\(?(?:[A-D]|iv|iii|ii|i|v)\)?[.)]?\s+[^|]+\|[^|]+\|\s*$/im', $stem) >= 2
                && str_contains($html, 'class="match-table"');
            $degradedTable = str_contains($html, 'class="match-table"')
                && str_contains($html, '<img')
                && preg_match('/<t[dh][^>]*>(?:\s|&nbsp;|<br\s*\/?>|<\/?p>)*<\/t[dh]>/i', $html)
                && !preg_match('/colspan\s*=\s*"?2"?/', $html);
            if ($degradedTable || (!$imageOnly && !$figureTable && !$twoColumn)) {
                $errors[] = 'Match-the-following question is not in List-I/List-II two-column table form '
                    .'(LIST-I one column, LIST-II another column, table boxes).';
            }
            // Table completeness: no blank cells, and as many rows as
            // the mapping options have pairs (a dropped D row or a
            // scrambled 2-row table must not pass silently).
            if (!$imageOnly && !$figureTable && str_contains($html, 'class="match-table"')
                && preg_match_all('/<t[dh][^>]*>(.*?)<\/t[dh]>/is', $html, $cells)) {
                foreach ($cells[1] as $cell) {
                    if (trim(strip_tags($cell)) === '' && !str_contains($cell, '<img')) {
                        $errors[] = 'Match-the-following table has a blank cell; a List-I/List-II entry is missing.';
                        break;
                    }
                }
                $expected = 0;
                foreach (['a', 'b', 'c', 'd'] as $letter) {
                    $mapping = $normalizer->normalizeMappingOption((string) ($row['option_'.$letter] ?? ''));
                    if ($mapping !== null) {
                        $expected = max($expected, substr_count($mapping, ',') + 1);
                    }
                }
                $bodyRows = preg_match_all('/<tr\b/i', $html) - (str_contains($html, '<th') ? 1 : 0);
                if ($expected >= 2 && $bodyRows < $expected) {
                    $errors[] = 'Match-the-following table has '.$bodyRows.' rows but the options map '
                        .$expected.' pairs; table entries are missing.';
                }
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
