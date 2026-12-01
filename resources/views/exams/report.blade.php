@extends('exams.layout')
@section('title', $title)
@section('content')
<h1>{{ $title }}</h1>
@if(isset($report['paper_set']))<p>Paper set {{ $report['paper_set'] }}</p>@endif
<p>{{ $batch }} · {{ count($report['students']) }} scored · {{ $report['maximum'] }} maximum marks · {{ isset($exam) ? 'Saved' : 'Preview' }}</p>
<section><h2>Rank list</h2><div class="table"><table><thead><tr><th>Rank</th><th>Roll</th><th>Student</th><th>Marks</th><th>Correct</th><th>Wrong</th><th>Skipped</th></tr></thead><tbody>
@foreach($report['students'] as $i=>$student)
<tr><td>{{ $student['rank'] }}</td><td>{{ $student['roll'] }}</td><td>@isset($exam)<a href="{{ route('tenant.exams.student',[$tenant,$exam->id,$i]) }}">{{ $student['name'] }}</a>@else{{ $student['name'] }}@endisset</td><td>{{ $student['score'] }}</td><td>{{ $student['correct'] }}</td><td>{{ $student['wrong'] }}</td><td>{{ $student['skipped'] }}</td></tr>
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
<h2>Subject revision priorities</h2>
<p>Sorted by the share of answers marked wrong or left blank. Accuracy includes omissions in the total.</p>
<div class="table"><table>
<thead><tr><th>Subject</th><th>Correct</th><th>Wrong</th><th>Omitted</th><th>Accuracy</th></tr></thead>
<tbody>
@foreach($subjectTotals as $subject => $totals)
<tr>
    <td>{{ $subject }}</td><td>{{ $totals['correct'] }}</td><td>{{ $totals['wrong'] }}</td><td>{{ $totals['omitted'] }}</td>
    <td>{{ number_format(100 * $totals['correct'] / max(1, $totals['correct'] + $totals['wrong'] + $totals['omitted']), 1) }}%</td>
</tr>
@endforeach
</tbody></table></div>
</section>
@foreach(['Most-missed questions'=>$report['hardest'],'All questions'=>$report['questions']] as $label=>$questions)
<section><h2>{{ $label }}</h2><div class="table"><table><thead><tr><th>No.</th><th>Subject</th><th>Correct</th><th>Wrong</th><th>Omitted</th><th>Accuracy</th></tr></thead><tbody>
@foreach($questions as $question)
<tr><td>{{ $question['number'] }}</td><td>{{ $question['subject'] }}</td><td>{{ $question['correct'] }}</td><td>{{ $question['wrong'] }}</td><td>{{ $question['skipped'] }}</td><td>{{ number_format(100 * $question['correct'] / max(1, $question['correct'] + $question['wrong'] + $question['skipped']), 1) }}%</td></tr>
@endforeach
</tbody></table></div></section>
@endforeach
@endsection
