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
@if(isset($resultIndex) && !empty($result['student_record_id']))
    @error('publication')
        <p role="alert">{{ $message }}</p>
    @enderror
    <form method="post" action="{{ route('tenant.exams.publish', [$tenant, $exam->id, $resultIndex]) }}">
        @csrf
        <button type="submit">Publish to student</button>
    </form>
@endif
<h2>Question review</h2>
<div class="table"><table>
<thead><tr><th>Question</th><th>Subject</th><th>Student answer</th><th>Answer key</th><th>Outcome</th></tr></thead>
<tbody>
@foreach($exam->report['questions'] ?? [] as $index => $question)
    @php
        $answer = $result['answers'][$index] ?? null;
        $outcome = match ($answer['status'] ?? null) {
            'correct' => 'Correct',
            'wrong' => 'Wrong',
            'skipped' => 'Omitted',
            default => 'Unavailable',
        };
    @endphp
    <tr>
        <td>{{ $question['number'] }}</td>
        <td>{{ $question['subject'] }}</td>
        <td>{{ ($answer['value'] ?? '') === '' ? '—' : $answer['value'] }}</td>
        <td>{{ $question['answer'] }}</td>
        <td>{{ $outcome }}</td>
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
