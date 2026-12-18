<?php
namespace Tests\Feature;
use App\Services\MockQuestionValidator;
use App\Services\MockRichContent;
use Tests\TestCase;
/** GT-13 figures: bundled media under resources/question-banks/gt13,
 *  served at /mock-assets/gt13/jee/...; validator/renderer allowlists
 *  must include gt13 (editor flagged 20 unknown/broken paths) and
 *  Q28 match must be a List-I/List-II markdown table. */
class MockGt13AssetsTest extends TestCase
{
    public function test_gt13_asset_route_serves_bundled_media(): void
    {
        $file = collect(glob(resource_path('question-banks/gt13/media/jee/*')))->first();
        $this->assertNotNull($file);
        $this->get('/mock-assets/gt13/jee/'.basename($file))->assertOk();
        $this->get('/mock-assets/gt13/jee/no-such-file.png')->assertNotFound();
    }

    public function test_gt13_figures_and_q28_match_table_validate(): void
    {
        $rows = json_decode((string) file_get_contents(
            resource_path('question-banks/gt13/jee-gt13.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(75, $rows);
        $validator = app(MockQuestionValidator::class);
        foreach ([0, 27] as $index) { // Q1 figure stem, Q28 match table
            $row = MockRichContent::buildHtml($rows[$index]);
            $errors = array_filter($validator->errors($row, 'jee'),
                fn ($e) => str_contains($e, 'unknown/broken asset path')
                    || str_contains($e, 'figure file is missing')
                    || str_contains($e, 'Match-the-following'));
            $this->assertSame([], array_values($errors),
                'Q'.($index + 1).': '.implode(' ', $errors));
        }
        $this->assertStringContainsString('| List-I | List-II |', $rows[27]['question']);
        $this->assertStringContainsString('class="match-table"',
            MockRichContent::buildHtml($rows[27])['question_html'] ?? '');
    }

    public function test_gt13_subject_boundaries_and_no_raw_latex(): void
    {
        $rows = json_decode((string) file_get_contents(
            resource_path('question-banks/gt13/jee-gt13.json')), true, flags: JSON_THROW_ON_ERROR);
        // Physics 1-25, Chemistry 26-50, Maths 51-75; no leaked section header.
        foreach ($rows as $i => $row) {
            $expected = $i < 25 ? 'Physics' : ($i < 50 ? 'Chemistry' : 'Maths');
            $this->assertSame($expected, $row['subject'], 'Q'.($i + 1));
            foreach (['question', 'option_a', 'option_b', 'option_c', 'option_d', 'solution'] as $field) {
                $value = (string) ($row[$field] ?? '');
                $this->assertStringNotContainsString('\\mspace', $value, 'Q'.($i + 1).' '.$field);
                $this->assertSame(0, substr_count(str_replace('\\$', '', $value), '$') % 2,
                    'Q'.($i + 1).' '.$field.' unbalanced $');
            }
        }
        $this->assertStringNotContainsString('CHEMISTRY', $rows[24]['question']);
        $this->assertStringContainsString('HgSO_4', $rows[39]['question']);
        // Q40 option A figure renders versioned on a white backing.
        $html = MockRichContent::buildHtml($rows[39])['option_a_html'] ?? '';
        $this->assertStringContainsString('?v='.MockRichContent::ASSET_VERSION, $html);
        $this->assertStringContainsString('background:#fff', $html);
    }
}
