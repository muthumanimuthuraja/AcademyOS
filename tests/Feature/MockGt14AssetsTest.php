<?php
namespace Tests\Feature;
use App\Services\MockQuestionValidator;
use App\Services\MockRichContent;
use Tests\TestCase;
/** GT-14 figures: bundled media under resources/question-banks/gt14,
 *  served at /mock-assets/gt14/jee/...; validator/renderer allowlists
 *  must include gt14 and Q4/Q28 match must be List-I/List-II tables. */
class MockGt14AssetsTest extends TestCase
{
    public function test_gt14_asset_route_serves_bundled_media(): void
    {
        $file = collect(glob(resource_path('question-banks/gt14/media/jee/*')))->first();
        $this->assertNotNull($file);
        $this->get('/mock-assets/gt14/jee/'.basename($file))->assertOk();
        $this->get('/mock-assets/gt14/jee/no-such-file.png')->assertNotFound();
    }

    public function test_gt14_figures_and_match_tables_validate(): void
    {
        $rows = json_decode((string) file_get_contents(
            resource_path('question-banks/gt14/jee-gt14.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(75, $rows);
        $validator = app(MockQuestionValidator::class);
        foreach ([2, 3, 27, 37] as $index) { // Q3 figure, Q4/Q28 match, Q38 figure options
            $row = MockRichContent::buildHtml($rows[$index]);
            $errors = array_filter($validator->errors($row, 'jee'),
                fn ($e) => str_contains($e, 'unknown/broken asset path')
                    || str_contains($e, 'figure file is missing')
                    || str_contains($e, 'Match-the-following'));
            $this->assertSame([], array_values($errors),
                'Q'.($index + 1).': '.implode(' ', $errors));
        }
        $this->assertStringContainsString('| List-I | List-II |', $rows[3]['question']);
        $this->assertStringContainsString('| List-I | List-II |', $rows[27]['question']);
    }

    public function test_gt14_subject_boundaries_and_no_raw_latex(): void
    {
        $rows = json_decode((string) file_get_contents(
            resource_path('question-banks/gt14/jee-gt14.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($rows as $i => $row) {
            $expected = $i < 25 ? 'Physics' : ($i < 50 ? 'Chemistry' : 'Mathematics');
            $this->assertSame($expected, $row['subject'], 'Q'.($i + 1));
            $this->assertSame($i % 25 >= 20 ? 'numerical' : 'mcq', $row['kind'], 'Q'.($i + 1));
            $this->assertNotSame('', (string) $row['answer'], 'Q'.($i + 1).' answer');
            foreach (['question', 'option_a', 'option_b', 'option_c', 'option_d', 'solution'] as $field) {
                $value = (string) ($row[$field] ?? '');
                $this->assertStringNotContainsString('\\mspace', $value, 'Q'.($i + 1).' '.$field);
                $this->assertSame(0, substr_count(str_replace('\\$', '', $value), '$') % 2,
                    'Q'.($i + 1).' '.$field.' unbalanced $');
            }
        }
        $this->assertStringNotContainsString('CHENISTRY', $rows[24]['question']);
    }
}
