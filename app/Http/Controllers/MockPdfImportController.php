<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\ExamScorer;
use App\Services\JeeMockPaper;
use App\Services\MockPdfExcelWriter;
use App\Services\MockPdfImportParser;
use App\Services\MockDocxExtractor;
use App\Services\MockPdfTextExtractor;
use App\Services\MockRichContent;
use App\Services\NeetMockPaper;
use App\Support\MockClassEligibility;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * PDF import for JEE/NEET mocks: question paper (required) plus optional
 * answer key, solutions and teacher copy. Uploads are stored privately,
 * parsed into a preview with an error/warning report, downloadable as Excel
 * for correction, and only publishable as the exact paper when the full
 * distribution validates and faculty confirms the review.
 */
class MockPdfImportController
{
    private const FILES = [
        'question_paper' => 'question',
        'answer_key' => 'answer_key',
        'solutions' => 'solutions',
        'teacher_copy' => 'teacher_copy',
    ];

    public function storeJee(Request $request, Tenant $tenant)
    {
        return $this->store($request, $tenant, 'jee');
    }

    public function storeNeet(Request $request, Tenant $tenant)
    {
        return $this->store($request, $tenant, 'neet');
    }

    public function previewJee(Request $request, Tenant $tenant, int $import)
    {
        return $this->preview($request, $tenant, 'jee', $import);
    }

    public function previewNeet(Request $request, Tenant $tenant, int $import)
    {
        return $this->preview($request, $tenant, 'neet', $import);
    }

    public function excelJee(Request $request, Tenant $tenant, int $import, MockPdfExcelWriter $writer)
    {
        return $this->excel($request, $tenant, 'jee', $import, $writer);
    }

    public function excelNeet(Request $request, Tenant $tenant, int $import, MockPdfExcelWriter $writer)
    {
        return $this->excel($request, $tenant, 'neet', $import, $writer);
    }

    public function publishJee(Request $request, Tenant $tenant, int $import)
    {
        return $this->publish($request, $tenant, 'jee', $import);
    }

    public function publishNeet(Request $request, Tenant $tenant, int $import)
    {
        return $this->publish($request, $tenant, 'neet', $import);
    }

