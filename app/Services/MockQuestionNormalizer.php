<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Standing exam-format rules (anytime/all time):
 * - Assertion/Reason questions always use the four fixed options below,
 *   with the answer remapped by the meaning of the old correct option.
 * - Match-the-following questions display as a List-I/List-II (or
 *   Column-I/Column-II) match with full mapping options.
 */
class MockQuestionNormalizer
{
    public const ASSERTION_REASON_OPTIONS = [
        'a' => 'Both Assertion (A) and Reason (R) are true, and Reason (R) is the correct explanation of Assertion (A).',
        'b' => 'Both Assertion (A) and Reason (R) are true, but Reason (R) is not the correct explanation of Assertion (A).',
        'c' => 'Assertion (A) is true, but Reason (R) is false.',
        'd' => 'Assertion (A) is false, but Reason (R) is true.',
    ];

    public function normalizeRow(array $row): array
    {
        if (($row['kind'] ?? 'mcq') !== 'mcq' && !empty($row['kind'])) {
            return $row;
        }
        $original = $row;
        if ($this->isAssertionReason($row)) {
            $row = $this->normalizeAssertionReason($row);
        }
        if ($this->isMatch($row)) {
            $row = $this->normalizeMatch($row);
        }
        // Clear/regenerate rich html for any plain field we changed so stale
        // *_html never shadows the normalized text (figures/tables kept).
        foreach (MockRichContent::FIELDS as $field) {
            if ((string) ($row[$field] ?? '') !== (string) ($original[$field] ?? '')) {
                $row = $this->refreshHtml($row, $original, $field);
            }
        }

        return $row;
    }

    public function isAssertionReason(array $row): bool
    {
        $stem = $this->clean((string) ($row['question'] ?? ''));
        $options = $this->clean(implode(' ', array_map(
            fn ($l) => (string) ($row['option_'.$l] ?? ''), ['a', 'b', 'c', 'd'])));
        if (str_contains($stem, 'assertion') && str_contains($stem, 'reason')) {
            return true;
        }
        if (preg_match('/\bassertion\s*\(?a\)?\b/', $stem) || preg_match('/\breason\s*\(?r\)?\b/', $stem)) {
            return str_contains($stem.$options, 'assertion') && str_contains($stem.$options, 'reason');
        }

        return str_contains($options, 'correct explanation')
            && (str_contains($options, 'assertion') || str_contains($options, 'reason'));
    }

    public function isMatch(array $row): bool
    {
        $stem = $this->clean((string) ($row['question'] ?? ''));
        if (preg_match('/\bmatch\b.*\b(list|column|following)\b/', $stem)
            || (str_contains($stem, 'list i') && str_contains($stem, 'list ii'))
            || (str_contains($stem, 'column i') && str_contains($stem, 'column ii'))) {
            return true;
        }
        // Broken mapping options with a match table in the stem.
        $options = implode(' ', array_map(fn ($l) => (string) ($row['option_'.$l] ?? ''), ['a', 'b', 'c', 'd']));

        return str_contains($stem, 'match') && (bool) preg_match('/-\s*\((?:i|ii|iii|iv|v|p|q|r|s)\)/i', $options);
    }

