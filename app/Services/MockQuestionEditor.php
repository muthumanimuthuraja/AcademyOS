<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Faculty question editor data layer.
 *
 * Sources: published mocks (preferred; editing updates the mock JSON and
 * the matching bank row), the question bank, and PDF/DOCX imports.
 * Attempts' answers are never altered; stored scores recalc on key edits.
 */
class MockQuestionEditor
{
    public const FIELDS = ['subject', 'grade', 'chapter', 'portion', 'difficulty', 'kind',
        'question', 'option_a', 'option_b', 'option_c', 'option_d', 'answer', 'solution'];

    public function __construct(private MockQuestionValidator $validator)
    {
    }

    /** All questions for a track with filters applied. */
    public function list(int $tenantId, string $track, array $filters = []): array
    {
        $items = [];
        $source = $filters['source'] ?? 'all';

        if (in_array($source, ['all', 'mock'], true)) {
            $mocks = DB::table($track.'_mocks')->where('tenant_id', $tenantId)
                ->when(!empty($filters['mock_id']), fn ($q) => $q->where('id', (int) $filters['mock_id']))
                ->orderByDesc('id')->get(['id', 'title', 'grade', 'questions']);
            foreach ($mocks as $mock) {
                $questions = json_decode($mock->questions, true) ?: [];
                $paperErrors = $this->validator->paperErrors($questions, $track);
                foreach ($questions as $index => $row) {
                    $items[] = $this->item($track, 'mock', $mock->id, $mock->title, $row, $index, $paperErrors);
                }
            }
        }
        if (in_array($source, ['all', 'bank'], true)) {
            $bank = DB::table($track.'_questions')->where('tenant_id', $tenantId)->orderBy('id')
                ->get(['id', 'grade', 'content']);
            foreach ($bank as $record) {
                $row = json_decode($record->content, true) ?: [];
                $row['grade'] = $row['grade'] ?? $record->grade;
                $items[] = $this->item($track, 'bank', $record->id, 'Question bank', $row, null, []);
            }
        }
        if (in_array($source, ['all', 'import'], true)) {
            $imports = DB::table('mock_pdf_imports')->where('tenant_id', $tenantId)
                ->where('track', $track)
                ->when(!empty($filters['import_id']), fn ($q) => $q->where('id', (int) $filters['import_id']))
                ->orderByDesc('id')->get(['id', 'title', 'grade', 'status', 'questions']);
            foreach ($imports as $import) {
                $questions = json_decode($import->questions, true) ?: [];
                $paperErrors = $this->validator->paperErrors($questions, $track);
                foreach ($questions as $index => $row) {
                    $items[] = $this->item($track, 'import', $import->id,
                        $import->title.' ('.$import->status.')', $row, $index, $paperErrors);
                }
            }
        }

        return array_values(array_filter($items, function ($item) use ($filters) {
            if (!empty($filters['subject']) && $item['row']['subject'] !== $filters['subject']) return false;
            if (!empty($filters['number']) && (int) $item['number'] !== (int) $filters['number']) return false;
            if (($filters['status'] ?? 'all') === 'errors' && $item['errors'] === []) return false;
            if (($filters['status'] ?? 'all') === 'ok' && $item['errors'] !== []) return false;
            if (!empty($filters['q'])) {
                $haystack = mb_strtolower(implode(' ', [
                    $item['source_label'], $item['row']['subject'] ?? '', $item['row']['chapter'] ?? '',
                    $item['row']['question'] ?? '', implode(' ', $item['errors']),
                ]));
                if (!str_contains($haystack, mb_strtolower(trim($filters['q'])))) return false;
            }

            return true;
        }));
    }

    public function sources(int $tenantId, string $track): array
    {
        return [
            'mocks' => DB::table($track.'_mocks')->where('tenant_id', $tenantId)
                ->orderByDesc('id')->get(['id', 'title', 'grade']),
            'imports' => DB::table('mock_pdf_imports')->where('tenant_id', $tenantId)
                ->where('track', $track)->orderByDesc('id')->get(['id', 'title', 'grade', 'status']),
        ];
    }

