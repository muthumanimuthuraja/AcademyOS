<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Services\MockPdfImportParser;
use App\Services\MockGt10Replacement;
use App\Services\MockPdfTextExtractor;
use App\Services\MockRichContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

class MockPdfImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_parser_merges_teacher_copy_and_answer_key_with_warnings(): void
    {
        $parsed = app(MockPdfImportParser::class)->parse('jee', 12, [
            'question' => "Physics\n1. What is 2 + 2?\nA. 3 B. 4 C. 5 D. 6\n2. Find x if x + 1 = 8.",
            'teacher_copy' => "Physics\n1. What is 2 + 2?\n(A) 3 (B) 4 (C) 5 (D) 6\nAns: B\nSolution: Two plus two equals four.\n2. Find x if x + 1 = 8.\nAns: 7\nSolution: Subtract one from both sides.",
            'answer_key' => 'Q1: C, 2 = 7',
            'solutions' => '',
        ]);

        $this->assertCount(2, $parsed['questions']);
        $this->assertSame('mcq', $parsed['questions'][0]['kind']);
        $this->assertSame('4', $parsed['questions'][0]['option_b']);
        $this->assertSame('C', $parsed['questions'][0]['answer']); // answer key wins
        $this->assertStringContainsString('Two plus two', $parsed['questions'][0]['solution']);
        $this->assertSame('numerical', $parsed['questions'][1]['kind']);
        $this->assertSame('7', $parsed['questions'][1]['answer']);
        $this->assertFalse($parsed['report']['publishable']);
        $this->assertNotEmpty($parsed['report']['errors']);
        $this->assertTrue(collect($parsed['report']['warnings'])->contains(
            fn ($warning) => str_contains($warning, 'answer key')));
    }

    public function test_synthetic_text_pdf_is_extracted(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'mock-pdf-');
        file_put_contents($path, $this->pdf(['Physics', '1. Sample question?', 'A. One', 'B. Two']));
        try {
            $text = app(MockPdfTextExtractor::class)->extract($path);
            $this->assertStringContainsString('Sample question?', $text);
            $this->assertStringContainsString('A. One', $text);
        } finally {
            unlink($path);
        }
    }

    public function test_jee_pdf_import_preview_excel_exact_publish_and_cbt_violations(): void
    {
        // Exercise regular access outside the Simplify-only exam day.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-13 09:00', 'Asia/Kolkata'));
        [$tenant, $owner, $batch, $record, $learner] = $this->setupInstitute('Class 12 JEE', 'JEE-001');
        [$paper, $answers, $solutions] = $this->jeeTexts();

        $response = $this->actingAs($owner)->post(route('tenant.jee.pdf.import', $tenant), [
            'title' => 'JEE PDF paper', 'grade' => 12,
            'question_paper' => UploadedFile::fake()->createWithContent('paper.pdf', $this->pdf($paper)),
            'answer_key' => UploadedFile::fake()->createWithContent('key.pdf', $this->pdf($answers)),
            'solutions' => UploadedFile::fake()->createWithContent('solutions.pdf', $this->pdf($solutions)),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $import = DB::table('mock_pdf_imports')->sole();
        $report = json_decode($import->report, true, flags: JSON_THROW_ON_ERROR);
        $this->assertTrue($report['publishable'], json_encode($report));
        $this->assertSame(75, $report['total']);
        $this->get($response->headers->get('Location'))->assertOk()
            ->assertSee('75 of 75 questions detected')
            ->assertSee('Publish this exact paper');

        $excel = $this->get(route('tenant.jee.pdf.excel', [$tenant, $import->id]))
            ->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $path = tempnam(sys_get_temp_dir(), 'mock-xlsx-');
        file_put_contents($path, $excel->getContent());
        $zip = new ZipArchive();
        $zip->open($path);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);
        $this->assertStringContainsString('subject', $sheet);
        $this->assertStringContainsString('Physics question 1', $sheet);

        $this->post(route('tenant.jee.pdf.publish', [$tenant, $import->id]), [
            'batches' => [$batch], 'review_confirmed' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $mock = DB::table('jee_mocks')->sole();
        $questions = json_decode($mock->questions, true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(75, $questions);
        $this->assertSame(['Physics' => 25, 'Chemistry' => 25, 'Mathematics' => 25],
            array_count_values(array_column($questions, 'subject')));
        $this->assertDatabaseCount('jee_questions', 75);
        $this->assertSame('published', DB::table('mock_pdf_imports')->value('status'));

        // CBT lock: violations during reading are recorded, rapid duplicates
        // deduped, and the third violation auto-submits.
        $url = route('jee.attempt', [$mock->id, $record]);
        $this->actingAs($learner)->post($url.'/start', ['roll' => 'JEE-001'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('cbt-lock-overlay', false)
            ->assertSee('Enter fullscreen and continue');
        $this->postJson($url, ['violation' => 'tab_hidden'])->assertOk()
            ->assertJson(['submitted' => false, 'violation_count' => 1]);
        $this->postJson($url, ['violation' => 'window_blur'])->assertOk()
            ->assertJson(['submitted' => false, 'violation_count' => 1]);
        $this->travel(3)->seconds();
        $this->postJson($url, ['violation' => 'fullscreen_exit'])->assertOk()
            ->assertJson(['submitted' => false, 'violation_count' => 2]);
        $this->travel(3)->seconds();
        $this->postJson($url, ['violation' => 'tab_hidden'])->assertOk()
            ->assertJson(['submitted' => true, 'violation_count' => 3]);
        $attempt = DB::table('jee_attempts')->sole();
        $this->assertNotNull($attempt->submitted_at);
        $state = json_decode($attempt->state, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('cbt_lock_violations', $state['auto_submitted_reason']);
    }

    public function test_incomplete_neet_pdf_cannot_publish_but_downloads_excel(): void
    {
        [$tenant, $owner, $batch] = $this->setupInstitute('Class 12 NEET', 'NEET-001');
        $this->actingAs($owner)->post(route('tenant.neet.pdf.import', $tenant), [
            'title' => 'Short NEET paper', 'grade' => 12,
            'question_paper' => UploadedFile::fake()->createWithContent('paper.pdf', $this->pdf([
                'Physics', '1. Only question?', 'A. One', 'B. Two', 'C. Three', 'D. Four',
            ])),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $import = DB::table('mock_pdf_imports')->sole();
        $this->assertSame('needs_correction', $import->status);
        $this->get(route('tenant.neet.pdf.preview', [$tenant, $import->id]))->assertOk()
            ->assertSee('not publishable yet')
            ->assertSee('Download converted Excel');
        $this->get(route('tenant.neet.pdf.excel', [$tenant, $import->id]))->assertOk();
        $this->post(route('tenant.neet.pdf.publish', [$tenant, $import->id]), [
            'batches' => [$batch], 'review_confirmed' => '1',
        ])->assertSessionHasErrors('batches');
        $this->assertDatabaseCount('neet_mocks', 0);
    }

    public function test_rich_content_sanitizes_and_converts_math_images_and_tables(): void
    {
        $row = MockRichContent::buildHtml([
            'question' => 'Value $x^2$ and $$y=1$$'."\n\n+---+---+\n| A | B |\n+===+===+\n| 1 | 2 |\n+---+---+\n[[IMAGE:pandoc/Question_Paper_-_JEE_GT_10-media/abc.png]]",
            'option_a' => 'One', 'option_b' => 'Two', 'option_c' => 'Three', 'option_d' => 'Four',
            'solution' => '<script>alert(1)</script><p onclick="x()">Safe</p>',
            'solution_html' => '<script>alert(1)</script><p onclick="x()">Safe</p><img src="javascript:alert(1)" onerror="x()">',
        ]);
        $this->assertStringContainsString('\\(x^2\\)', $row['question']);
        $this->assertStringContainsString('<table>', $row['question_html']);
        $this->assertStringContainsString('/mock-assets/gt10/jee/question-paper-abc.png', $row['question_html']);
        $this->assertStringNotContainsString('<script', $row['solution_html']);
        $this->assertStringNotContainsString('onclick', $row['solution_html']);
        $this->assertStringNotContainsString('javascript:', $row['solution_html']);
    }

    public function test_docx_import_preserves_formula_image_and_table(): void
    {
        [$tenant, $owner] = $this->setupInstitute('Class 12 JEE', 'JEE-002');
        $this->actingAs($owner)->post(route('tenant.jee.pdf.import', $tenant), [
            'title' => 'DOCX sample', 'grade' => 12,
            'question_paper' => UploadedFile::fake()->createWithContent('paper.docx', $this->docx()),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $import = DB::table('mock_pdf_imports')->sole();
        $questions = json_decode($import->questions, true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(1, $questions);
        $this->assertStringContainsString('\\frac{1}{2}', $questions[0]['question']);
        $this->assertStringContainsString('/mock-assets/', $questions[0]['question_html']);
        $this->assertStringContainsString('<table>', $questions[0]['question_html']);
        $report = json_decode($import->report, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(1, $report['rich']['formulas']);
        $this->assertSame(1, $report['rich']['images']);
    }

    public function test_gt10_replacement_deletes_old_and_publishes_exact_papers(): void
    {
        [$tenant, $owner, $batch, $record] = $this->setupInstitute('Class 12 JEE', 'JEE-003');
        $branch = DB::table('branches')->where('tenant_id', $tenant->id)->value('id');
        $neetBatch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch, 'academic_year' => '2026-2027', 'name' => 'Class 12 NEET',
        ]);
        DB::table('student_records')->insert([
            'academic_batch_id' => $neetBatch, 'roll' => 'NEET-003', 'name' => 'Neet Learner',
        ]);
        foreach (['jee', 'neet'] as $track) {
            DB::table($track.'_questions')->insert([
                'tenant_id' => $tenant->id, 'grade' => 12, 'subject' => 'Physics', 'kind' => 'mcq',
                'chapter' => 'Old', 'portion' => 'Old', 'difficulty' => 'easy',
                'fingerprint' => hash('sha256', $track.'old'), 'content' => '{}',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $mockId = DB::table($track.'_mocks')->insertGetId([
                'tenant_id' => $tenant->id, 'title' => 'Old mock', 'grade' => 12, 'seed' => 'old',
                'questions' => '[]', 'candidates' => '[]', 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table($track.'_attempts')->insert([
                $track.'_mock_id' => $mockId, 'student_record_id' => $record,
                'paper_set' => 'A', 'started_at' => now()->timestamp, 'state' => '{}',
            ]);
        }

        $result = app(MockGt10Replacement::class)->replace($tenant->id);
        $this->assertFileExists($result['backup']);
        $this->assertSame(['jee' => 75, 'neet' => 180], $result['inserted']);
        $this->assertDatabaseCount('jee_questions', 75);
        $this->assertDatabaseCount('neet_questions', 180);
        $this->assertDatabaseCount('jee_attempts', 0);
        $this->assertDatabaseCount('neet_attempts', 0);
        $jeeMock = DB::table('jee_mocks')->sole();
        $this->assertSame('JEE GT 10', $jeeMock->title);
        $questions = json_decode($jeeMock->questions, true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(75, $questions);
        $this->assertTrue(collect($questions)->contains(
            fn ($row) => str_contains($row['question_html'] ?? '', '/mock-assets/gt10/jee/')));
        $this->assertCount(180, json_decode(DB::table('neet_mocks')->sole()->questions, true));
        @unlink($result['backup']);
    }

    private function docx(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'mock-docx-');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/image.png"/></Relationships>');
        $zip->addFromString('media/image.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII='));
        $document = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
            .'xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math" '
            .'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><w:body>'
            .'<w:p><w:r><w:t>Physics</w:t></w:r></w:p>'
            .'<w:p><w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr></w:pPr>'
            .'<w:r><w:t>What is </w:t></w:r>'
            .'<m:oMath><m:f><m:num><m:r><m:t>1</m:t></m:r></m:num><m:den><m:r><m:t>2</m:t></m:r></m:den></m:f></m:oMath>'
            .'<w:r><w:t> of the figure?</w:t></w:r>'
            .'<w:r><w:drawing><a:blip r:embed="rId1"/></w:drawing></w:r></w:p>'
            .'<w:tbl><w:tr><w:tc><w:p><w:r><w:t>A</w:t></w:r></w:p></w:tc>'
            .'<w:tc><w:p><w:r><w:t>B</w:t></w:r></w:p></w:tc></w:tr></w:tbl>'
            .'<w:p><w:r><w:t>(a) One (b) Two (c) Three (d) Four</w:t></w:r></w:p>'
            .'</w:body></w:document>';
        $zip->addFromString('word/document.xml', $document);
        $zip->close();
        $binary = (string) file_get_contents($path);
        unlink($path);

        return $binary;
    }

    private function setupInstitute(string $batchName, string $roll): array
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-'.strtolower($roll), 'type' => 'academy']);
        $owner = User::factory()->create();
        $learner = User::factory()->create();
        $tenant->memberships()->create(['user_id' => $owner->id, 'role' => 'owner']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => $batchName,
        ]);
        $record = DB::table('student_records')->insertGetId([
            'academic_batch_id' => $batch, 'roll' => $roll, 'name' => 'Learner',
        ]);
        DB::table('student_account_links')->insert([
            'student_record_id' => $record, 'tenant_id' => $tenant->id,
            'user_id' => $learner->id, 'verified_at' => now(),
        ]);

        return [$tenant, $owner, $batch, $record, $learner];
    }

    private function jeeTexts(): array
    {
        $paper = $answers = $solutions = [];
        $number = 0;
        foreach (['Physics', 'Chemistry', 'Mathematics'] as $subject) {
            $paper[] = $subject;
            for ($i = 1; $i <= 25; $i++) {
                $number++;
                $paper[] = "$number. $subject question $i: choose the correct value.";
                if ($i <= 20) {
                    $paper[] = "A. Alpha $number";
                    $paper[] = "B. Beta $number";
                    $paper[] = "C. Gamma $number";
                    $paper[] = "D. Delta $number";
                    $answers[] = "$number-A";
                } else {
                    $answers[] = "$number = 7";
                }
                $solutions[] = "$number. Worked solution for $subject question $i.";
            }
        }

        return [$paper, $answers, $solutions];
    }

    /** Minimal multi-page text-layer PDF. */
    private function pdf(array $lines): string
    {
        $chunks = array_chunk($lines, 45);
        $objects = [];
        $pageIds = [];
        $nextId = 4;
        foreach ($chunks as $chunk) {
            $pageIds[] = $nextId;
            $content = "BT /F1 11 Tf 40 800 Td 14 TL\n";
            foreach ($chunk as $line) {
                $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
                $content .= "($escaped) Tj T*\n";
            }
            $content .= 'ET';
            $objects[$nextId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] '
                .'/Contents '.($nextId + 1).' 0 R /Resources << /Font << /F1 3 0 R >> >> >>';
            $objects[$nextId + 1] = '<< /Length '.strlen($content)." >>\nstream\n$content\nendstream";
            $nextId += 2;
        }
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', array_map(fn ($id) => "$id 0 R", $pageIds))
            .'] /Count '.count($pageIds).' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "$id 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($pdf);
        $count = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 $count\n0000000000 65535 f \n";
        for ($id = 1; $id < $count; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }

        return $pdf."trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    }
}
