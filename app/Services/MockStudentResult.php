<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
/** Single data builder for the student result page, reused by admin preview. */
class MockStudentResult {
    public function data(string $track, object $exam, object $attempt): array {
        $papers = app($track === 'jee' ? JeeMockPaper::class : NeetMockPaper::class);
        $attempts = app($track === 'jee' ? JeeMockAttempts::class : NeetMockAttempts::class);
        $state = json_decode($attempt->state ?: '{}', true) ?: [];
        $paper = $attempts->paper($exam, $attempt);
        $submitted = DB::table($track.'_attempts')->where($track.'_mock_id', $exam->id)->whereNotNull('submitted_at');
        $cohort = (clone $submitted)->count();
        $rank = 1 + (clone $submitted)->where('score', '>', $attempt->score)->count();
        $percentile = 100 * (clone $submitted)->where('score', '<=', $attempt->score)->count() / max(1, $cohort);
        return ['result' => $papers->results($paper, $state), 'rank' => $rank,
            'percentile' => $percentile, 'cohort' => $cohort];
    }
}
