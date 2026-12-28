<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class JeeMockAttempts
{
    public function __construct(private JeeMockPaper $papers)
    {
    }

    public function get(object $mock, int $record): ?object
    {
        return $this->query($mock, $record)->first();
    }

    public function start(object $mock, int $record, string $roll): void
    {
        DB::table('jee_attempts')->insertOrIgnore([
            'jee_mock_id' => $mock->id, 'student_record_id' => $record, 'started_at' => now()->timestamp,
            // Faculty/demo always see the ORIGINAL unshuffled paper (Muthu 2026-12-17).
            'paper_set' => MockFacultyDemo::isFacultyDemoRecord($record) ? 'O' : app(MockExamSettings::class)->paperSet($mock, $roll, $record), 'state' => '{}',
        ]);
    }

    public function paper(object $mock, object $attempt): array
    {
        // Existing faculty attempts created under a shuffled set also render original.
        $set = MockFacultyDemo::isFacultyDemoRecord((int) $attempt->student_record_id) ? 'O' : $attempt->paper_set;
        return $this->papers->forSet(json_decode($mock->questions, true, flags: JSON_THROW_ON_ERROR), $set, $mock->seed);
    }

    public function update(object $mock, int $record, array $command = []): object
    {
        return DB::transaction(function () use ($mock, $record, $command) {
            $query = $this->query($mock, $record);
            // Acquire SQLite's write reservation before reading answers; serializes concurrent saves on MySQL too.
            (clone $query)->whereNull('submitted_at')->update(['state' => DB::raw('state')]);
            $attempt = (clone $query)->first() ?? abort(404);
            if ($attempt->submitted_at !== null) {
                return $attempt;
            }
            $now = now()->timestamp;
            // Faculty demo: no reading lock, no deadline, no auto-submit.
            $demo = MockFacultyDemo::isFacultyDemoRecord($record);
            $statePre = json_decode($attempt->state, true) ?: [];
            // Demo sees exact student reading phase; only Skip button unlocks early.
            [$reading,$writing]=app(MockExamSettings::class)->timing($mock,JeeMockPaper::READING,JeeMockPaper::WRITING); $unlock = ($demo && !empty($statePre['reading_skipped_at'])) ? (int) $statePre['reading_skipped_at'] : $attempt->started_at + $reading;
            $state0 = json_decode($attempt->state, true) ?: [];
            $end = $demo ? $now + 10 * 365 * 86400 : $unlock + $writing + MockExamEmergencyExtend::extensionSeconds($state0);
            $state = json_decode($attempt->state, true, flags: JSON_THROW_ON_ERROR);
            // Emergency pause: timer frozen AND answers locked until resume.
            if (!$demo && !empty($state['emergency_paused_at'])) {
                return $attempt;
            }
            if ($now < $unlock) {
                if ($demo && !empty($command['skip_reading'])) { $st=json_decode($attempt->state,true)?:[]; $st['reading_skipped_at']=$now; $query->update(['state'=>json_encode($st,JSON_THROW_ON_ERROR)]); return $query->first(); }
                abort_if(array_diff(array_keys($command), ['violation']) !== [], 409, 'Answers unlock when reading time ends.');
                if (isset($command['violation'])) {
                    $autoSubmit = !$demo && $this->recordViolation($state, $command['violation'], $now, $mock, $record);
                    $update = ['state' => json_encode($state, JSON_THROW_ON_ERROR)];
                    if ($autoSubmit) {
                        $result = $this->papers->results($this->paper($mock, $attempt), $state,
                            app(MockExamSettings::class)->invalidQuestions($mock));
                        $update['submitted_at'] = $now;
                        $update['score'] = $result['totals']['marks'];
                    }
                    $query->update($update);

                    return $query->first();
                }

                return $attempt;
            }

            $active = $now < $end;
            if (isset($state['focus'], $state['seen']) && ($command || !$active)) {
                $focus = $state['focus'];
                $state['seconds'][$focus] = ($state['seconds'][$focus] ?? 0) + min(30, max(0, min($end, $now) - $state['seen']));
                $state['seen'] = min($end, $now);
            }
            if ($active && isset($command['focus'])) {
                $state['focus'] = $command['focus'];
                $state['current_question'] = $command['focus'];
                $state['seen'] = $now;
            }
            if ($active && isset($command['question'])) {
                $index = $command['question'];
                $state['current_question'] = $index;
                if (array_key_exists('answer', $command)) {
                    $answer = $command['answer'];
                    $question = $this->paper($mock, $attempt)[$index];
                    $oldAnswer = isset($state['answers'][$index]) ? (string) $state['answers'][$index] : null;
                    if ($answer === null) {
                        unset($state['answers'][$index]);
                        $newAnswer = null;
                    } else {
                        abort_unless($question['kind'] === 'mcq'
                            ? in_array($answer, ['A', 'B', 'C', 'D'], true)
                            : preg_match('/\A-?\d{1,9}(?:\.\d{1,6})?\z/D', $answer), 422, 'Choose a valid answer.');
                        $newAnswer = $question['kind'] === 'mcq' ? $answer : (str_contains($answer, '.') ? rtrim(rtrim($answer, '0'), '.') : $answer);
                        $state['answers'][$index] = $newAnswer;
                    }
                    // Immutable audit: only real changes (incl. clear), server time.
                    app(MockAnswerChangeLog::class)->record('jee', $mock, $record, $question,
                        (int) $index, $attempt->paper_set, $oldAnswer, $newAnswer,
                        (int) $attempt->started_at, $now, $now < $unlock ? 'reading' : 'writing');
                }
                if (array_key_exists('review', $command)) {
                    $state['review'][$index] = (bool) $command['review'];
                }
            }
            $autoSubmit = !$demo && isset($command['violation'])
                && $this->recordViolation($state, $command['violation'], $now, $mock, $record);
            $update = ['state' => json_encode($state, JSON_THROW_ON_ERROR)];
            if (!$active || $autoSubmit || ($command['finish'] ?? false)) {
                $result = $this->papers->results($this->paper($mock, $attempt), $state,
                            app(MockExamSettings::class)->invalidQuestions($mock));
                $update['submitted_at'] = min($now, $end);
                $update['score'] = $result['totals']['marks'];
            }
            $query->update($update);

            return $query->first();
        }, 3);
    }

    /** Record a CBT lock violation; returns true at the auto-submit threshold. */
    private function recordViolation(array &$state, string $type, int $now, ?object $mock = null, ?int $record = null): bool
    {
        $state['violations'] ??= [];
        $last = end($state['violations']);
        // One physical action (tab switch) fires blur + visibility + fullscreen
        // events together; count rapid duplicates once.
        if ($last && $now - (int) $last['at'] < 2) {
            return false;
        }
        $state['violations'][] = ['type' => $type, 'at' => $now];
        $state['violation_count'] = count($state['violations']);
        $roll = $record ? DB::table('student_records')->where('id', $record)->value('roll') : null;
        if ($state['violation_count'] >= MockExamEmergencyExtend::violationLimitFor($state, $mock, $roll !== null ? (string) $roll : null)) {
            $state['auto_submitted_reason'] = 'cbt_lock_violations';

            return true;
        }

        return false;
    }

    public function finalizeExpired(): void
    {
        DB::table('jee_attempts')->whereNull('submitted_at')
            ->whereNotIn('student_record_id', array_values(array_filter(MockFacultyDemo::demoRecordIds(), fn ($id) => MockFacultyDemo::isFacultyDemoRecord($id))) ?: [0])
            ->where('started_at', '<=', now()->timestamp - JeeMockPaper::WRITING)
            ->chunkById(50, function ($attempts) {
                $mocks = DB::table('jee_mocks')->whereIn('id', $attempts->pluck('jee_mock_id'))->get()->keyBy('id');
                foreach ($attempts as $attempt) {
                    if (isset($mocks[$attempt->jee_mock_id])) {
                        $this->update($mocks[$attempt->jee_mock_id], $attempt->student_record_id);
                    }
                }
            });
    }

    private function query(object $mock, int $record)
    {
        return DB::table('jee_attempts')->where('jee_mock_id', $mock->id)->where('student_record_id', $record);
    }
}
