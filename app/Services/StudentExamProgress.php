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
            $topics = array_map($this->compareTopic(...), array_values($group['topics']));
            usort($topics, fn ($a, $b) => ($b['missedExams'] <=> $a['missedExams'])
                ?: ($a['latestAccuracy'] <=> $b['latestAccuracy'])
                ?: strcmp($a['labels']['topic'], $b['labels']['topic']));
            $group['topics'] = array_filter($topics, fn ($topic) => $topic['examCount'] > 1);
            $group['revisionTopics'] = array_slice(array_filter($topics, fn ($topic) => $topic['missedExams'] > 0), 0, 12);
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
                'title' => $publication->title, 'correct' => 0, 'wrong' => 0, 'skipped' => 0, 'missedQuestions' => [],
            ];
            $attempt = &$topics[$key]['exams'][$publication->id];
            $attempt[$status]++;
            if ($status !== 'correct') {
                $attempt['missedQuestions'][$status][] = $question['number'];
            }
            unset($attempt);
        }
    }

    private function compareTopic(array $topic): array
    {
        $exams = $topic['exams'];
        $latestId = array_key_first($exams);
        [$latest, $previous] = array_pad(array_values($exams), 2, null);
        $accuracy = fn ($exam) => 100 * $exam['correct'] / ($exam['correct'] + $exam['wrong'] + $exam['skipped']);
        $latestAccuracy = $accuracy($latest);
        $previousAccuracy = $previous ? $accuracy($previous) : null;
        $practice = [];
        foreach ($exams as $id => $exam) {
            foreach ($exam['missedQuestions'] as $status => $numbers) {
                $practice[$status] ??= ['id' => $id, 'title' => $exam['title'], 'numbers' => $numbers];
            }
        }

        return [
            'labels' => $topic['labels'], 'latestId' => $latestId, 'latestTitle' => $latest['title'],
            'examCount' => count($exams),
            'missedExams' => count(array_filter($exams, fn ($exam) => $exam['wrong'] > 0 || $exam['skipped'] > 0)),
            'wrongExams' => count(array_filter($exams, fn ($exam) => $exam['wrong'] > 0)),
            'omittedExams' => count(array_filter($exams, fn ($exam) => $exam['skipped'] > 0)),
            'previousAccuracy' => $previousAccuracy, 'latestAccuracy' => $latestAccuracy,
            'change' => $previous ? round($latestAccuracy - $previousAccuracy, 1) : null,
            'practice' => $practice,
        ];
    }
}
