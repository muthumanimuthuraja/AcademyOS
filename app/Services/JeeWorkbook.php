<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class JeeWorkbook
{
    public function csv(string $path): string
    {
        if (!class_exists(ZipArchive::class)) {
            $this->invalid('Excel upload requires the PHP ZIP extension. Save as CSV UTF-8 on this server.');
        }
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            $this->invalid('Choose a valid Excel .xlsx workbook.');
        }

        try {
            $workbook = $this->xml($zip, 'xl/workbook.xml');
            $sheet = $workbook->query('//*[local-name()="sheets"]/*[local-name()="sheet"]')->item(0);
            $relationship = $sheet?->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
            $relations = $this->xml($zip, 'xl/_rels/workbook.xml.rels');
            $file = null;
            foreach ($relations->query('//*[local-name()="Relationship"]') as $item) {
                if ($relationship && $item->getAttribute('Id') === $relationship && $item->getAttribute('TargetMode') !== 'External') {
                    $target = $item->getAttribute('Target');
                    $file = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/'.$target;
                    break;
                }
            }
            if (!$file || !preg_match('~\Axl/worksheets/[A-Za-z0-9_.-]+\.xml\z~D', $file)) {
                $this->invalid('The first sheet must be a worksheet in this Excel file.');
            }

            $shared = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                $strings = $this->xml($zip, 'xl/sharedStrings.xml');
                foreach ($strings->query('/*[local-name()="sst"]/*[local-name()="si"]') as $element) {
                    $shared[] = $this->cellText($strings, $element);
                }
            }
            $cells = $this->xml($zip, $file);
            $rows = $cells->query('//*[local-name()="sheetData"]/*[local-name()="row"]');
            if ($rows->length < 1 || $rows->length > 501) {
                $this->invalid('Keep the first sheet to one header row and at most 500 questions.');
            }

            $stream = fopen('php://temp', 'w+');
            try {
                foreach ($rows as $row) {
                    $values = array_fill(0, 13, '');
                    foreach ($cells->query('./*[local-name()="c"]', $row) as $cell) {
                        $raw = $cells->query('./*[local-name()="v"]', $cell)->item(0)?->textContent;
                        $value = match ($cell->getAttribute('t')) {
                            'inlineStr' => $this->cellText($cells, $cell),
                            's' => $shared[$raw] ?? '',
                            default => $raw ?? '',
                        };
                        if ($cells->query('./*[local-name()="f"]', $cell)->length) {
                            $this->invalid('Replace Excel formulas with their plain values before importing.');
                        }
                        if (strlen($value) > 24000) {
                            $this->invalid('A cell is too long for the question template.');
                        }
                        if ($value === '') {
                            continue;
                        }
                        if (!preg_match('/\A([A-M])[1-9][0-9]*\z/D', $cell->getAttribute('r'), $match)) {
                            $this->invalid('Use columns A to M in the template order.');
                        }
                        $values[ord($match[1]) - ord('A')] = $value;
                    }
                    if (implode('', $values) !== '') {
                        fputcsv($stream, $values, ',', '"', '');
                        if (ftell($stream) > 2 * 1024 * 1024) {
                            $this->invalid('Split the workbook into smaller imports.');
                        }
                    }
                }
                rewind($stream);

                return stream_get_contents($stream);
            } finally {
                fclose($stream);
            }
        } finally {
            $zip->close();
        }
    }

    private function xml(ZipArchive $zip, string $entry): DOMXPath
    {
        $stat = $zip->statName($entry);
        if (!$stat || $stat['size'] > 6 * 1024 * 1024) {
            $this->invalid('The workbook contains an oversized or missing sheet.');
        }
        $content = $zip->getFromName($entry);
        $doc = new DOMDocument();
        if (!$content || str_contains($content, "\0") || stripos($content, '<!DOCTYPE') !== false
            || !@$doc->loadXML($content, LIBXML_NONET)) {
            $this->invalid('The workbook contains invalid XML.');
        }

        return new DOMXPath($doc);
    }

    private function cellText(DOMXPath $xpath, DOMElement $node): string
    {
        $text = '';
        foreach ($xpath->query('.//*[local-name()="t" and not(ancestor::*[local-name()="rPh"])]', $node) as $part) {
            $text .= $part->textContent;
        }

        return $text;
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['questions' => $message]);
    }
}
