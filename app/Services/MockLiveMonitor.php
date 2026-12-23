<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
/** Read-only live monitor rows for one mock (JEE or NEET). No attempt is
 *  mutated. Polled every 1 second by admin: queries stay light (students,
 *  attempts, one change-log scan; papers built once per set only when
 *  live marks are requested). Faculty/demo candidates excluded.
 *  Live marks are admin-only — students never reach this service. */
class MockLiveMonitor
{
    public function rows(string $track, object $exam, bool $withMarks = false): array
    {
        $candidateIds = array_values(array_diff(
            array_map('intval', json_decode($exam->candidates ?? '[]', true) ?: []),
            MockFacultyDemo::demoRecordIds()));
        $students = DB::table('student_records as s')->leftJoin('academic_batches as b','b.id','=','s.academic_batch_id')
            ->whereIn('s.id', $candidateIds ?: [0])->get(['s.id','s.name','s.roll','b.name as batch'])->keyBy('id');
        $attempts = DB::table($track.'_attempts')->where($track.'_mock_id',$exam->id)->get()->keyBy('student_record_id');
        $questions = json_decode($exam->questions ?? '[]', true) ?: [];
        $total = count($questions);
        $reading = $track === 'jee' ? JeeMockPaper::READING : ($track === 'prime' ? PrimeMockPaper::READING : NeetMockPaper::READING);
        $writing = $track === 'jee' ? JeeMockPaper::WRITING : ($track === 'prime' ? PrimeMockPaper::WRITING : NeetMockPaper::WRITING);
        $now = now()->timestamp;
        $deadlines = []; $writingStart = [];
        foreach ($candidateIds as $id) {
            $a = $attempts[$id] ?? null;
            $st = $a ? (json_decode($a->state ?: '{}', true) ?: []) : [];
            $deadlines[$id] = $a ? (int) $a->started_at + $reading + $writing + MockExamEmergencyExtend::extensionSeconds($st) : null;
            $writingStart[$id] = $a ? (int) $a->started_at + $reading : null;
        }
        $changes = app(MockAnswerChangeLog::class)
            ->summary($track, (int) $exam->id, $deadlines, $writingStart);
        $papersBySet = [];
        $rows = [];
        foreach ($candidateIds as $id) {
            $stu = $students[$id] ?? null; if (!$stu) continue;
            $a = $attempts[$id] ?? null;
            $row = ['id'=>(int)$id,'roll'=>$stu->roll,'name'=>$stu->name,'batch'=>$stu->batch,
                'status'=>'not_started','phase'=>null,'set'=>null,'answered'=>0,'total'=>$total,
                'current_question'=>null,'elapsed'=>null,'time_left'=>null,'violations'=>0,'violation_limit'=>MockExamEmergencyExtend::violationLimitFor([],$exam,(string)$stu->roll),'extension_minutes'=>0,
                'last_activity'=>null,'started_at'=>null,'submitted_at'=>null,
                'changes'=>$changes[$id]['changes'] ?? 0,
                'last_change_at'=>$changes[$id]['last_change_at'] ?? null,
                'flags'=>$changes[$id]['flags'] ?? []];
            if ($withMarks) $row += ['correct'=>null,'wrong'=>null,'unanswered'=>null,
                'marks'=>null,'max_marks'=>$total * 4];
            if ($a) {
                $state = json_decode($a->state ?: '{}', true) ?: [];
                $answers = $state['answers'] ?? [];
                $row['set'] = $a->paper_set;
                $row['answered'] = count($answers);
                $row['violations'] = (int)($state['violation_count'] ?? count($state['violations'] ?? []));
                $row['violation_limit'] = MockExamEmergencyExtend::violationLimitFor($state,$exam,(string)$stu->roll);
                $row['extension_minutes'] = intdiv(MockExamEmergencyExtend::extensionSeconds($state),60);
                $row['started_at'] = (int)$a->started_at;
                $row['submitted_at'] = $a->submitted_at ? (int)$a->submitted_at : null;
                $row['last_activity'] = (int)($state['seen'] ?? $a->started_at);
                $row['status'] = $a->submitted_at ? 'submitted' : 'in_progress';
                $row['phase'] = $a->submitted_at ? 'submitted'
                    : ($now < $writingStart[$id] ? 'reading' : 'writing');
                $row['elapsed'] = max(0, ($a->submitted_at ? (int)$a->submitted_at : $now) - (int)$a->started_at);
                $row['time_left'] = $a->submitted_at ? 0 : max(0, $deadlines[$id] - $now);
                $cur = $state['current_question'] ?? $state['focus'] ?? null;
                $row['current_question'] = $cur !== null ? (int)$cur + 1 : null;
                if ($withMarks) {
                    $set = $a->paper_set ?: 'O';
                    // Prime attempts pre-dating the Maths20/Science30 shuffle
                    // keep legacy order (no marker in state).
                    $legacy = $track === 'prime' && ($state['shuffle'] ?? null) !== PrimeMockPaper::SHUFFLE_V2;
                    $paperKey = $set.($legacy ? ':legacy' : '');
                    $papersBySet[$paperKey] ??= $track === 'prime'
                        ? app(PrimeMockPaper::class)->forSet($questions, $set, $exam->seed, $legacy)
                        : ($track === 'jee' ? app(JeeMockPaper::class) : app(NeetMockPaper::class))
                            ->forSet($questions, $set, $exam->seed);
                    $correct = $wrong = $invalid = 0;
                    $invalidModes = app(MockExamSettings::class)->invalidQuestions($exam);
                    foreach ($papersBySet[$paperKey] as $i => $q) {
                        $im = $invalidModes[(int) ($q['_original_index'] ?? $i)] ?? null;
                        if ($im === 'all' || ($im === 'attempted' && isset($answers[$i]))) { $invalid++; continue; }
                        if (!isset($answers[$i])) continue;
                        ((string) $answers[$i] === (string) $q['answer']) ? $correct++ : $wrong++;
                    }
                    $row['correct'] = $correct; $row['wrong'] = $wrong; $row['invalid'] = $invalid;
                    $row['unanswered'] = $total - $correct - $wrong - $invalid;
                    $row['marks'] = $correct * 4 - $wrong + $invalid * 4;
                }
            }
            $rows[] = $row;
        }
        // Writing/submitted first by live marks desc (competition rank),
        // not-started below by roll. Rank only when marks requested.
        $active = array_values(array_filter($rows, fn($r)=>$r['status']!=='not_started'));
        $idle = array_values(array_filter($rows, fn($r)=>$r['status']==='not_started'));
        usort($active, fn($x,$y)=>[($y['marks'] ?? -PHP_INT_MAX), (int)$x['roll']]
            <=> [($x['marks'] ?? -PHP_INT_MAX), (int)$y['roll']]);
        usort($idle, fn($x,$y)=>(int)$x['roll'] <=> (int)$y['roll']);
        $rank = 0; $prev = null;
        foreach ($active as $i => &$r) {
            if (($r['marks'] ?? null) !== $prev) { $rank = $i + 1; $prev = $r['marks'] ?? null; }
            $r['rank'] = $withMarks ? $rank : null;
        }
        unset($r);
        foreach ($idle as &$r) $r['rank'] = null;
        unset($r);
        return array_merge($active, $idle);
    }

    public function summary(array $rows, bool $withMarks = false): array
    {
        $s = ['candidates'=>count($rows),'not_started'=>0,'in_progress'=>0,'submitted'=>0,
            'flagged'=>0,'total_changes'=>0];
        $marks = [];
        foreach ($rows as $r) {
            $s[$r['status']]++;
            if ($r['flags']) $s['flagged']++;
            $s['total_changes'] += $r['changes'];
            if ($withMarks && $r['marks'] !== null)
                $marks[] = ['roll'=>$r['roll'],'name'=>$r['name'],'marks'=>$r['marks'],'correct'=>$r['correct'] ?? null,'wrong'=>$r['wrong'] ?? null,'rank'=>$r['rank'] ?? null];
        }
        if ($withMarks) {
            $s['average_marks'] = $marks ? round(array_sum(array_column($marks,'marks')) / count($marks), 1) : null;
            $s['top'] = $marks ? collect($marks)->sortByDesc('marks')->first() : null;
        }
        return $s;
    }
}
