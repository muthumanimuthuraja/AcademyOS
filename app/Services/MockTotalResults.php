<?php
namespace App\Services;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
/** Aggregates every candidate/attempt of one mock for the Total Results dashboard. */
class MockTotalResults {
    public function build(string $track, object $exam, bool $includeEarlier = false): array {
        // Faculty demo never pollutes counts, rankings, subject-wise or CSV.
        $candidateIds = array_values(array_diff(
            array_map('intval', json_decode($exam->candidates ?? '[]', true) ?: []),
            MockFacultyDemo::demoRecordIds()));
        $students = DB::table('student_records as s')
            ->leftJoin('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->whereIn('s.id', $candidateIds ?: [0])
            ->get(['s.id', 's.name', 's.roll', 'b.name as batch'])->keyBy('id');
        $attempts = DB::table($track.'_attempts')->where($track.'_mock_id', $exam->id)->get()
            ->keyBy('student_record_id');
        $papers = app($track === 'jee' ? JeeMockPaper::class : ($track === 'prime' ? PrimeMockPaper::class : NeetMockPaper::class));
        $attemptSvc = app($track === 'jee' ? JeeMockAttempts::class : ($track === 'prime' ? PrimeMockAttempts::class : NeetMockAttempts::class));
        $questions = json_decode($exam->questions, true) ?: [];
        $perQ = $track === 'prime' ? 1 : 4;
        $max = count($questions) * $perQ;
        $subjects = $track === 'jee' ? JeeMockPaper::SUBJECTS : ($track === 'prime' ? PrimeMockPaper::SUBJECTS : NeetMockPaper::SUBJECTS);
        $examDate = app(MockExamSettings::class)->get($exam)['exam_date'] ?? null;
        $dayStart = $includeEarlier ? null : app(MockExamSettings::class)->examDayStart($exam);
        $rows = []; $earlierRows = []; $qStats = [];
        foreach ($candidateIds as $id) {
            $stu = $students[$id] ?? null; if (!$stu) continue;
            $a = $attempts[$id] ?? null;
            $isEarlier = $a && $dayStart !== null && (int) $a->started_at < $dayStart;
            $status = (!$a || $isEarlier) ? 'absent' : ($a->submitted_at ? 'finished' : 'in_progress');
            $row = ['id' => (int) $id, 'roll' => $stu->roll, 'name' => $stu->name, 'batch' => $stu->batch,
                'status' => $status, 'rank' => null, 'score' => null, 'max' => $max, 'percent' => null,
                'subject_marks' => array_fill_keys($subjects, null), 'invalid' => null,
                'subject_detail' => array_fill_keys($subjects, null), 'correct' => null, 'wrong' => null,
                'omitted' => null, 'answered' => 0, 'started_at' => $isEarlier ? null : $a?->started_at,
                'submitted_at' => $isEarlier ? null : $a?->submitted_at, 'duration' => null, 'violations' => 0,
                'paper_set' => $isEarlier ? null : $a?->paper_set];
            if ($a && !$isEarlier) {
                $state = json_decode($a->state ?: '{}', true) ?: [];
                $row['answered'] = count($state['answers'] ?? []);
                $row['violations'] = (int) ($state['violation_count'] ?? count($state['violations'] ?? []));
                if ($a->submitted_at) {
                    $result = $papers->results($attemptSvc->paper($exam, $a), $state, app(MockExamSettings::class)->invalidQuestions($exam));
                    $t = $result['totals'];
                    $row['score'] = (int) $t['marks'];
                    $row['percent'] = $max ? round(100 * $t['marks'] / $max, 1) : 0;
                    $row['correct'] = $t['correct']; $row['wrong'] = $t['wrong']; $row['omitted'] = $t['omitted']; $row['invalid'] = $t['invalid'] ?? 0;
                    foreach ($subjects as $sub) {
                        $d = $result['subjects'][$sub] ?? ['marks' => 0, 'correct' => 0, 'wrong' => 0, 'omitted' => 0];
                        $row['subject_marks'][$sub] = $d['marks'];
                        $row['subject_detail'][$sub] = ['marks' => $d['marks'], 'correct' => $d['correct'],
                            'wrong' => $d['wrong'], 'omitted' => $d['omitted'], 'invalid' => $d['invalid'] ?? 0];
                    }
                    $row['duration'] = max(0, (int) $a->submitted_at - (int) $a->started_at);
                    foreach ($result['review'] as $q) {
                        $key = ($q['portion'] ?? '').'|'.$q['subject'];
                        $qStats[$key] ??= ['label' => $q['portion'] ?? 'Question', 'subject' => $q['subject'],
                            'chapter' => $q['chapter'] ?? '', 'correct' => 0, 'wrong' => 0, 'omitted' => 0];
                        if (isset($qStats[$key][$q['outcome']])) $qStats[$key][$q['outcome']]++;
                    }
                }
            }
            if ($isEarlier) {
                $state = json_decode($a->state ?: '{}', true) ?: [];
                $er = $row;
                $er['status'] = $a->submitted_at ? 'finished' : 'in_progress';
                $er['started_at'] = $a->started_at; $er['submitted_at'] = $a->submitted_at;
                $er['paper_set'] = $a->paper_set;
                $er['answered'] = count($state['answers'] ?? []);
                $er['violations'] = (int) ($state['violation_count'] ?? count($state['violations'] ?? []));
                if ($a->submitted_at) {
                    $result = $papers->results($attemptSvc->paper($exam, $a), $state, app(MockExamSettings::class)->invalidQuestions($exam));
                    $t = $result['totals'];
                    $er['score'] = (int) $t['marks'];
                    $er['percent'] = $max ? round(100 * $t['marks'] / $max, 1) : 0;
                    $er['correct'] = $t['correct']; $er['wrong'] = $t['wrong']; $er['omitted'] = $t['omitted']; $er['invalid'] = $t['invalid'] ?? 0;
                    foreach ($subjects as $sub) {
                        $d = $result['subjects'][$sub] ?? ['marks' => 0, 'correct' => 0, 'wrong' => 0, 'omitted' => 0];
                        $er['subject_marks'][$sub] = $d['marks'];
                        $er['subject_detail'][$sub] = ['marks' => $d['marks'], 'correct' => $d['correct'],
                            'wrong' => $d['wrong'], 'omitted' => $d['omitted'], 'invalid' => $d['invalid'] ?? 0];
                    }
                    $er['duration'] = max(0, (int) $a->submitted_at - (int) $a->started_at);
                }
                $earlierRows[] = $er;
            }
            $rows[] = $row;
        }
        usort($earlierRows, fn ($x, $y) => $x['started_at'] <=> $y['started_at']);
        $finished = array_values(array_filter($rows, fn ($r) => $r['status'] === 'finished'));
        usort($finished, fn ($x, $y) => [$y['score'], $x['submitted_at']] <=> [$x['score'], $y['submitted_at']]);
        // Competition ranking everywhere: ties share rank (1,1,3).
        $prevScore = null; $prevRank = 0;
        foreach ($finished as $i => &$f) {
            $f['rank'] = ($prevScore !== null && $f['score'] === $prevScore) ? $prevRank : $i + 1;
            $prevScore = $f['score']; $prevRank = $f['rank'];
            foreach ($rows as &$r) if ($r['id'] === $f['id']) $r['rank'] = $f['rank'];
            unset($r);
        }
        unset($f);
        // Display order: ranked finished first, then in-progress, then absent by roll.
        usort($rows, function ($x, $y) {
            $order = ['finished' => 0, 'in_progress' => 1, 'absent' => 2];
            return [$order[$x['status']], $x['rank'] ?? PHP_INT_MAX, (int) $x['roll']]
                <=> [$order[$y['status']], $y['rank'] ?? PHP_INT_MAX, (int) $y['roll']];
        });
        $scores = array_column($finished, 'score'); sort($scores);
        $n = count($scores);
        $median = $n ? ($n % 2 ? $scores[intdiv($n, 2)] : ($scores[$n/2 - 1] + $scores[$n/2]) / 2) : null;
        $started = count(array_filter($rows, fn ($r) => $r['status'] !== 'absent'));
        $kpi = ['candidates' => count($rows), 'started' => $started, 'finished' => $n,
            'in_progress' => count(array_filter($rows, fn ($r) => $r['status'] === 'in_progress')),
            'absent' => count(array_filter($rows, fn ($r) => $r['status'] === 'absent')),
            'attendance' => count($rows) ? round(100 * $started / count($rows), 1) : 0,
            'average' => $n ? round(array_sum($scores) / $n, 1) : null, 'median' => $median,
            'highest' => $n ? max($scores) : null, 'lowest' => $n ? min($scores) : null,
            'avg_time' => $n ? (int) round(array_sum(array_column($finished, 'duration')) / $n) : null,
            'violations' => array_sum(array_column($rows, 'violations')), 'max' => $max];
        $subjectStats = [];
        foreach ($subjects as $sub) {
            $marks = array_map(fn ($r) => $r['subject_marks'][$sub] ?? 0, $finished);
            $subMax = $perQ * count(array_filter($questions, fn ($q) => ($q['subject'] ?? '') === $sub));
            $subjectStats[$sub] = ['avg' => $n ? round(array_sum($marks) / $n, 1) : null, 'max' => $subMax,
                'avg_percent' => $n && $subMax ? round(100 * (array_sum($marks) / $n) / $subMax, 1) : null,
                'correct' => 0, 'wrong' => 0, 'omitted' => 0];
        }
        foreach ($qStats as $q) foreach (['correct', 'wrong', 'omitted'] as $k)
            if (isset($subjectStats[$q['subject']])) $subjectStats[$q['subject']][$k] += $q[$k];
        $byAvg = array_filter($subjectStats, fn ($s) => $s['avg_percent'] !== null);
        uasort($byAvg, fn ($x, $y) => $y['avg_percent'] <=> $x['avg_percent']);
        $bands = ['Below 0%' => 0, '0–25%' => 0, '25–50%' => 0, '50–75%' => 0, '75–100%' => 0];
        foreach ($finished as $r) {
            $p = $r['percent'];
            $bands[$p < 0 ? 'Below 0%' : ($p < 25 ? '0–25%' : ($p < 50 ? '25–50%' : ($p < 75 ? '50–75%' : '75–100%')))]++;
        }
        // Subject-wise ranking: submitted students ranked within each subject
        // by that subject's marks (ties share the rank). Absent / in-progress
        // students have no subject score yet, so they are counted, not ranked.
        $finishedRows = array_values(array_filter($rows, fn ($r) => $r['status'] === 'finished'));
        $subjectWise = [];
        foreach ($subjects as $sub) {
            $ranked = $finishedRows;
            usort($ranked, fn ($x, $y) =>
                [$y['subject_detail'][$sub]['marks'], $y['subject_detail'][$sub]['correct'],
                 $x['subject_detail'][$sub]['wrong'], $x['submitted_at'], (int) $x['roll']]
                <=> [$x['subject_detail'][$sub]['marks'], $x['subject_detail'][$sub]['correct'],
                 $y['subject_detail'][$sub]['wrong'], $y['submitted_at'], (int) $y['roll']]);
            $entries = []; $prevMarks = null; $prevRank = 0;
            foreach ($ranked as $i => $r) {
                $d = $r['subject_detail'][$sub];
                $subjectRank = ($prevMarks !== null && $d['marks'] === $prevMarks) ? $prevRank : $i + 1;
                $prevMarks = $d['marks']; $prevRank = $subjectRank;
                $entries[] = ['subject_rank' => $subjectRank, 'id' => $r['id'], 'roll' => $r['roll'],
                    'name' => $r['name'], 'batch' => $r['batch'], 'marks' => $d['marks'],
                    'max' => $subjectStats[$sub]['max'], 'correct' => $d['correct'],
                    'wrong' => $d['wrong'], 'omitted' => $d['omitted'],
                    'score' => $r['score'], 'score_max' => $r['max'], 'rank' => $r['rank']];
            }
            $subjectWise[$sub] = ['max' => $subjectStats[$sub]['max'], 'rows' => $entries,
                'finished' => count($entries), 'in_progress' => $kpi['in_progress'],
                'absent' => $kpi['absent']];
        }
        $qList = array_values($qStats);
        foreach ($qList as &$q) { $tot = $q['correct'] + $q['wrong'] + $q['omitted'];
            $q['correct_percent'] = $tot ? round(100 * $q['correct'] / $tot, 1) : 0; }
        unset($q);
        $hardest = $qList; usort($hardest, fn ($x, $y) => $x['correct_percent'] <=> $y['correct_percent']);
        $omitted = $qList; usort($omitted, fn ($x, $y) => $y['omitted'] <=> $x['omitted']);
        return ['invalid_questions' => app(MockExamSettings::class)->invalidQuestions($exam), 'rows' => $rows, 'earlier_rows' => $earlierRows,
            'earlier_count' => count($earlierRows), 'exam_date' => $examDate,
            'include_earlier' => $includeEarlier, 'kpi' => $kpi, 'subjects' => $subjectStats,
            'strongest' => $byAvg ? array_key_first($byAvg) : null,
            'weakest' => $byAvg ? array_key_last($byAvg) : null,
            'bands' => $bands, 'top5' => array_values(array_filter($finished, fn ($r) => ($r['rank'] ?? PHP_INT_MAX) <= 5)),
            'hardest' => array_slice($hardest, 0, 10), 'most_omitted' => array_slice($omitted, 0, 10),
            'subject_names' => $subjects, 'subject_wise' => $subjectWise];
    }
    public static function ist($ts): string {
        return $ts ? Carbon::createFromTimestamp((int) $ts)->setTimezone('Asia/Kolkata')->format('d-m-Y h:i A') : '—';
    }
    public static function duration($s): string {
        if ($s === null) return '—';
        return sprintf('%dh %02dm %02ds', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60);
    }
}
