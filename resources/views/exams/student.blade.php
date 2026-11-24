@extends('exams.layout')
@section('title', $result['name'])
@section('content')
<section>
<h1>{{ $result['name'] }}</h1>
<p>{{ $tenant->name }} · {{ $exam->title }} · {{ $exam->batch }}</p>
<p>Roll {{ $result['roll'] }} · Rank {{ $result['rank'] }} · {{ $result['score'] }} / {{ $exam->report['maximum'] }} marks</p>
<div class="table"><table><thead><tr><th>Subject</th><th>Correct</th><th>Wrong</th><th>Skipped</th><th>Marks</th></tr></thead><tbody>
@foreach($result['subjects'] as $name=>$subject)
<tr><td>{{ $name }}</td><td>{{ $subject['correct'] }}</td><td>{{ $subject['wrong'] }}</td><td>{{ $subject['skipped'] }}</td><td>{{ $subject['score'] }}</td></tr>
@endforeach
</tbody></table></div>
<div class="actions"><button type="button" onclick="window.print()">Print or save PDF</button></div>
</section>
@endsection
