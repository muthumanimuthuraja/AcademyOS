<?php

namespace App\Services;

use App\Support\MockClassEligibility;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Idempotent GT paper publisher (GT-09; reusable for later GT papers).
 *
 * Inserts/updates the bundled bank rows and publishes/updates the exact
 * mock for the restricted classes only (12 JEE / CVM JEE / 12 NEET /
 * CVM NEET). Never deletes other mocks (e.g. GT-10), questions or attempts.
 */
class MockGtPaperPublisher
{
    public function __construct(private MockPdfImportParser $parser)
    {
    }

    public function rows(string $track, string $gt = 'gt09', int $grade = 12, ?string $basePath = null): array
    {
        $base = $basePath ?? resource_path('question-banks/'.$gt);
        $path = $base.'/'.$track.'-'.$gt.'.json';
        if (!is_file($path)) {
            throw new RuntimeException("Bundled $gt $track paper not found at $path");
        }
        $rows = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $parsed = $this->parser->fromRows($track, $grade, $rows);
        if (!$parsed['report']['publishable']) {
            throw new RuntimeException(strtoupper($gt)." $track paper is not publishable: "
                .implode(' ', array_slice($parsed['report']['errors'], 0, 5)));
        }

        return $this->parser->orderedForPaper($track, $parsed['questions']);
    }

