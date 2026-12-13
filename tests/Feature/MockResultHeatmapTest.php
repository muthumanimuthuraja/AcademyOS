<?php

namespace Tests\Feature;

use App\Services\JeeMockPaper;
use App\Services\NeetMockPaper;
use Tests\TestCase;

class MockResultHeatmapTest extends TestCase
{
    public function test_heatmap_shows_every_question_and_priority_lists_all_missed_portions_wrong_first(): void
    {
        foreach ([JeeMockPaper::class, NeetMockPaper::class] as $serviceClass) {
            // Q1 correct, Q2-Q7 omitted-only portions, Q8 wrong (last in paper).
            $paper = [$this->row('Correct chapter', 'Correct portion')];
            $answers = [0 => 'A'];
            for ($i = 1; $i <= 6; $i++) {
                $paper[] = $this->row("Omitted chapter $i", "Omitted portion $i");
            }
            $paper[] = $this->row('Wrong chapter', 'Wrong portion');
            $answers[7] = 'B';

            $result = app($serviceClass)->results($paper, ['answers' => $answers, 'seconds' => []]);

            // Wrong-containing topic sorts before omitted-only topics.
            $this->assertSame('Wrong portion', $result['topics'][0]['portion'], $serviceClass);
            $this->assertSame(1, $result['topics'][0]['wrong']);
            // Every topic carries all its questions with outcomes; missed kept for compatibility.
            $correctTopic = collect($result['topics'])->firstWhere('portion', 'Correct portion');
            $this->assertSame([['index' => 0, 'outcome' => 'correct']], $correctTopic['questions']);
            $this->assertSame([], $correctTopic['missed']);
            $this->assertSame([7], $result['topics'][0]['missed']);

            $heatmap = view('components.topic-heatmap', ['topics' => $result['topics']])->render();
            // Correct question has a box too, coloured by outcome; all 8 questions present.
            $this->assertStringContainsString('data-open="0" data-state="correct"', $heatmap);
            $this->assertStringContainsString('aria-label="Review question 1 in Correct chapter, correct"', $heatmap);
            $this->assertStringContainsString('data-open="7" data-state="wrong"', $heatmap);
            $this->assertSame(8, substr_count($heatmap, 'data-open='));
            $this->assertStringContainsString('1 correct · 0 wrong · 0 omitted', $heatmap);
            $this->assertStringContainsString('0 correct · 1 wrong · 0 omitted', $heatmap);

            $priority = view('components.priority-revision', ['result' => $result, 'paletteClass' => 'jee-palette'])->render();
            // All 7 missed portions shown (no top-5 slice), wrong portion first.
            $this->assertStringContainsString('1 wrong · 6 omitted · 1 correct', $priority);
            $this->assertStringContainsString('All 7 portions with missed questions', $priority);
            for ($i = 1; $i <= 6; $i++) {
                $this->assertStringContainsString("Omitted portion $i", $priority);
            }
            $this->assertLessThan(strpos($priority, 'Omitted portion 1'), strpos($priority, 'Wrong portion'));
            $this->assertStringNotContainsString('Correct portion', $priority);
            $this->assertSame(7, substr_count($priority, 'data-open='));
            $this->assertStringContainsString('data-open="7" data-state="wrong"', $priority);
            $this->assertStringContainsString('data-open="1" data-state="omitted"', $priority);
            $this->assertStringContainsString('1 wrong · 0 omitted', $priority);
            $this->assertStringContainsString('0 wrong · 1 omitted', $priority);
        }
    }

    public function test_priority_revision_keeps_no_missed_message(): void
    {
        $result = app(JeeMockPaper::class)->results(
            [$this->row('Chapter', 'Portion')],
            ['answers' => [0 => 'A'], 'seconds' => []]
        );
        $priority = view('components.priority-revision', ['result' => $result])->render();
        $this->assertStringContainsString('No missed questions on this mock.', $priority);
    }

    public function test_qbox_modal_typesets_math_for_both_tracks(): void
    {
        // Regression: NEET Q-box dialog showed raw \( \mathbf{F} \) LaTeX
        // because the KaTeX loader only selected .jee-math while NEET
        // dialogs use .neet-math.
        $math = view('jee.math')->render();
        $this->assertStringContainsString("'.jee-math, .neet-math'", $math);
        $this->assertStringContainsString('window.typesetMath', $math);
        $this->assertStringContainsString("dialog[open]", $math);
        $this->assertStringContainsString("{left: '\\\\(', right: '\\\\)', display: false}", $math);

        foreach (['jee', 'neet'] as $track) {
            $blade = file_get_contents(resource_path("views/$track/result.blade.php"));
            $this->assertStringContainsString('window.typesetMath(dialog)', $blade, $track);
            $this->assertStringContainsString('jee-math', $blade, $track);
            $this->assertStringContainsString("row['question_html']", $blade, $track);
            $this->assertStringContainsString("row['options_html']", $blade, $track);
            $this->assertStringContainsString("row['solution_html']", $blade, $track);
        }
        // Import preview renders jee-math markup, so it must load KaTeX too.
        $this->assertStringContainsString(
            "@include('jee.math')",
            file_get_contents(resource_path('views/mock-tests/pdf-import-preview.blade.php'))
        );

        // Review payload carries rendered HTML (figure/table/math markup)
        // through results() for the modal, for both tracks.
        foreach ([JeeMockPaper::class, NeetMockPaper::class] as $serviceClass) {
            $row = $this->row('Biology', 'Plant') + [
                'question' => 'Flowers \\(\\mathbf{F}_{1}\\)',
                'question_html' => 'Flowers \\(\\mathbf{F}_{1}\\) <img src="/mock-assets/gt11/neet/x.png?v=2">',
                'options' => ['A' => 'a', 'B' => 'b', 'C' => 'c', 'D' => 'd'],
                'options_html' => ['A' => '\\(F_{1}\\)', 'B' => 'b', 'C' => 'c', 'D' => 'd'],
                'solution' => 'sol', 'solution_html' => '\\(F_{1}\\) chasmogamous',
            ];
            $review = app($serviceClass)->results([$row], ['answers' => [0 => 'C'], 'seconds' => []])['review'][0];
            $this->assertStringContainsString('<img', $review['question_html'], $serviceClass);
            $this->assertSame('\\(F_{1}\\)', $review['options_html']['A'], $serviceClass);
            $this->assertStringContainsString('chasmogamous', $review['solution_html'], $serviceClass);
        }
    }

    private function row(string $chapter, string $portion): array
    {
        return ['subject' => 'Physics', 'grade' => 12, 'chapter' => $chapter, 'portion' => $portion, 'answer' => 'A'];
    }
}