    /** Classify an old AR option text to fixed meaning A/B/C/D, 'X' = no fixed equivalent, null = unknown/truncated. */
    public function classifyAssertionReasonOption(string $text): ?string
    {
        $t = $this->clean($text);
        if ($t === '' || $t === '.') {
            return null;
        }
        // Both false/incorrect has no fixed equivalent (check first).
        if (preg_match('/\bboth\b.*\b(false|incorrect)\b/', $t)
            || preg_match('/\b(assertion|a)\b[^.]*\b(false|incorrect)\b[^.]*\b(reason|r)\b[^.]*\b(false|incorrect)\b/', $t)) {
            return 'X';
        }
        if (preg_match('/\bnot\s+(a\s+|the\s+)?correct explanation\b/', $t)
            || str_contains($t, 'not correct explanation')
            || preg_match('/\b(true|correct)\b[^.]*\bbut\b[^.]*\bnot\b[^.]*explanation/', $t)) {
            return 'B';
        }
        if (str_contains($t, 'correct explanation')) {
            return 'A';
        }
        // Assertion true/correct, Reason false/incorrect => C.
        if (preg_match('/\b(assertion|a)\b[^.]*\b(true|correct)\b[^.]*\b(reason|r)\b[^.]*\b(false|incorrect)\b/', $t)
            || preg_match('/\breason\b[^.]*\b(false|incorrect)\b[^.]*\bassertion\b[^.]*\b(true|correct)\b/', $t)) {
            return 'C';
        }
        // Assertion false/incorrect, Reason true/correct => D.
        if (preg_match('/\b(assertion|a)\b[^.]*\b(false|incorrect)\b[^.]*\b(reason|r)\b[^.]*\b(true|correct)\b/', $t)
            || preg_match('/\breason\b[^.]*\b(true|correct)\b[^.]*\bassertion\b[^.]*\b(false|incorrect)\b/', $t)) {
            return 'D';
        }
        // Truncated fragments.
        if (preg_match('/\bare true but\b/', $t) || preg_match('/\btrue but\b.*\bnot\b/', $t)) {
            return 'B';
        }
        if (preg_match('/\bare true and\b/', $t)) {
            return 'A';
        }
        if (preg_match('/\A(assertion|a)\b[^.]*\b(false|incorrect)\b/', $t)) {
            return 'D';
        }
        if (preg_match('/\A(reason|r)\b[^.]*\b(false|incorrect)\b/', $t)) {
            return 'C';
        }
        if (preg_match('/\bis false but\b/', $t)) {
            return null; // subject truncated away; elimination may resolve
        }

        return null;
    }

    private function normalizeAssertionReason(array $row): array
    {
        $row['question'] = $this->stripEmbeddedAssertionOptions((string) ($row['question'] ?? ''));
        $meanings = [];
        foreach (['a', 'b', 'c', 'd'] as $letter) {
            $meanings[$letter] = $this->classifyAssertionReasonOption((string) ($row['option_'.$letter] ?? ''));
        }
        // Elimination: exactly one unknown and the other three are distinct
        // fixed meanings => the unknown is the missing meaning.
        $unknown = array_keys(array_filter($meanings, fn ($m) => $m === null));
        $known = array_values(array_filter($meanings, fn ($m) => $m !== null && $m !== 'X'));
        if (count($unknown) === 1 && count($known) === 3 && count(array_unique($known)) === 3) {
            $meanings[$unknown[0]] = array_values(array_diff(['A', 'B', 'C', 'D'], $known))[0];
        }

        $oldAnswer = strtolower(trim((string) ($row['answer'] ?? '')));
        $meaning = $meanings[$oldAnswer] ?? null;
        foreach (self::ASSERTION_REASON_OPTIONS as $letter => $text) {
            $row['option_'.$letter] = $text;
        }
        if ($meaning !== null && $meaning !== 'X') {
            $row['answer'] = $meaning;
            unset($row['_normalization_error']);
            if (strtoupper($oldAnswer) !== $meaning && !empty($row['solution'])) {
                $row['solution'] = $this->updateSolutionLetter((string) $row['solution'], $meaning);
            }
        } elseif (!in_array(strtoupper($oldAnswer), ['A', 'B', 'C', 'D'], true)
            || $meaning === 'X' || $meaning === null) {
            // Never silently change an unmappable answer; flag for faculty.
            $row['_normalization_error'] = 'Assertion/Reason answer could not be remapped by meaning '
                .'(old correct option was blank, truncated or “both false/incorrect”); faculty must verify the answer.';
        }

        return $row;
    }

