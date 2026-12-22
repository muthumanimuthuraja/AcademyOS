<?php

namespace Tests\Feature;

use App\Services\PrimeMockPaper;
use App\Support\MockClassEligibility;
use Tests\TestCase;

class PrimeMockTest extends TestCase
{
    public function test_distribution_and_marks(): void
    {
        $this->assertSame(['Mathematics' => 20, 'Physics' => 10, 'Chemistry' => 10, 'Biology' => 10],
            PrimeMockPaper::DISTRIBUTION);
        $this->assertSame(5 * 60, PrimeMockPaper::READING);
        $this->assertSame(75 * 60, PrimeMockPaper::WRITING);
        $paper = [];
        foreach (PrimeMockPaper::DISTRIBUTION as $subject => $count) {
            for ($i = 1; $i <= $count; $i++) {
                $paper[] = ['subject' => $subject, 'grade' => 6, 'chapter' => 'PRIME OT-08',
                    'portion' => 'Q'.$i, 'kind' => 'mcq', 'question' => $subject.' '.$i,
                    'option_a' => 'a', 'option_b' => 'b', 'option_c' => 'c', 'option_d' => 'd',
                    'answer' => 'A', 'solution' => 'pending'];
            }
        }
        $this->assertCount(50, $paper);
        $answers = array_fill(0, 50, 'B'); // all wrong: no negative
        $result = app(PrimeMockPaper::class)->results($paper, ['answers' => $answers]);
        $this->assertSame(0, $result['totals']['marks']);
        $answers = array_fill(0, 50, 'A');
        $result = app(PrimeMockPaper::class)->results($paper, ['answers' => $answers]);
        $this->assertSame(50, $result['totals']['marks']);
        // Sets A-E shuffle stays subject-grouped.
        foreach (['A', 'B', 'C', 'D', 'E'] as $set) {
            $shuffled = app(PrimeMockPaper::class)->forSet($paper, $set, 'seed');
            $this->assertSame('Mathematics', $shuffled[0]['subject']);
            $this->assertSame('Biology', $shuffled[49]['subject']);
            $this->assertCount(50, $shuffled);
        }
    }

    public function test_spf_eligibility(): void
    {
        $e = app(MockClassEligibility::class);
        $this->assertSame(6, $e->spfGrade('6F (2026-2027)'));
        $this->assertSame(10, $e->spfGrade('10 F (2026-2027)'));
        $this->assertSame(6, $e->spfGrade('GR.6-MVM-2 (2026-27)'));
        $this->assertTrue($e->eligible('7F (2026-2027)', '7001', 'PRIME', 7));
        $this->assertFalse($e->eligible('7F (2026-2027)', '7001', 'PRIME', 8));
        $this->assertFalse($e->eligible('7F (2026-2027)', '7001', 'JEE', 12));
        $this->assertSame('PRIME', $e->trackForABatch('9F (2026-2027)'));
    }

    public function test_ot08_papers_imported_provisional(): void
    {
        foreach ([6, 7, 8, 9, 10] as $grade) {
            $rows = json_decode(file_get_contents(
                resource_path('question-banks/prime-ot08/gr'.$grade.'.json')), true);
            $this->assertCount(50, $rows, 'grade '.$grade);
            foreach (PrimeMockPaper::DISTRIBUTION as $subject => $count) {
                $this->assertSame($count, count(array_filter($rows,
                    fn ($r) => $r['subject'] === $subject)), 'grade '.$grade.' '.$subject);
            }
            foreach ($rows as $i => $row) {
                $this->assertSame($grade, $row['grade']);
                $this->assertSame($i + 1, $row['source_number']);
                $this->assertTrue($row['answer_provisional']);
                $this->assertArrayNotHasKey('placeholder', $row);
                $this->assertNotSame('', trim($row['question']));
                foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $option) {
                    $this->assertNotSame('', trim($row[$option]));
                }
            }
        }
        $this->assertFileDoesNotExist(resource_path('question-banks/prime-ot04/gr6-physics.json'));
    }

    public function test_prime_lobby_uses_prime_track_and_marks(): void
    {
        $this->assertStringContainsString("'track' => 'prime'",
            file_get_contents(resource_path('views/prime/lobby.blade.php')));
        $lobby = file_get_contents(resource_path('views/mock-tests/lobby.blade.php'));
        $this->assertStringContainsString('SPF Prime Foundation mock tests', $lobby);
        $this->assertStringContainsString('50 questions · 50 marks', $lobby);
    }
}
