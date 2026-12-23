<?php
namespace App\Http\Controllers;
use App\Services\MockFacultyDemo;
use App\Services\MockProofread;
use App\Services\MockQuestionEditor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
/**
 * Faculty proofread actions from the student-view console.
 * Faculty reviewers/demo ONLY — real students get 403 and never see
 * the proofread bar. Tick done / mention error / change inline.
 */
class MockProofreadController
{
    public function doneJee(Request $r, int $mock, int $record) { return $this->done($r, 'jee', $mock, $record); }
    public function doneNeet(Request $r, int $mock, int $record) { return $this->done($r, 'neet', $mock, $record); }
    public function errorJee(Request $r, int $mock, int $record) { return $this->error($r, 'jee', $mock, $record); }
    public function errorNeet(Request $r, int $mock, int $record) { return $this->error($r, 'neet', $mock, $record); }
    public function changeJee(Request $r, int $mock, int $record) { return $this->change($r, 'jee', $mock, $record); }
    public function changeNeet(Request $r, int $mock, int $record) { return $this->change($r, 'neet', $mock, $record); }
    public function donePrime(Request $r, int $mock, int $record) { return $this->done($r, 'prime', $mock, $record); }
    public function errorPrime(Request $r, int $mock, int $record) { return $this->error($r, 'prime', $mock, $record); }
    public function changePrime(Request $r, int $mock, int $record) { return $this->change($r, 'prime', $mock, $record); }

    private function done(Request $request, string $track, int $mock, int $record)
    {
        [$exam, $tenantId] = $this->access($request, $track, $mock, $record);
        $number = $this->questionNumber($request, $exam);
        DB::table('mock_question_proofreads')->updateOrInsert(
            ['tenant_id' => $tenantId, 'track' => $track, 'mock_id' => $mock,
             'question_number' => $number, 'faculty_user_id' => $request->user()->id],
            ['done_at' => now(), 'updated_at' => now(), 'created_at' => now()]);
        $mine = DB::table('mock_question_proofreads')->where('tenant_id', $tenantId)
            ->where('track', $track)->where('mock_id', $mock)
            ->where('faculty_user_id', $request->user()->id)->count();
        $overall = DB::table('mock_question_proofreads')->where('tenant_id', $tenantId)
            ->where('track', $track)->where('mock_id', $mock)
            ->distinct()->count('question_number');
        return response()->json(['ok' => true, 'question_number' => $number,
            'my_done' => $mine, 'overall_done' => $overall,
            'total' => count(json_decode($exam->questions, true) ?: [])]);
    }

