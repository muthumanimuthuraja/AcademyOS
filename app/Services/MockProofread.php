<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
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
                // Set-shuffled display letter/value for faculty highlight;
                // 'answer' below is overwritten with the original A-D key.
                'display_answer' => $row['answer'] ?? '',
            ];
        }
        // NOTE: paper answer/options here are set-shuffled display values;
        // the change panel re-reads originals from the mock row server-side
        // via 'originals' below keyed by source_number.
        $originals = [];
        foreach (json_decode($exam->questions, true) ?: [] as $i => $row) {
            $n = (int) ($row['source_number'] ?? $i + 1);
            // Faculty proofread shows student-identical rendering PLUS
            // answer + full solution: build sanitized solution_html
            // (images/tables/KaTeX) exactly like question_html.
            $rich = MockRichContent::buildHtml($row);
            $originals[$n] = [
                'question' => $row['question'] ?? '',
                'option_a' => $row['option_a'] ?? '', 'option_b' => $row['option_b'] ?? '',
                'option_c' => $row['option_c'] ?? '', 'option_d' => $row['option_d'] ?? '',
                'answer' => $row['answer'] ?? '', 'solution' => $row['solution'] ?? '',
                'solution_html' => $rich['solution_html'] ?? null,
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

    /** Field labels for readable change diffs in admin Faculty Activity. */
    public const FIELD_LABELS = ['question' => 'Question', 'option_a' => 'Option A',
        'option_b' => 'Option B', 'option_c' => 'Option C', 'option_d' => 'Option D',
        'answer' => 'Answer key', 'solution' => 'Solution', 'subject' => 'Subject',
        'chapter' => 'Chapter', 'portion' => 'Portion', 'difficulty' => 'Difficulty',
        'kind' => 'Kind', 'grade' => 'Grade'];

    /** Old -> new summary per changed field (truncated for the inbox). */
    public static function fieldChanges(array $old, array $new): array
    {
        $changes = [];
        foreach (self::FIELD_LABELS as $field => $label) {
            if (!array_key_exists($field, $new)) continue;
            $o = trim((string) ($old[$field] ?? ''));
            $n = trim((string) ($new[$field] ?? ''));
            if ($field === 'answer') { $o = strtoupper($o); $n = strtoupper($n); }
            if ($o === $n) continue;
            $changes[] = ['field' => $field, 'label' => $label,
                'old' => mb_strimwidth($o, 0, 300, '…'),
                'new' => mb_strimwidth($n, 0, 300, '…')];
        }
        return $changes;
    }

    /**
     * Admin Faculty Activity timeline: proofread ticks, error mentions and
     * question changes (proofread Change + editor saves), newest first.
     * Filters: faculty (user id), exam ("jee:8"), action (done|error|change),
     * date (Y-m-d, IST). Admin-only surface; caller enforces role.
     */
    public function adminActivity(int $tenantId, array $filters = []): array
    {
        $facultyId = !empty($filters['faculty']) ? (int) $filters['faculty'] : null;
        $action = $filters['action'] ?? null;
        $date = $filters['date'] ?? null;
        [$examTrack, $examId] = [null, null];
        if (!empty($filters['exam']) && str_contains($filters['exam'], ':')) {
            [$examTrack, $examId] = explode(':', $filters['exam'], 2);
            $examId = (int) $examId;
        }
        $titles = [];
        foreach (['jee', 'neet', 'prime'] as $t) {
            foreach (DB::table($t.'_mocks')->where('tenant_id', $tenantId)->get(['id', 'title']) as $m) {
                $titles[$t.':'.$m->id] = $m->title;
            }
        }
        $users = DB::table('users')->pluck('name', 'id')->all();
        $items = [];
        $push = function (array $item) use (&$items, $date) {
            if ($date && Carbon::parse($item['at'])->setTimezone('Asia/Kolkata')->format('Y-m-d') !== $date) return;
            $items[] = $item;
        };

        if ((!$action || $action === 'done') && Schema::hasTable('mock_question_proofreads')) {
            $q = DB::table('mock_question_proofreads')->where('tenant_id', $tenantId)
                ->when($facultyId, fn ($w) => $w->where('faculty_user_id', $facultyId))
                ->when($examTrack, fn ($w) => $w->where('track', $examTrack)->where('mock_id', $examId))
                ->when($filters['track'] ?? null, fn ($w, $v) => $w->where('track', $v))
                ->orderByDesc('done_at')->limit(500)->get();
            foreach ($q as $r) {
                $push(['action' => 'done', 'icon' => '✓', 'label' => 'Proofread done',
                    'faculty' => $users[$r->faculty_user_id] ?? 'Faculty #'.$r->faculty_user_id,
                    'faculty_id' => (int) $r->faculty_user_id, 'track' => $r->track,
                    'exam_title' => $titles[$r->track.':'.$r->mock_id] ?? ('Mock #'.$r->mock_id),
                    'question_number' => (int) $r->question_number, 'detail' => '',
                    'changes' => [], 'at' => $r->done_at]);
            }
        }
        if (!$action || $action === 'error') {
            $q = DB::table('mock_question_error_reports')->where('tenant_id', $tenantId)
                ->when($facultyId, fn ($w) => $w->where('reporter_user_id', $facultyId))
                ->when($examTrack, fn ($w) => $w->where('track', $examTrack)
                    ->where('source', 'mock')->where('source_id', $examId))
                ->when($filters['track'] ?? null, fn ($w, $v) => $w->where('track', $v))
                ->when($filters['status'] ?? null, fn ($w, $v) => $w->where('status', $v))
                ->orderByDesc('id')->limit(500)->get();
            foreach ($q as $r) {
                $push(['action' => 'error', 'icon' => '⚠', 'label' => 'Error mentioned',
                    'faculty' => $r->reporter_name, 'faculty_id' => (int) $r->reporter_user_id,
                    'track' => $r->track,
                    'exam_title' => $r->exam_title ?? ($titles[$r->track.':'.$r->source_id] ?? '—'),
                    'question_number' => $r->question_number ? (int) $r->question_number : null,
                    'detail' => trim(($r->error_type ? $r->error_type.': ' : '').$r->note)
                        .' ['.$r->status.']',
                    'changes' => [], 'at' => $r->created_at]);
            }
        }
        if (!$action || $action === 'change') {
            $q = DB::table('audit_logs')->where('tenant_id', $tenantId)
                ->whereIn('action', ['mock.question.proofread_change', 'mock.question.editor_change'])
                ->when($facultyId, fn ($w) => $w->where('actor_user_id', $facultyId))
                ->orderByDesc('id')->limit(500)->get();
            foreach ($q as $r) {
                $meta = json_decode($r->metadata ?? '', true) ?: [];
                $track = $meta['track'] ?? (str_starts_with((string) $r->entity_type, 'neet') ? 'neet' : (str_starts_with((string) $r->entity_type, 'prime') ? 'prime' : 'jee'));
                $mockId = (int) ($meta['mock_id'] ?? (($meta['source'] ?? 'mock') === 'mock' ? $r->entity_id : 0));
                if ($examTrack && ($track !== $examTrack || $mockId !== $examId)) continue;
                if (!empty($filters['track']) && $track !== $filters['track']) continue;
                $changes = $meta['changes'] ?? [];
                $push(['action' => 'change', 'icon' => '✎',
                    'label' => $r->action === 'mock.question.proofread_change'
                        ? 'Changed (proofread)' : 'Changed (editor)',
                    'faculty' => $meta['faculty'] ?? ($users[$r->actor_user_id] ?? 'User #'.$r->actor_user_id),
                    'faculty_id' => (int) $r->actor_user_id, 'emp_id' => $meta['emp_id'] ?? null, 'track' => $track,
                    'exam_title' => $meta['exam_title'] ?? ($titles[$track.':'.$mockId] ?? '—'),
                    'question_number' => isset($meta['question_number']) ? (int) $meta['question_number'] : null,
                    'detail' => $changes
                        ? implode(', ', array_column($changes, 'label')).' changed'
                        : 'Question changed (field details not recorded for older changes)',
                    'changes' => $changes, 'at' => $r->created_at]);
            }
        }
        usort($items, fn ($a, $b) => strcmp((string) $b['at'], (string) $a['at']));
        return array_slice($items, 0, 200);
    }

    /** Faculty accounts for the activity filter (demo + reviewers). */
    public function facultyAccounts(int $tenantId): array
    {
        $demo = DB::table('tenant_memberships as m')->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.tenant_id', $tenantId)->where('m.role', MockFacultyDemo::ROLE)
            ->get(['u.id', 'u.name', 'u.username']);
        $staff = DB::table('staff_members as s')->join('users as u', 'u.id', '=', 's.user_id')
            ->where('s.tenant_id', $tenantId)->where('s.status', 'active')
            ->get(['u.id', 's.name', 's.emp_id as username']);
        return $demo->concat($staff)->unique('id')->sortBy('name')->values()
            ->map(fn ($u) => ['id' => (int) $u->id, 'name' => $u->name, 'username' => $u->username])
            ->all();
    }

    /** Exams for the activity filter. */
    public function examOptions(int $tenantId): array
    {
        $out = [];
        foreach (['jee', 'neet', 'prime'] as $t) {
            foreach (DB::table($t.'_mocks')->where('tenant_id', $tenantId)->orderByDesc('id')->get(['id', 'title']) as $m) {
                $out[] = ['value' => $t.':'.$m->id, 'label' => strtoupper($t).' · '.$m->title];
            }
        }
        return $out;
    }
}
