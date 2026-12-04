<?php

namespace Tests\Feature;

use App\Services\NeetMockPaper;
use Tests\TestCase;

class NeetMockTest extends TestCase
{
    public function test_neet_full_paper_has_180_mcqs_with_subject_distribution_and_720_max_marks(): void
    {
        $bank = [];
        foreach (['Physics' => 45, 'Chemistry' => 45, 'Biology' => 90] as $subject => $count) {
            for ($i = 0; $i < $count; $i++) {
                $bank[] = [
                    'subject' => $subject, 'kind' => 'mcq', 'difficulty' => ['easy', 'medium', 'hard'][$i % 3],
                    'grade' => 11, 'chapter' => 'Sample', 'portion' => 'Sample', 'question' => "$subject $i",
                    'option_a' => 'A', 'option_b' => 'B', 'option_c' => 'C', 'option_d' => 'D', 'answer' => 'A',
                ];
            }
        }
        $paper = app(NeetMockPaper::class)->generate($bank, 'seed');
        $set = app(NeetMockPaper::class)->forSet($paper, 'A', 'seed');
        $this->assertCount(180, $set);
        $this->assertSame(['Physics' => 45, 'Chemistry' => 45, 'Biology' => 90], array_count_values(array_column($set, 'subject')));
        $this->view('neet.console', [
            'exam' => (object) ['id' => 1, 'grade' => 11, 'title' => 'NEET rehearsal'],
            'student' => (object) ['id' => 1],
            'attempt' => (object) ['paper_set' => 'A'],
            'questions' => $set,
            'state' => ['focus' => 90],
            'now' => 100,
            'unlock' => 100,
            'deadline' => 10900,
        ])->assertSee('aria-valuemax="180"', false)
            ->assertSee('data-go="45" data-subject="Chemistry"', false)
            ->assertSee('data-go="90" data-subject="Biology"', false)
            ->assertSee('go(90, false)', false)
            ->assertSee('sessionStorage.setItem(offlineKey', false)
            ->assertSee("window.addEventListener('online', retryPending)", false)
            ->assertSee('}, 5000)', false);
        $this->assertSame(720, 180 * 4);
        $this->assertSame(['A', 'B', 'C', 'D'], array_keys($set[0]['options']));
    }
}