    private function stripEmbeddedAssertionOptions(string $stem): string
    {
        // Remove a trailing (a)...(b)...(c)...(d)... AR option block from stem.
        if (preg_match('/\(\s*a\s*\)\s*(?:both|assertion).*\(\s*b\s*\).*\(\s*c\s*\).*\(\s*d\s*\)/is', $stem, $m, PREG_OFFSET_CAPTURE)) {
            $before = trim(substr($stem, 0, $m[0][1]));
            if (str_contains($this->clean($before), 'assertion')) {
                return $before;
            }
        }
        $lines = preg_split('/\R/', $stem) ?: [];
        $kept = [];
        foreach ($lines as $line) {
            if (preg_match('/^\s*\(?[a-d]\)?[).]\s*(both assertion|assertion \(a\) is (true|false))/i', trim($line))) {
                continue;
            }
            $kept[] = $line;
        }

        return trim(implode("\n", $kept));
    }

    private function updateSolutionLetter(string $solution, string $newLetter): string
    {
        $lower = strtolower($newLetter);
        $updated = preg_replace('/\A(\s*)\(?[a-d]\)(?=[\s).:\-]|$)/i', '$1('.$lower.')', $solution, 1);
        if ($updated !== $solution) {
            return $updated;
        }

        return preg_replace('/\b(answer|option)\s*[:\-]?\s*\(?[a-d]\)?\b/i', '$1 ('.$lower.')', $solution, 1) ?? $solution;
    }

    private function normalizeMatch(array $row): array
    {
        $stem = (string) ($row['question'] ?? '');
        $column = (bool) preg_match('/column\s*-?\s*(i|1)\b/i', $stem);
        $heading = $column ? 'Match Column-I with Column-II.' : 'Match List-I with List-II.';
        // Normalize the heading line, preserve table/image/list body.
        $stem = preg_replace('/\A\s*match\b[^\n+|]{0,80}(?:list\s*-?\s*i{1,2}\s+with\s+list\s*-?\s*ii|column\s*-?\s*i{1,2}\s+with\s+column\s*-?\s*ii|the following|the columns|list\s*-?\s*i\b|column\s*-?\s*i\b)\.?/i', $heading, $stem, 1) ?? $stem;
        if (!str_starts_with(trim($stem), 'Match')) {
            $stem = $heading."\n".$stem;
        }

        // Repair broken options from full mapping options embedded in stem.
        $embedded = $this->extractEmbeddedMappingOptions($stem);
        $options = [];
        foreach (['a', 'b', 'c', 'd'] as $letter) {
            $options[$letter] = $this->normalizeMappingOption((string) ($row['option_'.$letter] ?? ''));
        }
        $broken = collect($options)->contains(fn ($o) => $o === null);
        if ($broken && $embedded !== null) {
            $options = $embedded;
            $broken = false;
        }
        if ($embedded !== null) {
            $stem = $this->stripEmbeddedMappingOptions($stem);
        }
        foreach ($options as $letter => $option) {
            if ($option !== null) {
                $row['option_'.$letter] = $option;
            }
        }
        if ($broken) {
            $row['_normalization_error'] = 'Match-the-following options are broken/incomplete mappings; faculty must restore the full mapping options.';
        } elseif (($row['_normalization_error'] ?? '') !== ''
            && str_contains((string) $row['_normalization_error'], 'Match-the-following')) {
            unset($row['_normalization_error']);
        }
        $row['question'] = trim($stem);

        return $row;
    }

