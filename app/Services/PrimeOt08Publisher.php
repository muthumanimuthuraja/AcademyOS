<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * SPF Prime OT-08 (Muthu 2026-12-21): 50Q/50 marks, +1/0, 5 min
 * reading + 75 min writing, Maths 20 + Physics 10 + Chemistry 10
 * + Biology 10, grades 6-10, batches 6F..10F. Full papers imported
 * from PRIME_OT-08_Gr.{6..10}_MVM.docx; answer key table was blank,
 * so every answer is provisional FACULTY KEY PENDING and entry stays
 * LOCKED until faculty key verified and Muthu opens. Re-running
 * replaces questions only while no student attempts exist.
 */
class PrimeOt08Publisher
{
    public function publish(int $tenantId, bool $dry = false): array
    {
        $out = [];
        foreach (PrimeMockPaper::BATCHES as $grade => $batch) {
            $questions = $this->questions($grade);
            $candidates = $this->candidates($tenantId, $batch);
            $title = 'PRIME OT-08 Gr.'.$grade;
            $existing = DB::table('prime_mocks')->where('tenant_id', $tenantId)
                ->where('title', $title)->where('grade', $grade)->first();
            $attempts = $existing ? DB::table('prime_attempts')
                ->where('prime_mock_id', $existing->id)
                ->whereNotIn('student_record_id', MockFacultyDemo::demoRecordIds($tenantId) ?: [0])
                ->count() : 0;
            $real = count($questions);
            if (!$dry) {
                DB::transaction(function () use ($tenantId, $grade, $title, $questions, $candidates, $existing, $attempts) {
                    foreach ($questions as $row) {
                        DB::table('prime_questions')->updateOrInsert(
                            ['tenant_id' => $tenantId, 'grade' => $grade,
                             'fingerprint' => hash('sha256', strtolower(trim($row['subject'].' '.$row['question'])))],
                            ['subject' => $row['subject'], 'kind' => $row['kind'], 'chapter' => $row['chapter'],
                             'portion' => $row['portion'], 'difficulty' => $row['difficulty'],
                             'content' => json_encode($row, JSON_THROW_ON_ERROR),
                             'created_at' => now(), 'updated_at' => now()]);
                    }
                    $settings = array_merge(MockExamSettings::newExamSettings(), [
                        'track' => 'prime', 'order' => 'abcde_roll', 'entry_closed' => true,
                        'entry_batch_rules' => [], 'result_mode' => 'later', 'result_posted' => false,
                        'reading_minutes' => 5, 'writing_minutes' => 75,
                        'correct_marks' => 1, 'wrong_marks' => 0,
                        'faculty_key_pending' => true,
                    ]);
                    $data = ['tenant_id' => $tenantId, 'title' => $title, 'grade' => $grade,
                        'candidates' => json_encode($candidates, JSON_THROW_ON_ERROR),
                        'settings' => json_encode($settings, JSON_THROW_ON_ERROR), 'updated_at' => now()];
                    if ($existing) {
                        if ($attempts === 0) {
                            $data['questions'] = json_encode($questions, JSON_THROW_ON_ERROR);
                        }
                        DB::table('prime_mocks')->where('id', $existing->id)->update($data);
                    } else {
                        DB::table('prime_mocks')->insert($data + [
                            'questions' => json_encode($questions, JSON_THROW_ON_ERROR),
                            'seed' => Str::random(32), 'created_at' => now()]);
                    }
                }, 3);
            }
            $out[] = ['grade' => $grade, 'batch' => $batch, 'title' => $title,
                'questions' => count($questions), 'real' => $real,
                'candidates' => count($candidates), 'attempts' => $attempts,
                'mock_id' => $existing?->id];
        }
        return $out;
    }

    private function questions(int $grade): array
    {
        $file = resource_path('question-banks/prime-ot08/gr'.$grade.'.json');
        $rows = is_file($file) ? json_decode(file_get_contents($file), true) : null;
        if (!is_array($rows) || count($rows) !== 50) {
            throw new \RuntimeException('PRIME OT-08 Gr.'.$grade.' needs exactly 50 questions in '.$file);
        }
        foreach (PrimeMockPaper::DISTRIBUTION as $subject => $count) {
            $actual = count(array_filter($rows, fn ($q) => ($q['subject'] ?? null) === $subject));
            if ($actual !== $count) {
                throw new \RuntimeException('PRIME OT-08 Gr.'.$grade.' '.$subject.' needs '.$count.' questions, found '.$actual);
            }
        }
        foreach ($rows as $i => &$q) {
            $q['source_number'] = $i + 1;
            unset($q['placeholder']);
        }
        unset($q);
        return $rows;
    }

    private function candidates(int $tenantId, string $batch): array
    {
        $students = DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenantId)->where('b.name', $batch)
            ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        return array_values(array_unique(array_merge($students, MockFacultyDemo::demoRecordIds($tenantId))));
    }
}
