<?php

namespace App\Services;

class StudentExamProgress
{
    public function summarize(iterable $publications): array
    {
        $groups = [];
        foreach ($publications as $publication) {
            $report = json_decode($publication->report, true);
            $student = $report['students'][$publication->result_index] ?? null;
            if ((int) ($student['student_record_id'] ?? 0) !== (int) $publication->student_record_id
                || empty($report['maximum'])) {
                continue;
            }

            $key = $publication->student_record_id;
            $groups[$key] ??= [
                'institution' => $publication->institution, 'student' => $student['name'], 'exams' => [], 'topics' => [],
            ];
            $groups[$key]['exams'][] = [
                'id' => $publication->id, 'title' => $publication->title, 'date' => $publication->published_at,
                'score' => $student['score'], 'maximum' => $report['maximum'],
                'correct' => $student['correct'], 'wrong' => $student['wrong'], 'omitted' => $student['skipped'],
            ];
            $this->recordTopics($groups[$key]['topics'], $publication, $report['questions'] ?? [], $student['answers'] ?? []);
        }

        foreach ($groups as &$group) {
            $comparableTopics = array_filter($group['topics'], fn ($topic) => count($topic['exams']) > 1);
            $group['topics'] = array_map($this->compareTopic(...), array_values($comparableTopics));
            usort($group['topics'], fn ($a, $b) => ($b['missedExams'] <=> $a['missedExams'])
                ?: ($a['latestAccuracy'] <=> $b['latestAccuracy'])
                ?: strcmp($a['labels']['topic'], $b['labels']['topic']));
        }
        unset($group);

        return $groups;
    }

    private function recordTopics(array &$topics, object $publication, array $questions, array $answers): void
    {
        foreach ($questions as $index => $question) {
            if (!isset($question['syllabus'], $question['portion'], $question['topic'])) {
                continue;
            }

            $status = $answers[$index]['status'] ?? null;
            if (!in_array($status, ['correct', 'wrong', 'skipped'], true)) {
                continue;
            }

            $labels = [
                'subject' => $question['subject'], 'syllabus' => $question['syllabus'],
                'portion' => $question['portion'], 'topic' => $question['topic'],
            ];
            $key = json_encode($labels, JSON_THROW_ON_ERROR);
            $topics[$key] ??= ['labels' => $labels, 'exams' => []];
            $topics[$key]['exams'][$publication->id] ??= [
                'title' => $publication->title, 'correct' => 0, 'wrong' => 0, 'skipped' => 0,
            ];
            $topics[$key]['exams'][$publication->id][$status]++;
        }
    }

    private function compareTopic(array $topic): array
    {
        $exams = $topic['exams'];
        $latestId = array_key_first($exams);
        [$latest, $previous] = array_values($exams);
        $accuracy = fn ($exam) => 100 * $exam['correct'] / ($exam['correct'] + $exam['wrong'] + $exam['skipped']);

        return [
            'labels' => $topic['labels'], 'latestId' => $latestId, 'latestTitle' => $latest['title'],
            'examCount' => count($exams),
            'missedExams' => count(array_filter($exams, fn ($exam) => $exam['wrong'] > 0 || $exam['skipped'] > 0)),
            'wrongExams' => count(array_filter($exams, fn ($exam) => $exam['wrong'] > 0)),
            'omittedExams' => count(array_filter($exams, fn ($exam) => $exam['skipped'] > 0)),
            'previousAccuracy' => $accuracy($previous), 'latestAccuracy' => $accuracy($latest),
            'change' => round($accuracy($latest) - $accuracy($previous), 1),
        ];
    }
}
