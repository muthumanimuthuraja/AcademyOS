@extends('exams.layout')
@section('title', $title)
@section('content')
<h1>{{ $title }}</h1>
@if(isset($report['paper_set']))<p>Paper set {{ $report['paper_set'] }}</p>@endif
<p>{{ $batch }} · {{ count($report['students']) }} scored · {{ $report['maximum'] }} maximum marks · {{ isset($exam) ? 'Saved' : 'Preview' }}</p>
@php
    $scoreBands = [
        ['Below 0%', []],
        ['0% to under 25%', []],
        ['25% to under 50%', []],
        ['50% to under 75%', []],
        ['75% and above', []],
    ];
    if ($report['maximum'] > 0) {
        foreach ($report['students'] as $index => $student) {
            $score = 100 * $student['score'] / $report['maximum'];
            $band = match (true) {
                $score < 0 => 0,
                $score < 25 => 1,
                $score < 50 => 2,
                $score < 75 => 3,
                default => 4,
            };
            $scoreBands[$band][1][] = $index;
        }
    }
    $studentCount = count($report['students']);
@endphp
<nav class="visual-jump" aria-label="Exam report sections">
    <a href="#rank-list">Rank list</a>
    <a href="#subject-priorities">Subject priorities</a>
    <a href="#most-missed">Most-missed questions</a>
    <a href="#all-questions">All questions</a>
</nav>
@if($studentCount && $report['maximum'] > 0)
<section aria-labelledby="score-distribution">
    <h2 id="score-distribution">Score distribution</h2>
    <p>Each bar shows a share of the batch. Select a score range to jump to its first student in the rank list.</p>
    <ul class="visual-chart">
        @foreach($scoreBands as [$label, $indices])
            <li>
                @if($indices)<a href="#rank-student-{{ $indices[0] }}">@else<div class="visual-bar-card">@endif
                    <span class="visual-bar-label"><strong>{{ $label }}</strong><small>{{ count($indices) }} {{ count($indices) === 1 ? 'student' : 'students' }}</small></span>
                    <span class="visual-bar" aria-hidden="true"><span style="--bar-width:{{ 100 * count($indices) / $studentCount }}%"></span></span>
                @if($indices)</a>@else</div>@endif
            </li>
        @endforeach
    </ul>
</section>
@endif
<section><h2 id="rank-list">Rank list</h2><div class="table"><table><thead><tr><th>Rank</th><th>Roll</th><th>Student</th><th>Marks</th><th>Correct</th><th>Wrong</th><th>Skipped</th></tr></thead><tbody>
@foreach($report['students'] as $i=>$student)
<tr id="rank-student-{{ $i }}" tabindex="-1"><td>{{ $student['rank'] }}</td><td>{{ $student['roll'] }}</td><td>@isset($exam)<a href="{{ route('tenant.exams.student',[$tenant,$exam->id,$i]) }}">{{ $student['name'] }}</a>@else{{ $student['name'] }}@endisset</td><td>{{ $student['score'] }}</td><td>{{ $student['correct'] }}</td><td>{{ $student['wrong'] }}</td><td>{{ $student['skipped'] }}</td></tr>
@endforeach
</tbody></table></div></section>
@php
    $subjectTotals = collect($report['questions'])->groupBy('subject')->map(function ($questions) {
        $correct = $questions->sum('correct');
        $wrong = $questions->sum('wrong');
        $omitted = $questions->sum('skipped');
        return [
            'correct' => $correct, 'wrong' => $wrong, 'omitted' => $omitted,
            'missedRate' => ($wrong + $omitted) / max(1, $correct + $wrong + $omitted),
        ];
    })->sortByDesc('missedRate');
@endphp
<section>
<h2 id="subject-priorities">Subject revision priorities</h2>
<p>Sorted by the share of answers marked wrong or left blank. Accuracy includes omissions in the total.</p>
<ul class="visual-chart">
    @foreach($subjectTotals as $subject => $totals)
        <li><a href="#subject-priority-{{ $loop->index }}">
            <strong>{{ $subject }}</strong>
            @include('components.answer-outcome-bar', $totals)
        </a></li>
    @endforeach
</ul>
<div class="table"><table>
<thead><tr><th>Subject</th><th>Correct</th><th>Wrong</th><th>Omitted</th><th>Accuracy</th></tr></thead>
<tbody>
@foreach($subjectTotals as $subject => $totals)
<tr id="subject-priority-{{ $loop->index }}" tabindex="-1">
    <td>{{ $subject }}</td><td>{{ $totals['correct'] }}</td><td>{{ $totals['wrong'] }}</td><td>{{ $totals['omitted'] }}</td>
    <td>{{ number_format(100 * $totals['correct'] / max(1, $totals['correct'] + $totals['wrong'] + $totals['omitted']), 1) }}%</td>
</tr>
@endforeach
</tbody></table></div>
</section>
@foreach(['Most-missed questions'=>$report['hardest'],'All questions'=>$report['questions']] as $label=>$questions)
<section><h2 id="{{ $loop->first ? 'most-missed' : 'all-questions' }}">{{ $label }}</h2><div class="table"><table><thead><tr><th>No.</th><th>Subject</th><th>Correct</th><th>Wrong</th><th>Omitted</th><th>Accuracy</th></tr></thead><tbody>
@foreach($questions as $question)
<tr @if($label === 'All questions') id="question-{{ $question['number'] }}" tabindex="-1" @endif>
    <td>@if($label === 'Most-missed questions')<a href="#question-{{ $question['number'] }}">Q{{ $question['number'] }}</a>@else{{ $question['number'] }}@endif</td><td>{{ $question['subject'] }}</td><td>{{ $question['correct'] }}</td><td>{{ $question['wrong'] }}</td><td>{{ $question['skipped'] }}</td><td>{{ number_format(100 * $question['correct'] / max(1, $question['correct'] + $question['wrong'] + $question['skipped']), 1) }}%</td></tr>
@endforeach
</tbody></table></div></section>
@endforeach
@endsection