    /** Load one question for editing. $number = source_number (mock/import) or bank id. */
    public function find(int $tenantId, string $track, string $source, int $id, ?int $number): array
    {
        if ($source === 'bank') {
            $record = DB::table($track.'_questions')->where('tenant_id', $tenantId)->find($id);
            abort_unless($record, 404);
            $row = json_decode($record->content, true) ?: [];
            $row['grade'] = $row['grade'] ?? $record->grade;

            return ['row' => $row, 'label' => 'Question bank #'.$id, 'attempts' => 0,
                'errors' => $this->validator->errors($row, $track), 'paper_errors' => []];
        }
        $record = $source === 'mock'
            ? DB::table($track.'_mocks')->where('tenant_id', $tenantId)->find($id)
            : DB::table('mock_pdf_imports')->where('tenant_id', $tenantId)->where('track', $track)->find($id);
        abort_unless($record, 404);
        $questions = json_decode($record->questions, true) ?: [];
        foreach ($questions as $index => $row) {
            if ((int) ($row['source_number'] ?? ($index + 1)) === (int) $number) {
                $attempts = $source === 'mock'
                    ? DB::table($track.'_attempts')->where($track.'_mock_id', $id)->count() : 0;

                return ['row' => $row, 'label' => $record->title, 'attempts' => $attempts,
                    'errors' => $this->validator->errors($row, $track),
                    'paper_errors' => $this->validator->paperErrors($questions, $track)];
            }
        }
        abort(404);
    }

    /**
     * Save an edit. Returns a summary of what was synchronized.
     * Attempt answers untouched; stored scores recalculated for edited mocks.
     */
    public function save(int $tenantId, string $track, string $source, int $id, ?int $number,
        array $data, ?int $userId, ?string $note): array
    {
        return DB::transaction(function () use ($tenantId, $track, $source, $id, $number, $data, $userId, $note) {
            $current = $this->find($tenantId, $track, $source, $id, $number);
            $old = $current['row'];
            $row = $this->merge($old, $data, $userId, $note);
            $summary = ['mock' => 0, 'bank' => 0, 'import' => 0];

            if ($source === 'mock') {
                $summary['mock'] = $this->updateMockQuestion($tenantId, $track, $id, $number, $row);
                $summary['bank'] = $this->syncBank($tenantId, $track, $old, $row);
            } elseif ($source === 'bank') {
                $summary['bank'] = $this->updateBankRow($tenantId, $track, $id, $row);
                $summary['mock'] = $this->syncMocks($tenantId, $track, $old, $row);
            } else {
                $summary['import'] = $this->updateImportQuestion($tenantId, $track, $id, $number, $row);
                $import = DB::table('mock_pdf_imports')->where('tenant_id', $tenantId)->find($id);
                if ($import && !empty($import->mock_id)) {
                    $summary['mock'] = $this->updateMockQuestion($tenantId, $track, (int) $import->mock_id, $number, $row);
                    $summary['bank'] = $this->syncBank($tenantId, $track, $old, $row);
                }
            }
            $summary['errors'] = $this->validator->errors($row, $track);

            return $summary;
        }, 3);
    }

