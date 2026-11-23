@extends('exams.layout')
@section('title', $title)
@section('content')
<h1>{{ $title }}</h1>
<p>{{ $batch }} · {{ count($report['students']) }} scored · {{ $report['maximum'] }} maximum marks · {{ isset($exam) ? 'Saved' : 'Preview' }}</p>
<section><h2>Rank list</h2><div class="table"><table><thead><tr><th>Rank</th><th>Roll</th><th>Student</th><th>Marks</th><th>Correct</th><th>Wrong</th><th>Skipped</th></tr></thead><tbody>
@foreach($report['students'] as $i=>$student)
<tr><td>{{ $student['rank'] }}</td><td>{{ $student['roll'] }}</td><td>@isset($exam)<a href="{{ route('tenant.exams.student',[$tenant,$exam->id,$i]) }}">{{ $student['name'] }}</a>@else{{ $student['name'] }}@endisset</td><td>{{ $student['score'] }}</td><td>{{ $student['correct'] }}</td><td>{{ $student['wrong'] }}</td><td>{{ $student['skipped'] }}</td></tr>
@endforeach
</tbody></table></div></section>
@foreach(['Most-missed questions'=>$report['hardest'],'All questions'=>$report['questions']] as $label=>$questions)
<section><h2>{{ $label }}</h2><div class="table"><table><thead><tr><th>No.</th><th>Subject</th><th>Correct</th><th>Wrong</th><th>Skipped</th></tr></thead><tbody>
@foreach($questions as $question)
<tr><td>{{ $question['number'] }}</td><td>{{ $question['subject'] }}</td><td>{{ $question['correct'] }}</td><td>{{ $question['wrong'] }}</td><td>{{ $question['skipped'] }}</td></tr>
@endforeach
</tbody></table></div></section>
@endforeach
@endsection
