<?php

namespace App\Services;

use App\Models\ExamRun;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoWorkspace
{
    public function __construct(private ExamScorer $scorer, private WrittenMarkSummary $written)
    {
    }

    public function open(User $owner): Tenant
    {
        return DB::transaction(function () use ($owner) {
            $tenant = Tenant::firstOrCreate(['slug' => 'demo-workspace-'.$owner->id], [
                'name' => 'Demo Institution', 'type' => 'academy', 'status' => 'active', 'timezone' => 'Asia/Kolkata',
            ]);
            if (!$tenant->wasRecentlyCreated) {
                abort_unless($tenant->memberships()->where('user_id', $owner->id)->where('role', 'owner')->where('active', true)->exists(), 403);

                return $tenant;
            }

            $tenant->memberships()->create(['user_id' => $owner->id, 'role' => 'owner', 'active' => true]);
            $this->populate($tenant, $owner);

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
        ] + $stamp);
        $secondBatch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $secondCampus->id, 'academic_year' => $year.'-'.($year + 1), 'name' => 'Demo JEE Grade 11',
        ] + $stamp);

        $roster = [['DEMO-001', 'Demo Learner A'], ['DEMO-002', 'Demo Learner B'], ['DEMO-003', 'Demo Learner C'], ['DEMO-004', 'Demo Learner D']];
        $students = [];
        foreach ($roster as [$roll, $name]) {
            $students[$roll] = DB::table('student_records')->insertGetId([
                'academic_batch_id' => $batch, 'roll' => $roll, 'name' => $name,
            ] + $stamp);
        }
        DB::table('student_records')->insert([
            'academic_batch_id' => $secondBatch, 'roll' => 'DEMO-101', 'name' => 'Demo Learner E',
        ] + $stamp);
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
            $this->publish($run, $previewStudent, $position, $owner, $date);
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
        $this->publish($review, $previewStudent, 0, $owner, $today);
    }

    private function publish(ExamRun $run, int $student, int $position, User $owner, \DateTimeInterface $date): void
    {
        DB::table('exam_result_publications')->insert([
            'exam_run_id' => $run->id, 'student_record_id' => $student, 'result_index' => $position,
            'published_by' => $owner->id, 'published_at' => $date, 'created_at' => $date, 'updated_at' => $date,
        ]);
    }
}
