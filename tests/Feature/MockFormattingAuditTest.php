<?php

namespace Tests\Feature;

use App\Services\MockPdfImportParser;
use App\Services\MockQuestionNormalizer;
use App\Services\MockQuestionValidator;
use App\Services\MockRichContent;
use Tests\TestCase;

/**
 * Deep formatting audit (2026-12-13): JEE mocks showed raw pandoc
 * artifacts. The cleaner + collapsed-grid expansion must keep every
 * bundled paper validator-clean with no display-breaking leftovers.
 */
class MockFormattingAuditTest extends TestCase
{
    public function test_clean_display_artifacts(): void
    {
        $this->assertSame('Velocity is ______ m/s.',
            MockRichContent::cleanDisplayArtifacts('Velocity is $\\$ m/s.'));
        $this->assertSame('\\(X =\\) ______ g. [Given : \\(O:16\\rbrack\\)',
            MockRichContent::cleanDisplayArtifacts('$X =$ $\\$ g. \\[Given : $O:16\\rbrack$'));
        $this->assertSame("Young's modulus - test",
            MockRichContent::cleanDisplayArtifacts("Young\\'s modulus \\- test"));
        $this->assertSame('First line Second line',
            MockRichContent::cleanDisplayArtifacts('First line\\ Second line'));
        $this->assertSame('\\(\\ln2\\) and \\(u\\sin\\theta\\)',
            MockRichContent::cleanDisplayArtifacts('$\\mathcal{l}n2$ and $usin\\theta$'));
        $this->assertSame('\\[\\text{Beat} = 15\\]',
            MockRichContent::cleanDisplayArtifacts('$$\\text{~Beat~} = 15$$'));
        $this->assertSame('a & b < c',
            MockRichContent::cleanDisplayArtifacts('a &amp; b &lt; c'));
        // Image tokens and math content survive untouched.
        $this->assertSame('[[image:/mock-assets/gt10/jee/x.png]] \\(\\frac{1}{2}\\)',
            MockRichContent::cleanDisplayArtifacts('[[image:/mock-assets/gt10/jee/x.png]] $\\frac{1}{2}$'));
    }

    public function test_collapsed_grid_table_renders_as_table(): void
    {
        $collapsed = 'Data: +----+------+ | t | P | +====+======+ | 10 | 160 | +----+------+ | 20 | 240 | +----+------+ Which is incorrect?';
        $built = MockRichContent::buildHtml(['question' => $collapsed]);
        $this->assertStringContainsString('<table>', $built['question_html']);
        $this->assertStringContainsString('<td>160</td>', $built['question_html']);
        $this->assertStringNotContainsString('+----+', $built['question_html']);
    }

    public function test_all_bundled_papers_are_validator_and_render_clean(): void
    {
        $parser = app(MockPdfImportParser::class);
        $normalizer = app(MockQuestionNormalizer::class);
        $validator = app(MockQuestionValidator::class);
        $sets = [];
        foreach (['gt09', 'gt10', 'gt11'] as $gt) {
            foreach (['jee', 'neet'] as $track) {
                $sets[] = [$track, resource_path("question-banks/$gt/$track-$gt.json")];
            }
        }
        foreach (['jee', 'neet'] as $track) {
            $sets[] = [$track, resource_path("question-banks/$track-class-12-original.json")];
        }
        foreach ($sets as [$track, $path]) {
            $rows = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            $parsed = $parser->fromRows($track, 12, $rows);
            $this->assertTrue($parsed['report']['publishable'], "$path not publishable");
            foreach ($parsed['questions'] as $row) {
                $row = $normalizer->normalizeRow($row);
                $label = basename($path).' Q'.($row['source_number'] ?? '?');
                $this->assertSame([], $validator->errors($row, $track), "$label validator errors");
                foreach (MockRichContent::FIELDS as $field) {
                    $plain = (string) ($row[$field] ?? '');
                    $html = (string) ($row[$field.'_html'] ?? '');
                    $rendered = $html !== '' ? html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8') : $plain;
                    $this->assertStringNotContainsString('$', $rendered, "$label $field dollar leftover");
                    $this->assertDoesNotMatchRegularExpression('/\[\[(?:IMAGE|image|table):/', $rendered, "$label $field placeholder leak");
                    if (preg_match('/\+[-=]{3,}\+/', $plain)) {
                        $this->assertStringContainsString('<table', $html, "$label $field raw grid table");
                    }
                }
            }
        }
    }
}
