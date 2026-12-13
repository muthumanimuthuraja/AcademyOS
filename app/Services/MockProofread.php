<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/**
 * Faculty proofread workflow (Muthu 2026-12-13): on the student-view
 * console, faculty tick "Proof read done" per question (auto-advance),
 * mention errors (mock_question_error_reports) and change question /
 * options / answer key / solution inline. Per-faculty done records keyed
 * by source_number so set shuffling never mixes questions up.
 */
class MockProofread
{
    public const ERROR_TYPES = ['Question error', 'Option error', 'Answer key error',
        'Solution error', 'Figure error', 'Formatting error', 'Other'];

    /** Payload for the console proofread bar (faculty/demo only). */
    public function payload(int $tenantId, string $track, object $exam, int $userId, array $paper): array
    {
        $rows = [];
        foreach ($paper as $row) {
            $rows[] = [
                'source_number' => (int) ($row['source_number'] ?? count($rows) + 1),
                'subject' => $row['subject'] ?? '', 'kind' => $row['kind'] ?? 'mcq',
                'question' => $row['question'] ?? '',
                'option_a' => $row['option_a'] ?? '', 'option_b' => $row['option_b'] ?? '',
                'option_c' => $row['option_c'] ?? '', 'option_d' => $row['option_d'] ?? '',
                'answer' => $row['answer'] ?? '', 'solution' => $row['solution'] ?? '',
            ];
        }
        // NOTE: paper answer/options here are set-shuffled display values;
        // the change panel re-reads originals from the mock row server-side
        // via 'originals' below keyed by source_number.
        $originals = [];
        foreach (json_decode($exam->questions, true) ?: [] as $i => $row) {
            $n = (int) ($row['source_number'] ?? $i + 1);
            $originals[$n] = [
                'question' => $row['question'] ?? '',
                'option_a' => $row['option_a'] ?? '', 'option_b' => $row['option_b'] ?? '',
                'option_c' => $row['option_c'] ?? '', 'option_d' => $row['option_d'] ?? '',
                'answer' => $row['answer'] ?? '', 'solution' => $row['solution'] ?? '',
                'kind' => $row['kind'] ?? 'mcq',
            ];
        }
        foreach ($rows as &$r) {
            $r = array_merge($r, $originals[$r['source_number']] ?? []);
        }
        unset($r);

        $done = $errors = [];
        $overallDone = 0;
        if (Schema::hasTable('mock_question_proofreads')) {
            $done = DB::table('mock_question_proofreads')
                ->where('tenant_id', $tenantId)->where('track', $track)
                ->where('mock_id', $exam->id)->where('faculty_user_id', $userId)
                ->pluck('question_number')->map(fn ($n) => (int) $n)->all();
            $overallDone = DB::table('mock_question_proofreads')
                ->where('tenant_id', $tenantId)->where('track', $track)
                ->where('mock_id', $exam->id)->distinct()->count('question_number');
        }
        $errors = DB::table('mock_question_error_reports')
            ->where('tenant_id', $tenantId)->where('track', $track)
            ->where('source', 'mock')->where('source_id', $exam->id)
            ->where('status', 'open')->whereNotNull('question_number')
            ->pluck('question_number')->map(fn ($n) => (int) $n)->unique()->values()->all();

        return ['rows' => $rows, 'done' => $done, 'errors' => $errors,
            'total' => count($rows), 'overall_done' => $overallDone,
            'real_attempts' => $this->realAttempts($tenantId, $track, (int) $exam->id),
            'error_types' => self::ERROR_TYPES];
    }

    public function realAttempts(int $tenantId, string $track, int $mockId): int
    {
        $demo = MockFacultyDemo::demoRecordIds($tenantId);
        return DB::table($track.'_attempts')->where($track.'_mock_id', $mockId)
            ->when($demo, fn ($q) => $q->whereNotIn('student_record_id', $demo))->count();
    }

    /** Admin: per-exam proofread progress per faculty. */
    public function adminProgress(int $tenantId): array
    {
        if (!Schema::hasTable('mock_question_proofreads')) return [];
        $rows = DB::table('mock_question_proofreads as p')
            ->join('users as u', 'u.id', '=', 'p.faculty_user_id')
            ->where('p.tenant_id', $tenantId)
            ->groupBy('p.track', 'p.mock_id', 'p.faculty_user_id', 'u.name', 'u.username')
            ->orderBy('p.track')->orderBy('p.mock_id')->orderBy('u.name')
            ->get(['p.track', 'p.mock_id', 'u.name', 'u.username',
                DB::raw('COUNT(*) as done'), DB::raw('MAX(p.done_at) as last_done_at')]);
        $out = [];
        foreach ($rows as $r) {
            $mock = DB::table($r->track.'_mocks')->where('tenant_id', $tenantId)->find($r->mock_id);
            $total = $mock ? count(json_decode($mock->questions, true) ?: []) : 0;
            $out[] = ['track' => $r->track, 'mock_id' => (int) $r->mock_id,
                'exam_title' => $mock->title ?? ('Mock #'.$r->mock_id),
                'faculty' => $r->name, 'username' => $r->username,
                'done' => (int) $r->done, 'total' => $total,
                'last_done_at' => $r->last_done_at];
        }
        return $out;
    }
}
