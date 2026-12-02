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
@php
    $questions = $exam->report['questions'] ?? [];
    $missedBySubject = [];
    foreach ($questions as $index => $question) {
        $status = $result['answers'][$index]['status'] ?? null;
        if (in_array($status, ['wrong', 'skipped'], true)) {
            $missedBySubject[$question['subject']][$status][] = $question['number'];
        }
    }
    uasort($missedBySubject, fn ($left, $right) => count($right['wrong'] ?? []) + count($right['skipped'] ?? [])
        <=> count($left['wrong'] ?? []) + count($left['skipped'] ?? []));
@endphp
<h2>Revision plan</h2>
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
<h2>Question review</h2>
<div class="table"><table>
<thead><tr><th>Question</th><th>Subject</th><th>Student answer</th><th>Answer key</th><th>Outcome</th></tr></thead>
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
    <tr id="question-{{ $question['number'] }}">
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
