<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use ZipArchive;

/**
 * DOCX extraction that preserves what plain-text conversion drops:
 * OMML formulas become LaTeX (\(...\) for KaTeX), embedded images are copied
 * to private mock-asset storage and referenced as [[image:url]] tokens,
 * tables become [[table:base64-html]] tokens, and Word auto-numbering
 * (w:numPr) is materialised as "1. " line prefixes.
 */
class MockDocxExtractor
{
    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const M = 'http://schemas.openxmlformats.org/officeDocument/2006/math';
    private const A = 'http://schemas.openxmlformats.org/drawingml/2006/main';
    private const R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public array $stats = ['formulas' => 0, 'images' => 0, 'tables' => 0, 'unknown_math' => 0];

    /**
     * @param  ?string  $assetDir  directory to copy embedded media into
     * @param  string  $assetUrlPrefix  URL prefix matching $assetDir (e.g. /mock-assets/1/uuid)
     * @param  string  $assetNamePrefix  filename prefix to avoid collisions between documents
     */
    public function extract(string $path, ?string $assetDir = null, string $assetUrlPrefix = '', string $assetNamePrefix = ''): string
    {
        $this->stats = ['formulas' => 0, 'images' => 0, 'tables' => 0, 'unknown_math' => 0];
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return '';
        }
        try {
            $xml = $zip->getFromName('word/document.xml');
            if ($xml === false) {
                return '';
            }
            $rels = $this->relationships($zip);
            $doc = new DOMDocument();
            if (!@$doc->loadXML($xml, LIBXML_NONET)) {
                return '';
            }
            $body = $doc->getElementsByTagNameNS(self::W, 'body')->item(0);
            if (!$body) {
                return '';
            }
            $lines = [];
            $counters = [];
            foreach ($body->childNodes as $node) {
                if (!$node instanceof DOMElement) {
                    continue;
                }
                if ($node->localName === 'p') {
                    $line = $this->paragraph($node, $zip, $rels, $assetDir, $assetUrlPrefix, $assetNamePrefix, $counters);
                    if (trim($line) !== '') {
                        $lines[] = trim($line);
                    }
                } elseif ($node->localName === 'tbl') {
                    $this->stats['tables']++;
                    $html = $this->tableHtml($node, $zip, $rels, $assetDir, $assetUrlPrefix, $assetNamePrefix);
                    $lines[] = '[[table:'.base64_encode($html).']]';
                }
            }

            return implode("\n", $lines);
        } finally {
            $zip->close();
        }
    }

    private function relationships(ZipArchive $zip): array
    {
        $rels = [];
        $xml = $zip->getFromName('word/_rels/document.xml.rels');
        if ($xml === false) {
            return $rels;
        }
        $doc = new DOMDocument();
        if (@$doc->loadXML($xml, LIBXML_NONET)) {
            foreach ($doc->getElementsByTagName('Relationship') as $rel) {
                $rels[$rel->getAttribute('Id')] = $rel->getAttribute('Target');
            }
        }

        return $rels;
    }

    private function paragraph(DOMElement $p, ZipArchive $zip, array $rels, ?string $assetDir,
        string $assetUrlPrefix, string $assetNamePrefix, array &$counters): string
    {
        $prefix = '';
        foreach ($p->getElementsByTagNameNS(self::W, 'numPr') as $numPr) {
            $numId = null;
            foreach ($numPr->getElementsByTagNameNS(self::W, 'numId') as $node) {
                $numId = $node->getAttributeNS(self::W, 'val');
            }
            if ($numId !== null && $numId !== '') {
                $counters[$numId] = ($counters[$numId] ?? 0) + 1;
                $prefix = $counters[$numId].'. ';
            }
            break;
        }

        return $prefix.$this->inline($p, $zip, $rels, $assetDir, $assetUrlPrefix, $assetNamePrefix);
    }

    private function inline(DOMNode $node, ZipArchive $zip, array $rels, ?string $assetDir,
        string $assetUrlPrefix, string $assetNamePrefix): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }
            if ($child->namespaceURI === self::M && $child->localName === 'oMath') {
                $this->stats['formulas']++;
                $latex = trim($this->math($child));
                $out .= $latex === '' ? '' : ' \\('.$latex.'\\) ';
            } elseif ($child->namespaceURI === self::M && $child->localName === 'oMathPara') {
                foreach ($child->childNodes as $math) {
                    if ($math instanceof DOMElement && $math->localName === 'oMath') {
                        $this->stats['formulas']++;
                        $latex = trim($this->math($math));
                        $out .= $latex === '' ? '' : ' \\['.$latex.'\\] ';
                    }
                }
            } elseif ($child->localName === 'blip' && $child->namespaceURI === self::A) {
                $embed = $child->getAttributeNS(self::R, 'embed');
                $target = $rels[$embed] ?? null;
                if ($target) {
                    $out .= ' '.$this->imageToken($zip, $target, $assetDir, $assetUrlPrefix, $assetNamePrefix).' ';
                }
            } elseif ($child->localName === 't' && $child->namespaceURI === self::W) {
                $out .= $child->textContent;
            } elseif ($child->localName === 'tab' && $child->namespaceURI === self::W) {
                $out .= ' ';
            } elseif ($child->localName === 'br' && $child->namespaceURI === self::W) {
                $out .= ' ';
            } elseif ($child->localName === 'pPr' || $child->localName === 'rPr') {
                continue;
            } else {
                $out .= $this->inline($child, $zip, $rels, $assetDir, $assetUrlPrefix, $assetNamePrefix);
            }
        }

        return preg_replace('/[ \t]+/', ' ', $out) ?? $out;
    }

    private function imageToken(ZipArchive $zip, string $target, ?string $assetDir,
        string $assetUrlPrefix, string $assetNamePrefix): string
    {
        // Targets are like media/image.png or ../media/image.png relative to word/.
        $entry = str_starts_with($target, '/') ? ltrim($target, '/')
            : (str_contains($target, 'media/') ? substr($target, strpos($target, 'media/')) : 'word/'.$target);
        $data = $zip->getFromName($entry);
        if ($data === false) {
            $data = $zip->getFromName('word/'.$entry);
        }
        if ($data === false || $assetDir === null) {
            return '[Image]';
        }
        if (!is_dir($assetDir)) {
            mkdir($assetDir, 0775, true);
        }
        $name = $assetNamePrefix.preg_replace('/[^A-Za-z0-9_.-]+/', '-', basename($entry));
        if (!is_file($assetDir.'/'.$name)) {
            file_put_contents($assetDir.'/'.$name, $data);
        }
        $this->stats['images']++;

        return '[[image:'.rtrim($assetUrlPrefix, '/').'/'.$name.']]';
    }

    private function tableHtml(DOMElement $tbl, ZipArchive $zip, array $rels, ?string $assetDir,
        string $assetUrlPrefix, string $assetNamePrefix): string
    {
        $html = '<table>';
        foreach ($tbl->childNodes as $row) {
            if (!$row instanceof DOMElement || $row->localName !== 'tr') {
                continue;
            }
            $html .= '<tr>';
            foreach ($row->childNodes as $cell) {
                if (!$cell instanceof DOMElement || $cell->localName !== 'tc') {
                    continue;
                }
                $counters = [];
                $texts = [];
                foreach ($cell->childNodes as $child) {
                    if ($child instanceof DOMElement && $child->localName === 'p') {
                        $texts[] = trim($this->paragraph($child, $zip, $rels, $assetDir, $assetUrlPrefix, $assetNamePrefix, $counters));
                    }
                }
                $cellHtml = MockRichContent::tokensToHtml(implode(' ', array_filter($texts)));
                $html .= '<td>'.$cellHtml.'</td>';
            }
            $html .= '</tr>';
        }

        return $html.'</table>';
    }

    /** OMML -> LaTeX (subset covering fractions, scripts, radicals, n-ary, delimiters, matrices). */
    private function math(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }
            $out .= match ($child->localName) {
                'r' => $this->mathRun($child),
                'f' => '\\frac{'.$this->mathChild($child, 'num').'}{'.$this->mathChild($child, 'den').'}',
                'sSup' => '{'.$this->mathChild($child, 'e').'}^{'.$this->mathChild($child, 'sup').'}',
                'sSub' => '{'.$this->mathChild($child, 'e').'}_{'.$this->mathChild($child, 'sub').'}',
                'sSubSup' => '{'.$this->mathChild($child, 'e').'}_{'.$this->mathChild($child, 'sub').'}^{'.$this->mathChild($child, 'sup').'}',
                'rad' => $this->mathChild($child, 'deg') !== ''
                    ? '\\sqrt['.$this->mathChild($child, 'deg').']{'.$this->mathChild($child, 'e').'}'
                    : '\\sqrt{'.$this->mathChild($child, 'e').'}',
                'd' => $this->mathDelimiter($child),
                'nary' => $this->mathNary($child),
                'func' => $this->mathChild($child, 'fName').'\\left('.$this->mathChild($child, 'e').'\\right)',
                'acc' => $this->mathAccent($child),
                'bar' => '\\bar{'.$this->mathChild($child, 'e').'}',
                'limLow' => '\\lim_{'.$this->mathChild($child, 'lim').'}'.$this->mathChild($child, 'e'),
                'limUpp' => '{'.$this->mathChild($child, 'e').'}^{'.$this->mathChild($child, 'lim').'}',
                'm' => $this->mathMatrix($child),
                'eqArr' => '\\begin{aligned}'.implode('\\\\', array_map(
                    fn ($e) => $this->math($e), $this->mathChildren($child, 'e'))).'\\end{aligned}',
                'box', 'borderBox', 'phant' => $this->mathChild($child, 'e'),
                'groupChr' => $this->mathChild($child, 'e'),
                'oMath', 'e', 'num', 'den', 'sub', 'sup', 'deg', 'lim', 'fName' => $this->math($child),
                default => $this->mathUnknown($child),
            };
        }

        return $out;
    }

    private function mathUnknown(DOMElement $node): string
    {
        if (str_ends_with($node->localName, 'Pr')) {
            return '';
        }
        $this->stats['unknown_math']++;

        return $this->math($node);
    }

    private function mathRun(DOMElement $run): string
    {
        $text = '';
        foreach ($run->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 't') {
                $text .= $child->textContent;
            } elseif ($child instanceof DOMElement && $child->localName === 'sym') {
                $text .= $child->getAttributeNS(self::M, 'char');
            }
        }
        $text = str_replace(["\u{2061}", "\u{00a0}"], ['', ' '], $text);
        // Escape LaTeX specials that appear as literal text.
        return str_replace(['\\', '{', '}', '#', '%', '&'], ['\\backslash ', '\\{', '\\}', '\\#', '\\%', '\\&'], $text);
    }

    private function mathChildren(DOMElement $node, string $name): array
    {
        $found = [];
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $name) {
                $found[] = $child;
            }
        }

        return $found;
    }

    private function mathChild(DOMElement $node, string $name): string
    {
        $children = $this->mathChildren($node, $name);

        return $children ? trim($this->math($children[0])) : '';
    }

    private function mathDelimiter(DOMElement $node): string
    {
        $beg = '(';
        $end = ')';
        foreach ($node->getElementsByTagNameNS(self::M, 'begChr') as $chr) {
            $beg = $chr->getAttributeNS(self::M, 'val') ?: $beg;
        }
        foreach ($node->getElementsByTagNameNS(self::M, 'endChr') as $chr) {
            $end = $chr->getAttributeNS(self::M, 'val') ?: $end;
        }
        $inner = implode(',', array_map(fn ($e) => trim($this->math($e)), $this->mathChildren($node, 'e')));
        $escape = fn ($char) => in_array($char, ['{', '}'], true) ? '\\'.$char : $char;

        return '\\left'.$escape($beg).$inner.'\\right'.$escape($end);
    }

    private function mathNary(DOMElement $node): string
    {
        $chr = '\\sum';
        foreach ($node->getElementsByTagNameNS(self::M, 'chr') as $item) {
            $chr = match ($item->getAttributeNS(self::M, 'val')) {
                '∫' => '\\int', '∏' => '\\prod', '∑' => '\\sum', default => $item->getAttributeNS(self::M, 'val') ?: '\\sum',
            };
            break;
        }
        $sub = $this->mathChild($node, 'sub');
        $sup = $this->mathChild($node, 'sup');

        return $chr.($sub !== '' ? '_{'.$sub.'}' : '').($sup !== '' ? '^{'.$sup.'}' : '')
            .' '.$this->mathChild($node, 'e');
    }

    private function mathAccent(DOMElement $node): string
    {
        $command = '\\hat';
        foreach ($node->getElementsByTagNameNS(self::M, 'chr') as $item) {
            $command = match ($item->getAttributeNS(self::M, 'val')) {
                '⃗', '→' => '\\vec', '̇' => '\\dot', '̈' => '\\ddot', '̃' => '\\tilde',
                '¯' => '\\bar', default => '\\hat',
            };
            break;
        }

        return $command.'{'.$this->mathChild($node, 'e').'}';
    }

    private function mathMatrix(DOMElement $node): string
    {
        $rows = [];
        foreach ($this->mathChildren($node, 'mr') as $row) {
            $rows[] = implode(' & ', array_map(fn ($e) => trim($this->math($e)), $this->mathChildren($row, 'e')));
        }

        return '\\begin{pmatrix}'.implode('\\\\', $rows).'\\end{pmatrix}';
    }
}
