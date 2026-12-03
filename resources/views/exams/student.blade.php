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
<div class="table"><table><thead><tr><th>Subject</th><th>Correct</th><th>Wrong</th><th>Skipped</th><th>Marks</th></tr></thead><tbody>
@foreach($result['subjects'] as $name=>$subject)
<tr><td>{{ $name }}</td><td>{{ $subject['correct'] }}</td><td>{{ $subject['wrong'] }}</td><td>{{ $subject['skipped'] }}</td><td>{{ $subject['score'] }}</td></tr>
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
@if(isset($resultIndex) && !empty($result['student_record_id']))
    @if(session('student_account_status'))
        <p role="status">{{ session('student_account_status') }}</p>
    @endif
    <form method="post" action="{{ route('tenant.exams.link-account', [$tenant, $exam->id, $resultIndex]) }}">
        @csrf
        <label for="student-email">Verified AcademyOS account email</label>
        <input id="student-email" name="student_email" type="email" value="{{ old('student_email') }}" required>
        @error('student_email')
            <p role="alert">{{ $message }}</p>
        @enderror
        <label><input name="identity_confirmed" type="checkbox" value="1" required> I verified this account belongs to this student.</label>
        @error('identity_confirmed')
            <p role="alert">{{ $message }}</p>
        @enderror
        <button type="submit">Link student account</button>
    </form>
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
    <tr id="question-{{ $question['number'] }}">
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
