<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use SimpleXMLElement;
use ZipArchive;

class StudentRosterSheet
{
    private const MAIN_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    public function read(UploadedFile $file): array
    {
        $rows = strtolower($file->getClientOriginalExtension()) === 'xlsx'
            ? $this->xlsxRows($file)
            : $this->csvRows($file);

        if (count($rows) < 2) {
            throw ValidationException::withMessages(['file' => 'The roster must contain a header and at least one student row.']);
        }

        $headers = array_map([$this, 'header'], $rows[0]);
        $columns = [];
        foreach ([
            'roll' => ['ROLLNO', 'ROLL NO', 'ROLL NUMBER', 'ROLLNO.'],
            'class' => ['CLASS', 'CLASS NAME', 'BATCH'],
            'name' => ['NAME', 'STUDENT NAME'],
            'phone' => ['PHONENO', 'PHONE NO', 'PHONE', 'MOBILE', 'MOBILE NO'],
            'email' => ['EMAILID', 'EMAIL ID', 'EMAIL'],
            'password' => ['PASSWORD', 'NEW PASSWORD', 'TEMPORARY PASSWORD'],
        ] as $field => $aliases) {
            foreach ($headers as $index => $header) {
                if (in_array($header, $aliases, true)) {
                    $columns[$field] = $index;
                    break;
                }
            }
        }

        foreach (['roll', 'class', 'name'] as $required) {
            if (!isset($columns[$required])) {
                throw ValidationException::withMessages(['file' => 'Required columns are ROLLNO, CLASS, and NAME.']);
            }
        }

        $records = [];
        foreach (array_slice($rows, 1) as $offset => $row) {
            $values = [];
            foreach (['roll', 'class', 'name', 'phone', 'email', 'password'] as $field) {
                $values[$field] = isset($columns[$field])
                    ? trim((string) ($row[$columns[$field]] ?? ''))
                    : '';
            }
            if ($values['roll'] === '' && $values['class'] === '' && $values['name'] === '') {
                continue;
            }
            $line = $offset + 2;
            if ($values['roll'] === '' || $values['class'] === '' || $values['name'] === '') {
                throw ValidationException::withMessages(['file' => "Row $line needs a roll number, class, and student name."]);
            }
            if (mb_strlen($values['roll']) > 40 || mb_strlen($values['class']) > 80
                || mb_strlen($values['name']) > 120 || mb_strlen($values['phone']) > 40
                || mb_strlen($values['email']) > 255 || strlen($values['password']) > 72) {
                throw ValidationException::withMessages(['file' => "Row $line has a value longer than the supported field size."]);
            }
            if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages(['file' => "Row $line has an invalid email address."]);
            }
            $records[] = $values;
            if (count($records) > 5000) {
                throw ValidationException::withMessages(['file' => 'Import up to 5,000 student rows at a time.']);
            }
        }

        if (!$records) {
            throw ValidationException::withMessages(['file' => 'No student rows were found.']);
        }

        return $records;
    }

    private function header(mixed $value): string
    {
        $value = mb_strtoupper(trim((string) $value));
        return preg_replace('/\s+/', ' ', $value) ?? $value;
    }

    private function csvRows(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'The uploaded roster could not be read.']);
        }

        $rows = [];
        while (($row = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
            if (isset($row[0]) && is_string($row[0])) {
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]) ?? $row[0];
            }
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    public function analysisRows(UploadedFile $file): array
    {
        return in_array(strtolower($file->getClientOriginalExtension()), ['xlsx', 'xls'], true)
            ? $this->xlsxRows($file) : $this->csvRows($file);
    }

    private function xlsxRows(UploadedFile $file): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw ValidationException::withMessages(['file' => 'XLSX upload is unavailable on this server. Save the sheet as CSV UTF-8 and upload that file.']);
        }

        $zip = new ZipArchive();
        if ($zip->open($file->getRealPath()) !== true) {
            throw ValidationException::withMessages(['file' => 'The Excel file is damaged or unreadable.']);
        }

        try {
            $strings = [];
            $sharedXml = $this->xlsxPart($zip, 'xl/sharedStrings.xml');
            if ($sharedXml !== false) {
                $shared = $this->xml($sharedXml);
                $shared->registerXPathNamespace('x', self::MAIN_NS);
                foreach ($shared->xpath('/x:sst/x:si') ?: [] as $item) {
                    $item->registerXPathNamespace('x', self::MAIN_NS);
                    $texts = $item->xpath('.//x:t') ?: [];
                    $strings[] = implode('', array_map(static fn ($text) => (string) $text, $texts));
                }
            }

            $sheetXml = $this->xlsxPart($zip, 'xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                throw ValidationException::withMessages(['file' => 'The first worksheet could not be found.']);
            }
            $sheet = $this->xml($sheetXml);
            $sheet->registerXPathNamespace('x', self::MAIN_NS);
            $rows = [];
            foreach ($sheet->xpath('/x:worksheet/x:sheetData/x:row') ?: [] as $rowNode) {
                $rowNode->registerXPathNamespace('x', self::MAIN_NS);
                $rowValues = [];
                foreach ($rowNode->xpath('./x:c') ?: [] as $cell) {
                    $attributes = $cell->attributes();
                    $reference = (string) ($attributes['r'] ?? '');
                    if (!preg_match('/^([A-Z]+)\d+$/iD', $reference, $match)) {
                        continue;
                    }
                    $column = 0;
                    foreach (str_split(strtoupper($match[1])) as $letter) {
                        $column = $column * 26 + ord($letter) - 64;
                    }
                    $cell->registerXPathNamespace('x', self::MAIN_NS);
                    $type = (string) ($attributes['t'] ?? '');
                    if ($type === 'inlineStr') {
                        $texts = $cell->xpath('./x:is//x:t') ?: [];
                        $value = implode('', array_map(static fn ($text) => (string) $text, $texts));
                    } else {
                        $nodes = $cell->xpath('./x:v');
                        $value = isset($nodes[0]) ? (string) $nodes[0] : '';
                        if ($type === 's' && $value !== '') {
                            $value = $strings[(int) $value] ?? '';
                        }
                    }
                    $rowValues[$column - 1] = $value;
                }
                if ($rowValues) {
                    if (max(array_keys($rowValues)) > 1023 || count($rows) >= 5001) {
                        throw ValidationException::withMessages(['file' => 'Spreadsheet dimensions exceed the supported limit.']);
                    }
                    $rows[] = array_replace(array_fill(0, max(array_keys($rowValues)) + 1, ''), $rowValues);
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function xlsxPart(ZipArchive $zip, string $path): string|false
    {
        $entry = $zip->statName($path);
        if (!$entry) return false;
        if ($entry['size'] > 8 * 1024 * 1024) {
            throw ValidationException::withMessages(['file' => 'An Excel worksheet part exceeds the supported size.']);
        }

        return $zip->getFromName($path);
    }

    private function xml(string $contents): SimpleXMLElement
    {
        $xml = simplexml_load_string($contents, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        if (!$xml) {
            throw ValidationException::withMessages(['file' => 'The Excel file contains invalid worksheet data.']);
        }

        return $xml;
    }
}
