<?php

namespace Tests\Feature;

use App\Services\MockQuestionNormalizer;
use App\Services\MockRichContent;
use Tests\TestCase;

/**
 * All-exams audit 2026-12-19: every bundled GT paper (JEE GT01-13,
 * NEET GT01-12) plus the Class-12 seed banks. No raw blank/KaTeX
 * fragments, subject boundaries exact, figures bundled on disk,
 * Assertion/Reason options in the fixed order (one faculty exception:
 * NEET GT12 Q42, whose correct option is "both false" and has no
 * fixed equivalent), duplicate options only where faculty must decide.
 */
class MockAllGtAuditTest extends TestCase
{
    /** Duplicate-option questions left for faculty (answer untouched). */
    private const KNOWN_DUPLICATES = [
        'neet-gt02 Q27', 'neet-gt06 Q144', 'neet-gt07 Q93', 'neet-gt08 Q29',
    ];

    public function test_all_bundled_papers_clean(): void
    {
        $papers = [];
        foreach (range(1, 13) as $n) {
            $papers[] = ['jee', sprintf('gt%02d', $n)];
        }
        foreach (range(1, 12) as $n) {
            $papers[] = ['neet', sprintf('gt%02d', $n)];
        }
        foreach ($papers as [$track, $gt]) {
            $rows = json_decode((string) file_get_contents(
                resource_path("question-banks/$gt/$track-$gt.json")), true);
            $expected = $track === 'jee' ? 75 : 180;
            $this->assertCount($expected, $rows, "$track-$gt count");
            foreach ($rows as $i => $row) {
                $n = $i + 1;
                $subject = $track === 'jee'
                    ? ($n <= 25 ? 'Physics' : ($n <= 50 ? 'Chemistry' : 'Mathematics'))
                    : ($n <= 45 ? 'Physics' : ($n <= 90 ? 'Chemistry' : 'Biology'));
                $this->assertSame($subject, $row['subject'], "$track-$gt Q$n subject");
                $this->assertSame($n, $row['source_number'], "$track-$gt Q$n numbering");
                if ($row['kind'] === 'mcq') {
                    $this->assertContains($row['answer'], ['A', 'B', 'C', 'D'], "$track-$gt Q$n answer");
                    $options = array_map(fn ($c) => trim((string) ($row['option_'.$c] ?? '')), ['a', 'b', 'c', 'd']);
                    foreach ($options as $option) {
                        $this->assertNotSame('', $option, "$track-$gt Q$n blank option");
                    }
                    $plain = array_filter($options, fn ($o) => !str_contains($o, '[Image]'));
                    if (count($plain) !== count(array_unique($plain))) {
                        $this->assertContains("$track-$gt Q$n", self::KNOWN_DUPLICATES,
                            "$track-$gt Q$n duplicate options");
                    }
                } else {
                    $this->assertMatchesRegularExpression('/^-?\d+(\.\d+)?$/',
                        (string) $row['answer'], "$track-$gt Q$n numerical answer");
                }
                foreach ($row as $field => $value) {
                    if (!is_string($value)) {
                        continue;
                    }
                    $this->assertFalse(MockRichContent::hasKatexFragments($value),
                        "$track-$gt Q$n $field KaTeX fragment");
                    $this->assertStringNotContainsString('\\text{∮}', $value, "$track-$gt Q$n $field");
                    if (preg_match_all('#mock-assets/(gt\d\d)/(jee|neet)/([A-Za-z0-9._-]+)#', $value, $m, PREG_SET_ORDER)) {
                        foreach ($m as $ref) {
                            $this->assertFileExists(resource_path(
                                "question-banks/{$ref[1]}/media/{$ref[2]}/{$ref[3]}"),
                                "$track-$gt Q$n figure {$ref[3]}");
                        }
                    }
                }
            }
        }
    }

    public function test_assertion_reason_fixed_options_and_both_false_guard(): void
    {
        $normalizer = app(MockQuestionNormalizer::class);
        // Correct option "both false" has no fixed equivalent: options
        // and answer must stay exactly as given, flagged for faculty.
        $row = $normalizer->normalizeRow([
            'kind' => 'mcq',
            'question' => "Assertion (A): x.\nReason (R): y.",
            'option_a' => 'If both assertion and reason are true and the reason is the correct explanation of the assertion',
            'option_b' => 'If both assertion and reason are true but the reason is not the correct explanation of the assertion.',
            'option_c' => 'If assertion is true statement but reason is false.',
            'option_d' => 'If both assertion and reason are false statements.',
            'answer' => 'D', 'solution' => '(d) both false',
        ]);
        $this->assertSame('D', $row['answer']);
        $this->assertStringContainsString('both assertion and reason are false', $row['option_d']);
        $this->assertArrayHasKey('_normalization_error', $row);
    }

    public function test_clean_display_artifacts_new_classes(): void
    {
        // Glued undefined commands split, \text{∮} becomes \oint.
        $this->assertSame('\\(\\rbrack A\\)',
            MockRichContent::cleanDisplayArtifacts('$\\rbrackA$'));
        $this->assertSame('\\(\\oint E\\)',
            MockRichContent::cleanDisplayArtifacts('$\\text{∮} E$'));
        // Stray trailing backslash inside math dropped.
        $this->assertSame('\\(\\pi^{*}\\)',
            MockRichContent::cleanDisplayArtifacts('$\\pi^{*}\\$'));
        // Literal bracket starters are not display math.
        $this->assertStringStartsWith('[Take ',
            MockRichContent::cleanDisplayArtifacts('\\[Take \\(g = 10\\) \\]'));
        // Stray $$ before English text dropped; legit closer kept.
        $this->assertSame('Remaining elements are \\(x\\)',
            MockRichContent::cleanDisplayArtifacts('$$Remaining elements are $x$'));
        $this->assertSame('\\[x\\]Now \\(y\\)',
            MockRichContent::cleanDisplayArtifacts('$$x$$Now $y$'));
    }
}
