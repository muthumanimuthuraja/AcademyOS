@extends('exams.layout')
@section('title', 'Daily attendance')
@section('content')
<p><a href="{{ route('tenant.records.show', [$tenant, $record->id]) }}">{{ $record->name }}</a></p>
<h1>Daily attendance</h1>
<p>{{ $record->branch_name }} · {{ $record->name }} · {{ $record->academic_year }}</p>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
<section>
<form method="get" action="{{ route('tenant.records.attendance', [$tenant, $record->id]) }}">
<label for="attendance-date">Attendance date</label>
<input type="date" name="date" id="attendance-date" value="{{ $date }}" required>
<div class="actions">
    <button>Open register</button>
    <a class="button secondary" href="{{ route('tenant.records.attendance.report', [$tenant, $record->id, 'month' => substr($date, 0, 7)]) }}">Monthly attendance report</a>
</div>
</form>
</section>
<section>
<h2>Register for {{ $date }}</h2>
@if($students->isEmpty())
<p>Add students to the batch to start marking attendance.</p>
@else
<form method="post" action="{{ route('tenant.records.attendance.save', [$tenant, $record->id]) }}">
@csrf
<input type="hidden" name="date" value="{{ $date }}">
<input type="hidden" name="page" value="{{ $students->currentPage() }}">
<div class="table"><table><thead><tr><th>Roll</th><th>Name</th><th>Status</th></tr></thead><tbody>
@foreach($students as $student)
<tr><td>{{ $student->roll }}</td><td>{{ $student->name }}</td><td>
<select name="marks[{{ $student->id }}]" aria-label="Attendance for {{ $student->name }}, roll {{ $student->roll }}">
<option value="">Unmarked</option>
@foreach(['present', 'absent', 'late', 'excused'] as $status)
<option value="{{ $status }}" @selected(old('marks.'.$student->id, $student->status) === $status)>{{ ucfirst($status) }}</option>
@endforeach
</select>
</td></tr>
@endforeach
</tbody></table></div>
<div class="actions"><button>Save attendance</button></div>
</form>
{{ $students->links() }}
@endif
</section>
@endsection