    /** Full mapping option like (A)-(III), (B)-(II), (C)-(I), (D)-(IV); null if broken. */
    public function normalizeMappingOption(string $text): ?string
    {
        if (!preg_match_all('/\(?\s*(iv|iii|ii|i|v|[A-Da-d])\s*\)?\s*(?:-|–|—|→|->|:)\s*\(?\s*([IVXivx]+|[A-Da-dP-Sp-s]|\d+)\s*\)?/i', $text, $matches, PREG_SET_ORDER)) {
            return null;
        }
        $pairs = [];
        foreach ($matches as $match) {
            $left = preg_match('/\A(?:iv|iii|ii|i|v)\z/', $match[1]) ? $match[1] : strtoupper($match[1]);
            $rightRaw = $match[2];
            $right = preg_match('/\A[ivx]+\z/i', $rightRaw) ? strtoupper($rightRaw) : $rightRaw;
            if (isset($pairs[$left])) {
                return null;
            }
            $pairs[$left] = '('.$left.')-('.$right.')';
        }
        if (count($pairs) < 2) {
            return null;
        }
        $order = ['a'=>1,'b'=>2,'c'=>3,'d'=>4,'i'=>1,'ii'=>2,'iii'=>3,'iv'=>4,'v'=>5];
        uksort($pairs, fn ($x, $y) => ($order[strtolower($x)] ?? 99) <=> ($order[strtolower($y)] ?? 99));

        return implode(', ', $pairs);
    }

    private function extractEmbeddedMappingOptions(string $stem): ?array
    {
        $m = null;
        if (preg_match_all('/\(\s*[aA]\s*\)(?!\s*-)/', $stem, $starts, PREG_OFFSET_CAPTURE)) {
            foreach (array_reverse($starts[0]) as $start) {
                $tail = substr($stem, $start[1]);
                if (preg_match('/\A\(\s*[aA]\s*\)(?!\s*-)\s*(.+?)\(\s*[bB]\s*\)(?!\s*-)\s*(.+?)\(\s*[cC]\s*\)(?!\s*-)\s*(.+?)\(\s*[dD]\s*\)(?!\s*-)\s*(.+)\z/s', $tail, $candidate)
                    && $this->normalizeMappingOption(trim($candidate[1])) !== null) {
                    $m = $candidate;
                    break;
                }
            }
        }
        if ($m === null) {
            return null;
        }
        $options = [];
        foreach (['a' => $m[1], 'b' => $m[2], 'c' => $m[3], 'd' => $m[4]] as $letter => $text) {
            $options[$letter] = $this->normalizeMappingOption(trim($text));
            if ($options[$letter] === null) {
                return null;
            }
        }

        return $options;
    }

    private function stripEmbeddedMappingOptions(string $stem): string
    {
        $stripped = preg_replace('/\s*(?:choose[^:\n]*:\s*)?\(\s*[aA]\s*\)(?!\s*-)\s*(?:\([A-D]\)\s*-\s*\([^)]+\)[,\s]*)+\(\s*[bB]\s*\)(?!\s*-).*\z/s', '', $stem);

        return trim($stripped ?? $stem);
    }

