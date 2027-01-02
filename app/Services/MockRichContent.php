<?php

namespace App\Services;

/**
 * Safe rich content for imported questions.
 *
 * Plain fields keep LaTeX (\(...\) for KaTeX) plus [Image]/[Table]
 * placeholders. The parallel *_html fields carry only a small sanitized
 * subset (paragraphs, tables, images served from mock assets, basic inline
 * formatting) so Blade can render them unescaped safely.
 */
class MockRichContent
{
    /** Bump when bundled figure files are restored/replaced: browsers
     *  that cached the earlier 404 for a missing GT figure (GT-11 Q4
     *  showed broken in the exam console after the file was restored,
     *  while a fresh browser/editor displayed it) must fetch the new
     *  URL instead of reusing the cached broken response. */
    public const ASSET_VERSION = 3;

    public static function versionAssetUrl(string $url): string
    {
        if (preg_match('#\A/mock-assets/(?:gt01|gt02|gt03|gt04|gt05|gt06|gt07|gt08|gt09|gt10|gt11|gt12|gt13|gt14|gt15|gt16|gt17|fpot1|fpot2)/#', $url)
            && !str_contains($url, '?')) {
            return $url.'?v='.self::ASSET_VERSION;
        }

        return $url;
    }

    public const FIELDS = ['question', 'option_a', 'option_b', 'option_c', 'option_d', 'solution'];

    /** Build *_html from plain fields containing [[image:url]] / [[table:base64]] tokens. */
    public static function buildHtml(array $row): array
    {
        foreach (self::FIELDS as $field) {
            $value = self::normalizeMath((string) ($row[$field] ?? ''));
            if (str_contains($value, '[[') || str_contains($value, '|')
                || str_contains($value, '[Image]') || str_contains($value, '[Table]')
                || !empty($row[$field.'_html'])) {
                $existing = (string) ($row[$field.'_html'] ?? '');
                if ($existing === '' || self::htmlIsStale($value, $existing)) {
                    // Stale live html (raw ASCII grid / literal $$ left by
                    // an older import) must never shadow the plain field:
                    // rebuild from plain so collapsed grids render as
                    // real tables. Plain fields that already went through
                    // one build carry [Image]/[Table] placeholders instead
                    // of tokens: restore the figures from the existing
                    // html so a rebuild never drops them or leaves the
                    // literal placeholder text students would see.
                    $row[$field.'_html'] = self::tokensToHtml($value, $existing);
                } else {
                    $row[$field.'_html'] = self::sanitize($existing);
                }
            }
            $row[$field] = trim(preg_replace(
                ['/\[\[image:[^\]]+\]\]/', '/\[\[table:[A-Za-z0-9+\/=]+\]\]/'],
                ['[Image]', '[Table]'],
                $value
            ) ?? $value);
        }

        return $row;
    }

