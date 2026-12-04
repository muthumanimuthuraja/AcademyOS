<?php

namespace App\Services;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoWorkspace
{
    public function __construct(private ExamScorer $scorer, private WrittenMarkSummary $written, private JeeMockPaper $jeePapers)
    {
    }

    public function open(User $owner): Tenant
    {
        abort_unless(config('academy.demo_enabled'), 404);

        return DB::transaction(function () use ($owner) {
            $tenant = Tenant::firstOrCreate(['slug' => 'demo-workspace-'.$owner->id], [
                'name' => 'Demo Institution', 'type' => 'academy', 'status' => 'active', 'timezone' => 'Asia/Kolkata',
            ]);
            if (!$tenant->wasRecentlyCreated) {
                abort_unless($tenant->memberships()->where('user_id', $owner->id)->where('role', 'owner')->where('active', true)->exists(), 403);
                $this->ensureJeeMock($tenant, $owner);

                return $tenant;
            }

            $tenant->memberships()->create(['user_id' => $owner->id, 'role' => 'owner', 'active' => true]);
            $this->populate($tenant, $owner);
            $this->ensureJeeMock($tenant, $owner);

            return $tenant;
        }, 3);
    }

    private function populate(Tenant $tenant, User $owner): void
    {
        $today = now($tenant->timezone)->startOfDay();
        $year = $today->month >= 4 ? $today->year : $today->year - 1;
        $stamp = ['created_at' => $today, 'updated_at' => $today];
        $campus = $tenant->branches()->create(['code' => 'DEMO-MAIN', 'name' => 'Demo Main Campus']);
        $secondCampus = $tenant->branches()->create(['code' => 'DEMO-EAST', 'name' => 'Demo East Campus']);
        $batchName = 'Demo NEET Grade 12';
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $campus->id, 'academic_year' => $year.'-'.($year + 1), 'name' => $batchName,
        ]);
        $secondBatch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $secondCampus->id, 'academic_year' => $year.'-'.($year + 1), 'name' => 'Demo JEE Grade 11',
        ]);

        $roster = [['DEMO-001', 'Demo Learner A'], ['DEMO-002', 'Demo Learner B'], ['DEMO-003', 'Demo Learner C'], ['DEMO-004', 'Demo Learner D']];
        $students = [];
        foreach ($roster as [$roll, $name]) {
            $students[$roll] = DB::table('student_records')->insertGetId([
                'academic_batch_id' => $batch, 'roll' => $roll, 'name' => $name,
            ]);
        }
        DB::table('student_records')->insert([
            'academic_batch_id' => $secondBatch, 'roll' => 'DEMO-101', 'name' => 'Demo Learner E',
        ]);
        DB::table('admission_applications')->insert([
            ['academic_batch_id' => $batch, 'reference' => 'DEMO-A01', 'applicant' => 'Demo Learner A', 'student_record_id' => $students['DEMO-001']] + $stamp,
            ['academic_batch_id' => $batch, 'reference' => 'DEMO-A02', 'applicant' => 'Demo Applicant F', 'student_record_id' => null] + $stamp,
        ]);

        foreach (range(0, 4) as $offset) {
            foreach (array_values($students) as $index => $student) {
                $status = ['present', 'late', 'absent', 'present', 'excused'][($offset + $index) % 5];
                DB::table('daily_attendance')->insert([
                    'student_record_id' => $student, 'attendance_date' => $today->copy()->subDays($offset)->toDateString(),
                    'status' => $status, 'marked_by' => $owner->id,
                ] + $stamp);
            }
        }
        DB::table('faculty_work_logs')->insert([
            'tenant_id' => $tenant->id, 'branch_id' => $campus->id, 'work_date' => $today->toDateString(),
            'faculty' => 'Demo Faculty A', 'subject' => 'Biology', 'recorded_by' => $owner->id,
            'fingerprint' => hash('sha256', 'demo-faculty-coverage'),
            'entries' => json_encode([
                ['grade' => 12, 'activity' => 'Teaching', 'notes' => 'Covered inheritance patterns.'],
                ['grade' => 12, 'activity' => 'Revision', 'notes' => 'Reviewed missed DNA questions from the mock.'],
            ], JSON_THROW_ON_ERROR),
        ] + $stamp);
        foreach (['general' => 'Welcome to the fictional demo workspace.', 'teaching' => 'Review the sample faculty log for this week.', 'exams' => 'The demo mock reports are ready to review.'] as $channel => $body) {
            DB::table('team_messages')->insert([
                'tenant_id' => $tenant->id, 'author_id' => $owner->id, 'channel' => $channel,
                'request_id' => (string) Str::uuid(), 'body' => $body,
            ] + $stamp);
        }

        $previewStudent = $students['DEMO-001'];
        DB::table('student_account_links')->insert([
            'student_record_id' => $previewStudent, 'tenant_id' => $tenant->id,
            'user_id' => $owner->id, 'verified_by' => $owner->id, 'verified_at' => $today,
        ] + $stamp);

        $key = [
            ['Biology', 'A', ['syllabus' => 'NEET', 'portion' => 'Genetics', 'topic' => 'DNA']],
            ['Biology', 'B', ['syllabus' => 'NEET', 'portion' => 'Genetics', 'topic' => 'DNA']],
            ['Physics', 'C', ['syllabus' => 'NEET', 'portion' => 'Mechanics', 'topic' => 'Motion']],
            ['Chemistry', 'D', ['syllabus' => 'NEET', 'portion' => 'Atomic structure', 'topic' => 'Elements']],
        ];
        $firstResponses = "DEMO-001,B,,C,D\nDEMO-002,A,B,C,D\nDEMO-003,A,C,,D\nDEMO-004,D,C,B,A";
        $secondResponses = "DEMO-001,A,,C,D\nDEMO-002,A,B,D,D\nDEMO-003,A,B,,\nDEMO-004,B,C,B,A";
        foreach ([$firstResponses, $secondResponses, null] as $index => $responses) {
            $date = $today->copy()->addDays(($index - 1) * 7);
            $title = 'Demo NEET Mock '.($index + 1);
            $sitting = DB::table('exam_sittings')->insertGetId([
                'academic_batch_id' => $batch, 'title' => $title, 'exam_date' => $date->toDateString(), 'paper_sets' => '["A"]',
            ] + $stamp);
            foreach ($students as $student) {
                DB::table('exam_registrations')->insert([
                    'exam_sitting_id' => $sitting, 'student_record_id' => $student, 'paper_set' => 'A',
                ] + $stamp);
            }
            if ($responses === null) {
                continue;
            }

            $report = $this->scorer->score($key, $roster, $responses, ['correct' => 4, 'wrong' => -1, 'skipped' => 0]);
            $report['academic_batch_id'] = $batch;
            $report['paper_set'] = 'A';
            foreach ($report['students'] as $position => $result) {
                $report['students'][$position]['student_record_id'] = $students[$result['roll']];
            }
            $run = ExamRun::create([
                'tenant_id' => $tenant->id, 'title' => $title, 'batch' => $batchName,
                'fingerprint' => hash('sha256', $title), 'report' => $report,
            ]);
            $position = array_search($previewStudent, array_column($report['students'], 'student_record_id'), true);
            $this->publish($run, $previewStudent, $position, $owner, $date->copy()->utc());
        }

        $data = [
            'reference' => 'Demo Written Review', 'paper_version' => 'A', 'rubric_version' => 'R1',
            'academic_batch_id' => $batch, 'roll' => 'DEMO-001', 'maximum' => '2', 'rubric_approved' => '1',
            'sections' => [['code' => 'A', 'maximum' => '2']],
            'items' => [
                ['section' => 'A', 'question' => '1', 'maximum' => '2', 'award' => '1.5', 'status' => 'confirmed', 'evidence' => 'Demo answer sheet, page 1'],
            ],
        ];
        $summary = $this->written->summarize(120, ['A' => ['maximum' => 120, 'items' => ['A/1' => 120], 'hold' => null]],
            ['A/1' => ['status' => 'confirmed', 'units' => 90, 'evidence' => 'Demo answer sheet, page 1']], true);
        $review = ExamRun::create([
            'tenant_id' => $tenant->id, 'title' => $data['reference'], 'batch' => $batchName,
            'fingerprint' => hash('sha256', $data['reference']),
            'report' => [
                'academic_batch_id' => $batch,
                'students' => [['student_record_id' => $previewStudent, 'roll' => 'DEMO-001', 'name' => 'Demo Learner A']],
                'written_moderation' => ['revision' => (string) Str::uuid(), 'data' => $data, 'summary' => $summary],
            ],
        ]);
        $this->publish($review, $previewStudent, 0, $owner, $today->copy()->utc());
    }


    /**
     * Add an idempotent, fictional JEE practice mock to each owner's demo workspace.
     * The sample calculations demonstrate the CBT workflow; they are not exam-ready content.
     */
    private function ensureJeeMock(Tenant $tenant, User $owner): void
    {
        $today = now($tenant->timezone)->startOfDay();
        $year = $today->month >= 4 ? $today->year : $today->year - 1;
        $academicYear = $year.'-'.($year + 1);
        $stamp = ['created_at' => now(), 'updated_at' => now()];

        $branchId = DB::table('branches')->where('tenant_id', $tenant->id)->where('code', 'DEMO-JEE')->value('id');
        if (!$branchId) {
            $branchId = DB::table('branches')->insertGetId([
                'tenant_id' => $tenant->id, 'code' => 'DEMO-JEE', 'name' => 'Demo JEE Campus', 'active' => true,
            ] + $stamp);
        }

        $batchId = DB::table('academic_batches')->where('branch_id', $branchId)
            ->where('academic_year', $academicYear)->where('name', 'Demo JEE Grade 12')->value('id');
        if (!$batchId) {
            $batchId = DB::table('academic_batches')->insertGetId([
                'branch_id' => $branchId, 'academic_year' => $academicYear, 'name' => 'Demo JEE Grade 12',
            ]);
        }

        $candidateIds = [];
        foreach ([
            ['DEMO-JEE-001', 'Demo JEE Candidate A'],
            ['DEMO-JEE-002', 'Demo JEE Candidate B'],
            ['DEMO-JEE-003', 'Demo JEE Candidate C'],
        ] as [$roll, $name]) {
            DB::table('student_records')->insertOrIgnore([
                'academic_batch_id' => $batchId, 'roll' => $roll, 'name' => $name,
            ]);
            $studentId = (int) DB::table('student_records')->where('academic_batch_id', $batchId)->where('roll', $roll)->value('id');
            $candidateIds[] = $studentId;
            if ($roll === 'DEMO-JEE-001') {
                DB::table('student_account_links')->insertOrIgnore([
                    'student_record_id' => $studentId, 'tenant_id' => $tenant->id,
                    'user_id' => $owner->id, 'verified_by' => $owner->id, 'verified_at' => $today,
                ] + $stamp);
            }
        }

        $bank = $this->jeeDemoBank(12);
        foreach ($bank as $row) {
            DB::table('jee_questions')->insertOrIgnore([
                'tenant_id' => $tenant->id, 'grade' => $row['grade'], 'subject' => $row['subject'],
                'kind' => $row['kind'], 'chapter' => $row['chapter'], 'portion' => $row['portion'],
                'difficulty' => $row['difficulty'],
                'fingerprint' => hash('sha256', strtolower(trim($row['subject'].' '.$row['question']))),
                'content' => json_encode($row, JSON_THROW_ON_ERROR),
            ] + $stamp);
        }

        $title = 'DEMO · JEE Main Practice · Class 12 · 75 questions';
        $mock = DB::table('jee_mocks')->where('tenant_id', $tenant->id)->where('title', $title)->first();
        if (!$mock) {
            $seed = substr(hash('sha256', 'academyos-demo-jee-v1:'.$tenant->id), 0, 40);
            DB::table('jee_mocks')->insert([
                'tenant_id' => $tenant->id, 'title' => $title, 'grade' => 12, 'seed' => $seed,
                'questions' => json_encode($this->jeePapers->generate($bank, $seed), JSON_THROW_ON_ERROR),
                'candidates' => json_encode($candidateIds, JSON_THROW_ON_ERROR),
            ] + $stamp);

            return;
        }

        $assigned = json_decode($mock->candidates, true, flags: JSON_THROW_ON_ERROR);
        $merged = array_values(array_unique([...$assigned, ...$candidateIds]));
        if ($merged !== $assigned) {
            DB::table('jee_mocks')->where('id', $mock->id)->update([
                'candidates' => json_encode($merged, JSON_THROW_ON_ERROR), 'updated_at' => now(),
            ]);
        }
    }

    /**
     * Generate a clearly labeled 75-question sample bank with 20 MCQ and 5 numerical
     * questions per subject. Replace these workflow examples with faculty-reviewed items.
     */
    private function jeeDemoBank(int $grade): array
    {
        $questions = [];
        $subjects = ['Physics', 'Chemistry', 'Mathematics'];
        foreach ($subjects as $subjectIndex => $subject) {
            for ($i = 1; $i <= 25; $i++) {
                $slot = intdiv($i - 1, 5);
                $value = $i;
                [$chapter, $portion, $prompt, $answer, $solution] = match ($subject) {
                    'Physics' => match ($slot) {
                        0 => ['Kinematics', 'Uniform acceleration',
                            "A body starts from rest and accelerates at {$value} m/s² for 2 s. Find its final speed in m/s.",
                            2 * $value, "Use v = u + at. With u = 0 and t = 2 s, v = ".(2 * $value)." m/s."],
                        1 => ['Work, energy and power', 'Work by a constant force',
                            "A constant horizontal force of ".($value + 1)." N moves an object 2 m in its direction. Find the work done in joules.",
                            2 * ($value + 1), "Work = force × displacement = ".($value + 1)." × 2 = ".(2 * ($value + 1))." J."],
                        2 => ['Current electricity', 'Ohm’s law',
                            "A resistor of 2 Ω is connected across ".(2 * (int) ceil($value / 2))." V. Find the current in amperes.",
                            (int) ceil($value / 2), "By Ohm’s law, I = V/R = ".(2 * (int) ceil($value / 2))." / 2 = ".(int) ceil($value / 2)." A."],
                        3 => ['Waves', 'Frequency and time period',
                            "A source makes ".(3 * $value)." complete oscillations in 3 s. Find its frequency in hertz.",
                            $value, "Frequency = number of oscillations / time = ".(3 * $value)." / 3 = {$value} Hz."],
                        default => ['Properties of matter', 'Density',
                            "A sample has mass ".(2 * $value)." g and volume 2 cm³. Find its density in g/cm³.",
                            $value, "Density = mass / volume = ".(2 * $value)." / 2 = {$value} g/cm³."],
                    },
                    'Chemistry' => match ($slot) {
                        0 => ['Some basic concepts of chemistry', 'Mole calculation',
                            "A sample contains {$value} g of a substance with molar mass 1 g/mol. How many moles does it contain?",
                            $value, "Amount in moles = mass / molar mass = {$value} / 1 = {$value} mol."],
                        1 => ['Some basic concepts of chemistry', 'Stoichiometry',
                            "For 2 H₂ + O₂ → 2 H₂O, {$value} mol of H₂ reacts completely with excess O₂. How many moles of H₂O form?",
                            $value, "The H₂:H₂O mole ratio is 2:2, so {$value} mol H₂ forms {$value} mol H₂O."],
                        2 => ['Solutions', 'Molarity',
                            "{$value} mol of solute is dissolved to make exactly 1 L of solution. Find the molarity in mol/L.",
                            $value, "Molarity = moles / solution volume = {$value} / 1 = {$value} mol/L."],
                        3 => ['Structure of atom', 'Atomic number and electrons',
                            "A neutral atom has atomic number ".($value + 10).". How many electrons does it have?",
                            $value + 10, "For a neutral atom, electron number equals atomic number, so the answer is ".($value + 10)."."],
                        default => ['States of matter', 'Boyle’s law',
                            "At constant temperature, a gas changes from 2 atm and {$value} L to 2 atm. Find its final volume in litres.",
                            $value, "At unchanged pressure, Boyle’s law gives the same volume: {$value} L."],
                    },
                    default => match ($slot) {
                        0 => ['Algebra', 'Linear equations',
                            "Solve 2x + 3 = ".(2 * $value + 3)." for x.",
                            $value, "Subtract 3 and divide by 2: x = ".(2 * $value)." / 2 = {$value}."],
                        1 => ['Sequences and series', 'Arithmetic progression',
                            "An arithmetic progression has first term 1 and common difference ".($value - 1).". Find its third term.",
                            2 * $value - 1, "The third term is a + 2d = 1 + 2(".($value - 1).") = ".(2 * $value - 1)."."],
                        2 => ['Quadratic equations', 'Sum of roots',
                            "Find the sum of roots of x² - ".($value + 1)."x + {$value} = 0.",
                            $value + 1, "For ax² + bx + c = 0, the sum of roots is -b/a = ".($value + 1)."."],
                        3 => ['Differential calculus', 'Derivative of a polynomial',
                            "For f(x) = x², find f′({$value}).",
                            2 * $value, "Since f′(x) = 2x, f′({$value}) = ".(2 * $value)."."],
                        default => ['Integral calculus', 'Definite integral of a constant',
                            "Evaluate the definite integral of the constant {$value} from 0 to 1.",
                            $value, "The integral is {$value} × (1 - 0) = {$value}."],
                    },
                };

                $kind = $i <= 20 ? 'mcq' : 'numerical';
                $row = [
                    'subject' => $subject, 'grade' => $grade, 'chapter' => $chapter, 'portion' => $portion,
                    'difficulty' => ['easy', 'medium', 'hard'][($i + $subjectIndex) % 3],
                    'kind' => $kind, 'question' => $prompt,
                ];
                if ($kind === 'mcq') {
                    $correct = ($i + $subjectIndex) % 4;
                    $choices = [$answer + 1, max(0, $answer - 1), $answer + 2, $answer + 3];
                    $choices[$correct] = $answer;
                    foreach (['a', 'b', 'c', 'd'] as $optionIndex => $letter) {
                        $row['option_'.$letter] = (string) $choices[$optionIndex];
                    }
                    $row['answer'] = ['A', 'B', 'C', 'D'][$correct];
                } else {
                    $row['answer'] = (string) $answer;
                }
                $row['solution'] = $solution;
                $questions[] = $row;
            }
        }

        return $questions;
    }

    private function publish(ExamRun $run, int $student, int $position, User $owner, \DateTimeInterface $date): void
    {
        DB::table('exam_result_publications')->insert([
            'exam_run_id' => $run->id, 'student_record_id' => $student, 'result_index' => $position,
            'published_by' => $owner->id, 'published_at' => $date,
        ]);
    }
}
