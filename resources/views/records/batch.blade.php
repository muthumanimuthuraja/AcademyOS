@extends('exams.layout')
@section('title', $record->name)
@section('content')
<p><a href="{{ route('tenant.records.index', $tenant) }}">Student records</a></p>
<h1>{{ $record->name }}</h1>
<p>{{ $record->branch_name }} · {{ $record->academic_year }}</p>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
<section><h2 id="add-student">Add or update a student</h2>
<form action="{{ route('tenant.records.student', [$tenant, $record->id]) }}" method="post">
@csrf
<div class="grid">
<div><label for="roll">Roll number</label><input id="roll" name="roll" required maxlength="40" value="{{ old('roll') }}"></div>
<div><label for="student-name">Student name</label><input id="student-name" name="name" required maxlength="120" value="{{ old('name') }}"></div>
</div><div class="actions"><button>Save student</button></div>
</form></section>
<p class="actions"><a class="button" href="{{ route('tenant.records.admissions', [$tenant, $record->id]) }}">Admissions</a><a class="button" href="{{ route('tenant.records.attendance', [$tenant, $record->id]) }}">Mark daily attendance</a><a class="button secondary" href="{{ route('tenant.records.attendance.report', [$tenant, $record->id]) }}">Monthly attendance report</a></p>
<section><h2>Roster</h2>
<div class="table"><table><thead><tr><th>Roll number</th><th>Name</th><th>Edit</th>@if($tenant->type === 'school')<th>Class completion</th>@endif</tr></thead><tbody>
@forelse($students as $student)<tr><td>{{ $student->roll }}</td><td>{{ $student->name }}</td><td><a class="button" href="{{ route('tenant.records.student.edit', [$tenant, $record->id, $student->id]) }}">Edit</a></td>@if($tenant->type === 'school')<td>
@if($student->certificate_number && !$student->revoked_at)
<a href="{{ route('tenant.records.completion.download', [$tenant, $record->id, $student->id]) }}">Download certificate</a>
<form method="post" action="{{ route('tenant.records.completion.revoke', [$tenant, $record->id, $student->id]) }}" data-confirm="Revoke this certificate?">@csrf<button class="secondary">Revoke</button></form>
@elseif($student->certificate_number)
<span>Revoked</span>
@else
<form method="post" action="{{ route('tenant.records.completion.issue', [$tenant, $record->id, $student->id]) }}">@csrf
<label for="completed-{{ $student->id }}">Completion date</label><input id="completed-{{ $student->id }}" name="completed_on" type="date" max="{{ now($tenant->timezone)->toDateString() }}" required>
<button>Issue certificate</button></form>
@endif
</td>@endif</tr>
@empty<tr><td colspan="{{ $tenant->type === 'school' ? 4 : 3 }}">No students in this batch.</td></tr>@endforelse
</tbody></table></div>
{{ $students->links('components.pagination') }}
<div class="actions"><a class="button" href="{{ route('tenant.records.roster', [$tenant, $record->id]) }}">Download exam roster CSV</a></div>
</section>
@endsection