    /**
     * @param  string[]  $tracks
     * @param  ?int[]  $batchIds  null = auto-select restricted batches
     * @param  ?array  $papers  pre-parsed rows per track (tests/fixtures)
     * @return array{inserted:array,updated:array,published:array,candidates:array,warnings:string[]}
     */
    public function publish(int $tenantId, array $tracks = ['jee', 'neet'], string $gt = 'gt09',
        ?array $batchIds = null, ?array $papers = null, bool $dryRun = false,
        ?array $settings = null, ?array $candidateOverride = null,
        int $grade = 12, ?string $titleOverride = null): array
    {
        $label = 'GT '.substr($gt, 2); // gt09 -> GT 09
        $papers ??= collect($tracks)->mapWithKeys(fn ($track) => [$track => $this->rows($track, $gt, $grade)])->all();
        $normalizer = app(MockQuestionNormalizer::class);
        foreach ($papers as $track => $rows) {
            $papers[$track] = array_map(fn ($row) => $normalizer->normalizeRow($row), $rows);
        }
        $result = ['inserted' => [], 'updated' => [], 'published' => [], 'candidates' => [],
            'warnings' => $gt === 'gt09' ? [
                'JEE GT-09 answer key DOCX was blank; answers came from solutions.',
                'Faculty-verify GT-09 corrections: JEE Q30, NEET Q122/Q136/Q165 (see gt09 README).',
            ] : ($gt === 'gt11' ? [
                'JEE GT-11 answer key DOCX was blank; answers came from solutions (NEET answers match the NEET key).',
                'Faculty-verify GT-11 corrections: JEE Q22/Q25, NEET Q42/Q58/Q90/Q97/Q108/Q147/Q171/Q178 (see gt11 README).',
            ] : ($gt === 'fpot2' && in_array('jee', $tracks, true) ? [
                'JEE FP OT 2 is 75 MCQ (25 per subject); solutions letter-only.',
                'Faculty-verify JEE FP OT 2: source key mismatched derived answers Q1/Q2/Q4-Q9/Q15/Q16/Q18-Q25/Q43/Q64/Q65 (derived applied), Q34/Q60 duplicate options, Q64 option D missing in source (see fpot2 FACULTY-VERIFY.md).',
            ] : ($gt === 'fpot2' ? [
                'NEET FP OT 2 is 180 MCQ (Physics 45 / Chemistry 45 / Biology 90); Biology solutions are short key notes.',
                'Faculty-verify NEET FP OT 2: Q21 solution missing in source (answer derived A), solutions numbering shifted (Q22-28/Q81-90 content-matched), Q64 duplicate ethanol options A/D, Q59 figure moved to Q60, solutions header date 29.11.2026 vs QP 29.12.2026 (see fpot2 FACULTY-VERIFY.md).',
            ] : ($gt === 'fpot1' && in_array('neet', $tracks, true) ? [
                'NEET FP OT 1 is 180 MCQ (Physics 45 / Chemistry 45 / Biology 90); Chemistry solutions are letter-only.',
                'Faculty-verify NEET FP OT 1: Q26/Q27 solutions mismatched in source (answers derived C/B), misplaced figures moved to Q31/Q32, QP header OT-16/date mismatch (see fpot1 FACULTY-VERIFY.md).',
            ] : ($gt === 'fpot1' ? [
                'FP OT 1 is 75 MCQ (25 per subject, no numerical section); Chemistry solutions are letter-only.',
                'Faculty-verify FP OT 1: Q2/Q74/Q75 solutions mismatched in source (answers derived), Q58 defective options, Q70 option C (see fpot1 FACULTY-VERIFY.md).',
            ] : [])))) )];

        $work = function () use ($tenantId, $tracks, $papers, $label, $batchIds, $dryRun, $settings, $candidateOverride, $grade, $titleOverride, &$result) {
            foreach ($tracks as $track) {
                $rows = $papers[$track];
                // All faculty reviewers (shared demo + faculty1-50 +
                // per-faculty accounts) preview every paper; demo-only
                // publish (GT-11 hidden) passes them as the override so
                // real students see nothing. Normal publish unions every
                // faculty reviewer in alongside the student candidates,
                // so a later full publish never drops faculty access.
                $candidates = $candidateOverride !== null
                    ? array_values(array_unique(array_map('intval', $candidateOverride)))
                    : $this->candidates($tenantId, $track, $batchIds);
                if ($candidateOverride === null) {
                    foreach (MockFacultyDemo::demoRecordIds($tenantId) as $facultyId) {
                        if (!in_array($facultyId, $candidates, true)) {
                            $candidates[] = $facultyId;
                        }
                    }
                }
                $result['candidates'][$track] = count($candidates);
                $result['inserted'][$track] = 0;
                $result['updated'][$track] = 0;
                if ($dryRun) {
                    $existing = DB::table($track.'_mocks')->where('tenant_id', $tenantId)
                        ->where('title', $titleOverride ?? strtoupper($track).' '.$label)->where('grade', $grade)->value('id');
                    $result['published'][$track] = $existing ? (int) $existing : null;
                    continue;
                }
                foreach ($rows as $row) {
                    $bankId = $this->findBankRow($tenantId, $track, $row, $grade);
                    if ($bankId) {
                        // Collision guard: (tenant_id, grade, fingerprint)
                        // is unique. If a DIFFERENT bank row already holds
                        // this row's fingerprint (duplicate bank rows from
                        // earlier publishes, e.g. NEET GT-10 Q49 vs the
                        // GT-04 Q77/Q88 repeated stem), updating the
                        // source-matched row would crash the whole paper
                        // transaction. Update the fingerprint holder with
                        // the new content instead and leave the duplicate
                        // source row untouched (it may carry review
                        // metadata; mock questions JSON, not bank ids, is
                        // what exams/attempts reference).
                        $holderId = DB::table($track.'_questions')
                            ->where('tenant_id', $tenantId)->where('grade', $grade)
                            ->where('fingerprint', MockQuestionEditor::fingerprint($row))
                            ->where('id', '!=', $bankId)->value('id');
                        if ($holderId) {
                            $bankId = (int) $holderId;
                        }
                        DB::table($track.'_questions')->where('id', $bankId)->update([
                            'grade' => $grade, 'subject' => $row['subject'], 'kind' => $row['kind'],
                            'chapter' => $row['chapter'], 'portion' => $row['portion'],
                            'difficulty' => $row['difficulty'],
                            'fingerprint' => MockQuestionEditor::fingerprint($row),
                            'content' => json_encode($row, JSON_THROW_ON_ERROR), 'updated_at' => now(),
                        ]);
                        $result['updated'][$track]++;
                    } else {
                        $result['inserted'][$track] += DB::table($track.'_questions')->insertOrIgnore([
                            'tenant_id' => $tenantId, 'grade' => $grade, 'subject' => $row['subject'],
                            'kind' => $row['kind'], 'chapter' => $row['chapter'], 'portion' => $row['portion'],
                            'difficulty' => $row['difficulty'],
                            'fingerprint' => MockQuestionEditor::fingerprint($row),
                            'content' => json_encode($row, JSON_THROW_ON_ERROR),
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                }
                if (!$candidates || count($candidates) > 2000) {
                    $result['published'][$track] = null;
                    $result['warnings'][] = strtoupper($track).' '.$label
                        .': no restricted-class candidates (12 '.strtoupper($track).' / CVM '.strtoupper($track)
                        .'); bank updated, mock not published.';
                    continue;
                }
                $title = $titleOverride ?? strtoupper($track).' '.$label;
                $existing = DB::table($track.'_mocks')->where('tenant_id', $tenantId)
                    ->where('title', $title)->where('grade', $grade)->orderBy('id')->first();
                if ($existing) {
                    // Idempotent re-run: refresh questions/candidates in place,
                    // preserve seed, mock id and all attempts.
                    $patch = [
                        'questions' => json_encode($rows, JSON_THROW_ON_ERROR),
                        'candidates' => json_encode($candidates, JSON_THROW_ON_ERROR),
                        'updated_at' => now(),
                    ];
                    if ($settings !== null) {
                        $patch['settings'] = json_encode($settings, JSON_THROW_ON_ERROR);
                    }
                    DB::table($track.'_mocks')->where('id', $existing->id)->update($patch);
                    $result['published'][$track] = (int) $existing->id;
                } else {
                    $result['published'][$track] = DB::table($track.'_mocks')->insertGetId([
                        'tenant_id' => $tenantId, 'title' => $title, 'grade' => $grade,
                        'settings' => json_encode($settings ?? MockExamSettings::newExamSettings(), JSON_THROW_ON_ERROR),
                        'seed' => Str::random(32),
                        'questions' => json_encode($rows, JSON_THROW_ON_ERROR),
                        'candidates' => json_encode($candidates, JSON_THROW_ON_ERROR),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        };

        if ($dryRun) {
            $work();
        } else {
            DB::transaction($work, 3);
        }

        return $result;
    }

    private function findBankRow(int $tenantId, string $track, array $row, int $grade = 12): ?int
    {
        $bank = DB::table($track.'_questions')->where('tenant_id', $tenantId)
            ->where('grade', $grade)->get(['id', 'content', 'fingerprint']);
        // Phase 1: exact fingerprint. A repeated stem (same subject +
        // question text in another paper, or duplicate bank rows) means
        // some row already holds the target fingerprint; that row must
        // be the one updated, or the unique index rejects the update.
        $fingerprint = MockQuestionEditor::fingerprint($row);
        foreach ($bank as $record) {
            if ($record->fingerprint === $fingerprint) {
                return (int) $record->id;
            }
        }
        // Phase 2: same source slot (question text edited since the bank
        // row was stored, so its fingerprint no longer matches).
        foreach ($bank as $record) {
            $content = json_decode($record->content, true) ?: [];
            if (!empty($row['source_number'])
                && (int) ($content['source_number'] ?? 0) === (int) $row['source_number']
                && ($content['subject'] ?? '') === $row['subject']
                && ($content['chapter'] ?? '') === ($row['chapter'] ?? '')
                && ($row['chapter'] ?? '') !== '') {
                return (int) $record->id;
            }
        }

        return null;
    }

    /** Restricted classes only: 12 JEE/CVM JEE or 12 NEET/CVM NEET. */
    public function candidates(int $tenantId, string $track, ?array $batchIds = null): array
    {
        $batches = DB::table('academic_batches')
            ->join('branches', 'branches.id', '=', 'academic_batches.branch_id')
            ->where('branches.tenant_id', $tenantId)->where('branches.active', true)
            ->when($batchIds, fn ($query) => $query->whereIn('academic_batches.id', $batchIds))
            ->pluck('academic_batches.name', 'academic_batches.id');
        $eligibility = app(MockClassEligibility::class);
        $batches = $batches->filter(fn ($name) => $eligibility->restrictedBatch($name, strtoupper($track)));

        return DB::table('student_records')->whereIn('academic_batch_id', $batches->keys())
            ->orderBy('id')->limit(10001)->get(['id', 'academic_batch_id', 'roll'])
            ->filter(fn ($student) => $eligibility->eligibleRestricted(
                $batches[$student->academic_batch_id] ?? '', $student->roll, strtoupper($track)))
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
    }
}
