<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Repair live formatting errors that normalization alone cannot fix
 * because live stored rows differ from the bundled corrected papers
 * (e.g. GT-10 JEE Q49 solution raw ASCII grid, NEET Q140 options split
 * across a grid table with literal $$, NEET Q49 match figure with a
 * blank LIST-II).
 *
 * For every bank row, mock question and import question:
 *  1. normalizeRow() (rebuilds stale *_html, collapsed grids -> tables);
 *  2. if the row still has validator errors and it belongs to a bundled
 *     GT paper (mock title / chapter "GT 09|10|11" + source_number),
 *     sync its content fields from the bundled corrected row.
 * Answers are never changed: a bundled row whose answer differs from
 * the live row is skipped and reported. Attempts are never touched.
 * Idempotent; dry-run reports per mock/question without writing.
 */
class MockQuestionFormattingRepair
{
    private const CONTENT_FIELDS = ['subject', 'grade', 'chapter', 'portion', 'difficulty',
        'kind', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'solution',
        'question_html', 'option_a_html', 'option_b_html', 'option_c_html',
        'option_d_html', 'solution_html', 'source_number'];

    public function __construct(
        private MockQuestionNormalizer $normalizer,
        private MockQuestionValidator $validator,
        private MockGtPaperPublisher $publisher,
    ) {
    }