    private function refreshHtml(array $row, array $original, string $field): array
    {
        $plain = (string) ($row[$field] ?? '');
        $oldHtml = (string) ($original[$field.'_html'] ?? '');
        unset($row[$field.'_html']);
        if (str_contains($plain, '[[') || str_contains($plain, '|')) {
            $built = MockRichContent::buildHtml([$field => $plain]);
            $row[$field] = $built[$field];
            if (!empty($built[$field.'_html'])) {
                $row[$field.'_html'] = $built[$field.'_html'];
            }
        } elseif ((str_contains($plain, '[Image]') || str_contains($plain, '[Table]'))
            && (str_contains($oldHtml, '<img') || str_contains($oldHtml, '<table'))) {
            preg_match_all('/<img[^>]*>|<table.*?<\/table>/is', $oldHtml, $found);
            $figures = $found[0];
            $html = '';
            foreach (preg_split('/(\[Image\]|\[Table\])/', $plain, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [] as $part) {
                $html .= ($part === '[Image]' || $part === '[Table]')
                    ? (array_shift($figures) ?? '')
                    : nl2br(htmlspecialchars(MockRichContent::normalizeMath($part), ENT_QUOTES, 'UTF-8'));
            }
            $row[$field.'_html'] = MockRichContent::sanitize(trim($html));
        }

        return $row;
    }

    /**
     * Normalize a tenant's bank rows, published mocks and imports in place.
     * Attempts are never touched; counts of attempts on changed mocks are
     * reported because answer remapping affects future scoring.
     */
    public function normalizeTenant(int $tenantId, bool $dryRun = false): array
    {
        $report = ['dry_run' => $dryRun, 'tracks' => []];
        $work = function () use ($tenantId, $dryRun, &$report) {
            foreach (['jee', 'neet'] as $track) {
                $stats = ['bank_changed' => 0, 'mocks' => [], 'imports_changed' => 0,
                    'attempts_on_changed_mocks' => 0, 'errors' => 0];
                foreach (DB::table($track.'_questions')->where('tenant_id', $tenantId)->get() as $record) {
                    $row = json_decode($record->content, true) ?: [];
                    $normalized = $this->normalizeRow($row);
                    if (!empty($normalized['_normalization_error'])) $stats['errors']++;
                    if ($normalized !== $row) {
                        $stats['bank_changed']++;
                        if (!$dryRun) {
                            DB::table($track.'_questions')->where('id', $record->id)->update([
                                'subject' => $normalized['subject'] ?? $record->subject,
                                'kind' => $normalized['kind'] ?? $record->kind,
                                'fingerprint' => MockQuestionEditor::fingerprint($normalized),
                                'content' => json_encode($normalized, JSON_THROW_ON_ERROR),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
                foreach (DB::table($track.'_mocks')->where('tenant_id', $tenantId)->get() as $mock) {
                    $questions = json_decode($mock->questions, true) ?: [];
                    $normalized = array_map(fn ($row) => $this->normalizeRow(is_array($row) ? $row : []), $questions);
                    $changed = 0;
                    foreach ($normalized as $i => $row) {
                        if ($row !== $questions[$i]) $changed++;
                        if (!empty($row['_normalization_error'])) $stats['errors']++;
                    }
                    if ($changed > 0) {
                        $attempts = DB::table($track.'_attempts')
                            ->where($track.'_mock_id', $mock->id)->count();
                        $stats['mocks'][] = ['id' => (int) $mock->id, 'title' => $mock->title,
                            'changed' => $changed, 'attempts' => $attempts];
                        $stats['attempts_on_changed_mocks'] += $attempts;
                        if (!$dryRun) {
                            DB::table($track.'_mocks')->where('id', $mock->id)->update([
                                'questions' => json_encode($normalized, JSON_THROW_ON_ERROR),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
                foreach (DB::table('mock_pdf_imports')->where('tenant_id', $tenantId)
                    ->where('track', $track)->get() as $import) {
                    $questions = json_decode($import->questions, true) ?: [];
                    $normalized = array_map(fn ($row) => $this->normalizeRow(is_array($row) ? $row : []), $questions);
                    if ($normalized !== $questions) {
                        $stats['imports_changed']++;
                        if (!$dryRun) {
                            $reportData = app(MockPdfImportParser::class)->validate($track, $normalized);
                            DB::table('mock_pdf_imports')->where('id', $import->id)->update([
                                'questions' => json_encode($normalized, JSON_THROW_ON_ERROR),
                                'report' => json_encode($reportData, JSON_THROW_ON_ERROR),
                                'status' => $import->status === 'published' ? 'published'
                                    : ($reportData['publishable'] ? 'preview' : 'needs_correction'),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
                $report['tracks'][$track] = $stats;
            }
        };
        if ($dryRun) {
            $work();
        } else {
            DB::transaction($work, 3);
        }

        return $report;
    }

    private function clean(string $text): string
    {
        $text = str_replace(['\\(', '\\)', '\\[', '\\]', '$', '*'], ' ', $text);
        $text = preg_replace('/[^a-z0-9()]+/i', ' ', mb_strtolower($text)) ?? '';

        return trim(preg_replace('/\s+/', ' ', $text) ?? '');
    }
}