    /**
     * Clean pandoc/DOCX display artifacts so stored text renders as clean
     * text + KaTeX (the manual "copy wrong question, paste clean text"
     * fix, automated): stray line-break backslashes outside math
     * ("\ ", "\\", "\'", "\-"), blank-fill "\$" / "\_\_\_\_", quadruple
     * dollars, \text{~...~} tildes, \mathcal{l}n for ln, empty \mathbf{},
     * plain sin/cos/log inside math, HTML entities leaking as text.
     * Math content, answers and option meaning are never changed;
     * [[image:]]/[[table:]] tokens are protected.
     */
    public static function cleanDisplayArtifacts(string $value, bool $convertDollars = true, bool $stripDashRules = true): string
    {
        $tokens = [];
        $value = preg_replace_callback('/\[\[(?:IMAGE|image|table):[^\]]+\]\]/',
            function ($m) use (&$tokens) {
                $tokens[] = $m[0];

                return "\x00".(count($tokens) - 1)."\x00";
            }, $value) ?? $value;
        // Blank-fill markers from DOCX: "$\$ g", "$\$ BM", "\_\_\_\_".
        $value = str_replace(['$\\$$', '$\\$'], '______', $value);
        // Pandoc spacing commands KaTeX chokes on (red \mspace{2mu}
        // fragments in practice Q61/Q73 solutions, 102 occurrences in
        // bundled papers): spacing only, drop them everywhere.
        $value = preg_replace('/\\\\(?:mspace|mskip|hskip|vskip|vspace)\s*(?:\{[^{}]*\})?/',
            ' ', $value) ?? $value;
        // Literal "[Given : ... ]" brackets pandoc escaped as \[ ... \],
        // which KaTeX would read as display-math delimiters.
        $value = preg_replace('/\\\\\[(?=(?:Given|Take|Assume|use|Use|Neglect|Molar|The|From|As|Here|Soap|Nile|∵)\b)/',
            '[', $value) ?? $value;
        // \text{∮} is a KaTeX parse error; the contour integral is \oint.
        $value = str_replace('\\text{∮}', '\\oint', $value);
        // Glued commands ("\rbrackA", "\Omegai", "\pik", "\secT") are
        // undefined control sequences: split command from the letter.
        $value = preg_replace('/\\\\(rbrack|lbrack|Omega|omega|theta|alpha|beta|gamma|lambda|sigma|Delta|Gamma|Lambda|Sigma|infty|rightarrow|Rightarrow|therefore|because|times|cdot|leq|geq|neq|approx|propto|sec|pi|mu|nu|rho|tau|phi|chi|psi)(?=[A-Za-z])/',
            '\\\\$1 ', $value) ?? $value;
        // Stray single backslash right before a closing $ ("...\\right.\\$").
        $value = preg_replace('/(?<![\\s$\\\\])\\\\(?=\\$)/', '', $value) ?? $value;
        // Grouped solution lines "$a${b}{c}$": the middle $ closes math
        // and leaves raw LaTeX groups as text; merge into one segment.
        $value = preg_replace_callback('/(\\$[^$]+)\\$\\{((?:[^{}]|\\{[^{}]*\\})*)\\}/s',
            fn ($m) => (str_contains($m[2], "\n") || str_contains($m[2], '=')
                || str_contains($m[2], '\\text')) ? $m[1].'{'.$m[2].'}' : $m[0],
            $value) ?? $value;
        // Stray $$ opener before English text ("$$Remaining elements…")
        // swallows the sentence into display math; drop it only when it
        // would open (even $$ parity), never a legitimate closer.
        $parity = 0;
        $value = preg_replace_callback('/\\$\\$((?:[A-Z][a-z]+[ ,]|also |since ))?/',
            function ($m) use (&$parity) {
                if (($m[1] ?? '') !== '' && $parity === 0) {
                    return $m[1]; // stray opener: drop $$, keep the text
                }
                $parity ^= 1;

                return $m[0];
            }, $value) ?? $value;
        // Collapse nested \( \( ... \) \) / \[ \[ ... \] \] first, so
        // the math-segment scans below see one outer segment.
        $value = self::balanceMathDelimiters($value);
        // Stray unescaped # inside math is a KaTeX parse error
        // ("Expected EOF, got #", practice Q73): escape it so it
        // renders as a literal #. Plain-text # and \# are untouched.
        $value = preg_replace_callback(
            '/\$\$.+?\$\$|\$[^$]+?\$|\\\\\(.+?\\\\\)|\\\\\[.+?\\\\\]/s',
            fn ($m) => preg_replace('/(?<![\\\\&])(?<!color\{)#/', '\\\\#', $m[0]) ?? $m[0],
            $value) ?? $value;
        $value = preg_replace('/(?:\\\\_){2,}/', '______', $value) ?? $value;
        $value = preg_replace('/\${4,}/', '$$', $value) ?? $value;
        // Empty display math ("$$ $$", a lone "$$" option fragment from a
        // split grid table) renders as literal $$ to students: drop it.
        $value = preg_replace('/\$\$\s*\$\$/', '', $value) ?? $value;
        if (trim($value) === '$$') {
            $value = '';
        }
        if ($convertDollars) {
            // $...$ / $$...$$ (possibly multiline) -> KaTeX \(...\) / \[...\].
            $value = preg_replace_callback('/\$\$(.+?)\$\$/s',
                fn ($m) => '\\['.$m[1].'\\]', $value) ?? $value;
            $value = preg_replace_callback('/\$((?:(?!\$\$)[^$])+?)\$/s',
                fn ($m) => '\\('.$m[1].'\\)', $value) ?? $value;
        }

        // Collapse nested delimiters before splitting math/text, so an
        // inner \(p\) inside an outer \(...\) (practice Q73 solution)
        // is not split/mangled as separate math + stray text.
        $value = self::balanceMathDelimiters($value);
        $parts = preg_split('/(\\\\\(.*?\\\\\)|\\\\\[.*?\\\\\])/s', $value, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        foreach ($parts as $i => $part) {
            if (preg_match('/\A\\\\[\(\[](.*)\\\\[\)\]]\z/s', $part, $m)) {
                $inner = $m[1];
                $inner = str_replace(['\\text{~', '~}'], ['\\text{', '}'], $inner);
                $inner = str_replace('~', ' ', $inner);
                $inner = preg_replace('/\\\\mathcal\{l\}n(?![a-zA-Z])/', '\\ln', $inner) ?? $inner;
                $inner = str_replace(['\\mathbf{\\ }', '\\mathbf{}'], ['\\ ', ''], $inner);
                // Fill-in blank inside math ("\(\mathbf{______}\)",
                // "\(______\)", GT-02 Q1): bare underscores are a KaTeX
                // parse error (red raw text); render a real blank line.
                $inner = preg_replace('/\\\\mathbf\{_{2,}\}|(?<![A-Za-z0-9}])_{3,}(?![A-Za-z0-9])/',
                    '\\\\underline{\\\\hspace{2em}}', $inner) ?? $inner;
                // \mathbf{\mspace{2mu}} left an empty \mathbf{ } behind.
                $inner = preg_replace('/\\\\mathbf\{\s+\}/', '', $inner) ?? $inner;
                // Stray single trailing backslash inside math
                // ("\(\pi^{*}\)", "\(\therefore\)" with a lone \).
                $inner = preg_replace('/(?<!\\\\)\\\\\s*\z/', '', $inner) ?? $inner;
                $inner = preg_replace('/\\\\\$(?=[\s,.;:])/', '', $inner) ?? $inner;
                // Plain trig/log inside math renders as italic run-together
                // letters (usin, MBsin60, cos[): make them operators.
                $inner = preg_replace('/(?<![a-zA-Z\\\\])(sin|cos|tan|sec|csc|cot|log|ln|exp)(?=\s*[\(\[0-9\\\\])/',
                    '\\\\$1', $inner) ?? $inner;
                $inner = preg_replace('/(?<=[a-zA-Z0-9}])(sin|cos|tan)(?=[0-9\\\\\(\[])/',
                    '\\\\$1', $inner) ?? $inner;
                $parts[$i] = substr($part, 0, 2).$inner.substr($part, -2);
            } else {
                $text = $part;
                $text = preg_replace('/\\\\{2,}(?=\s|$)/', ' ', $text) ?? $text; // line-break \\
                $text = preg_replace('/\\\\(?=[\s\'"<>+\-_%&#])/', '', $text) ?? $text;
                $text = preg_replace('/\\\\(?=[\[\](){}.,;:!?])/', '', $text) ?? $text;
                $text = str_replace(['&amp;', '&lt;', '&gt;', '&quot;', '&#39;', '&nbsp;'],
                    ['&', '<', '>', '"', "'", ' '], $text);
                if ($stripDashRules) {
                    $text = preg_replace('/\s-{10,}\s/', ' ', $text) ?? $text; // dashed-table rules
                }
                $parts[$i] = $text;
            }
        }
        $value = self::balanceMathDelimiters(implode('', $parts));
        // Whole-value, line-aware: on math-split fragments the table
        // closing pipe looks like a trailing-pipe artifact.
        $value = self::stripPipeArtifacts($value);
        $value = self::breakStatementLines($value);
        foreach ($tokens as $i => $token) {
            $value = str_replace("\x00".$i."\x00", $token, $value);
        }

        return $value;
    }

    /**
     * Strip standalone pipe-group artifacts left by collapsed match
     * tables ("...codes given below: | | |" before the Column-I/II
     * table, NEET GT-11 Q101): spaced pipe groups, "||" or a single
     * "|" stranded at a line/sentence end or line start. Legitimate
     * pipes are preserved: math segments never reach here (split out
     * by the caller), markdown/grid table lines and collapsed-table
     * lines (carrying a |---| separator or +---+ border) are skipped,
     * absolute values |x| / |a| |b| (pipes touching content) and
     * mid-sentence parallel "AB || CD" / set-builder "{x | x > 0}"
     * are untouched.
     */
    public static function stripPipeArtifacts(string $text): string
    {
        if (!str_contains($text, '|')) {
            return $text;
        }
        $lines = explode("\n", $text);
        foreach ($lines as $i => $line) {
            if (preg_match('/\A\s*(\+[=+-]+\+|\|.*\|)\s*\z/', $line)
                || preg_match('/\|\s*:?-{3,}:?\s*\|/', $line)
                || preg_match('/\+[-=]{3,}\+/', $line)) {
                continue; // table / grid / collapsed-table structure
            }
            // Spaced pipe group "| | |" not touching content either side.
            $line = preg_replace('/(?<![A-Za-z0-9)\]}])(?:\|\s+)+\|(?![A-Za-z0-9(\[{])/', '', $line) ?? $line;
            // "||" / "|" stranded at line start or line/sentence end.
            $line = preg_replace('/\A\s*\|{2,}\s*/', '', $line) ?? $line;
            $line = preg_replace('/\s*\|{2,}\s*\z/', '', $line) ?? $line;
            $line = preg_replace('/(?<=[.:;])\s*\|\s*\z/', '', $line) ?? $line;
            $line = preg_replace('/\s\|\s*\z/', '', $line) ?? $line;
            $lines[$i] = rtrim($line);
        }

        return implode("\n", $lines);
    }

    /** Stray pipe-group artifact in plain text or rendered html
     *  (outside math and outside real tables): validator flag. */
    public static function hasPipeArtifacts(string $value): bool
    {
        if (!str_contains($value, '|')) {
            return false;
        }
        $text = preg_replace('/<table.*?<\/table>/is', ' ', $value) ?? $value;
        $text = preg_replace('/\\\\\(.*?\\\\\)|\\\\\[.*?\\\\\]|\$\$.+?\$\$|\$[^$]+?\$/s', ' ', $text) ?? $text;
        $text = strip_tags($text);

        $normalize = fn ($s) => implode("\n", array_map('rtrim', explode("\n", $s)));

        return $normalize(self::stripPipeArtifacts($text)) !== $normalize($text);
    }

    /**
     * Muthu's formatting rule: Assertion: and Reason: each start on a
     * new line, and every statement in a statement list (I, II, III,
     * IV, V / 1-5 / (i)-(v) / (A)-(D) / (a)-(d) / A. B. C. D. /
     * Statement I, Statement A, (S1) (S2)) starts on a new line.
     * Live rows collapse newlines to spaces, so re-break at label
     * boundaries. Only statement-list patterns: a series label breaks
     * only when its series actually appears (previous label seen, or
     * first label after a statements intro), never inside math,
     * match-table lines, mapping options "(A)-(III)", or the intro
     * phrase "labelled as Assertion (A) and ... Reason (R)".
     */
    public static function breakStatementLines(string $value): string
    {
        if (!preg_match('/assertion|reason|statement|\(\s*(?:i{1,3}|iv|v|[A-Da-d1-5])\s*\)|\b[A-D]\.\s|\b[1-5]\.\s/i', $value)) {
            return $value;
        }
        $series = [
            'roman' => '/\(\s*(I{1,3}|IV|V)\s*\)(?!\s*-)/',
            'romanLower' => '/\(\s*(i{1,3}|iv|v)\s*\)(?!\s*-)/',
            'letter' => '/\(\s*([A-E])\s*\)(?!\s*-)/',
            'letterLower' => '/\(\s*([a-d])\s*\)(?!\s*-)/',
            'digit' => '/\(\s*([1-5])\s*\)(?!\s*-)/',
            'letterDot' => '/(?<![A-Za-z0-9.])([A-E])\.\s+(?=[A-Z0-9\[]|\\\\\(|\$)/',
            'digitDot' => '/(?<![A-Za-z0-9.])([1-5])\.\s+(?=[A-Z0-9\[]|\\\\\(|\$)/',
        ];
        $isTableLine = fn ($line) => (bool) preg_match('/\A\s*(\+[=+-]+\+|\|.*\|)\s*\z/', $line)
            || preg_match('/\|\s*:?-{3,}:?\s*\|/', $line)
            || preg_match('/\+[-=]{3,}\+/', $line);
        $lines = explode("\n", $value);
        // Series present outside math and outside table lines (match
        // tables carry (A)/(I) labels that must never be re-broken).
        $plain = '';
        foreach ($lines as $line) {
            if (!$isTableLine($line)) {
                $plain .= preg_replace('/\\\\\(.*?\\\\\)|\\\\\[.*?\\\\\]/s', ' ', $line)."\n";
            }
        }
        $counts = [];
        foreach ($series as $name => $pattern) {
            $counts[$name] = preg_match_all($pattern, $plain, $m) ? count(array_unique($m[1])) : 0;
        }
        foreach ($lines as $j => $line) {
            if ($isTableLine($line)) {
                continue;
            }
            $parts = preg_split('/(\\\\\(.*?\\\\\)|\\\\\[.*?\\\\\])/s', $line, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
            foreach ($parts as $i => $part) {
                if (preg_match('/\A\\\\[\(\[]/', $part)) {
                    continue;
                }
                $part = preg_replace(
                    '/(?<!^)\s+(?=(?:Assertion\s*(?:\(A\)|A)(?=\s*[:.]\s|\s+[A-Z])|Reason\s*(?:\(R\)|R)(?=\s*[:.]\s|\s+[A-Z])|Statement\s*(?:\(?(?:I{1,3}|IV|V|[1-5]|[A-DPQ])\)?)\s*[:.)]|\(\s*S[1-5]\s*\)\s*[:.]))/',
                    "\n", $part) ?? $part;
                $part = preg_replace('/(labelled as|labeled as)\s*\n\s*(Assertion|Reason)/i', '$1 $2', $part) ?? $part;
                $part = preg_replace('/(Assertion\s*(?:\(A\)|A))\s*\n\s*(and the other)/i', '$1 $2', $part) ?? $part;
                foreach ($series as $name => $pattern) {
                    if ($counts[$name] < 2) {
                        continue;
                    }
                    // Break before each series label not already at a
                    // line start (collapsed statement list). The label
                    // must open statement text (capital/digit follows),
                    // so "(A) and (B) are..." mentions stay inline.
                    $part = preg_replace(
                        '/([^\n\-])\s+('.self::seriesLabelPattern($name).')/',
                        "$1\n$2", $part) ?? $part;
                }
                $parts[$i] = $part;
            }
            $lines[$j] = implode('', $parts);
        }

        return implode("\n", $lines);
    }

    private static function seriesLabelPattern(string $name): string
    {
        return match ($name) {
            'roman' => '\(\s*(?:I{1,3}|IV|V)\s*\)(?!\s*-)(?=\s+(?:[A-Z0-9]|\[Image\]|\[\[|\\\\\(|\$)|\s*\z)',
            'romanLower' => '\(\s*(?:i{1,3}|iv|v)\s*\)(?!\s*-)(?=\s+(?:[A-Z0-9]|\[Image\]|\[\[|\\\\\(|\$)|\s*\z)',
            'letter' => '\(\s*[A-E]\s*\)(?!\s*-)(?=\s+(?:[A-Z0-9]|\[Image\]|\[\[|\\\\\(|\$)|\s*\z)',
            'letterLower' => '\(\s*[a-d]\s*\)(?!\s*-)(?=\s+(?:[A-Z0-9]|\[Image\]|\[\[|\\\\\(|\$)|\s*\z)',
            'digit' => '\(\s*[1-5]\s*\)(?!\s*-)(?=\s+(?:[A-Z0-9]|\[Image\]|\[\[|\\\\\(|\$)|\s*\z)',
            'letterDot' => '(?<![A-Za-z0-9.])[A-E]\.\s+(?=[A-Z0-9\[]|\\\\\(|\$)',
            'digitDot' => '(?<![A-Za-z0-9.])[1-5]\.\s+(?=[A-Z0-9\[]|\\\\\(|\$)',
            default => '(?!)',
        };
    }

    /** Inline Assertion/Reason/statement label not at a line start
     *  (validator flag; <br> in html counts as a line start). */
    public static function hasInlineStatementLabels(string $value): bool
    {
        $text = preg_replace('/<br\s*\/?>|<\/(?:p|div|li|tr)>/i', "\n", $value) ?? $value;
        $text = preg_replace('/<table.*?<\/table>/is', ' ', $text) ?? $text;
        $text = strip_tags($text);

        return self::breakStatementLines($text) !== $text;
    }

    /**
     * Balance KaTeX delimiters \(...\) / \[...\] left unbalanced or
     * nested by DOCX conversion. KaTeX auto-render closes math at the
     * first closer, so a nested opener (practice Q73 solution
     * "\(\(\begin{matrix}... value of \(p\) is 24\)\)") breaks the
     * rest into red error text: collapse nesting by dropping inner
     * openers and their matching closers, keeping the outer pair
     * (mixed \(...\[...\]...\) flattens the same way). Unmatched
     * closers are dropped, a missing outer closer is appended.
     * Content is never changed; sequential math segments are kept.
     */
    public static function balanceMathDelimiters(string $value): string
    {
        if (!preg_match_all('/\\\\[()\[\]]/', $value, $matches, PREG_OFFSET_CAPTURE)) {
            return $value;
        }
        $outer = null;
        $nested = 0;
        $remove = [];
        foreach ($matches[0] as [$delim, $offset]) {
            if ($delim === '\\(' || $delim === '\\[') {
                if ($outer === null) {
                    $outer = $delim;
                } else {
                    $nested++;
                    $remove[] = $offset;
                }
            } elseif ($nested > 0) {
                // Closer for a dropped inner opener (either type: the
                // inner pair is gone, so this delimiter has no pair).
                $nested--;
                $remove[] = $offset;
            } elseif ($outer === ($delim === '\\)' ? '\\(' : '\\[')) {
                $outer = null;
            } else {
                $remove[] = $offset;
            }
        }
        if ($remove === [] && $outer === null) {
            return $value;
        }
        foreach (array_reverse($remove) as $offset) {
            $value = substr($value, 0, $offset).substr($value, $offset + 2);
        }
        if ($outer !== null) {
            $value .= $outer === '\\(' ? '\\)' : '\\]';
        }

        return $value;
    }

    /** KaTeX-breaking fragments: pandoc spacing commands (\mspace etc.
     *  render as red error text), a stray unescaped # inside math
     *  (KaTeX parse error), or a nested \( / \[ opener inside math
     *  (auto-render closes at the first closer, rest shows red).
     *  Plain-text # and escaped \# are fine. */
    public static function hasKatexFragments(string $value): bool
    {
        if (preg_match('/\\\\(?:mspace|mskip|hskip|vskip|vspace)\b/', $value)) {
            return true;
        }
        // Glued undefined command, \text{∮}, literal \[Given… bracket,
        // stray backslash before a math closer, grouped "$a${b}$" lines.
        if (preg_match('/\\\\(?:rbrack|lbrack|Omega|omega|theta|alpha|beta|gamma|lambda|sigma|Delta|Gamma|Lambda|Sigma|infty|rightarrow|Rightarrow|therefore|because|times|cdot|leq|geq|neq|approx|propto|sec|pi|mu|nu|rho|tau|phi|chi|psi)(?=[A-Za-z])/', $value)
            || str_contains($value, '\\text{∮}')
            || preg_match('/\\\\\[(?:Given|Take|Assume|use|Use|Neglect|Molar|The|From|As|Here|Soap|Nile|∵)\b/', $value)
            || preg_match('/(?<![\\s$\\\\])\\\\(?=\\$|\\\\\)|\\\\\])/', $value)
            || preg_match('/\\$[^$]+\\$\\{(?:[^{}]|\\{[^{}]*\\})*(?:\n|=|\\\\text)/s', $value)) {
            return true;
        }
        if (preg_match_all('/\\\\[()\[\]]/', $value, $matches)) {
            $outer = null;
            foreach ($matches[0] as $delim) {
                if ($delim === '\\(' || $delim === '\\[') {
                    if ($outer !== null) {
                        return true;
                    }
                    $outer = $delim;
                } elseif ($outer === ($delim === '\\)' ? '\\(' : '\\[')) {
                    $outer = null;
                }
            }
        }
        if (preg_match_all('/\$\$.+?\$\$|\$[^$]+?\$|\\\\\(.+?\\\\\)|\\\\\[.+?\\\\\]/s',
            $value, $segments)) {
            foreach ($segments[0] as $segment) {
                if (preg_match('/(?<![\\\\&])(?<!color\{)#/', $segment)) {
                    return true;
                }
                // Bare fill-in blank inside math: KaTeX parse error.
                if (preg_match('/\\\\mathbf\{_{2,}\}|(?<![A-Za-z0-9}])_{3,}(?![A-Za-z0-9])/', $segment)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Existing *_html no longer matches the plain field and would show
     *  raw ASCII grid / literal $$ / placeholder tokens to students. */
    public static function htmlIsStale(string $plain, string $html): bool
    {
        // No rendered content at all for a plain field that references
        // a figure/table/grid: it must be (re)built, not left missing.
        if ($html === '') {
            return (bool) preg_match('/\[\[(?:IMAGE|image|table):|\[Image\]|\[Table\]|\+[-=]{3,}\+/', $plain);
        }
        if (preg_match('#<img[^>]+src="/mock-assets/(?:gt01|gt02|gt03|gt04|gt05|gt06|gt07|gt08|gt09|gt10|gt11|gt12|gt13|gt14|gt15|gt16|gt17|fpot1|fpot2)/[^"]*"#', $html)
            && (!str_contains($html, '?v='.self::ASSET_VERSION) || !str_contains($html, 'background:#fff'))
            || preg_match('#<img[^>]+src="/mock-assets/(?:gt01|gt02|gt03|gt04|gt05|gt06|gt07|gt08|gt09|gt10|gt11|gt12|gt13|gt14|gt15|gt16|gt17|fpot1|fpot2)/[^"?]+"#', $html)
            // Unversioned GT figure URL: a browser may hold a cached
            // 404 from before the figure file was restored.
            || preg_match('/\+[-=]{3,}\+/', $html) || str_contains($html, '$$')
            // Collapsed markdown table left as raw pipes in html.
            || preg_match('/\|\s*:?-{3,}:?\s*\|/', $html)
            || self::hasKatexFragments($html) || self::hasPipeArtifacts($html)
            || self::hasInlineStatementLabels($html)
            || preg_match('/\[\[(?:IMAGE|image|table):/', $html)
            // Literal placeholder text rendered to students (a previous
            // rebuild dropped the figure): rebuild restoring figures.
            || str_contains($html, '[Image]') || str_contains($html, '[Table]')) {
            return true;
        }
        // Plain carries a grid table but html has no rendered table.
        if (preg_match('/\+[-=]{3,}\+/', $plain) && !str_contains($html, '<table')) {
            return true;
        }
        // Plain carries image/table tokens or placeholders that the
        // html never rendered as a figure/table.
        if ((preg_match('/\[\[(?:IMAGE|image):/', $plain) || str_contains($plain, '[Image]'))
            && !str_contains($html, '<img')) {
            return true;
        }
        if (str_contains($plain, '[Table]') && !str_contains($html, '<table')) {
            return true;
        }

        return false;
    }

    /**
     * Turn [Image]/[Table] placeholders in a plain field back into
     * [[image:]]/[[table:]] tokens using figures from existing html,
     * so rebuilding html from plain never loses the figure.
     */
    public static function restorePlaceholderTokens(string $plain, string $html): string
    {
        if ((!str_contains($plain, '[Image]') && !str_contains($plain, '[Table]')) || $html === '') {
            return $plain;
        }
        preg_match_all('/<img[^>]+src="([^"]+)"/i', $html, $imgs);
        preg_match_all('/<table.*?<\/table>/is', $html, $tables);
        $images = $imgs[1];
        if ($images === []
            && preg_match_all('/\[\[(?:IMAGE|image):([^\]]+)\]\]/', html_entity_decode($html, ENT_QUOTES, 'UTF-8'), $tokens)) {
            // Stale html may hold the figure only as escaped token text.
            foreach ($tokens[0] as $token) {
                if (preg_match('/\[\[image:([^\]]+)\]\]/', self::normalizeMath($token), $m)) {
                    $images[] = $m[1];
                }
            }
        }
        $tableHtml = $tables[0];

        return preg_replace_callback('/\[Image\]|\[Table\]/', function ($m) use (&$images, &$tableHtml) {
            if ($m[0] === '[Image]' && $images !== []) {
                return '[[image:'.array_shift($images).']]';
            }
            if ($m[0] === '[Table]' && $tableHtml !== []) {
                return '[[table:'.base64_encode(array_shift($tableHtml)).']]';
            }

            return $m[0];
        }, $plain) ?? $plain;
    }

    public static function normalizeMath(string $value): string
    {
        // GT conversion placeholders, both naming schemes:
        // GT-10: [[IMAGE:pandoc/Question_Paper_-_JEE_GT_10-media/<file>]]
        // GT-09: [[IMAGE:pandoc/Question_Paper_-_GT_09_JEE_media/<file>]]
        $value = preg_replace_callback('/\[\[IMAGE:([^\]]+)\]\]/', function ($match) {
            $path = trim($match[1]);
            if (preg_match('#(?:^|/)(Question_Paper|Solutions|Teacher_s_Copy|Answer_Key)_-_(JEE|NEET)_GT_(09|10|11)-media/([A-Za-z0-9_.-]+)\z#', $path, $found)
                || preg_match('#(?:^|/)(Question_Paper|Solutions|Teacher_s_Copy|Answer_Key)_-_GT_(09|10|11)_(JEE|NEET)_media/([A-Za-z0-9_.-]+)\z#', $path, $alt)) {
                if (!empty($alt)) {
                    $found = [$alt[0], $alt[1], $alt[3], $alt[2], $alt[4]];
                }
                $prefix = strtolower(str_replace('_s_', 's-', $found[1]));
                $prefix = str_replace('_', '-', $prefix);

                return '[[image:/mock-assets/gt'.$found[3].'/'.strtolower($found[2]).'/'.$prefix.'-'.$found[4].']]';
            }
            $gt = str_contains($path, 'GT_11') ? 'gt11' : (str_contains($path, 'GT_09') ? 'gt09' : 'gt10');
            $track = str_contains(strtoupper($path), 'NEET') ? 'neet' : 'jee';

            return '[[image:/mock-assets/'.$gt.'/'.$track.'/'.basename($path).']]';
        }, $value) ?? $value;

        return self::cleanDisplayArtifacts($value);
    }

    public static function tokensToHtml(string $value, string $existingHtml = ''): string
    {
        $value = self::restorePlaceholderTokens($value, $existingHtml);
        $value = self::markdownTablesToTokens($value);
        $parts = preg_split('/(\[\[image:[^\]]+\]\]|\[\[table:[A-Za-z0-9+\/=]+\]\])/', $value, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $html = '';
        foreach ($parts as $part) {
            if (preg_match('/\A\[\[image:([^\]]+)\]\]\z/', $part, $match)) {
                $html .= '<img src="'.htmlspecialchars(self::versionAssetUrl($match[1]), ENT_QUOTES, 'UTF-8')
                    .'" class="mock-figure" alt="Question figure" loading="lazy" style="display:block;clear:both;margin:14px auto;max-width:min(100%,680px);max-height:520px;width:auto;height:auto;object-fit:contain;background:#fff;padding:6px;border-radius:8px;box-sizing:border-box">';
            } elseif (preg_match('/\A\[\[table:([A-Za-z0-9+\/=]+)\]\]\z/', $part, $match)) {
                $html .= self::sanitize((string) base64_decode($match[1], true));
            } else {
                $html .= nl2br(htmlspecialchars($part, ENT_QUOTES, 'UTF-8'));
            }
        }

        return trim($html);
    }

    /** Pandoc grid tables and markdown pipe tables become [[table:...]] tokens. */
    /**
     * Expand a pandoc grid table whose newlines were collapsed to spaces
     * (import finalizeRow / live rows): "+---+---+ | a | b | +---+---+
     * | 1 | 2 |" back to one row per line so it renders as a table
     * instead of raw ASCII. Multiline grids pass through unchanged.
     */
    private static function expandCollapsedGrid(string $value): string
    {
        if (!str_contains($value, '|')
            || !preg_match('/\+(?::?[-=]+:?\+)+/', $value, $border)
            || preg_match_all('/^\s*[|+]/m', $value) >= 3) {
            return $value;
        }
        $columns = substr_count($border[0], '+') - 1;
        if ($columns < 2 || $columns > 8) {
            return $value;
        }
        $blocks = preg_split('/\+(?::?[-=]+:?\+)+/', $value) ?: [];
        $lines = [];
        foreach ($blocks as $index => $block) {
            if (!str_contains($block, '|')) {
                if (trim($block) !== '') {
                    $lines[] = trim($block);
                }
                if ($index > 0 && $index < count($blocks) - 1) {
                    $lines[] = '+'.str_repeat('---+', $columns);
                }
                continue;
            }
            $fragments = explode('|', $block);
            $lead = trim((string) array_shift($fragments));
            if ($lead !== '') {
                $lines[] = $lead;
            }
            $trailing = '';
            foreach (array_chunk($fragments, $columns + 1) as $chunk) {
                $cells = array_pad(array_map('trim', array_slice($chunk, 0, $columns)), $columns, '');
                $lines[] = '| '.implode(' | ', $cells).' |';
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

    private static function markdownTablesToTokens(string $value): string
    {
        $value = self::expandCollapsedGrid($value);
        // Collapsed markdown table on one line ("intro: | A | B | |---|---|
        // | 1 | 2 | outro"): break rows back onto their own lines.
        if (preg_match('/\|\s*:?-{3,}:?\s*\|/', $value)
            && preg_match_all('/^\s*\|/m', $value) < 3) {
            $value = preg_replace('/\|\s+(?=\|)/', "|\n", $value) ?? $value;
            $value = preg_replace('/(:\s+)(?=\|)/', ":\n", $value) ?? $value;
        }
        $lines = explode("\n", $value);
        $out = [];
        $table = [];
        $flush = function () use (&$out, &$table) {
            if ($table) {
                $rows = [];
                $current = null;
                $isMarkdown = !collect($table)->contains(fn ($l) => (bool) preg_match('/\A\+[=:+-]+\+\z/', trim($l)))
                    && collect($table)->contains(fn ($l) => (bool) preg_match('/\A\s*\|\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)+\|\s*\z/', $l));
                foreach ($table as $line) {
                    if (preg_match('/\A\+[=:+-]+\+\z/', trim($line))) {
                        if ($current !== null) {
                            $rows[] = $current;
                            $current = null;
                        }
                        continue;
                    }
                    $cells = array_map('trim', explode('|', trim(trim($line), '|')));
                    // Markdown separator row |---|---|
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
                $rows = array_values(array_filter($rows, fn ($row) => implode('', $row) !== ''));
                $isMatch = $rows && count($rows[0]) === 2
                    && preg_match('/\b(list|column)\s*-?\s*i\b/i', $rows[0][0])
                    && preg_match('/\b(list|column)\s*-?\s*ii\b/i', $rows[0][1]);
                $html = $isMatch ? '<table class="match-table">' : '<table>';
                foreach ($rows as $index => $row) {
                    $tag = ($isMatch && $index === 0) ? 'th' : 'td';
                    $html .= '<tr>'.implode('', array_map(
                        fn ($cell) => '<'.$tag.'>'.self::cellHtml($cell).'</'.$tag.'>',
                        $row)).'</tr>';
                }
                $out[] = '[[table:'.base64_encode($html.'</table>').']]';
                $table = [];
            }
        };
        foreach ($lines as $line) {
            if (preg_match('/\A\s*(\+[=+-]+\+|\|.*\|)\s*\z/', $line)) {
                $table[] = $line;
            } else {
                $flush();
                $out[] = $line;
            }
        }
        $flush();

        return implode("\n", $out);
    }

    /** One table cell: escape text, keep LaTeX, turn image tokens into <img>. */
    public static function cellHtml(string $cell): string
    {
        $cell = self::normalizeMath(trim($cell));
        $parts = preg_split('/(\[\[image:[^\]]+\]\])/', $cell, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $html = '';
        foreach ($parts as $part) {
            if (preg_match('/\A\[\[image:([^\]]+)\]\]\z/', $part, $match)) {
                $html .= '<img src="'.htmlspecialchars(self::versionAssetUrl($match[1]), ENT_QUOTES, 'UTF-8')
                    .'" class="mock-figure" alt="Question figure" loading="lazy" style="display:block;clear:both;margin:14px auto;max-width:min(100%,680px);max-height:520px;width:auto;height:auto;object-fit:contain;background:#fff;padding:6px;border-radius:8px;box-sizing:border-box">';
            } else {
                $html .= nl2br(htmlspecialchars($part, ENT_QUOTES, 'UTF-8'));
            }
        }

        return trim($html);
    }

    /** Allow only a small tag/attribute subset; drop scripts, handlers and unsafe URLs. */
    public static function sanitize(string $html): string
    {
        $allowed = ['p', 'br', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'img', 'span',
            'sup', 'sub', 'b', 'i', 'strong', 'em', 'ul', 'ol', 'li', 'div'];
        $html = preg_replace('#<(script|style|iframe|object|embed|form)[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = strip_tags($html, '<'.implode('><', $allowed).'>');
        // Strip every attribute except a safe img src/alt and table cell spans.
        $html = preg_replace_callback('/<([a-z0-9]+)((?:\s+[^>]*)?)>/i', function ($match) {
            $tag = strtolower($match[1]);
            $attrs = $match[2] ?? '';
            if ($tag === 'img') {
                $src = '';
                if (preg_match('/src\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $found)) {
                    $candidate = html_entity_decode($found[1] ?: $found[2], ENT_QUOTES, 'UTF-8');
                    if (preg_match('#\A(?:/mock-assets/[A-Za-z0-9/_.-]+(?:\?v=\d+)?|asset:[A-Za-z0-9_.-]+)\z#', $candidate)) {
                        $src = self::versionAssetUrl($candidate);
                    }
                }
                if ($src === '') {
                    return '';
                }

                return '<img src="'.htmlspecialchars($src, ENT_QUOTES, 'UTF-8')
                    .'" class="mock-figure" alt="Question figure" loading="lazy" style="display:block;clear:both;margin:14px auto;max-width:min(100%,680px);max-height:520px;width:auto;height:auto;object-fit:contain;background:#fff;padding:6px;border-radius:8px;box-sizing:border-box">';
            }
            if ($tag === 'table' && preg_match('/class\s*=\s*"(match-table)"/', $attrs)) {
                return '<table class="match-table">';
            }
            if (in_array($tag, ['td', 'th'], true)
                && preg_match('/(colspan|rowspan)\s*=\s*"?(\d{1,2})"?/i', $attrs, $found)) {
                return '<'.$tag.' '.strtolower($found[1]).'="'.$found[2].'">';
            }

            return '<'.$tag.'>';
        }, $html) ?? '';

        return trim($html);
    }
}