    public function run(int $tenantId, bool $dryRun = false): array
    {
        $report = ['dry_run' => $dryRun, 'tracks' => [], 'normalization_errors' => []];
        $bundled = [];
        $bundledByStem = [];
        foreach (['jee', 'neet'] as $track) {
            foreach (['gt01','gt02','gt03','gt04','gt05','gt06','gt07','gt08','gt09','gt10','gt11','gt12','gt13','gt14','gt15','fpot1', 'fpot2'] as $gt) {
                // GT-13 is JEE-only so far: skip tracks with no bundled paper.
                if (!is_file(resource_path('question-banks/'.$gt.'/'.$track.'-'.$gt.'.json'))) {
                    continue;
                }
                foreach ($this->publisher->rows($track, $gt) as $row) {
                    $row = $this->normalizer->normalizeRow($row);
                    $bundled[$track][$gt][(int) $row['source_number']] = $row;
                    $bundledByStem[$track][self::stemKey((string) ($row['question'] ?? ''))][] = $row;
                }
            }
        }

        $work = function () use ($tenantId, $dryRun, $bundled, $bundledByStem, &$report) {
            foreach (['jee', 'neet'] as $track) {
                $stats = ['bank' => [], 'mocks' => [], 'imports' => [],
                    'synced' => 0, 'normalized' => 0, 'skipped_answer_mismatch' => [], 'synced_options_only' => [],
                    'still_flagged' => []];
                $repair = function (array $row, ?string $gt, string $where) use ($track, $bundled, $bundledByStem, &$stats, &$report) {
                    $before = $this->validator->errors($row, $track);
                    if (!empty($row['_normalization_error'])) {
                        $report['normalization_errors'][] = strtoupper($track).' '
                            .($row['chapter'] ?? '?').' Q'.($row['source_number'] ?? '?')
                            .' ('.$where.'): '.$row['_normalization_error'];
                    }
                    $fixed = $this->normalizer->normalizeRow($row);
                    $synced = false;
                    if ($this->validator->errors($fixed, $track) !== []) {
                        // Identify the bundled source row even when the
                        // live row lost its GT identity: practice mock
                        // (no GT in title), bank rows without
                        // source_number, portion "Question 69", or an
                        // exact stem match against a bundled paper.
                        $source = $this->bundledSource($row, $gt, $bundled[$track] ?? [],
                            $bundledByStem[$track] ?? []);
                        if ($source !== null) {
                            if (strtoupper(trim((string) ($source['answer'] ?? '')))
                                !== strtoupper(trim((string) ($row['answer'] ?? '')))) {
                                // Broken match mappings: restoring the
                                // full source options in source order
                                // keeps the live answer letter meaning
                                // the same option, so sync options only
                                // and never touch the answer.
                                $brokenMapping = $this->normalizer->isMatch($row)
                                    && collect(['a', 'b', 'c', 'd'])->contains(fn ($l) =>
                                        preg_match('/\A-\s*\(/', trim((string) ($row['option_'.$l] ?? '')))
                                        || $this->normalizer->normalizeMappingOption((string) ($row['option_'.$l] ?? '')) === null);
                                if ($brokenMapping) {
                                    foreach (['option_a', 'option_b', 'option_c', 'option_d',
                                              'option_a_html', 'option_b_html', 'option_c_html', 'option_d_html'] as $field) {
                                        if (array_key_exists($field, $source)) {
                                            $fixed[$field] = $source[$field];
                                        } else {
                                            unset($fixed[$field]);
                                        }
                                    }
                                    if (str_contains((string) ($fixed['_normalization_error'] ?? ''), 'Match')) {
                                        unset($fixed['_normalization_error']);
                                    }
                                    $synced = true;
                                    $stats['synced']++;
                                    $stats['synced_options_only'][] = $where.' Q'
                                        .($row['source_number'] ?? '?')
                                        .' mapping options restored from bundled paper; live answer kept';
                                } else {
                                    $stats['skipped_answer_mismatch'][] = $where.' Q'
                                        .($row['source_number'] ?? '?').' live answer '
                                        .($row['answer'] ?? '').' != bundled '.$source['answer'];
                                }
                            } else {
                                foreach (self::CONTENT_FIELDS as $field) {
                                    if (array_key_exists($field, $source)) {
                                        $fixed[$field] = $source[$field];
                                    } else {
                                        unset($fixed[$field]);
                                    }
                                }
                                unset($fixed['_normalization_error']);
                                $synced = true;
                                $stats['synced']++;
                            }
                        }
                    }
                    $after = $this->validator->errors($fixed, $track);
                    if ($after !== []) {
                        $stats['still_flagged'][] = $where.' Q'.($row['source_number'] ?? '?')
                            .': '.implode(' ', $after);
                    }
                    if ($fixed !== $row && !$synced) {
                        $stats['normalized']++;
                    }

                    return [$fixed, $before, $after, $synced];
                };

                foreach (DB::table($track.'_questions')->where('tenant_id', $tenantId)->get() as $record) {
                    $row = json_decode($record->content, true) ?: [];
                    $gt = $this->gtFromChapter((string) ($row['chapter'] ?? ''));
                    [$fixed, $before, $after, $synced] = $repair($row, $gt, 'bank #'.$record->id);
                    if ($fixed !== $row) {
                        $stats['bank'][] = ['id' => (int) $record->id,
                            'question' => $row['source_number'] ?? null,
                            'synced_from_bundled' => $synced,
                            'errors_before' => count($before), 'errors_after' => count($after)];
                        if (!$dryRun) {
                            DB::table($track.'_questions')->where('id', $record->id)->update([
                                'subject' => $fixed['subject'] ?? $record->subject,
                                'kind' => $fixed['kind'] ?? $record->kind,
                                'fingerprint' => MockQuestionEditor::fingerprint($fixed),
                                'content' => json_encode($fixed, JSON_THROW_ON_ERROR),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }

                foreach (DB::table($track.'_mocks')->where('tenant_id', $tenantId)->get() as $mock) {
                    $questions = json_decode($mock->questions, true) ?: [];
                    $gt = $this->gtFromTitle((string) $mock->title);
                    $changed = [];
                    $fixedQuestions = [];
                    foreach ($questions as $index => $row) {
                        $row = is_array($row) ? $row : [];
                        if (empty($row['source_number']) && $gt !== null
                            && count($questions) === count($bundled[$track][$gt])) {
                            $row['source_number'] = $index + 1;
                        }
                        [$fixed, $before, $after, $synced] = $repair(
                            $row, $gt ?? $this->gtFromChapter((string) ($row['chapter'] ?? '')),
                            'mock #'.$mock->id.' '.$mock->title);
                        if ($fixed !== $row) {
                            $changed[] = ['question' => $row['source_number'] ?? ($index + 1),
                                'synced_from_bundled' => $synced,
                                'errors_before' => count($before),
                                'errors_after' => count($after)];
                        }
                        $fixedQuestions[] = $fixed;
                    }
                    if ($changed !== []) {
                        $stats['mocks'][] = ['id' => (int) $mock->id, 'title' => $mock->title,
                            'changed' => $changed,
                            'attempts' => DB::table($track.'_attempts')
                                ->where($track.'_mock_id', $mock->id)->count()];
                        if (!$dryRun) {
                            DB::table($track.'_mocks')->where('id', $mock->id)->update([
                                'questions' => json_encode($fixedQuestions, JSON_THROW_ON_ERROR),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }

                foreach (DB::table('mock_pdf_imports')->where('tenant_id', $tenantId)
                    ->where('track', $track)->get() as $import) {
                    $questions = json_decode($import->questions, true) ?: [];
                    $fixedQuestions = [];
                    $changed = 0;
                    foreach ($questions as $row) {
                        $row = is_array($row) ? $row : [];
                        [$fixed] = $repair($row,
                            $this->gtFromChapter((string) ($row['chapter'] ?? '')),
                            'import #'.$import->id);
                        if ($fixed !== $row) {
                            $changed++;
                        }
                        $fixedQuestions[] = $fixed;
                    }
                    if ($changed > 0) {
                        $stats['imports'][] = ['id' => (int) $import->id, 'changed' => $changed];
                        if (!$dryRun) {
                            DB::table('mock_pdf_imports')->where('id', $import->id)->update([
                                'questions' => json_encode($fixedQuestions, JSON_THROW_ON_ERROR),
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
        $report['normalization_errors'] = array_values(array_unique($report['normalization_errors']));

        return $report;
    }

    /** Bundled source row for a live row: GT + source_number, then
     *  GT + portion number ("Question 69"), then exact stem match
     *  (same subject/kind) against any bundled paper of the track. */
    private function bundledSource(array $row, ?string $gt, array $bundled, array $byStem): ?array
    {
        if ($gt !== null && isset($bundled[$gt])) {
            $number = (int) ($row['source_number'] ?? 0);
            if ($number === 0 && preg_match('/(\d{1,3})\s*\z/', trim((string) ($row['portion'] ?? '')), $m)) {
                $number = (int) $m[1];
            }
            if ($number > 0 && isset($bundled[$gt][$number])) {
                return $bundled[$gt][$number];
            }
        }
        $candidates = $byStem[self::stemKey((string) ($row['question'] ?? ''))] ?? [];
        $candidates = array_values(array_filter($candidates, fn ($c) =>
            ($c['subject'] ?? null) === ($row['subject'] ?? null)
            && ($c['kind'] ?? null) === ($row['kind'] ?? null)));
        if (count($candidates) === 1) {
            return $candidates[0];
        }
        // Ambiguous stem across papers: only an answer-matching one.
        $matching = array_values(array_filter($candidates, fn ($c) =>
            strtoupper(trim((string) ($c['answer'] ?? '')))
            === strtoupper(trim((string) ($row['answer'] ?? '')))));

        return count($matching) === 1 ? $matching[0] : null;
    }

    private static function stemKey(string $stem): string
    {
        $stem = preg_replace('/\[Image\]|\[Table\]|\[\[(?:IMAGE|image|table):[^\]]+\]\]/', ' ', $stem) ?? $stem;
        $stem = preg_replace('/[^a-z0-9]+/i', ' ', mb_strtolower($stem)) ?? '';

        return substr(trim(preg_replace('/\s+/', ' ', $stem) ?? ''), 0, 160);
    }

    private function gtFromTitle(string $title): ?string
    {
        if (preg_match('/\bFP\s*OT\s*2\b/i', $title)) return 'fpot2';
        if (preg_match('/\bFP\s*OT\s*1\b/i', $title)) return 'fpot1';
        return preg_match('/\bGT[-\s]?(09|10|11|12|13|14|15)\b/i', $title, $m) ? 'gt'.$m[1] : null;
    }

    private function gtFromChapter(string $chapter): ?string
    {
        if (preg_match('/\bFP\s*OT\s*2\b/i', $chapter)) return 'fpot2';
        if (preg_match('/\bFP\s*OT\s*1\b/i', $chapter)) return 'fpot1';
        return preg_match('/\bGT[-\s]?(09|10|11|12|13|14|15)\b/i', $chapter, $m) ? 'gt'.$m[1] : null;
    }
}
