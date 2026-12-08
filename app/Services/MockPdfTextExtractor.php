<?php

namespace App\Services;

use Smalot\PdfParser\Parser;
use Throwable;

/**
 * Extracts the embedded text layer from a PDF.
 *
 * Smalot PdfParser is the primary extractor. A small built-in fallback keeps
 * simple uncompressed/FlateDecode PDFs readable if the package has not been
 * installed yet (and makes synthetic PDFs in tests deterministic). Neither
 * path performs OCR: scanned/image-only PDFs return little or no text and the
 * import report flags them for OCR or manual Excel correction.
 */
class MockPdfTextExtractor
{
    public function extract(string $path): string
    {
        if (!is_file($path)) {
            return '';
        }

        if (class_exists(Parser::class)) {
            try {
                $text = (new Parser())->parseFile($path)->getText();
                if (trim($text) !== '') {
                    return $this->normalize($text);
                }
            } catch (Throwable) {
                // Fall through to the built-in extractor below.
            }
        }

        return $this->normalize($this->fallback($path));
    }

    private function normalize(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\xc2\xa0", "\xe2\x80\x8b"], ["\n", "\n", ' ', ''], $text);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    private function fallback(string $path): string
    {
        $binary = file_get_contents($path);
        if ($binary === false || !str_starts_with($binary, '%PDF-')) {
            return '';
        }

        $pages = [];
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $binary, $streams)) {
            foreach ($streams[1] as $stream) {
                $decoded = @gzuncompress($stream);
                $content = $decoded === false ? $stream : $decoded;
                if (!str_contains($content, 'BT')) {
                    continue;
                }
                $lines = [];
                // (text) Tj  and  [(te) 10 (xt)] TJ, with T* / Td line moves.
                $tokens = preg_split('/(\((?:\\\\.|[^\\\\()])*\)\s*Tj|\[(?:\\\\.|[^\\\\\[\]])*\]\s*TJ|T\*|-?\d+(?:\.\d+)?\s+-?\d+(?:\.\d+)?\s+Td)/s', $content, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
                foreach ($tokens as $token) {
                    if ($token === 'T*' || preg_match('/Td$/', $token)) {
                        $lines[] = "\n";
                    } elseif (preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)/s', $token, $parts)) {
                        foreach ($parts[1] as $part) {
                            $lines[] = $this->unescape($part);
                        }
                        if (str_ends_with(trim($token), 'Tj')) {
                            $lines[] = "\n";
                        }
                    }
                }
                $page = trim(implode('', $lines));
                if ($page !== '') {
                    $pages[] = $page;
                }
            }
        }

        return implode("\n", $pages);
    }

    private function unescape(string $value): string
    {
        return preg_replace_callback('/\\\\([nrtbf()\\\\]|[0-7]{1,3})/', function ($match) {
            return match ($match[1]) {
                'n' => "\n", 'r' => "\r", 't' => "\t", 'b' => "\b", 'f' => "\f",
                '(', ')', '\\' => $match[1],
                default => chr(octdec($match[1])),
            };
        }, $value) ?? $value;
    }
}