    /** Merge edited plain fields, preserving rich html for unchanged fields. */
    public function merge(array $old, array $data, ?int $userId = null, ?string $note = null): array
    {
        $row = $old;
        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $data)) {
                $row[$field] = $field === 'grade' ? (int) $data[$field] : trim((string) $data[$field]);
            }
        }
        $row['answer'] = ($row['kind'] ?? '') === 'mcq'
            ? strtoupper(trim((string) ($row['answer'] ?? ''))) : trim((string) ($row['answer'] ?? ''));

        foreach (MockRichContent::FIELDS as $field) {
            $newPlain = (string) ($row[$field] ?? '');
            $oldPlain = (string) ($old[$field] ?? '');
            if ($newPlain === $oldPlain) {
                continue; // keep existing *_html (images/tables/formulas) untouched
            }
            $oldHtml = (string) ($old[$field.'_html'] ?? '');
            if (str_contains($newPlain, '[[') || str_contains($newPlain, '$')
                || str_contains($newPlain, '\\(') || str_contains($newPlain, '\\[')
                || str_contains($newPlain, '[Image]') || str_contains($newPlain, '[Table]')
                || str_contains($newPlain, '|')) {
                // Faculty edited text around an existing figure: restore
                // it from the old html instead of dropping it on rebuild.
                $built = MockRichContent::buildHtml(
                    [$field => MockRichContent::restorePlaceholderTokens($newPlain, $oldHtml)]);
                $row[$field] = $built[$field];
                if (!empty($built[$field.'_html'])) {
                    $row[$field.'_html'] = $built[$field.'_html'];
                } else {
                    unset($row[$field.'_html']);
                }
            } elseif ((str_contains($newPlain, '[Image]') || str_contains($newPlain, '[Table]'))
                && (str_contains($oldHtml, '<img') || str_contains($oldHtml, '<table'))) {
                // Faculty edited text around an existing figure/table:
                // re-insert the original figure/table tags at the placeholders.
                $row[$field.'_html'] = $this->restoreFigures($newPlain, $oldHtml);
            } else {
                unset($row[$field.'_html']); // stale rich html must not shadow the edit
            }
        }
        $row = app(MockQuestionNormalizer::class)->normalizeRow($row);
        $row['_edited_at'] = now()->toIso8601String();
        if ($userId) $row['_edited_by'] = $userId;
        if ($note !== null && trim($note) !== '') $row['_editor_note'] = trim($note);

        return $row;
    }

    private function restoreFigures(string $plain, string $oldHtml): string
    {
        preg_match_all('/<img[^>]*>|<table.*?<\/table>/is', $oldHtml, $found);
        $figures = $found[0];
        $html = '';
        $parts = preg_split('/(\[Image\]|\[Table\])/', $plain, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        foreach ($parts as $part) {
            if ($part === '[Image]' || $part === '[Table]') {
                $html .= array_shift($figures) ?? '';
            } else {
                $html .= nl2br(htmlspecialchars(MockRichContent::normalizeMath($part), ENT_QUOTES, 'UTF-8'));
            }
        }

        return MockRichContent::sanitize(trim($html));
    }

    private function item(string $track, string $source, int $id, string $label, array $row,
        ?int $index, array $paperErrors): array
    {
        $number = $source === 'bank'
            ? (int) ($row['source_number'] ?? $id)
            : (int) ($row['source_number'] ?? (($index ?? 0) + 1));

        return [
            'source' => $source, 'source_id' => $id, 'source_label' => $label,
            'number' => $number, 'row' => $row,
            'errors' => $this->validator->errors($row, $track),
            'paper_errors' => $paperErrors,
        ];
    }

    private function updateMockQuestion(int $tenantId, string $track, int $mockId, ?int $number, array $row): int
    {
        $mock = DB::table($track.'_mocks')->where('tenant_id', $tenantId)->find($mockId);
        if (!$mock) return 0;
        $questions = json_decode($mock->questions, true) ?: [];
        $changed = 0;
        foreach ($questions as $index => $existing) {
            if ((int) ($existing['source_number'] ?? ($index + 1)) === (int) $number) {
                $questions[$index] = array_merge($existing, $row);
                $changed++;
            }
        }
        if ($changed) {
            DB::table($track.'_mocks')->where('id', $mockId)->update([
                'questions' => json_encode($questions, JSON_THROW_ON_ERROR), 'updated_at' => now(),
            ]);
            $this->recalcMockScores($track, $mockId);
        }

        return $changed;
    }

    /** Recompute stored score of every submitted attempt of a mock after a
     * question/answer edit, so rank/certificate match recomputed marks. */
    private function recalcMockScores(string $track, int $mockId): void
    {
        $mock = DB::table($track.'_mocks')->find($mockId);
        if (!$mock) return;
        $papers = app($track === 'jee' ? JeeMockPaper::class : ($track === 'prime' ? PrimeMockPaper::class : NeetMockPaper::class));
        $attemptSvc = app($track === 'jee' ? JeeMockAttempts::class : ($track === 'prime' ? PrimeMockAttempts::class : NeetMockAttempts::class));
        $invalid = app(MockExamSettings::class)->invalidQuestions($mock);
        $attempts = DB::table($track.'_attempts')->where($track.'_mock_id', $mockId)
            ->whereNotNull('submitted_at')->get();
        foreach ($attempts as $a) {
            $state = json_decode($a->state ?: '{}', true) ?: [];
            $marks = $papers->results($attemptSvc->paper($mock, $a), $state, $invalid)['totals']['marks'];
            if ((int) $a->score !== (int) $marks)
                DB::table($track.'_attempts')->where('id', $a->id)->update(['score' => (int) $marks]);
        }
    }

    private function updateImportQuestion(int $tenantId, string $track, int $importId, ?int $number, array $row): int
    {
        $import = DB::table('mock_pdf_imports')->where('tenant_id', $tenantId)
            ->where('track', $track)->find($importId);
        if (!$import) return 0;
        $questions = json_decode($import->questions, true) ?: [];
        $changed = 0;
        foreach ($questions as $index => $existing) {
            if ((int) ($existing['source_number'] ?? ($index + 1)) === (int) $number) {
                $questions[$index] = array_merge($existing, $row);
                $changed++;
            }
        }
        if ($changed) {
            $report = app(MockPdfImportParser::class)->validate($track, $questions);
            $oldReport = json_decode($import->report, true) ?: [];
            $report['rich'] = $oldReport['rich'] ?? null;
            DB::table('mock_pdf_imports')->where('id', $importId)->update([
                'questions' => json_encode($questions, JSON_THROW_ON_ERROR),
                'report' => json_encode($report, JSON_THROW_ON_ERROR),
                'status' => $import->status === 'published' ? 'published'
                    : ($report['publishable'] ? 'preview' : 'needs_correction'),
                'updated_at' => now(),
            ]);
        }

        return $changed;
    }

    private function updateBankRow(int $tenantId, string $track, int $bankId, array $row): int
    {
        return DB::table($track.'_questions')->where('tenant_id', $tenantId)->where('id', $bankId)->update([
            'grade' => (int) ($row['grade'] ?? 12), 'subject' => $row['subject'], 'kind' => $row['kind'],
            'chapter' => $row['chapter'] ?? '', 'portion' => $row['portion'] ?? '',
            'difficulty' => $row['difficulty'] ?? '',
            'fingerprint' => self::fingerprint($row),
            'content' => json_encode($row, JSON_THROW_ON_ERROR), 'updated_at' => now(),
        ]);
    }

    /** Update the bank row matching a mock/import question, if identifiable. */
    private function syncBank(int $tenantId, string $track, array $old, array $row): int
    {
        $bank = DB::table($track.'_questions')->where('tenant_id', $tenantId)
            ->get(['id', 'content', 'fingerprint']);
        foreach ($bank as $record) {
            $content = json_decode($record->content, true) ?: [];
            if ($this->sameQuestion($content, $old) || $record->fingerprint === self::fingerprint($old)) {
                return $this->updateBankRow($tenantId, $track, $record->id, array_merge($content, $row));
            }
        }

        return 0;
    }

    /** Update every published mock containing the bank question being edited. */
    private function syncMocks(int $tenantId, string $track, array $old, array $row): int
    {
        $changed = 0;
        $mocks = DB::table($track.'_mocks')->where('tenant_id', $tenantId)->get(['id', 'questions']);
        foreach ($mocks as $mock) {
            $questions = json_decode($mock->questions, true) ?: [];
            $dirty = false;
            foreach ($questions as $index => $existing) {
                if ($this->sameQuestion($existing, $old)) {
                    $questions[$index] = array_merge($existing, $row);
                    $dirty = true;
                    $changed++;
                }
            }
            if ($dirty) {
                DB::table($track.'_mocks')->where('id', $mock->id)->update([
                    'questions' => json_encode($questions, JSON_THROW_ON_ERROR), 'updated_at' => now(),
                ]);
                $this->recalcMockScores($track, (int) $mock->id);
            }
        }

        return $changed;
    }

    private function sameQuestion(array $a, array $b): bool
    {
        if (!empty($a['source_number']) && !empty($b['source_number'])
            && (int) $a['source_number'] === (int) $b['source_number']
            && ($a['subject'] ?? '') === ($b['subject'] ?? '')
            && ($a['chapter'] ?? '') === ($b['chapter'] ?? '')
            && ($a['chapter'] ?? '') !== '') {
            return true;
        }

        return trim((string) ($a['question'] ?? '')) !== ''
            && trim((string) ($a['question'] ?? '')) === trim((string) ($b['question'] ?? ''))
            && ($a['subject'] ?? '') === ($b['subject'] ?? '');
    }

    public static function fingerprint(array $row): string
    {
        return hash('sha256', strtolower(trim(($row['subject'] ?? '').' '.($row['question'] ?? ''))));
    }
}
