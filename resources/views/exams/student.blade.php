@extends('exams.layout')
@section('title', $result['name'])
@section('content')
<style>
    .question-map { margin:20px 0; }
    .question-map h2 { margin-bottom:5px; }
    .question-map p { margin:0 0 12px; }
    .question-filter { margin:12px 0; padding:12px; border:1px solid var(--line); border-radius:10px; }
    .question-filter select { min-height:44px; }
    .question-filter .actions { align-items:center; }
    .question-reset { display:inline-flex; align-items:center; min-height:44px; }
    @media print { .question-topic-link { display:none; } }
    .question-groups { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr)); align-items:start; gap:10px; }
    .question-group { border:1px solid var(--line); border-inline-start:4px solid var(--group-color,#64748b); border-radius:10px; background:var(--panel); }
    .question-group[data-outcome=wrong] { --group-color:#bc465c; }
    .question-group[data-outcome=skipped] { --group-color:#c48424; }
    .question-group[data-outcome=correct] { --group-color:#008676; }
    .question-group summary { cursor:pointer; min-height:44px; padding:10px 12px; font-weight:700; }
    .question-group summary:hover { text-decoration:underline; }
    .question-links { display:flex; flex-wrap:wrap; gap:6px; list-style:none; margin:0; padding:0 12px 12px; }
    .question-links a { display:grid; min-width:44px; min-height:44px; place-items:center; padding:4px 8px; border:1px solid var(--line); border-radius:8px; color:var(--ink); text-decoration:none; font-variant-numeric:tabular-nums; }
    .question-links a:hover { border-color:var(--accent); text-decoration:underline; }
    .question-map-return { display:inline-flex; align-items:center; min-height:44px; }
    .student-report td { white-space: normal; overflow-wrap: anywhere; }
    @media print {
        .question-map,.question-map-return { display:none; }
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
    <a href="#subject-scores">Subject scores</a><a href="#result-charts">Result charts</a>
    @if(!empty($exam->report['questions']))<a href="#question-map">Question map</a>@endif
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
</tbody></table></div>@include('exams.partials.evalbee-charts')@include('exams.partials.evalbee-charts')
@php
    $questions = $exam->report['questions'] ?? [];
    $outcomeLabels = ['wrong' => 'Wrong', 'skipped' => 'Omitted', 'correct' => 'Correct', 'unavailable' => 'Unavailable'];
    $filterLabels = ['subject' => 'Subject', 'syllabus' => 'Syllabus', 'portion' => 'Portion', 'topic' => 'Topic'];
    $filterOptions = [];
    $selectedFilters = [];
    $query = request()->query();
    foreach ($filterLabels as $field => $label) {
        $options = array_unique(array_filter(array_column($questions, $field), fn ($value) => is_string($value) && $value !== ''));
        sort($options, SORT_NATURAL | SORT_FLAG_CASE);
        $filterOptions[$field] = $options;
        $requested = $query[$field] ?? null;
        if (is_string($requested) && in_array($requested, $options, true)) {
            $selectedFilters[$field] = $requested;
        }
    }
    $reportUrl = url()->current();
    $questionsByOutcome = array_fill_keys(array_keys($outcomeLabels), []);
    $matchingQuestions = 0;
    $missedBySubject = [];
    $missedByTopic = [];
    foreach ($questions as $index => $question) {
        $status = $result['answers'][$index]['status'] ?? null;
        $outcome = isset($outcomeLabels[$status]) ? $status : 'unavailable';
        $matchesFilters = true;
        foreach ($selectedFilters as $field => $value) {
            if (($question[$field] ?? null) !== $value) {
                $matchesFilters = false;
                break;
            }
        }
        if ($matchesFilters) {
            $questionsByOutcome[$outcome][] = $question['number'];
            $matchingQuestions++;
        }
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
@if($questions)
    <div class="question-map" aria-labelledby="question-map" role="region">
        <h2 id="question-map">Question map</h2>
        <p>Choose a question to see your answer, the answer key and the marks earned.</p>
        @if(array_filter($filterOptions))
            <form class="question-filter" method="get" action="{{ $reportUrl }}#question-map" aria-label="Filter questions">
                <div class="grid">
                    @foreach($filterLabels as $field => $label)
                        @continue(!$filterOptions[$field])
                        <div>
                            <label for="question-filter-{{ $field }}">{{ $label }}</label>
                            <select id="question-filter-{{ $field }}" name="{{ $field }}">
                                <option value="">Any {{ strtolower($label) }}</option>
                                @foreach($filterOptions[$field] as $option)
                                    <option value="{{ $option }}" @selected(($selectedFilters[$field] ?? null) === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>
                <div class="actions">
                    <button type="submit">Filter questions</button>
                    @if($selectedFilters)<a class="question-reset" href="{{ $reportUrl }}#question-map">Clear filters</a>@endif
                </div>
            </form>
        @endif
        @if($selectedFilters)
            <p>Showing {{ $matchingQuestions }} of {{ count($questions) }} questions.</p>
        @endif
        @if(!$matchingQuestions)
            <p>No questions match this combination. Change a filter or clear all filters.</p>
        @endif
        <div class="question-groups">
            @foreach($questionsByOutcome as $status => $numbers)
                @continue($numbers === [])
                <details class="question-group" data-outcome="{{ $status }}" @if($selectedFilters || in_array($status, ['wrong', 'skipped'], true)) open @endif>
                    <summary>{{ $outcomeLabels[$status] }} ({{ count($numbers) }})</summary>
                    <ul class="question-links" role="list">
                        @foreach($numbers as $number)
                            <li><a href="#question-{{ $number }}" aria-label="Question {{ $number }} · {{ $outcomeLabels[$status] }}">Q{{ $number }}</a></li>
                        @endforeach
                    </ul>
                </details>
            @endforeach
        </div>
    </div>
@endif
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
                @foreach($group['labels'] as $label)
                    <td>{{ $label }}
                        @if($loop->last)
                            <br><a class="question-topic-link" href="{{ $reportUrl }}?{{ http_build_query(array_combine(array_keys($filterLabels), $group['labels'])) }}#question-map">Review {{ $label }} questions</a>
                        @endif
                    </td>
                @endforeach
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
@if($questions)<a class="question-map-return" href="#question-map">Back to question map</a>@endif
<div class="table"><table>
<thead><tr><th>Question</th><th>Subject</th><th>Student answer</th><th>Answer key</th><th>Outcome</th><th>Marks earned</th></tr></thead>
<tbody>
@foreach($questions as $index => $question)
    @php
        $answer = $result['answers'][$index] ?? null;
        $outcome = $outcomeLabels[$answer['status'] ?? ''] ?? $outcomeLabels['unavailable'];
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
