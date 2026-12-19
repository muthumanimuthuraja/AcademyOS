<?php

namespace Tests\Feature;

use Tests\TestCase;

/** GT-02 audit 2026-12-19: no raw blank/KaTeX fragments, subject
 *  boundaries, every referenced figure bundled on disk. */
class MockGt02AuditTest extends TestCase
{
    public function test_gt02_bundled_paper_clean(): void
    {
        $rows = json_decode((string) file_get_contents(
            resource_path('question-banks/gt02/jee-gt02.json')), true);
        $this->assertCount(75, $rows);
        $refs = [];
        foreach ($rows as $i => $row) {
            $n = $i + 1;
            $expected = $n <= 25 ? 'Physics' : ($n <= 50 ? 'Chemistry' : 'Mathematics');
            $this->assertSame($expected, $row['subject'], "Q$n subject");
            foreach ($row as $field => $value) {
                if (!is_string($value)) {
                    continue;
                }
                $this->assertStringNotContainsString('______', $value, "Q$n $field blank");
                $this->assertStringNotContainsString('\\rbrackln', $value, "Q$n $field");
                $this->assertStringNotContainsString('\\pix', $value, "Q$n $field");
                if (preg_match_all('#mock-assets/gt02/jee/([A-Za-z0-9._-]+)#', $value, $m)) {
                    $refs = array_merge($refs, $m[1]);
                }
            }
        }
        $this->assertCount(28, array_unique($refs));
        foreach (array_unique($refs) as $file) {
            $this->assertFileExists(resource_path('question-banks/gt02/media/jee/'.$file));
        }
    }
}
