<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Standing exam-format rules (anytime/all time):
 * - Assertion/Reason questions always use the four fixed options below,
 *   with the answer remapped by the meaning of the old correct option.
 * - Integer/numerical answers are always the nearest integer
 *   (roundoff, half up), for every paper, before and hereafter
 *   (Muthu rule 2026-12-22). Decimal answers are rounded on
 *   import/publish/edit; live papers via mock:round-integer-answers.
 * - Match-the-following questions display as table boxes: LIST-I in one
 *   column, LIST-II in another. Their options are NOT fixed: keep exactly
 *   the options given in the question (only repair broken/truncated
 *   mapping options from the source stem; never reorder or remap).
 */
class MockQuestionNormalizer
{
    public const ASSERTION_REASON_OPTIONS = [
        'a' => 'Both Assertion (A) and Reason (R) are true, and Reason (R) is the correct explanation of Assertion (A).',
        'b' => 'Both Assertion (A) and Reason (R) are true, but Reason (R) is not the correct explanation of Assertion (A).',
        'c' => 'Assertion (A) is true, but Reason (R) is false.',
        'd' => 'Assertion (A) is false, but Reason (R) is true.',
    ];

    /** Pandoc line-break artifact: fields end with a stray "\" (seen in
     *  the editor at the end of questions and the first options). Strip
     *  trailing backslashes/whitespace at the very end of the text only;
     *  backslashes inside LaTeX (\\ in matrices, \$ escapes) are kept. */
    public static function stripTrailingBackslashes(string $text): string
    {
        $stripped = preg_replace('/(?:\\\\[ \t]*)+$/', '', rtrim($text)) ?? $text;

        return rtrim($stripped);
    }

    /** Strip trailing-backslash artifacts from the six text fields of a
     *  row (stored text, so editor/console/results/PDF all agree) and
     *  refresh *_html for changed fields. Returns [row, changedFields]. */
    public function cleanTrailingBackslashesRow(array $row): array
    {
        $original = $row;
        $changed = 0;
        foreach (MockRichContent::FIELDS as $field) {
            if (!isset($row[$field]) || !is_string($row[$field])) {
                continue;
            }
            $cleaned = self::stripTrailingBackslashes($row[$field]);
            if ($cleaned !== $row[$field]) {
                $row[$field] = $cleaned;
                $changed++;
                if ($field === 'question'
                    && str_contains((string) ($original['question_html'] ?? ''), 'class="match-table"')) {
                    // Never rebuild (and degrade) a boxed match table for a
                    // trailing artifact; strip it from the html tail only.
                    $row['question_html'] = preg_replace('/\\\\(\s*(?:<\/[a-z]+>\s*)*)$/i', '$1',
                        (string) $original['question_html']) ?? $original['question_html'];
                } else {
                    $row = $this->refreshHtml($row, $original, $field);
                }
            }
        }

        return [$row, $changed];
    }

    /** Nearest-integer roundoff for integer/numerical answers.
     *  Returns rounded string, or null when not a decimal number. */
    public static function roundNumericalAnswer(array $row): ?string
    {
        if (($row['kind'] ?? 'mcq') === 'mcq') return null;
        $answer = trim((string) ($row['answer'] ?? ''));
        if (!preg_match('/^-?\d+\.\d+$/', $answer)) return null;
        return (string) (int) round((float) $answer);
    }

