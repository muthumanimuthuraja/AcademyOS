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
@if($students->total() > 0)
<form method="post" action="{{ route('tenant.records.attendance.all-present', [$tenant, $record->id]) }}">
    @csrf
    <input type="hidden" name="date" value="{{ $date }}">
    <button type="submit">Mark all {{ $students->total() }} students present</button>
</form>
@endif
@if($students->isEmpty())
<p>Add students to the batch to start marking attendance.</p>
@else
<form method="post" action="{{ route('tenant.records.attendance.save', [$tenant, $record->id]) }}">
@csrf
<input type="hidden" name="date" value="{{ $date }}">
<input type="hidden" name="page" value="{{ $students->currentPage() }}">
<div class="actions"><button type="button" id="mark-all-present">Mark all on this page present</button></div>
<div class="table"><table><thead><tr><th>Roll</th><th>Name</th><th>Status</th></tr></thead><tbody>
@foreach($students as $student)
<tr><td>{{ $student->roll }}</td><td>{{ $student->name }}</td><td>
<div class="attendance-options" role="group" aria-label="Attendance for {{ $student->name }}, roll {{ $student->roll }}">
@foreach(['present', 'absent', 'late', 'excused'] as $status)
<label class="attendance-choice"><input type="radio" name="marks[{{ $student->id }}]" value="{{ $status }}" @checked(old('marks.'.$student->id, $student->status) === $status)><span>{{ ucfirst($status) }}</span></label>
@endforeach
</div>
</td></tr>
@endforeach
</tbody></table></div>
<div class="actions"><button>Save attendance</button></div>
</form>
{{ $students->links('components.pagination') }}
@endif
</section>
@push('styles')
<style>
.attendance-options{display:flex;flex-wrap:wrap;gap:6px}.attendance-choice{cursor:pointer}.attendance-choice input{position:absolute;opacity:0}.attendance-choice span{display:inline-block;padding:8px 12px;border:1px solid #cfd3df;border-radius:9px}.attendance-choice input:checked+span{background:#e9e5ff;border-color:#5941c4;color:#38288f;font-weight:700}.attendance-choice input:focus-visible+span{outline:3px solid #8a7df0}
</style>
@endpush
@push('scripts')
<script>
document.getElementById('mark-all-present')?.addEventListener('click', () => {
    document.querySelectorAll('.attendance-options input[value="present"]').forEach(input => { input.checked = true; });
});
</script>
@endpush
@endsection