    private function store(Request $request, Tenant $tenant, string $track)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'title' => 'nullable|string|max:120',
            'grade' => 'required|integer|in:11,12',
            'question_paper' => 'required|file|max:20480',
            'answer_key' => 'nullable|file|max:20480',
            'solutions' => 'nullable|file|max:20480',
            'teacher_copy' => 'nullable|file|max:20480',
        ]);
        foreach (array_keys(self::FILES) as $field) {
            $file = $request->file($field);
            if ($file && $this->fileKind($file, $field === 'question_paper') === null) {
                throw ValidationException::withMessages([$field =>
                    'Upload a PDF (text layer), DOCX, or structured JSON question package. Scanned PDFs need OCR first.']);
            }
        }

        $uuid = (string) Str::uuid();
        $directory = storage_path('app/private/mock-pdf-imports/'.$tenant->id.'/'.$track.'/'.$uuid);
        $assetDir = storage_path('app/private/mock-question-assets/'.$tenant->id.'/'.$uuid);
        $assetUrlPrefix = '/mock-assets/'.$tenant->id.'/'.$uuid;
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw ValidationException::withMessages(['question_paper' => 'Private upload storage is unavailable.']);
        }

        $texts = [];
        $sourceFiles = [];
        $richStats = ['formulas' => 0, 'images' => 0, 'tables' => 0, 'unknown_math' => 0];
        $structured = null;
        foreach (self::FILES as $field => $key) {
            $file = $request->file($field);
            if (!$file) {
                $texts[$key] = '';
                continue;
            }
            $kind = $this->fileKind($file, $field === 'question_paper');
            $path = $directory.'/'.$field.'.'.$kind;
            $file->move($directory, $field.'.'.$kind);
            $sourceFiles[$field] = [
                'name' => $file->getClientOriginalName(),
                'path' => str_replace(storage_path('app/private/'), '', $path),
            ];
            if ($kind === 'json') {
                $structured = $this->structuredPackage($path, $assetDir, $assetUrlPrefix);
                $texts[$key] = '';
            } elseif ($kind === 'docx') {
                $extractor = app(MockDocxExtractor::class);
                $texts[$key] = $extractor->extract($path, $assetDir, $assetUrlPrefix, $field.'-');
                foreach ($richStats as $stat => $value) {
                    $richStats[$stat] = $value + ($extractor->stats[$stat] ?? 0);
                }
            } else {
                $texts[$key] = app(MockPdfTextExtractor::class)->extract($path);
            }
        }

        $parser = app(MockPdfImportParser::class);
        $parsed = $structured !== null
            ? $parser->fromRows($track, (int) $data['grade'], $structured)
            : $parser->parse($track, (int) $data['grade'], $texts);
        if ($richStats['formulas'] || $richStats['images'] || $richStats['tables']) {
            $parsed['report']['warnings'][] = "Rich content preserved from DOCX: {$richStats['formulas']} formulas converted to LaTeX, "
                ."{$richStats['images']} images extracted, {$richStats['tables']} tables kept as HTML. Verify them in the preview.";
        }
        if ($richStats['unknown_math'] > 0) {
            $parsed['report']['warnings'][] = "{$richStats['unknown_math']} formula elements used an unsupported OMML structure and were converted approximately; verify those formulas.";
        }
        $parsed['report']['rich'] = $richStats;
        $id = DB::table('mock_pdf_imports')->insertGetId([
            'tenant_id' => $tenant->id,
            'track' => $track,
            'grade' => (int) $data['grade'],
            'title' => $data['title'] ?: strtoupper($track).' PDF/DOCX mock',
            'questions' => json_encode($parsed['questions'], JSON_THROW_ON_ERROR),
            'report' => json_encode($parsed['report'], JSON_THROW_ON_ERROR),
            'source_files' => json_encode($sourceFiles, JSON_THROW_ON_ERROR),
            'status' => $parsed['report']['publishable'] ? 'preview' : 'needs_correction',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route("tenant.$track.pdf.preview", [$tenant, $id])
            ->with('status', $parsed['report']['publishable']
                ? 'Paper parsed. Review the preview, then publish the exact paper.'
                : 'Paper parsed with issues. Download the Excel file, correct it, and re-import through the question bank.');
    }

    /** Structured JSON: {questions:[rows with optional *_html], assets:[{name,data_base64}]} or a bare row list. */
    private function structuredPackage(string $path, string $assetDir, string $assetUrlPrefix): array
    {
        $package = json_decode((string) file_get_contents($path), true);
        if (!is_array($package)) {
            throw ValidationException::withMessages(['question_paper' => 'The JSON question package is invalid.']);
        }
        $rows = array_is_list($package) ? $package : ($package['questions'] ?? null);
        if (!is_array($rows) || $rows === [] || count($rows) > 500) {
            throw ValidationException::withMessages(['question_paper' => 'The JSON package must contain 1–500 questions.']);
        }
        $assetUrls = [];
        foreach (($package['assets'] ?? []) as $asset) {
            $name = preg_replace('/[^A-Za-z0-9_.-]+/', '-', basename((string) ($asset['name'] ?? '')));
            $binary = base64_decode((string) ($asset['data_base64'] ?? ''), true);
            if ($name === '' || $binary === false || strlen($binary) > 5 * 1024 * 1024
                || !preg_match('/\.(png|jpe?g|gif|webp)\z/i', $name)) {
                throw ValidationException::withMessages(['question_paper' => 'JSON assets must be PNG/JPG/GIF/WebP images up to 5 MB.']);
            }
            if (!is_dir($assetDir)) {
                mkdir($assetDir, 0775, true);
            }
            file_put_contents($assetDir.'/'.$name, $binary);
            $assetUrls['asset:'.$name] = $assetUrlPrefix.'/'.$name;
        }
        foreach ($rows as &$row) {
            if (!is_array($row)) {
                continue;
            }
            foreach (MockRichContent::FIELDS as $field) {
                if (!empty($row[$field.'_html'])) {
                    $row[$field.'_html'] = str_replace(
                        array_keys($assetUrls), array_values($assetUrls), (string) $row[$field.'_html']);
                }
            }
        }
        unset($row);

        return $rows;
    }

    private function preview(Request $request, Tenant $tenant, string $track, int $import)
    {
        $batches = $this->batches($request, $tenant)
            ->get(['academic_batches.id', 'academic_batches.name', 'branches.name as campus']);
        $record = $this->find($tenant, $track, $import);
        $questions = json_decode($record->questions, true, flags: JSON_THROW_ON_ERROR);
        $report = json_decode($record->report, true, flags: JSON_THROW_ON_ERROR);

        return response()->view('mock-tests.pdf-import-preview', [
            'tenant' => $tenant, 'track' => $track, 'import' => $record,
            'questions' => $questions, 'report' => $report, 'batches' => $batches,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function excel(Request $request, Tenant $tenant, string $track, int $import, MockPdfExcelWriter $writer)
    {
        $this->authorizeAdmin($request);
        $record = $this->find($tenant, $track, $import);
        $questions = json_decode($record->questions, true, flags: JSON_THROW_ON_ERROR);

        return response($writer->bytes($questions), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$track.'-pdf-import-'.$import.'.xlsx"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function publish(Request $request, Tenant $tenant, string $track, int $import)
    {
        $batches = $this->batches($request, $tenant);
        $data = $request->validate([
            'batches' => 'required|array|min:1|max:20',
            'batches.*' => 'required|integer|distinct',
            'review_confirmed' => 'accepted',
            'replace_bank' => 'sometimes|boolean',
        ]);
        $record = $this->find($tenant, $track, $import);
        if ($record->status === 'published') {
            throw ValidationException::withMessages(['batches' => 'This PDF import has already been published.']);
        }
        $parser = app(MockPdfImportParser::class);
        $questions = json_decode($record->questions, true, flags: JSON_THROW_ON_ERROR);
        $report = $parser->validate($track, $questions);
        if (!$report['publishable']) {
            throw ValidationException::withMessages(['batches' =>
                'This paper is incomplete and cannot be published. Download the Excel file, correct it, and import it through the question bank. First issue: '
                .($report['errors'][0] ?? 'unknown')]);
        }
        // Run the exact rows through the existing validator (strips extras).
        $ordered = $parser->orderedForPaper($track, $questions);
        $paperService = $track === 'jee' ? app(JeeMockPaper::class) : app(NeetMockPaper::class);
        $validated = $paperService->import(json_encode($ordered, JSON_THROW_ON_ERROR), false, app(ExamScorer::class));
        foreach ($validated as $index => &$row) {
            foreach (MockRichContent::FIELDS as $field) {
                if (!empty($ordered[$index][$field.'_html'])) {
                    $row[$field.'_html'] = MockRichContent::sanitize((string) $ordered[$index][$field.'_html']);
                }
            }
            if (isset($ordered[$index]['source_number'])) {
                $row['source_number'] = $ordered[$index]['source_number'];
            }
        }
        unset($row);

        $ids = $batches->whereIn('academic_batches.id', $data['batches'])->pluck('academic_batches.id');
        abort_unless($ids->count() === count($data['batches']), 404);
        $eligibility = app(MockClassEligibility::class);
        $batchNames = DB::table('academic_batches')->whereIn('id', $ids)->pluck('name', 'id');
        $candidates = DB::table('student_records')->whereIn('academic_batch_id', $ids)->orderBy('id')->limit(10001)
            ->get(['id', 'academic_batch_id', 'roll'])
            ->filter(fn ($student) => (int) $record->grade === 12
                ? $eligibility->eligibleRestricted($batchNames[$student->academic_batch_id] ?? '', $student->roll, strtoupper($track))
                : $eligibility->eligible($batchNames[$student->academic_batch_id] ?? '', $student->roll, strtoupper($track), (int) $record->grade))
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (!$candidates || count($candidates) > 2000) {
            throw ValidationException::withMessages(['batches' => 'Choose batches with a combined roster of 1–2,000 students.']);
        }

        $replaceBank = (bool) ($data['replace_bank'] ?? false);
        $sourceFiles = json_decode($record->source_files ?? '{}', true) ?: [];
        $mockId = DB::transaction(function () use ($tenant, $track, $record, $validated, $candidates, $replaceBank, $sourceFiles) {
            if ($replaceBank) {
                // Faculty explicitly chose to delete old bank questions for
                // this track/grade and replace them with this exact paper.
                DB::table($track.'_questions')->where('tenant_id', $tenant->id)
                    ->where('grade', $record->grade)->delete();
            }
            $mockId = DB::table($track.'_mocks')->insertGetId([
                'tenant_id' => $tenant->id, 'title' => $record->title, 'grade' => $record->grade,
                'seed' => Str::random(32),
                'questions' => json_encode($validated, JSON_THROW_ON_ERROR),
                'candidates' => json_encode($candidates, JSON_THROW_ON_ERROR),
                'settings' => json_encode(['order' => 'original', 'result_mode' => 'immediate', 'result_posted' => true,
                    'solutions_path' => $sourceFiles['solutions']['path'] ?? null,
                    'solutions_name' => $sourceFiles['solutions']['name'] ?? null], JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($validated as $row) {
                DB::table($track.'_questions')->insertOrIgnore([
                    'tenant_id' => $tenant->id, 'grade' => $row['grade'], 'subject' => $row['subject'],
                    'kind' => $row['kind'], 'chapter' => $row['chapter'], 'portion' => $row['portion'],
                    'difficulty' => $row['difficulty'],
                    'fingerprint' => hash('sha256', strtolower(trim($row['subject'].' '.$row['question']))),
                    'content' => json_encode($row, JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('mock_pdf_imports')->where('id', $record->id)
                ->update(['status' => 'published', 'mock_id' => $mockId, 'updated_at' => now()]);

            return $mockId;
        }, 3);

        return redirect()->route("tenant.$track.index", $tenant)
            ->with('status', 'Exact PDF paper published to the selected batches (mock #'.$mockId.').');
    }

    private function find(Tenant $tenant, string $track, int $import): object
    {
        return DB::table('mock_pdf_imports')->where('tenant_id', $tenant->id)
            ->where('track', $track)->find($import) ?? abort(404);
    }

    private function fileKind(UploadedFile $file, bool $allowJson): ?string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $handle = fopen($file->getRealPath(), 'rb');
        $magic = $handle ? (string) fread($handle, 5) : '';
        if ($handle) {
            fclose($handle);
        }
        if ($extension === 'pdf' && $magic === '%PDF-') {
            return 'pdf';
        }
        if ($extension === 'docx' && str_starts_with($magic, "PK\x03\x04")) {
            $zip = new ZipArchive();
            $valid = $zip->open($file->getRealPath(), ZipArchive::RDONLY) === true
                && $zip->locateName('word/document.xml') !== false;
            if ($valid) {
                $zip->close();
            }

            return $valid ? 'docx' : null;
        }
        if ($allowJson && $extension === 'json') {
            return 'json';
        }

        return null;
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin'], true), 403);
    }

    private function batches(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request);

        return DB::table('academic_batches')->join('branches', 'branches.id', '=', 'academic_batches.branch_id')
            ->where('branches.tenant_id', $tenant->id)->where('branches.active', true)->orderBy('academic_batches.name');
    }
}
