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
                    'option_a' => 'correct-'.$subject.'-'.$i, 'option_b' => 'b-'.$subject.'-'.$i,
                    'option_c' => 'c-'.$subject.'-'.$i, 'option_d' => 'd-'.$subject.'-'.$i,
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
        // Sets A-E (Muthu 2026-12-23): Maths 20 shuffled within Maths first,
        // then Science 30 (Physics+Chemistry+Biology combined) shuffled
        // together within Science. Deterministic per set/seed.
        $orders = [];
        $scienceInterleaved = false;
        foreach (['A', 'B', 'C', 'D', 'E'] as $set) {
            $shuffled = app(PrimeMockPaper::class)->forSet($paper, $set, 'seed');
            $this->assertCount(50, $shuffled);
            $this->assertSame(array_fill(0, 20, 'Mathematics'),
                array_column(array_slice($shuffled, 0, 20), 'subject'), 'set '.$set.' maths block');
            $science = array_slice($shuffled, 20);
            foreach (PrimeMockPaper::SCIENCE as $subject) {
                $this->assertSame(10, count(array_filter($science,
                    fn ($q) => $q['subject'] === $subject)), 'set '.$set.' '.$subject);
            }
            for ($i = 1; $i < 30; $i++) {
                if ($science[$i]['subject'] !== $science[$i - 1]['subject']
                    && !($science[$i - 1]['subject'] === 'Physics' && $science[$i]['subject'] === 'Chemistry')
                    && !($science[$i - 1]['subject'] === 'Chemistry' && $science[$i]['subject'] === 'Biology')) {
                    $scienceInterleaved = true;
                }
            }
            // Every question exactly once; answer letter still points at the
            // original correct option after option shuffle.
            $this->assertSame(range(0, 49),
                collect($shuffled)->pluck('_original_index')->sort()->values()->all());
            foreach ($shuffled as $q) {
                $this->assertSame('correct-'.$q['subject'].'-'.substr($q['portion'], 1),
                    $q['options'][$q['answer']]);
            }
            // Same set+seed = same order every render.
            $this->assertSame(array_column($shuffled, '_original_index'),
                array_column(app(PrimeMockPaper::class)->forSet($paper, $set, 'seed'), '_original_index'));
            $orders[$set] = array_column($shuffled, '_original_index');
            // Legacy (pre-marker attempts): per-subject blocks unchanged.
            $legacy = app(PrimeMockPaper::class)->forSet($paper, $set, 'seed', true);
            $this->assertSame(array_fill(0, 10, 'Physics'),
                array_column(array_slice($legacy, 20, 10), 'subject'), 'legacy set '.$set);
            $this->assertSame(array_fill(0, 10, 'Chemistry'),
                array_column(array_slice($legacy, 30, 10), 'subject'), 'legacy set '.$set);
            $this->assertSame(array_fill(0, 10, 'Biology'),
                array_column(array_slice($legacy, 40, 10), 'subject'), 'legacy set '.$set);
            // Maths block identical in both versions (same seed).
            $this->assertSame(array_slice($orders[$set], 0, 20),
                array_column(array_slice($legacy, 0, 20), '_original_index'));
        }
        $this->assertTrue($scienceInterleaved, 'science subjects intermix, not three blocks');
        $this->assertGreaterThan(1, count(array_unique(array_map('json_encode', $orders))),
            'sets A-E differ');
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
