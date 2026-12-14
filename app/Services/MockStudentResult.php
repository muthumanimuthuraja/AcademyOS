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
        $submitted = DB::table($track.'_attempts')->where($track.'_mock_id', $exam->id)->whereNotNull('submitted_at')
            ->whereNotIn('student_record_id', MockFacultyDemo::demoRecordIds() ?: [0]);
        // Exam-day cohort only: earlier test attempts must not pollute rank.
        // An earlier attempt itself still previews against the full cohort.
        $dayStart = app(MockExamSettings::class)->examDayStart($exam);
        if ($dayStart !== null && (int) $attempt->started_at >= $dayStart)
            $submitted->where('started_at', '>=', $dayStart);
        $cohort = (clone $submitted)->count();
        $rank = 1 + (clone $submitted)->where('score', '>', $attempt->score)->count();
        $percentile = 100 * (clone $submitted)->where('score', '<=', $attempt->score)->count() / max(1, $cohort);
        return ['result' => $papers->results($paper, $state, app(MockExamSettings::class)->invalidQuestions($exam)), 'rank' => $rank,
            'percentile' => $percentile, 'cohort' => $cohort];
    }
}
