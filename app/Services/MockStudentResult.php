<?php
namespace App\Services;
/** Single data builder for the student result page, reused by admin preview.
 * Rank/percentile use the SAME candidate cohort + recomputed marks as
 * Total Results (competition ranking, ties share rank). */
class MockStudentResult {
    public function data(string $track, object $exam, object $attempt): array {
        $papers = app($track === 'jee' ? JeeMockPaper::class : ($track === 'prime' ? PrimeMockPaper::class : NeetMockPaper::class));
        $attempts = app($track === 'jee' ? JeeMockAttempts::class : ($track === 'prime' ? PrimeMockAttempts::class : NeetMockAttempts::class));
        $state = json_decode($attempt->state ?: '{}', true) ?: [];
        $paper = $attempts->paper($exam, $attempt);
        $result = $papers->results($paper, $state, app(MockExamSettings::class)->invalidQuestions($exam));
        $own = (int) $result['totals']['marks'];
        $built = app(MockTotalResults::class)->build($track, $exam);
        $finished = array_values(array_filter($built['rows'], fn ($r) => $r['status'] === 'finished'));
        $scores = array_column($finished, 'score');
        $cohort = count($scores);
        $rank = 1 + count(array_filter($scores, fn ($s) => $s > $own));
        // Own row rank (competition) when present in cohort.
        foreach ($finished as $r) if ((int) $r['id'] === (int) $attempt->student_record_id && $r['rank']) $rank = $r['rank'];
        $percentile = $cohort ? 100 * count(array_filter($scores, fn ($s) => $s <= $own)) / $cohort : 100;
        return ['result' => $result, 'rank' => $rank, 'percentile' => $percentile, 'cohort' => $cohort];
    }
}
