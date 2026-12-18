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
}
