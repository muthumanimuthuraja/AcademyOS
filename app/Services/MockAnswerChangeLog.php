<?php
namespace App\Services;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/** Server-side immutable log of answer changes (Muthu 2026-12-13).
 *  Recorded inside the attempt-save transaction only when the stored
 *  answer actually changes (including clear); same-answer autosaves log
 *  nothing. Server clock only — client time is never accepted. Flags are
 *  advisory for admin (never block a legitimate change):
 *  late = change in final 10 minutes before the student's deadline,
 *  repeat = >3 changes on one question, idle = change after >=20 min
 *  with no recorded change (or first change >=20 min after writing opens). */
class MockAnswerChangeLog {
    public const LATE_WINDOW = 600;      // final 10 minutes
    public const REPEAT_LIMIT = 3;       // >3 changes on one question
    public const IDLE_GAP = 20 * 60;     // 20 minutes
    private static ?bool $ready = null;

    public static function ready(): bool {
        return self::$ready ??= Schema::hasTable('mock_answer_changes');
    }

    public function record(string $track, object $mock, int $record, array $question,
        int $paperIndex, ?string $paperSet, ?string $old, ?string $new,
        int $startedAt, int $now, string $phase): void {
        if ($old === $new || !self::ready()) return; // deploy-before-migrate safe
        $req = request();
        $key = (string) config('app.key');
        DB::table('mock_answer_changes')->insert([
            'tenant_id' => $mock->tenant_id ?? null, 'track' => $track,
            'mock_id' => $mock->id, 'student_record_id' => $record,
            'question_number' => (int) ($question['source_number'] ?? $paperIndex + 1),
            'paper_index' => $paperIndex, 'paper_set' => $paperSet,
            'old_answer' => $old, 'new_answer' => $new,
            'changed_at_ts' => $now, 'seconds_from_start' => $now - $startedAt,
            'phase' => $phase,
            'ip_hash' => $req?->ip() ? hash_hmac('sha256', $req->ip(), $key) : null,
            'ua_hash' => $req?->userAgent() ? hash_hmac('sha256', $req->userAgent(), $key) : null,
        ]);
    }

    /** Per-record summary for the live monitor: count, last change, flags.
     *  $deadlines: recordId => deadline epoch (null = no deadline, faculty).
     *  $writingStart: recordId => writing-unlock epoch. */
    public function summary(string $track, int $mockId, array $deadlines, array $writingStart): array {
        if (!self::ready() || !$deadlines) return [];
        $rows = DB::table('mock_answer_changes')->where('track', $track)
            ->where('mock_id', $mockId)->whereIn('student_record_id', array_keys($deadlines))
            ->orderBy('changed_at_ts')->orderBy('id')
            ->get(['student_record_id', 'question_number', 'changed_at_ts']);
        $out = [];
        foreach ($rows as $r) {
            $id = (int) $r->student_record_id;
            $out[$id] ??= ['changes' => 0, 'last_change_at' => null, 'flags' => [],
                '_per_q' => [], '_prev' => $writingStart[$id] ?? null];
            $out[$id]['changes']++;
            $out[$id]['last_change_at'] = (int) $r->changed_at_ts;
            $deadline = $deadlines[$id] ?? null;
            if ($deadline && $r->changed_at_ts >= $deadline - self::LATE_WINDOW
                && !in_array('late', $out[$id]['flags'], true)) $out[$id]['flags'][] = 'late';
            $q = (int) $r->question_number;
            $out[$id]['_per_q'][$q] = ($out[$id]['_per_q'][$q] ?? 0) + 1;
            if ($out[$id]['_per_q'][$q] > self::REPEAT_LIMIT
                && !in_array('repeat', $out[$id]['flags'], true)) $out[$id]['flags'][] = 'repeat';
            if ($out[$id]['_prev'] !== null
                && $r->changed_at_ts - $out[$id]['_prev'] >= self::IDLE_GAP
                && !in_array('idle', $out[$id]['flags'], true)) $out[$id]['flags'][] = 'idle';
            $out[$id]['_prev'] = (int) $r->changed_at_ts;
        }
        foreach ($out as &$v) unset($v['_per_q'], $v['_prev']);
        return $out;
    }

    /** Full timeline for one student (admin click-through), IST formatted. */
    public function timeline(string $track, int $mockId, int $record, ?int $deadline, ?int $writingStart): array {
        if (!self::ready()) return [];
        $rows = DB::table('mock_answer_changes')->where('track', $track)
            ->where('mock_id', $mockId)->where('student_record_id', $record)
            ->orderBy('changed_at_ts')->orderBy('id')->get();
        $perQ = []; $prev = $writingStart; $out = [];
        foreach ($rows as $i => $r) {
            $flags = [];
            if ($deadline && $r->changed_at_ts >= $deadline - self::LATE_WINDOW) $flags[] = 'late';
            $perQ[$r->question_number] = ($perQ[$r->question_number] ?? 0) + 1;
            if ($perQ[$r->question_number] > self::REPEAT_LIMIT) $flags[] = 'repeat';
            if ($prev !== null && $r->changed_at_ts - $prev >= self::IDLE_GAP) $flags[] = 'idle';
            $prev = (int) $r->changed_at_ts;
            $out[] = ['n' => $i + 1, 'question_number' => (int) $r->question_number,
                'old_answer' => $r->old_answer, 'new_answer' => $r->new_answer,
                'changed_at_ts' => (int) $r->changed_at_ts,
                'changed_at_ist' => Carbon::createFromTimestamp($r->changed_at_ts, 'Asia/Kolkata')
                    ->format('h:i:s A'),
                'seconds_from_start' => (int) $r->seconds_from_start,
                'elapsed' => gmdate('H:i:s', max(0, (int) $r->seconds_from_start)),
                'phase' => $r->phase, 'flags' => $flags];
        }
        return $out;
    }
}
