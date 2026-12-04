<?php

namespace Tests\Feature;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class OmrReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_reviewed_omr_sheet_scores_single_multiple_and_blank_answers(): void
    {
        $path = $this->workspace('owner');
        $this->get($path.'/omr-review')->assertOk()->assertSee('Reader report');

        $this->post($path.'/omr-review', ['scan' => $this->scan()])->assertOk()
            ->assertSee('Review 1 unclear question')->assertSee('Unclear C');

        $answers = array_fill(1, 180, 'blank');
        $answers[1] = 'A';
        $answers[2] = 'AB';
        unset($answers[3]);
        $data = ['roll' => '001', 'reviewed' => '1'];
        $this->post($path.'/omr-review/export', $data + ['answers' => $answers])
            ->assertSessionHasErrors('answers');

        $answers[3] = 'blank';
        $download = $this->post($path.'/omr-review/export', $data + ['answers' => $answers])
            ->assertOk()->assertDownload('academyos-reviewed-omr.csv');
        $csv = $download->streamedContent();
        $this->assertStringStartsWith('AcademyOS-OMR,1,2,3,', $csv);
        $this->assertStringContainsString('001,A,"A,B",', $csv);
        $this->assertDatabaseCount('exam_runs', 0);

        $this->post($path, $this->exam($csv, 179))->assertSessionHasErrors('responses');
        $this->post($path, $this->exam($csv, 180))->assertRedirect();
        $student = ExamRun::sole()->report['students'][0];
        $this->assertSame(3, $student['score']);
        $this->assertSame(1, $student['correct']);
        $this->assertSame(1, $student['wrong']);
        $this->assertSame(178, $student['skipped']);
        $this->assertSame('A,B', $student['answers'][1]['value']);
    }

    public function test_a_bad_scan_is_rejected_and_student_accounts_cannot_open_the_review(): void
    {
        $path = $this->workspace('owner');
        $this->post($path.'/omr-review', ['scan' => $this->scan(64)])->assertSessionHasErrors('scan');
        $this->post($path.'/omr-review', [
            'scan' => UploadedFile::fake()->createWithContent('empty.json', '{"questions":[]}'),
        ])->assertSessionHasErrors('scan');

        $studentPath = $this->workspace('student');
        $this->get($studentPath.'/omr-review')->assertForbidden();
        $this->post($studentPath.'/omr-review/export')->assertForbidden();
    }

    public function test_staff_can_review_evalbee_percentages_and_option_frequencies(): void
    {
        $path = $this->workspace('owner').'/omr-review/analysis';
        $csv = "questionNumber,correctAnswer,inCorrectAnswer,unAttempted,partialCorrect,option1,optionCount1\n"
            ."1,33.3%,50.0%,16.7%,0.0%,B,33.3%\n";
        $file = fn () => UploadedFile::fake()->createWithContent('analysis.csv', $csv);
        $this->post($path, ['file' => $file()])->assertOk()->assertSee('33.3%')->assertSee('B 33.3%');
        $xlsx = UploadedFile::fake()->create('analysis.xlsx');
        $archive = new \ZipArchive();
        $this->assertTrue($archive->open($xlsx->getRealPath(), \ZipArchive::CREATE | \ZipArchive::OVERWRITE));
        $archive->addFromString('xl/worksheets/sheet1.xml', <<<'XML'
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>
<row r="1">
<c r="A1" t="inlineStr"><is><t>questionNumber</t></is></c>
<c r="B1" t="inlineStr"><is><t>correctAnswer</t></is></c>
<c r="C1" t="inlineStr"><is><t>inCorrectAnswer</t></is></c>
<c r="D1" t="inlineStr"><is><t>unAttempted</t></is></c>
<c r="E1" t="inlineStr"><is><t>partialCorrect</t></is></c>
</row>
<row r="2"><c r="A2"><v>1</v></c><c r="B2"><v>2</v></c><c r="C2"><v>1</v></c><c r="D2"><v>1</v></c><c r="E2"><v>0</v></c></row>
</sheetData></worksheet>
XML);
        $archive->close();
        $this->post($path, ['file' => $xlsx])->assertOk()->assertSee('50.0%');
        $path = $this->workspace('student').'/omr-review/analysis';
        $this->post($path, ['file' => $file()])->assertForbidden();
    }

    private function workspace(string $role): string
    {
        $tenant = Tenant::create(['slug' => 'omr-'.$role, 'name' => 'Sample OMR', 'type' => 'school']);
        $account = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $account->id, 'role' => $role]);
        $this->actingAs($account);

        return '/t/'.$tenant->slug.'/exams';
    }

    private function scan(int $matched = 72): UploadedFile
    {
        $questions = array_map(function ($number) {
            [$status, $marked, $uncertain] = match ($number) {
                1 => ['single', ['A'], []],
                2 => ['multiple', ['A', 'B'], []],
                3 => ['review', [], ['C']],
                default => ['blank', [], []],
            };

            return ['question' => $number, 'status' => $status, 'marked' => $marked, 'uncertain' => $uncertain];
        }, range(1, 180));

        return UploadedFile::fake()->createWithContent('scan.json', json_encode([
            'matched_registration_marks' => $matched, 'questions' => $questions,
        ], JSON_THROW_ON_ERROR));
    }

    private function exam(string $csv, int $questions): array
    {
        return [
            'title' => 'Synthetic NEET test',
            'batch' => 'Grade 12',
            'key' => implode("\n", array_fill(0, $questions, 'Physics,A')),
            'roster' => '001,Sample Student',
            'responses' => $csv,
            'correct' => 4, 'wrong' => -1, 'skipped' => 0,
            'action' => 'save',
        ];
    }
}
