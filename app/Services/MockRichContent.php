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
    public const FIELDS = ['question', 'option_a', 'option_b', 'option_c', 'option_d', 'solution'];

    /** Build *_html from plain fields containing [[image:url]] / [[table:base64]] tokens. */
    public static function buildHtml(array $row): array
    {
        foreach (self::FIELDS as $field) {
            $value = self::normalizeMath((string) ($row[$field] ?? ''));
            if (str_contains($value, '[[') || str_contains($value, '|') || !empty($row[$field.'_html'])) {
                if (empty($row[$field.'_html'])) {
                    $row[$field.'_html'] = self::tokensToHtml($value);
                } else {
                    $row[$field.'_html'] = self::sanitize((string) $row[$field.'_html']);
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

    public static function normalizeMath(string $value): string
    {
        $value = preg_replace_callback('/\$\$(.+?)\$\$/s',
            fn ($match) => '\\['.$match[1].'\\]', $value) ?? $value;
        $value = preg_replace_callback('/\$([^$\n]+?)\$/',
            fn ($match) => '\\('.$match[1].'\\)', $value) ?? $value;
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

        return $value;
    }

    public static function tokensToHtml(string $value): string
    {
        $value = self::markdownTablesToTokens($value);
        $parts = preg_split('/(\[\[image:[^\]]+\]\]|\[\[table:[A-Za-z0-9+\/=]+\]\])/', $value, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $html = '';
        foreach ($parts as $part) {
            if (preg_match('/\A\[\[image:([^\]]+)\]\]\z/', $part, $match)) {
                $html .= '<img src="'.htmlspecialchars($match[1], ENT_QUOTES, 'UTF-8')
                    .'" alt="Question figure" loading="lazy" style="max-width:100%;height:auto">';
            } elseif (preg_match('/\A\[\[table:([A-Za-z0-9+\/=]+)\]\]\z/', $part, $match)) {
                $html .= self::sanitize((string) base64_decode($match[1], true));
            } else {
                $html .= nl2br(htmlspecialchars($part, ENT_QUOTES, 'UTF-8'));
            }
        }

        return trim($html);
    }

    /** Pandoc grid tables and markdown pipe tables become [[table:...]] tokens. */
    private static function markdownTablesToTokens(string $value): string
    {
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
                $html .= '<img src="'.htmlspecialchars($match[1], ENT_QUOTES, 'UTF-8')
                    .'" alt="Question figure" loading="lazy" style="max-width:100%;height:auto">';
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
                    if (preg_match('#\A(?:/mock-assets/[A-Za-z0-9/_.-]+|asset:[A-Za-z0-9_.-]+)\z#', $candidate)) {
                        $src = $candidate;
                    }
                }
                if ($src === '') {
                    return '';
                }

                return '<img src="'.htmlspecialchars($src, ENT_QUOTES, 'UTF-8')
                    .'" alt="Question figure" loading="lazy" style="max-width:100%;height:auto">';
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