    public function normalizeRow(array $row): array
    {
        $rounded = self::roundNumericalAnswer($row);
        if ($rounded !== null) $row['answer'] = $rounded;
        $original = $row;
        [$row] = $this->cleanTrailingBackslashesRow($row);
        // Clean pandoc display artifacts in stored text (stray "\ "
        // line-breaks, blank-fill \$, \text{~...~}, plain trig, entities)
        // so editor/console/results/PDF all show clean text + KaTeX.
        $isMatchRow = ($row['kind'] ?? 'mcq') === 'mcq' && $this->isMatch($row);
        foreach (MockRichContent::FIELDS as $field) {
            if (isset($row[$field]) && is_string($row[$field])) {
                // Match options stay exactly as given (no $ conversion);
                // dashed match tables keep their rules for the parser.
                $row[$field] = trim(MockRichContent::cleanDisplayArtifacts(
                    $row[$field],
                    convertDollars: !($isMatchRow && str_starts_with($field, 'option_')),
                    stripDashRules: !($isMatchRow && $field === 'question'),
                ));
            }
        }
        if (($row['kind'] ?? 'mcq') !== 'mcq' && !empty($row['kind'])) {
            foreach (MockRichContent::FIELDS as $field) {
                if ((string) ($row[$field] ?? '') !== (string) ($original[$field] ?? '')
                    || MockRichContent::htmlIsStale((string) ($row[$field] ?? ''),
                        (string) ($original[$field.'_html'] ?? $row[$field.'_html'] ?? ''))) {
                    $row = $this->refreshHtml($row, $original, $field);
                }
            }

            return $row;
        }
        if ($this->isAssertionReason($row)) {
            $row = $this->normalizeAssertionReason($row);
        }
        if ($this->isMatch($row)) {
            $row = $this->normalizeMatch($row);
        }
        // Clear/regenerate rich html for any plain field we changed so stale
        // *_html never shadows the normalized text (figures/tables kept).
        foreach (MockRichContent::FIELDS as $field) {
            if ($field === 'question' && $this->isMatch($row)) {
                continue; // match table html is built by normalizeMatch()
            }
            if ((string) ($row[$field] ?? '') !== (string) ($original[$field] ?? '')
                || MockRichContent::htmlIsStale((string) ($row[$field] ?? ''),
                    (string) ($original[$field.'_html'] ?? $row[$field.'_html'] ?? ''))) {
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
        if ($meaning === null || $meaning === 'X') {
            // Correct option has no fixed equivalent ("both false") or is
            // unclassifiable: keep the original options exactly so the
            // stored answer letter keeps its meaning; flag for faculty.
            $row['_normalization_error'] = 'Assertion/Reason answer could not be remapped by meaning '
                .'(old correct option was blank, truncated or “both false/incorrect”); faculty must verify the answer.';

            return $row;
        }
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
        $oldHtml = (string) ($row['question_html'] ?? '');
        $stem = $this->restoreImageTokens($stem, $oldHtml);
        $column = (bool) preg_match('/column\s*-?\s*(i|1)\b/i', $stem.' '.strip_tags($oldHtml));
        $leftHead = $column ? 'Column-I' : 'List-I';
        $rightHead = $column ? 'Column-II' : 'List-II';
        $heading = 'Match '.$leftHead.' with '.$rightHead.'.';

        // Options are NOT fixed: keep exactly as given. Only repair
        // broken/truncated mapping options from the source stem.
        $embedded = $this->extractEmbeddedMappingOptions($stem);
        $broken = false;
        foreach (['a', 'b', 'c', 'd'] as $letter) {
            $option = trim((string) ($row['option_'.$letter] ?? ''));
            // Truncated mapping ("-(iii), B-(iv), ...") still parses its
            // remaining pairs, so check the truncation explicitly.
            if (preg_match('/\A-\s*\(/', $option)
                || $this->normalizeMappingOption($option) === null) {
                $broken = true;
            }
        }
        if ($broken && $embedded !== null) {
            foreach ($embedded as $letter => $option) {
                $row['option_'.$letter] = $option;
            }
            $broken = false;
        }
        if ($embedded !== null) {
            $stem = $this->stripEmbeddedMappingOptions($stem);
        }
        if ($broken) {
            $row['_normalization_error'] = 'Match-the-following options are broken/incomplete mappings; faculty must restore the full mapping options from the source.';
        } elseif (str_contains((string) ($row['_normalization_error'] ?? ''), 'Match-the-following')) {
            unset($row['_normalization_error']);
        }

        // Already boxed (e.g. image-only Q30 whose plain stem still holds
        // the collapsed grid with [Image] cells): never degrade the
        // rendered table by re-parsing placeholder cells.
        $degradedTable = str_contains($oldHtml, '<img')
            && (bool) preg_match('/<t[dh][^>]*>(?:\s|&nbsp;|<br\s*\/?>|<\/?p>)*<\/t[dh]>/i', $oldHtml)
            && !preg_match('/colspan\s*=\s*"?2"?/', $oldHtml);
        if (!$broken && !$degradedTable && str_contains($oldHtml, 'class="match-table"')
            && !MockRichContent::hasPipeArtifacts($stem)
            && !MockRichContent::hasPipeArtifacts($oldHtml)
            && (str_contains($stem, '[Image]')
                || preg_match('/^\|\s*(list|column)\s*-?\s*i\s*\|/im', $stem))) {
            if ($embedded !== null) {
                $row['question'] = trim(preg_replace('/\[\[(?:IMAGE|image):[^\]]+\]\]/', '[Image]', $stem) ?? $stem);
            }

            return $row;
        }

        // Image-only match stem (figure holds List-I/List-II): never let
        // the pair parser consume the image token/path as match text.
        $imageOnlyStem = (bool) preg_match('/\[\[(?:IMAGE|image):[^\]]+\]\]/', $stem)
            && !preg_match('/\+[-=]{3,}\+|^\s*\|.*\|\s*$/m', $stem);
        $parsed = (str_contains($stem, '[Table]') || $imageOnlyStem) ? null : $this->parseMatchPairs($stem);
        $hasFigure = str_contains($stem, '[Image]')
            || (bool) preg_match('/\[\[(?:IMAGE|image):/', $stem)
            || str_contains($oldHtml, '<img');
        if ($parsed !== null && $hasFigure && collect($parsed[0])->contains(
            fn ($pair) => trim(preg_replace('/^\([^)]*\)\s*/', '', $pair[1]) ?? '') === ''
                || str_contains($pair[1], '[Image]'))) {
            $parsed = null; // blank LIST-II: figure holds the lists
        }
        if ($parsed === null && $oldHtml !== '') {
            // Live rows: plain stem may only carry a [Table] placeholder
            // while question_html holds the rendered/ASCII table.
            $parsed = $this->parseMatchPairsFromHtml($oldHtml, $stem);
        }
        if ($parsed !== null) {
            [$pairs, $intro, $outro] = $parsed;
            $plain = $heading;
            if ($intro !== '') {
                $plain .= "\n".$intro;
            }
            $plain .= "\n| ".$leftHead.' | '.$rightHead." |\n|---|---|\n";
            $html = htmlspecialchars($heading, ENT_QUOTES, 'UTF-8');
            if ($intro !== '') {
                $html .= '<br>'.nl2br(htmlspecialchars(MockRichContent::normalizeMath($intro), ENT_QUOTES, 'UTF-8'));
            }
            $html .= '<table class="match-table"><thead><tr><th>'.$leftHead.'</th><th>'.$rightHead.'</th></tr></thead><tbody>';
            foreach ($pairs as [$left, $right]) {
                $plain .= '| '.str_replace('|', '\\|', $left).' | '.str_replace('|', '\\|', $right)." |\n";
                $html .= '<tr><td>'.MockRichContent::cellHtml($left).'</td><td>'
                    .MockRichContent::cellHtml($right).'</td></tr>';
            }
            $html .= '</tbody></table>';
            if ($outro !== '') {
                $plain .= $outro;
                $html .= nl2br(htmlspecialchars(MockRichContent::normalizeMath($outro), ENT_QUOTES, 'UTF-8'));
            }
            // Plain field keeps [Image] placeholder; html carries the figure.
            $row['question'] = trim(preg_replace('/\[\[(?:IMAGE|image):[^\]]+\]\]/', '[Image]', $plain) ?? $plain);
            $row['question_html'] = MockRichContent::sanitize($html);
            if (!$broken && str_contains((string) ($row['_normalization_error'] ?? ''), 'Match')) {
                unset($row['_normalization_error']);
            }

            return $row;
        }

        // Image-only match stem: keep the image, present under the heading.
        // Also rebuild a degraded live table (figure in one cell, LIST-II
        // blank) into the spanning-figure presentation.
        if (preg_match('/\[\[(?:IMAGE|image):[^\]]+\]\]|\[Image\]/', $stem)
            || ($degradedTable && str_contains($oldHtml, '<img'))) {
            // Strip only the heading itself; a collapsed single-line stem
            // must not lose the image token that follows it.
            $body = trim(preg_replace('/\A\s*match\s+(?:list|column)\s*-?\s*i{1,2}\s+with\s+(?:list|column)\s*-?\s*ii\.?\s*/i', '', $stem) ?? $stem);
            if ($body === trim($stem) && str_contains($stem, "\n")) {
                $body = trim(preg_replace('/\A\s*match\b[^\n]{0,80}\n/i', '', $stem) ?? $stem);
            }
            $plainBody = preg_replace('/\[\[(?:IMAGE|image):[^\]]+\]\]/', '[Image]', $body) ?? $body;
            if (str_contains($plainBody, '|')) {
                // Degraded table text around the figure (blank LIST-II):
                // plain stem is just heading + figure + outro.
                $choose = preg_match('/choose[^\n]*/i', $body, $cm) ? trim($cm[0]) : '';
                $plainBody = '[Image]'.($choose !== '' ? ' '.$choose : '');
            }
            $row['question'] = trim($heading."\n".$plainBody);
            $built = MockRichContent::buildHtml(['question' => $heading."\n".$body]);
            // Preserve EVERY figure (a match stem can carry one image
            // per List-I/List-II entry, e.g. JEE GT-07 Q36 with 8).
            $img = '';
            if (preg_match_all('/<img[^>]*>/', (string) ($built['question_html'] ?? ''), $m)) {
                $img = implode('<br>', $m[0]);
            } elseif (preg_match_all('/<img[^>]*>/', $oldHtml, $m)) {
                $img = implode('<br>', $m[0]);
            }
            $outro = preg_match('/choose[^\n]*/i', $body, $m) ? trim($m[0]) : '';
            $row['question_html'] = MockRichContent::sanitize(
                htmlspecialchars($heading, ENT_QUOTES, 'UTF-8')
                .'<table class="match-table"><thead><tr><th>'.$leftHead.'</th><th>'.$rightHead
                .'</th></tr></thead><tbody><tr><td colspan="2">'.$img.'</td></tr></tbody></table>'
                .($outro !== '' ? htmlspecialchars($outro, ENT_QUOTES, 'UTF-8') : ''));

            return $row;
        }

        // Unparseable: normalize heading only; validator flags it.
        if (!str_starts_with(trim($stem), 'Match')) {
            $stem = $heading."\n".$stem;
        }
        $row['question'] = trim($stem);

        return $row;
    }

    private function restoreImageTokens(string $stem, string $html): string
    {
        if (!str_contains($stem, '[Image]') || !preg_match_all('/<img[^>]+src="([^"]+)"/i', $html, $imgs)) {
            return $stem;
        }
        foreach ($imgs[1] as $src) {
            $stem = preg_replace('/\[Image\]/', '[[image:'.$src.']]', $stem, 1) ?? $stem;
        }

        return $stem;
    }

    /**
     * Parse match pairs from grid tables, markdown tables or inline
     * List-I/List-II text. Returns [pairs, intro, outro] or null.
     * Each pair is [leftCell, rightCell] including its label, e.g.
     * ['(A) Amylose', '(I) alpha-1,4, plant'].
     */
    public function parseMatchPairs(string $stem): ?array
    {
        // Live rows collapse newlines to spaces, turning a pandoc grid
        // into one line: "+---+---+ | (A) | text | (I) | text | ...".
        // Expand that back to a multiline grid before parsing.
        $stem = $this->expandCollapsedGrid($stem);
        $stem = $this->expandCollapsedMarkdownTable($stem);
        $outro = '';
        if (preg_match('/\n\s*(choose[^\n]*)\s*\z/i', trim($stem), $m)) {
            $outro = trim($m[1]);
        }
        $pairs = $this->pairsFromTableRows($stem);
        if ($pairs === null || count($pairs) < 2) {
            $pairs = $this->pairsFromInline($stem);
        }
        if ($pairs === null || count($pairs) < 2) {
            return null;
        }
        // Intro: meaningful text before the table/list, minus heading.
        $intro = '';
        $firstTable = preg_match('/^\s*(\+|=|\||-{3,})/m', $stem, $m, PREG_OFFSET_CAPTURE) ? $m[0][1] : null;
        $head = $firstTable !== null ? substr($stem, 0, $firstTable) : '';
        $head = preg_replace('/\A\s*match\s+(?:list\s*-?\s*i{1,2}\s+with\s+list\s*-?\s*ii|column\s*-?\s*i{1,2}\s+with\s+column\s*-?\s*ii)\.?\s*/i', '', $head) ?? $head;
        $head = preg_replace('/\A\s*match\s+the following\s*/i', '', $head) ?? $head;
        $head = preg_replace('/\s*(?:and\s+)?choose\b.*\z/is', '', $head) ?? $head;
        $head = trim(preg_replace('/\b(list|column)\s*-?\s*i{1,2}\b/i', '', $head) ?? '');
        // Collapsed stems carry the table header/separator on the intro
        // line; removing List-I/List-II left "| | |" behind (GT-11 Q101).
        $head = MockRichContent::stripPipeArtifacts($head);
        if (mb_strlen($head) >= 15) {
            $intro = trim(preg_replace('/\s+/', ' ', $head) ?? '');
        }

        return [$pairs, $intro, $outro];
    }

    /**
     * Expand a markdown match table whose newlines were collapsed to
     * spaces (import finalizeRow): "| List-I | List-II | |---|---| |
     * (A) x | (I) y | | (B) ..." back to one row per line.
     */
    private function expandCollapsedMarkdownTable(string $stem): string
    {
        if (!preg_match('/\|\s*:?-{3,}:?\s*\|\s*:?-{3,}:?\s*\|/', $stem)
            || preg_match_all('/^\s*\|/m', $stem) >= 3) {
            return $stem;
        }
        // Header row on the intro line ("...below: | Column-I | ..."):
        // break before it so the intro does not swallow the header and
        // leave "| | |" behind (NEET GT-11 Q101).
        $stem = preg_replace('/\s+(?=\|\s*(?:list|column)\s*-?\s*i\b)/i', "\n", $stem) ?? $stem;
        $stem = preg_replace('/\|\s*(?=\|\s*:?-{3,})/', "|\n", $stem) ?? $stem;
        $stem = preg_replace('/(\|\s*:?-{3,}:?\s*\|\s*:?-{3,}:?\s*\|)\s*(?=\|)/', "$1\n", $stem) ?? $stem;
        $stem = preg_replace('/\|\s+(?=\|\s*\(?(?:[A-E]|iv|iii|ii|i|v)\)?[.)]?\s)/i', "|\n", $stem) ?? $stem;
        // Outro glued to the last row ("| (D) x | (IV) y | Choose..."):
        // without the break the D row fails the table-line test and is
        // dropped from the rendered table.
        $stem = preg_replace('/\|\s+(?=(?:choose|select)\b)/i', "|\n", $stem) ?? $stem;

        return $stem;
    }

    /**
     * Expand a single-line collapsed pandoc grid back to multiline form.
     * Borders ("+---+---+") delimit logical rows; inside a block the
     * pipe-separated fragments are the original lines' cells in order,
     * with one whitespace fragment between consecutive lines, so cells
     * regroup in chunks of (columns + 1). Multiline stems pass through.
     */
    private function expandCollapsedGrid(string $stem): string
    {
        if (!str_contains($stem, '|')
            || !preg_match('/\+(?::?[-=]+:?\+)+/', $stem, $border)) {
            return $stem;
        }
        // Already multiline grid: lines start with | or +.
        if (preg_match_all('/^\s*[|+]/m', $stem) >= 3) {
            return $stem;
        }
        $columns = substr_count($border[0], '+') - 1;
        if ($columns < 2 || $columns > 6) {
            return $stem;
        }
        $blocks = preg_split('/\+(?::?[-=]+:?\+)+/', $stem) ?: [];
        $lines = [];
        foreach ($blocks as $index => $block) {
            if (!str_contains($block, '|')) {
                $text = trim($block);
                if ($text !== '') {
                    $lines[] = $text;
                }
                if ($index > 0 && $index < count($blocks) - 1) {
                    $lines[] = '+'.str_repeat('---+', $columns);
                }
                continue;
            }
            $fragments = explode('|', $block);
            // First fragment is text before the first pipe (intro on the
            // first block, whitespace after a border on later blocks).
            $lead = trim((string) array_shift($fragments));
            if ($lead !== '') {
                $lines[] = $lead;
            }
            $trailing = '';
            foreach (array_chunk($fragments, $columns + 1) as $chunk) {
                $cells = array_map('trim', array_slice($chunk, 0, $columns));
                $cells = array_pad($cells, $columns, '');
                $lines[] = '| '.implode(' | ', $cells).' |';
                // The separator fragment is normally whitespace; text
                // there is outro after the final pipe (e.g. "Choose...").
                if (isset($chunk[$columns]) && trim($chunk[$columns]) !== '') {
                    $trailing = trim($chunk[$columns]);
                }
            }
            $lines[] = '+'.str_repeat('---+', $columns);
            if ($trailing !== '') {
                $lines[] = $trailing;
            }
        }

        return implode("\n", $lines);
    }

    private function pairsFromTableRows(string $stem): ?array
    {
        $rows = [];
        $current = null;
        $isMarkdown = !preg_match('/^\s*\+[=+-]+\+\s*$/m', $stem) && (bool) preg_match('/^\s*\|\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)+\|\s*$/m', $stem);
        foreach (explode("\n", $stem) as $line) {
            $trim = trim($line);
            if (preg_match('/\A\+[=:+-]+\+\z/', $trim)) {
                if ($current !== null) {
                    $rows[] = $current;
                    $current = null;
                }
                continue;
            }
            if (!preg_match('/\A\|.*\|\z/', $trim)) {
                continue;
            }
            $cells = array_map('trim', explode('|', trim($trim, '|')));
            if ($cells && collect($cells)->every(fn ($c) => (bool) preg_match('/\A:?-+:?\z/', $c))) {
                continue;
            }
            if ($isMarkdown) {
                $rows[] = $cells;
            } elseif ($current === null) {
                $current = $cells;
            } else {
                foreach ($cells as $i => $cell) {
                    $current[$i] = trim(($current[$i] ?? '').' '.$cell);
                }
            }
        }
        if ($current !== null) {
            $rows[] = $current;
        }
        if (!$rows) {
            return null;
        }
        $pairs = $this->pairsFromRows($rows, $stem);

        return count($pairs) >= 2 ? $pairs : null;
    }

    /** Convert table cell rows (grid, markdown or HTML) to match pairs. */
    private function pairsFromRows(array $rows, string $stem = ''): array
    {
        $pairs = [];
        $rightLabels = ['I', 'II', 'III', 'IV', 'V'];
        foreach ($rows as $cells) {
            $cells = array_values($cells);
            // Skip header rows.
            $joined = implode(' ', $cells);
            if (preg_match('/\b(list|column)\s*-?\s*i{1,2}\b/i', $joined)
                && !preg_match('/\(\s*[A-E]\s*\)/', $joined)) {
                continue;
            }
            // Markdown 2-column row: |(A) x|(I) y| or |(i) x|(a) y|
            if (count($cells) === 2 && preg_match('/\A\(?\s*(?:[A-E]|iv|iii|ii|i|v)\s*\)?[.)]?\s+\S/i', $cells[0])) {
                $pairs[] = [$this->tidyCell($cells[0]), $this->tidyCell($cells[1])];
                continue;
            }
            // Find left label cell (A-D) and right label cell (roman/p-s).
            $leftIdx = null;
            $rightIdx = null;
            $rightExtra = '';
            $leftLabel = null;
            $rightLabel = null;
            foreach ($cells as $i => $cell) {
                if ($leftIdx === null && preg_match('/\A\(?\s*([A-D])\s*\)?\.?\z/', $cell, $m)) {
                    $leftIdx = $i;
                    $leftLabel = strtoupper($m[1]);
                    continue;
                }
                if ($leftIdx !== null && $rightIdx === null
                    && preg_match('/\A\(?\s*(iv|iii|ii|i|v|[p-s])\s*\)?\.?\s*(.*)\z/is', $cell, $m)
                    && (str_contains($cell, '(') || str_contains($cell, '.'))) {
                    $rightIdx = $i;
                    $rightLabel = preg_match('/\A[ivx]+\z/i', $m[1]) ? strtoupper($m[1]) : strtolower($m[1]);
                    $rightExtra = trim($m[2]);
                }
            }
            if ($leftIdx === null) {
                continue;
            }
            if ($rightIdx !== null) {
                $left = trim(implode(' ', array_slice($cells, $leftIdx + 1, $rightIdx - $leftIdx - 1)));
                $right = trim($rightExtra.' '.implode(' ', array_slice($cells, $rightIdx + 1)));
            } else {
                // No right label cell (fragmented grid): last cell is List-II.
                $rest = array_slice($cells, $leftIdx + 1);
                $right = trim((string) array_pop($rest));
                $left = trim(implode(' ', $rest));
                $rightLabel = $rightLabels[count($pairs)] ?? (string) (count($pairs) + 1);
            }
            $pairs[] = [trim('('.$leftLabel.') '.$this->tidyCell($left)),
                trim('('.$rightLabel.') '.$this->tidyCell($right))];
        }
        // Inline remainder rows outside the grid (e.g. a D row below it).
        if (count($pairs) >= 2 && count($pairs) < 4) {
            $nonTable = implode("\n", array_filter(explode("\n", $stem),
                fn ($l) => !preg_match('/^\s*(\||\+[=+-]+\+)/', $l)));
            $inline = $this->pairsFromInline($nonTable, 1) ?? [];
            foreach ($inline as $pair) {
                if (!collect($pairs)->contains(fn ($p) => str_starts_with($p[0], substr($pair[0], 0, 3)))) {
                    $pairs[] = $pair;
                }
            }
        }

        return $pairs;
    }

    /**
     * Parse match pairs from live question_html: an HTML <table>
     * (4-column A|text|I|text or 2-column), or ASCII grid / dashed
     * table text separated by <br>/<p>. Images become [[image:src]]
     * tokens and LaTeX delimiters are preserved as text.
     * Returns [pairs, intro, outro] or null.
     */
    public function parseMatchPairsFromHtml(string $html, string $stem = ''): ?array
    {
        $pairs = null;
        if (preg_match_all('/<table\b[^>]*>(.*?)<\/table>/is', $html, $tables)) {
            foreach ($tables[1] as $tableHtml) {
                $rows = [];
                if (preg_match_all('/<tr\b[^>]*>(.*?)<\/tr>/is', $tableHtml, $trs)) {
                    foreach ($trs[1] as $tr) {
                        if (!preg_match_all('/<(?:td|th)\b[^>]*>(.*?)<\/(?:td|th)>/is', $tr, $cells)) {
                            continue;
                        }
                        $row = array_map(fn ($c) => $this->htmlCellText($c), $cells[1]);
                        // Continuation row (blank label cells): merge into previous.
                        if ($rows && trim($row[0] ?? '') === ''
                            && !preg_match('/\A\(?\s*[A-D]\s*\)?[.)]?\s+\S/', trim(implode(' ', $row)))) {
                            $last = count($rows) - 1;
                            foreach ($row as $i => $cell) {
                                if ($cell !== '') {
                                    $rows[$last][$i] = trim(($rows[$last][$i] ?? '').' '.$cell);
                                }
                            }
                            continue;
                        }
                        $rows[] = $row;
                    }
                }
                $found = $this->pairsFromRows($rows);
                if (count($found) >= 2) {
                    $pairs = $found;
                    break;
                }
            }
        }
        if ($pairs === null) {
            $text = $this->htmlToText($html);
            $parsed = $this->parseMatchPairs($text);
            if ($parsed !== null) {
                return $parsed;
            }

            return null;
        }
        // Intro/outro from the plain stem around the [Table] placeholder.
        $intro = '';
        $outro = '';
        $plain = trim(preg_replace('/\[Table\]/', "\n", $stem) ?? $stem);
        if (preg_match('/(choose[^\n]*)\s*\z/i', $plain, $m)) {
            $outro = trim($m[1]);
            $plain = trim(substr($plain, 0, -strlen($m[0])));
        }
        $plain = preg_replace('/\A\s*match\b[^\n]*\n?/i', '', $plain) ?? $plain;
        $plain = trim(preg_replace('/\s+/', ' ', $plain) ?? '');
        if (mb_strlen($plain) >= 15 && !preg_match('/\b(list|column)\s*-?\s*i{1,2}\b|\bchoose\b/i', $plain)) {
            $intro = $plain;
        }

        return [$pairs, $intro, $outro];
    }

    private function htmlCellText(string $html): string
    {
        $text = preg_replace_callback('/<img\b[^>]*\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\')[^>]*>/i',
            fn ($m) => ' [[image:'.html_entity_decode($m[1] ?: $m[2], ENT_QUOTES, 'UTF-8').']] ', $html) ?? $html;
        $text = preg_replace('/<br\s*\/?>|<\/(?:p|div|li)>/i', ' ', $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');

        return trim(preg_replace('/\s+/', ' ', $text) ?? '');
    }

    private function htmlToText(string $html): string
    {
        $text = preg_replace_callback('/<img\b[^>]*\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\')[^>]*>/i',
            fn ($m) => '[[image:'.html_entity_decode($m[1] ?: $m[2], ENT_QUOTES, 'UTF-8').']]', $html) ?? $html;
        $text = preg_replace('/<\/tr\s*>/i', "\n", $text) ?? $text;
        $text = preg_replace('/<\/(?:td|th)\s*>/i', ' | ', $text) ?? $text;
        $text = preg_replace('/<br\s*\/?>|<\/(?:p|div|li|table|thead|tbody)\s*>/i', "\n", $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
        $lines = array_map(fn ($l) => trim(preg_replace('/[ \t]+/', ' ', $l) ?? ''), explode("\n", $text));

        return trim(implode("\n", array_filter($lines, fn ($l) => $l !== '')));
    }

    private function pairsFromInline(string $stem, int $min = 2): ?array
    {
        $text = preg_replace('/^\s*[-=]{3,}.*$/m', '', $stem) ?? $stem;
        // Heading is its own line only in multiline stems; in collapsed
        // single-line live stems stripping to end-of-line would erase
        // the whole question, so the patterns search past the heading.
        if (str_contains($text, "\n")) {
            $text = preg_replace('/\A\s*match\b[^\n]*\n?/i', '', $text) ?? $text;
            $text = preg_replace('/^\s*(list|column)\s*-?\s*i\b.*$/im', '', $text) ?? $text;
        }
        $patterns = [
            // Multiline: "A Psilopsida i Selaginella" per line.
            '/(?:^|\n)\s*\(?([A-D])\)?\.?\s+(.+?)\s+\(?((?:iv|iii|ii|i|v)|[p-s])\)?\.?\s+(.+?)'
                .'(?=(?:\n\s*\(?[A-D]\)?\.?\s+\S)|\n\s*choose\b|\z)/is',
            // Collapsed single line, parenthesized labels (live Q43):
            // "(A) Amylose (I) ... plant\ (B) Cellulose (II) ... animal\"
            '/\(\s*([A-D])\s*\)\s+(.+?)\s+\(\s*((?:iv|iii|ii|i|v)|[p-s])\s*\)\s+(.+?)'
                .'(?=\s*\\\\?\s*\(\s*[A-D]\s*\)\s+\S|\s*\\\\?\s*choose\b|\z)/is',
            // Collapsed, bare left label + parenthesized right (GT10 Q63):
            // "A. $$PCl_5$$ (i) Square pyramidal B. $$SF_6$$ (ii) ..."
            '/(?:^|\s)([A-D])\.\s+(.+?)\s+\(\s*((?:iv|iii|ii|i|v)|[p-s])\s*\)\s+(.+?)'
                .'(?=\s+[A-D]\.\s|\s*-{3,}|\s*choose\b|\z)/is',
            // Collapsed single line, bare labels + dashed runs (live Q91):
            // "------- A Psilopsida i Selaginella B Lycopsida ii ..."
            '/(?:^|\s)([A-D])\s+([A-Z][^()]*?)\s+((?:iv|iii|ii|i|v)|[p-s])\s+(.+?)'
                .'(?=\s+[A-D]\s+[A-Z]|\s*-{3,}|\s*choose\b|\z)/is',
        ];
        foreach ($patterns as $pattern) {
            if (!preg_match_all($pattern, $text, $matches, PREG_SET_ORDER)) {
                continue;
            }
            $pairs = [];
            foreach ($matches as $m) {
                $rightLabel = preg_match('/\A[ivx]+\z/i', $m[3]) ? strtoupper($m[3]) : strtolower($m[3]);
                $pairs[] = ['('.strtoupper($m[1]).') '.$this->tidyCell($m[2]),
                    '('.$rightLabel.') '.$this->tidyCell($m[4])];
            }
            if (count($pairs) >= $min) {
                return $pairs;
            }
        }

        return null;
    }

    private function tidyCell(string $cell): string
    {
        $cell = preg_replace('/\\\\\s*$/', '', trim($cell)) ?? $cell;
        $cell = preg_replace('/^>\s*/', '', $cell) ?? $cell;
        $cell = preg_replace('/-{3,}/', ' ', $cell) ?? $cell;
        $cell = preg_replace('/\s+/', ' ', $cell) ?? $cell;
        // Join hyphenated fragments split across grid lines: 3-Ethyl-5- methyl
        $cell = preg_replace('/(\w)-\s+(\w)/', '$1-$2', trim($cell)) ?? $cell;

        return trim($cell);
    }

    /** Full mapping option like (A)-(III), (B)-(II), (C)-(I), (D)-(IV); null if broken. */
    public function normalizeMappingOption(string $text): ?string
    {
        if (preg_match('/\A-\s*\(/', trim($text))) {
            return null; // truncated: first mapping pair was cut off
        }
        if (!preg_match_all('/\(?\s*(iv|iii|ii|i|v|[A-Ea-e])\s*\)?\s*(?:-|–|—|→|->|:)\s*\(?\s*([IVXivx]+|[A-Ea-eP-Sp-s]|\d+)\s*\)?/i', $text, $matches, PREG_SET_ORDER)) {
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
        $order = ['a'=>1,'b'=>2,'c'=>3,'d'=>4,'e'=>5,'i'=>1,'ii'=>2,'iii'=>3,'iv'=>4,'v'=>5];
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
        // Live Q43: "Choose ... below :\ (a) (A)-(III), ...\ (b) ..." —
        // backslash line-breaks survive the newline collapse.
        $stripped = preg_replace('/\s*(?:choose[^:\n]*:[\\\\\s]*)?\(\s*[aA]\s*\)(?!\s*-)\s*(?:\([A-D]\)\s*-\s*\([^)]+\)[,\s]*)+\(\s*[bB]\s*\)(?!\s*-).*\z/s', '', $stem);

        return trim($stripped ?? $stem);
    }

    private function refreshHtml(array $row, array $original, string $field): array
    {
        $plain = (string) ($row[$field] ?? '');
        $oldHtml = (string) ($original[$field.'_html'] ?? '');
        if ($oldHtml === '') {
            // Html built earlier in this same normalization pass (e.g.
            // trailing-backslash cleanup converted [[IMAGE:...]] to
            // [Image] + <img>); never drop that figure on a second refresh.
            $oldHtml = (string) ($row[$field.'_html'] ?? '');
        }
        unset($row[$field.'_html']);
        if (str_contains($plain, '[[') || str_contains($plain, '|')
            || str_contains($plain, '[Image]') || str_contains($plain, '[Table]')) {
            // Restore figures from the old html into placeholder tokens
            // first: rebuilding from plain alone would drop the figure
            // and leave literal "[Image]" text for students.
            $plain = MockRichContent::restorePlaceholderTokens($plain, $oldHtml);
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
     * Remove trailing-backslash artifacts from a tenant's bank rows,
     * published mocks and imports in place. Only the artifact is removed:
     * answers, option meaning and attempts are never touched. Idempotent.
     * Report counts changed FIELDS per bank/mock/import.
     */
    public function cleanTrailingBackslashesTenant(int $tenantId, bool $dryRun = false): array
    {
        $report = ['dry_run' => $dryRun, 'tracks' => []];
        $work = function () use ($tenantId, $dryRun, &$report) {
            foreach (['jee', 'neet'] as $track) {
                $stats = ['bank_fields' => 0, 'bank_rows' => 0, 'mocks' => [],
                    'import_fields' => 0, 'imports_changed' => 0];
                foreach (DB::table($track.'_questions')->where('tenant_id', $tenantId)->get() as $record) {
                    $row = json_decode($record->content, true) ?: [];
                    [$cleaned, $changed] = $this->cleanTrailingBackslashesRow($row);
                    if ($changed > 0) {
                        $stats['bank_fields'] += $changed;
                        $stats['bank_rows']++;
                        if (!$dryRun) {
                            DB::table($track.'_questions')->where('id', $record->id)->update([
                                'fingerprint' => MockQuestionEditor::fingerprint($cleaned),
                                'content' => json_encode($cleaned, JSON_THROW_ON_ERROR),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
                foreach (DB::table($track.'_mocks')->where('tenant_id', $tenantId)->get() as $mock) {
                    $questions = json_decode($mock->questions, true) ?: [];
                    $fields = 0;
                    $cleaned = [];
                    foreach ($questions as $row) {
                        [$row, $changed] = $this->cleanTrailingBackslashesRow(is_array($row) ? $row : []);
                        $fields += $changed;
                        $cleaned[] = $row;
                    }
                    if ($fields > 0) {
                        $stats['mocks'][] = ['id' => (int) $mock->id, 'title' => $mock->title,
                            'fields' => $fields,
                            'attempts' => DB::table($track.'_attempts')
                                ->where($track.'_mock_id', $mock->id)->count()];
                        if (!$dryRun) {
                            DB::table($track.'_mocks')->where('id', $mock->id)->update([
                                'questions' => json_encode($cleaned, JSON_THROW_ON_ERROR),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
                foreach (DB::table('mock_pdf_imports')->where('tenant_id', $tenantId)
                    ->where('track', $track)->get() as $import) {
                    $questions = json_decode($import->questions, true) ?: [];
                    $fields = 0;
                    $cleaned = [];
                    foreach ($questions as $row) {
                        [$row, $changed] = $this->cleanTrailingBackslashesRow(is_array($row) ? $row : []);
                        $fields += $changed;
                        $cleaned[] = $row;
                    }
                    if ($fields > 0) {
                        $stats['import_fields'] += $fields;
                        $stats['imports_changed']++;
                        if (!$dryRun) {
                            DB::table('mock_pdf_imports')->where('id', $import->id)->update([
                                'questions' => json_encode($cleaned, JSON_THROW_ON_ERROR),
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
