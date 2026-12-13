<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
/** Read-only live monitor rows for one JEE mock. No attempt is mutated.
 *  Current question comes from attempt state: 'current_question' (set on
 *  every answer/navigation save) falling back to 'focus'. Last activity is
 *  state['seen'] (last autosave) or started_at. */
class MockLiveMonitor
{
    public function rows(string $track, object $exam): array
    {
        $candidateIds = array_values(array_diff(
            array_map('intval', json_decode($exam->candidates ?? '[]', true) ?: []),
            MockFacultyDemo::demoRecordIds()));
        $students = DB::table('student_records as s')->leftJoin('academic_batches as b','b.id','=','s.academic_batch_id')
            ->whereIn('s.id', $candidateIds ?: [0])->get(['s.id','s.name','s.roll','b.name as batch'])->keyBy('id');
        $attempts = DB::table($track.'_attempts')->where($track.'_mock_id',$exam->id)->get()->keyBy('student_record_id');
        $now = now()->timestamp; $rows = [];
        foreach ($candidateIds as $id) {
            $stu = $students[$id] ?? null; if (!$stu) continue;
            $a = $attempts[$id] ?? null;
            $row = ['id'=>(int)$id,'roll'=>$stu->roll,'name'=>$stu->name,'batch'=>$stu->batch,
                'status'=>'not_started','set'=>null,'answered'=>0,'current_question'=>null,
                'elapsed'=>null,'violations'=>0,'last_activity'=>null,'started_at'=>null,'submitted_at'=>null];
            if ($a) {
                $state = json_decode($a->state ?: '{}', true) ?: [];
                $row['set'] = $a->paper_set;
                $row['answered'] = count($state['answers'] ?? []);
                $row['violations'] = (int)($state['violation_count'] ?? count($state['violations'] ?? []));
                $row['started_at'] = (int)$a->started_at; $row['submitted_at'] = $a->submitted_at ? (int)$a->submitted_at : null;
                $row['last_activity'] = (int)($state['seen'] ?? $a->started_at);
                $row['status'] = $a->submitted_at ? 'submitted' : 'in_progress';
                $row['elapsed'] = max(0, ($a->submitted_at ? (int)$a->submitted_at : $now) - (int)$a->started_at);
                $cur = $state['current_question'] ?? $state['focus'] ?? null;
                $row['current_question'] = $cur !== null ? (int)$cur + 1 : null;
            }
            $rows[] = $row;
        }
        usort($rows, fn($x,$y)=>[(int)$x['roll']] <=> [(int)$y['roll']]);
        return $rows;
    }
}
