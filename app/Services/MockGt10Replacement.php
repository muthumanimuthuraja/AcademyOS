<?php

namespace App\Services;

use App\Support\MockClassEligibility;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Replaces a tenant's JEE/NEET questions, mocks and attempts with the
 * bundled GT-10 exact papers. Always writes a JSON backup snapshot of the
 * rows it is about to delete first, then deletes/inserts/publishes inside
 * one transaction. Never run this against production without an external
 * database backup as well.
 */
class MockGt10Replacement
{
    public function __construct(private MockPdfImportParser $parser)
    {
    }

    public function counts(int $tenantId, string $track, ?int $grade = 12): array
    {
        $mocks = DB::table($track.'_mocks')->where('tenant_id', $tenantId)
            ->when($grade, fn ($query) => $query->where('grade', $grade));

        return [
            'questions' => DB::table($track.'_questions')->where('tenant_id', $tenantId)
                ->when($grade, fn ($query) => $query->where('grade', $grade))->count(),
            'mocks' => (clone $mocks)->count(),
            'attempts' => DB::table($track.'_attempts')
                ->whereIn($track.'_mock_id', (clone $mocks)->pluck('id'))->count(),
        ];
    }

    public function gt10Rows(string $track, int $grade = 12): array
    {
        $path = resource_path("question-banks/gt10/$track-gt10.json");
        $rows = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $parsed = $this->parser->fromRows($track, $grade, $rows);
        if (!$parsed['report']['publishable']) {
            throw new RuntimeException("GT-10 $track paper is not publishable: "
                .implode(' ', array_slice($parsed['report']['errors'], 0, 5)));
        }

        return $this->parser->orderedForPaper($track, $parsed['questions']);
    }

    /**
     * @param  string[]  $tracks
     * @param  ?int[]  $batchIds  null = auto-select eligible batches when publishing
     * @return array{backup:string,deleted:array,inserted:array,published:array,warnings:string[]}
     */
    public function replace(int $tenantId, array $tracks = ['jee', 'neet'], ?int $grade = 12,
        bool $publish = true, ?array $batchIds = null): array
    {
        $papers = [];
        foreach ($tracks as $track) {
            $papers[$track] = $this->gt10Rows($track, $grade ?? 12);
        }
        $backup = $this->backup($tenantId, $tracks, $grade);
        $deleted = $inserted = $published = [];

        DB::transaction(function () use ($tenantId, $tracks, $grade, $papers, $publish, $batchIds,
            &$deleted, &$inserted, &$published) {
            foreach ($tracks as $track) {
                $deleted[$track] = $this->counts($tenantId, $track, $grade);
                $mockIds = DB::table($track.'_mocks')->where('tenant_id', $tenantId)
                    ->when($grade, fn ($query) => $query->where('grade', $grade))->pluck('id');
                DB::table($track.'_attempts')->whereIn($track.'_mock_id', $mockIds)->delete();
                DB::table($track.'_mocks')->whereIn('id', $mockIds)->delete();
                DB::table($track.'_questions')->where('tenant_id', $tenantId)
                    ->when($grade, fn ($query) => $query->where('grade', $grade))->delete();

                $inserted[$track] = 0;
                foreach ($papers[$track] as $row) {
                    $inserted[$track] += DB::table($track.'_questions')->insertOrIgnore([
                        'tenant_id' => $tenantId, 'grade' => $row['grade'], 'subject' => $row['subject'],
                        'kind' => $row['kind'], 'chapter' => $row['chapter'], 'portion' => $row['portion'],
                        'difficulty' => $row['difficulty'],
                        'fingerprint' => hash('sha256', strtolower(trim($row['subject'].' '.$row['question']))),
                        'content' => json_encode($row, JSON_THROW_ON_ERROR),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                if ($publish) {
                    $candidates = $this->candidates($tenantId, $track, $grade ?? 12, $batchIds);
                    if ($candidates && count($candidates) <= 2000) {
                        $published[$track] = DB::table($track.'_mocks')->insertGetId([
                            'tenant_id' => $tenantId,
                            'title' => strtoupper($track).' GT 10',
                            'grade' => $grade ?? 12,
                            'seed' => Str::random(32),
                            'questions' => json_encode($papers[$track], JSON_THROW_ON_ERROR),
                            'candidates' => json_encode($candidates, JSON_THROW_ON_ERROR),
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                }
            }
        }, 3);

        return [
            'backup' => $backup, 'deleted' => $deleted, 'inserted' => $inserted,
            'published' => $published,
            'warnings' => [
                'JEE GT-10 Q65 option B was blank in the source and is provisionally "1" (options 0, 1, i, -i); faculty must verify.',
                'JEE GT-10 answer key DOCX was blank; answers came from the solutions copy.',
            ],
        ];
    }

    private function candidates(int $tenantId, string $track, int $grade, ?array $batchIds): array
    {
        $batches = DB::table('academic_batches')
            ->join('branches', 'branches.id', '=', 'academic_batches.branch_id')
            ->where('branches.tenant_id', $tenantId)->where('branches.active', true)
            ->when($batchIds, fn ($query) => $query->whereIn('academic_batches.id', $batchIds))
            ->pluck('academic_batches.name', 'academic_batches.id');
        $eligibility = app(MockClassEligibility::class);

        return DB::table('student_records')->whereIn('academic_batch_id', $batches->keys())
            ->orderBy('id')->limit(10001)->get(['id', 'academic_batch_id', 'roll'])
            ->filter(fn ($student) => $eligibility->eligible(
                $batches[$student->academic_batch_id] ?? '', $student->roll, strtoupper($track), $grade))
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function backup(int $tenantId, array $tracks, ?int $grade): string
    {
        $snapshot = ['tenant_id' => $tenantId, 'grade' => $grade, 'created_at' => now()->toIso8601String()];
        foreach ($tracks as $track) {
            $mockIds = DB::table($track.'_mocks')->where('tenant_id', $tenantId)
                ->when($grade, fn ($query) => $query->where('grade', $grade))->pluck('id');
            $snapshot[$track] = [
                'questions' => DB::table($track.'_questions')->where('tenant_id', $tenantId)
                    ->when($grade, fn ($query) => $query->where('grade', $grade))->get(),
                'mocks' => DB::table($track.'_mocks')->whereIn('id', $mockIds)->get(),
                'attempts' => DB::table($track.'_attempts')->whereIn($track.'_mock_id', $mockIds)->get(),
            ];
        }
        $directory = storage_path('app/private/mock-backups');
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Backup directory is unavailable; nothing was deleted.');
        }
        $path = $directory.'/gt10-replacement-tenant-'.$tenantId.'-'.now()->format('Ymd-His').'.json';
        if (file_put_contents($path, json_encode($snapshot, JSON_THROW_ON_ERROR)) === false) {
            throw new RuntimeException('Backup snapshot could not be written; nothing was deleted.');
        }

        return $path;
    }
}
