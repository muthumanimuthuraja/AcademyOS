<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
/** Per-student time per subject, estimated from answer-change timestamps.
 *  No per-question dwell is recorded, so: gap before an answer change is
 *  attributed to that question's subject (thinking time before answering).
 *  First gap = writing-open to first change. Tail (last change to submit)
 *  is unattributed review/idle. Reading phase excluded. */
class MockSubjectTimeReport {
    public function report(object $tenant, string $mockRef, string $track = 'jee'): array {
        $track = in_array($track, ['jee','neet'], true) ? $track : 'jee';
        $mock = DB::table($track.'_mocks')->where('tenant_id', $tenant->id)
            ->where(fn($q) => $q->where('title', $mockRef)
                ->orWhere('id', is_numeric($mockRef) ? (int)$mockRef : 0))->first();
        if (!$mock) throw new \RuntimeException(strtoupper($track)." mock not found: $mockRef");
        $questions = json_decode($mock->questions ?? '[]', true) ?: [];
        $subjectOf = []; $subjects = [];
        foreach ($questions as $i => $q) {
            $n = (int)($q['source_number'] ?? $i + 1);
            $subjectOf[$n] = $q['subject'] ?? 'Unknown';
            $subjects[$subjectOf[$n]] = true;
        }
        $subjects = array_keys($subjects);
        $attempts = DB::table($track.'_attempts')->where($track.'_mock_id', $mock->id)->get();
        [$readingSec] = app(MockExamSettings::class)->timing($mock, $track === 'neet' ? NeetMockPaper::READING : JeeMockPaper::READING, $track === 'neet' ? NeetMockPaper::WRITING : JeeMockPaper::WRITING);
        $students = DB::table('student_records')->whereIn('id',
            $attempts->pluck('student_record_id'))->get()->keyBy('id');
        $changes = DB::table('mock_answer_changes')->where('track',$track)
            ->where('mock_id', $mock->id)->orderBy('changed_at_ts')->orderBy('id')
            ->get()->groupBy('student_record_id');
        $rows = [];
        foreach ($attempts as $a) {
            $stu = $students[$a->student_record_id] ?? null; if (!$stu) continue;
            $writingStart = (int)$a->started_at + $readingSec;
            $per = []; foreach ($subjects as $s)
                $per[$s] = ['seconds'=>0,'answered'=>0,'changes'=>0,'first'=>null,'last'=>null];
            $prev = $writingStart; $final = []; $idle = 0;
            foreach ($changes[$a->student_record_id] ?? [] as $c) {
                $s = $subjectOf[(int)$c->question_number] ?? 'Unknown';
                $per[$s] ??= ['seconds'=>0,'answered'=>0,'changes'=>0,'first'=>null,'last'=>null];
                $gap = max(0, (int)$c->changed_at_ts - $prev);
                $per[$s]['seconds'] += $gap;
                if ($gap >= 1200) $idle += $gap;
                $per[$s]['changes']++;
                $per[$s]['first'] ??= (int)$c->changed_at_ts;
                $per[$s]['last'] = (int)$c->changed_at_ts;
                $final[(int)$c->question_number] = $c->new_answer;
                $prev = (int)$c->changed_at_ts;
            }
            foreach ($final as $qn => $ans)
                if ($ans !== null && $ans !== '') $per[$subjectOf[$qn] ?? 'Unknown']['answered']++;
            $submitted = $a->submitted_at ? (int)$a->submitted_at : null;
            $rows[] = ['roll'=>$stu->roll,'name'=>$stu->name,
                'submitted'=>$submitted !== null, 'score'=>isset($a->score) ? (int)$a->score : null,
                'started_at'=>(int)$a->started_at,'submitted_at'=>$submitted,
                'total_seconds'=>$submitted ? $submitted - (int)$a->started_at : null,
                'writing_seconds'=>$submitted ? max(0,$submitted-$writingStart) : null,
                'subjects'=>$per,
                'attributed_seconds'=>array_sum(array_column($per,'seconds')),
                'tail_seconds'=>$submitted ? max(0,$submitted-$prev) : null,
                'idle_gap_seconds'=>$idle];
        }
        usort($rows, fn($x,$y)=>strcmp((string)$x['roll'],(string)$y['roll']));
        return ['mock'=>['id'=>(int)$mock->id,'title'=>$mock->title,'track'=>$track],
            'method'=>'Gap before each answer change attributed to that question subject; '
                .'first gap from writing-open; tail after last change unattributed; '
                .'reading excluded; no exact dwell recorded.',
            'rows'=>$rows];
    }
}
