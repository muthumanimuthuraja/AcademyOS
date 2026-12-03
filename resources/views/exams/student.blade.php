@extends('exams.layout')
@section('title', $result['name'])
@section('content')
<style>
    .student-report td { white-space: normal; overflow-wrap: anywhere; }
    @media print {
        .student-report .table { overflow: visible; }
        .student-report th, .student-report td { white-space: normal; padding: 5px; font-size: 9pt; }
        .student-report thead { display: table-header-group; }
        .student-report tr { break-inside: avoid; }
        .student-report h2 { break-after: avoid; }
    }
</style>
<section class="student-report">
<h1>{{ $result['name'] }}</h1>
<p>{{ $institutionName ?? $tenant->name }} · {{ $exam->title }} · {{ $exam->batch }}</p>
<p>Roll {{ $result['roll'] }} · Rank {{ $result['rank'] }} · {{ $result['score'] }} / {{ $exam->report['maximum'] }} marks</p>
<nav class="visual-jump" aria-label="Student report sections">
    <a href="#subject-scores">Subject scores</a>
    <a href="#revision-plan">Revision plan</a>
    <a href="#question-review">Question review</a>
</nav>
<h2 id="subject-scores">Subject scores</h2>
<ul class="visual-chart">
    @foreach($result['subjects'] as $name => $subject)
        <li><a href="#subject-score-{{ $loop->index }}">
            <span class="visual-bar-label"><strong>{{ $name }}</strong><small>{{ $subject['score'] }} marks</small></span>
            @include('components.answer-outcome-bar', ['correct' => $subject['correct'], 'wrong' => $subject['wrong'], 'omitted' => $subject['skipped']])
        </a></li>
    @endforeach
</ul>
<div class="table"><table><thead><tr><th>Subject</th><th>Correct</th><th>Wrong</th><th>Skipped</th><th>Marks</th></tr></thead><tbody>
@foreach($result['subjects'] as $name=>$subject)
<tr id="subject-score-{{ $loop->index }}" tabindex="-1"><td>{{ $name }}</td><td>{{ $subject['correct'] }}</td><td>{{ $subject['wrong'] }}</td><td>{{ $subject['skipped'] }}</td><td>{{ $subject['score'] }}</td></tr>
@endforeach
</tbody></table></div>
@php
    $questions = $exam->report['questions'] ?? [];
    $missedBySubject = [];
    $missedByTopic = [];
    foreach ($questions as $index => $question) {
        $status = $result['answers'][$index]['status'] ?? null;
        if (in_array($status, ['wrong', 'skipped'], true)) {
            $missedBySubject[$question['subject']][$status][] = $question['number'];
            if (isset($question['topic'])) {
                $labels = [$question['subject'], $question['syllabus'], $question['portion'], $question['topic']];
                $group = json_encode($labels, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $missedByTopic[$group]['labels'] = $labels;
                $missedByTopic[$group][$status][] = $question['number'];
            }
        }
    }
    uasort($missedByTopic, fn ($left, $right) => count($right['wrong'] ?? []) + count($right['skipped'] ?? [])
        <=> count($left['wrong'] ?? []) + count($left['skipped'] ?? []));
    uasort($missedBySubject, fn ($left, $right) => count($right['wrong'] ?? []) + count($right['skipped'] ?? [])
        <=> count($left['wrong'] ?? []) + count($left['skipped'] ?? []));
@endphp
<h2 id="revision-plan">Revision plan</h2>
@if($missedBySubject)
    <p>Start with the subjects with the most missed questions. Use the original paper to retry the questions, then check your answers below.</p>
    <div class="table"><table>
        <thead><tr><th>Subject</th><th>Rework incorrect answers</th><th>Attempt omitted questions</th></tr></thead>
        <tbody>
        @foreach($missedBySubject as $subject => $outcomes)
            <tr>
                <th scope="row">{{ $subject }}</th>
                @foreach(['wrong', 'skipped'] as $status)
                    <td>
                    @forelse($outcomes[$status] ?? [] as $number)
                        <a href="#question-{{ $number }}">Q{{ $number }}</a>@unless($loop->last), @endunless
                    @empty
                        —
                    @endforelse
                    </td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table></div>
@elseif($questions && count($questions) === ($result['correct'] ?? 0))
    <p>All questions were answered correctly in this exam.</p>
@else
    <p>There are no question-level revision items available from this saved result.</p>
@endif
@if($missedByTopic)
    <h2>Topics to revise</h2>
    <div class="table"><table>
        <thead><tr><th>Subject</th><th>Syllabus</th><th>Portion</th><th>Topic</th><th>Wrong</th><th>Omitted</th><th>What to do next</th></tr></thead>
        <tbody>
        @foreach($missedByTopic as $group)
            <tr>
                @foreach($group['labels'] as $label)<td>{{ $label }}</td>@endforeach
                @foreach(['wrong', 'skipped'] as $status)
                    <td>
                        @forelse($group[$status] ?? [] as $number)
                            <a href="#question-{{ $number }}">Q{{ $number }}</a>@unless($loop->last), @endunless
                        @empty
                            —
                        @endforelse
                    </td>
                @endforeach
                <td>
                    @if(!empty($group['wrong']) && !empty($group['skipped']))
                        Rework the incorrect answers with the key, then attempt the omitted questions.
                    @elseif(!empty($group['wrong']))
                        Review the concept, then rework each incorrect answer and compare it with the key.
                    @else
                        Attempt the omitted questions before checking the key.
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
@endif
@if(isset($institutionName))
    <p><a href="{{ route('student.results.index') }}">Back to my results</a></p>
@endif
@include('exams.publication-actions')
<h2 id="question-review">Question review</h2>
<div class="table"><table>
<thead><tr><th>Question</th><th>Subject</th><th>Student answer</th><th>Answer key</th><th>Outcome</th><th>Marks earned</th></tr></thead>
<tbody>
@foreach($questions as $index => $question)
    @php
        $answer = $result['answers'][$index] ?? null;
        $outcome = match ($answer['status'] ?? null) {
            'correct' => 'Correct',
            'wrong' => 'Wrong',
            'skipped' => 'Omitted',
            default => 'Unavailable',
        };
    @endphp
    <tr id="question-{{ $question['number'] }}" tabindex="-1">
        <td>{{ $question['number'] }}</td>
        <td>{{ $question['subject'] }}@isset($question['topic'])<br><small>{{ $question['syllabus'] }} / {{ $question['portion'] }} / {{ $question['topic'] }}</small>@endisset</td>
        <td>{{ ($answer['value'] ?? '') === '' ? '—' : $answer['value'] }}</td>
        <td>{{ $question['answer'] }}</td>
        <td>{{ $outcome }}</td>
        <td>{{ $exam->report['marks'][$answer['status'] ?? ''] ?? '—' }}</td>
    </tr>
@endforeach
</tbody>
</table></div>
@if(empty($exam->report['questions']))
    <p>Question-level details are unavailable for this saved report.</p>
@endif
<div class="actions"><button type="button" onclick="window.print()">Print or save PDF</button></div>
</section>
@endsection