    private function error(Request $request, string $track, int $mock, int $record)
    {
        [$exam, $tenantId] = $this->access($request, $track, $mock, $record);
        $data = $request->validate([
            'question_number' => 'required|integer|min:1|max:1000',
            'error_type' => ['required', Rule::in(MockProofread::ERROR_TYPES)],
            'note' => 'required|string|max:2000',
        ]);
        $number = $this->questionNumber($request, $exam);
        $row = $this->row($exam, $number);
        $id = DB::table('mock_question_error_reports')->insertGetId([
            'tenant_id' => $tenantId, 'track' => $track, 'source' => 'mock',
            'source_id' => $mock, 'question_number' => $number,
            'subject' => $row['subject'] ?? $request->user()->faculty_subject,
            'exam_title' => $exam->title, 'error_type' => $data['error_type'],
            'note' => trim($data['note']), 'reporter_user_id' => $request->user()->id,
            'reporter_name' => $request->user()->name, 'status' => 'open',
            'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['ok' => true, 'report_id' => $id, 'question_number' => $number]);
    }

    private function change(Request $request, string $track, int $mock, int $record)
    {
        [$exam, $tenantId] = $this->access($request, $track, $mock, $record);
        $number = $this->questionNumber($request, $exam);
        $old = $this->row($exam, $number);
        $kind = $old['kind'] ?? 'mcq';
        $data = $request->validate([
            'question' => 'required|string|max:10000',
            'option_a' => 'nullable|string|max:2000', 'option_b' => 'nullable|string|max:2000',
            'option_c' => 'nullable|string|max:2000', 'option_d' => 'nullable|string|max:2000',
            'answer' => 'required|string|max:20',
            'solution' => 'required|string|max:12000',
            'confirm_attempts' => 'nullable|boolean',
        ]);
        if ($kind === 'mcq') {
            foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $f) {
                if (trim((string) ($data[$f] ?? '')) === '') {
                    throw ValidationException::withMessages([$f => 'All options A-D are required for MCQ.']);
                }
            }
            if (!in_array(strtoupper(trim($data['answer'])), ['A', 'B', 'C', 'D'], true)) {
                throw ValidationException::withMessages(['answer' => 'Answer key must be A, B, C or D.']);
            }
        } elseif (!preg_match('/\A-?\d{1,9}(?:\.\d{1,6})?\z/D', trim($data['answer']))) {
            throw ValidationException::withMessages(['answer' => 'Numerical answer must be an integer.']);
        }
        $realAttempts = app(MockProofread::class)->realAttempts($tenantId, $track, $mock);
        if ($realAttempts > 0 && empty($data['confirm_attempts'])) {
            return response()->json(['ok' => false, 'needs_confirm' => true,
                'real_attempts' => $realAttempts,
                'message' => $realAttempts.' real student attempt(s) exist on this exam. '
                    .'Changing this question will not change their saved answers/scores. Confirm to save.'], 422);
        }
        unset($data['confirm_attempts']);
        // Preserve subject/grade/chapter/etc; edit only proofread fields.
        $edit = array_merge([
            'subject' => $old['subject'] ?? 'Physics', 'grade' => (int) ($old['grade'] ?? $exam->grade),
            'chapter' => $old['chapter'] ?? '', 'portion' => $old['portion'] ?? '',
            'difficulty' => $old['difficulty'] ?? '', 'kind' => $kind,
        ], $data);
        $summary = app(MockQuestionEditor::class)->save($tenantId, $track, 'mock', $mock, $number,
            $edit, $request->user()->id, 'Proofread change by '.$request->user()->name);
        DB::table('audit_logs')->insert([
            'tenant_id' => $tenantId, 'actor_user_id' => $request->user()->id,
            'action' => 'mock.question.proofread_change', 'entity_type' => $track.'_mock',
            'entity_id' => (string) $mock,
            'metadata' => json_encode(['track' => $track, 'mock_id' => $mock,
                'question_number' => $number, 'exam_title' => $exam->title,
                'faculty' => $request->user()->name, 'emp_id' => MockQuestionEditorController::empId($request->user(), $tenantId), 'real_attempts' => $realAttempts,
                'changes' => MockProofread::fieldChanges($old, $edit),
                'synced' => $summary]),
            'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['ok' => true, 'question_number' => $number,
            'synced' => $summary, 'real_attempts' => $realAttempts]);
    }

    /** Faculty-only access: demo/reviewer user + own linked record + candidate. */
    private function access(Request $request, string $track, int $mock, int $record): array
    {
        abort_unless($request->user() && MockFacultyDemo::canProofread($request->user()), 403);
        $link = DB::table('student_account_links')->where('student_record_id', $record)
            ->where('user_id', $request->user()->id)->first();
        abort_unless($link, 403);
        $exam = DB::table($track.'_mocks')->where('tenant_id', $link->tenant_id)->find($mock);
        abort_unless($exam, 404);
        $candidates = array_map('intval', json_decode($exam->candidates, true) ?: []);
        abort_unless(in_array($record, $candidates, true), 403);
        return [$exam, (int) $link->tenant_id];
    }

    private function questionNumber(Request $request, object $exam): int
    {
        $number = (int) $request->validate(['question_number' => 'required|integer|min:1|max:1000'])['question_number'];
        $this->row($exam, $number); // 404 if not in this paper
        return $number;
    }

    private function row(object $exam, int $number): array
    {
        foreach (json_decode($exam->questions, true) ?: [] as $i => $row) {
            if ((int) ($row['source_number'] ?? $i + 1) === $number) return $row;
        }
        abort(404);
    }
}
