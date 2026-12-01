@extends('exams.layout')
@section('title', $exam->title)
@section('content')
<h1>{{ $exam->title }}</h1>
<p>{{ $exam->batch_name }} · {{ $exam->exam_date }}</p>
<p><a href="{{ route('tenant.exam-registrations.index', $tenant) }}">Back to exam registration</a></p>
@if(session('registration_saved'))
    <p role="status">{{ session('registration_saved') }}</p>
@endif
<div class="table"><table>
<thead><tr><th>Roll</th><th>Student</th><th>Assigned set</th><th>Assign or change set</th></tr></thead>
<tbody>
@forelse($candidates as $student)
    <tr>
        <td>{{ $student->roll }}</td><td>{{ $student->name }}</td><td>{{ $student->paper_set ?? 'Unregistered' }}</td>
        <td>
            <form method="post" action="{{ route('tenant.exam-registrations.assign', [$tenant, $exam->id]) }}">
                @csrf
                <input type="hidden" name="student_record_id" value="{{ $student->id }}">
                <label for="set-{{ $student->id }}">Paper set for {{ $student->name }}</label>
                <select id="set-{{ $student->id }}" name="paper_set" required>
                    <option value="">Choose a set</option>
                    @foreach($sets as $set)
                        <option @selected($student->paper_set === $set)>{{ $set }}</option>
                    @endforeach
                </select>
                <button type="submit">Save assignment</button>
            </form>
        </td>
    </tr>
@empty
    <tr><td colspan="4">No students enrolled in this batch.</td></tr>
@endforelse
</tbody>
</table></div>
{{ $candidates->links() }}
@endsection
