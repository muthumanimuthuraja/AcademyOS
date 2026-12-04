<?php

namespace App\Http\Controllers;

use App\Services\ExamScorer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DemoController
{
    public function __invoke(Request $request, ExamScorer $scorer)
    {
        abort_unless(config('academy.demo_enabled'), 404);

        $program = $request->query('program') === 'jee' ? 'jee' : 'neet';
        $isJee = $program === 'jee';
        $batch = $isJee ? 'JEE Main · Class 12' : 'NEET UG · Class 12';
        $subject = $isJee ? 'Mathematics' : 'Biology';
        $expected = $isJee ? '4' : 'B';
        $selectedAnswer = $request->query('answer');
        $choices = $isJee ? ['2', '4', '8'] : ['Root', 'Leaf', 'Flower'];
        $selectedAnswer = in_array($selectedAnswer, ['A', 'B', 'C'], true) ? $selectedAnswer : '';
        $answer = $isJee && $selectedAnswer !== '' ? $choices[ord($selectedAnswer) - ord('A')] : $selectedAnswer;

        $report = $scorer->score(
            [['Physics', 'A'], ['Chemistry', 'C'], [$subject, $expected]],
            "D001,Demo Student A\nD002,Demo Student B\nD003,Demo Student C",
            "D001,A,C,$answer\nD002,B,C,\nD003,A,,$expected",
            ['correct' => 4, 'wrong' => -1, 'skipped' => 0],
        );

        $students = $report['students'];
        $sample = collect($students)->firstWhere('roll', 'D001');
        $sections = [
            'overview' => ['Overview', ['Batch', 'Students', 'Present'], [[$batch, count($students), 2]]],
            'students' => ['Students', ['Roll', 'Student', 'Batch'], array_map(
                fn ($student) => [$student['roll'], $student['name'], $batch], $students
            )],
            'admissions' => ['Admissions', ['Reference', 'Applicant', 'Status'], [
                ['A001', 'Demo Student C', 'Enrolled'], ['A002', 'Demo Applicant D', 'Pending'],
            ]],
            'attendance' => ['Attendance', ['Roll', 'Student', 'Status'], array_map(
                fn ($student) => [$student['roll'], $student['name'], $student['roll'] === 'D002' ? 'Absent' : 'Present'],
                $students
            )],
            'examinations' => ['Examinations', ['Exam', 'Questions', 'Maximum marks'], [
                ['Mini mock', count($report['questions']), $report['maximum']],
            ]],
            'analytics' => ['Analytics', ['Question', 'Subject', 'Correct', 'Incorrect', 'Skipped'], array_map(
                fn ($question) => [$question['number'], $question['subject'], $question['correct'], $question['wrong'], $question['skipped']],
                $report['questions']
            )],
            'reports' => ['Reports', ['Rank', 'Student', 'Marks', 'Correct', 'Incorrect', 'Skipped'], array_map(
                fn ($student) => [$student['rank'], $student['name'], $student['score'], $student['correct'], $student['wrong'], $student['skipped']],
                $students
            )],
        ];

        $section = $request->query('section', 'overview');
        abort_unless(is_string($section) && isset($sections[$section]), 404);
        [$title, $columns, $rows] = $sections[$section];
        if ($section === 'reports' && $request->query('format') === 'csv') {
            return response()->streamDownload(static function () use ($columns, $rows) {
                $file = fopen('php://output', 'w');
                foreach ([$columns, ...$rows] as $row) {
                    fputcsv($file, $row, ',', '"', '');
                }
                fclose($file);
            }, 'academyos-demo-scores.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $query = $request->query('q');
        $query = is_string($query) ? Str::substr(trim($query), 0, 100) : '';
        $rows = array_filter($rows, fn ($row) => Str::contains(implode(' ', $row), $query, ignoreCase: true) || $query === '');

        return view('demo', compact(
            'sections', 'section', 'title', 'columns', 'rows', 'query', 'program', 'batch',
            'isJee', 'choices', 'selectedAnswer', 'sample', 'report'
        ));
    }
}
