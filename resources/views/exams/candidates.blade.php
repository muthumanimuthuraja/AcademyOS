@extends('exams.layout')
@section('title', $exam->title)
@section('content')
<h1>{{ $exam->title }}</h1>
<p>{{ $exam->batch_name }} · {{ $exam->exam_date }}</p>
<p><a href="{{ route('tenant.exam-registrations.index', $tenant) }}">Back to exam registration</a></p>
@if(session('registration_saved'))
    <p role="status">{{ session('registration_saved') }}</p>
@endif
<section>
    <h2>Find students</h2>
    <form method="get" class="candidate-filters">
        <div><label for="search">Name or roll</label><input id="search" name="search" value="{{ request('search') }}"></div>
        <div><label for="registration">Assignment</label><select id="registration" name="registration"><option value="all">All</option><option value="assigned" @selected(request('registration') === 'assigned')>Assigned</option><option value="unregistered" @selected(request('registration') === 'unregistered')>Unregistered</option></select></div>
        <div><label for="sort">Sort by</label><select id="sort" name="sort"><option value="roll" @selected(request('sort', 'roll') === 'roll')>Roll number</option><option value="name" @selected(request('sort') === 'name')>Student name</option></select></div>
        <div><label for="direction">Order</label><select id="direction" name="direction"><option value="asc" @selected(request('direction', 'asc') === 'asc')>A to Z</option><option value="desc" @selected(request('direction') === 'desc')>Z to A</option></select></div>
        <button>Apply filters</button>
    </form>
</section>
<form id="bulk-assign" method="post" action="{{ route('tenant.exam-registrations.assign-many', [$tenant, $exam->id]) }}">
    @csrf
    <label for="bulk-set">Assign selected students to paper set</label>
    <div class="bulk-actions"><select id="bulk-set" name="paper_set" required><option value="">Choose a set</option>@foreach($sets as $set)<option value="{{ $set }}">{{ $set }}</option>@endforeach</select><button type="submit">Assign selected</button></div>
    <p class="muted">Select students on this page. Your filters and sort order stay in place after saving.</p>
</form>
<div class="table"><table>
<thead><tr><th><input type="checkbox" id="select-page" aria-label="Select all students on this page"></th><th>Roll</th><th>Student</th><th>Assigned set</th><th>Assign or change set</th></tr></thead>
<tbody>
@forelse($candidates as $student)
    <tr>
        <td><input type="checkbox" class="candidate-select" form="bulk-assign" name="students[]" value="{{ $student->id }}" aria-label="Select {{ $student->name }}"></td><td>{{ $student->roll }}</td><td>{{ $student->name }}</td><td>{{ $student->paper_set ?? 'Unregistered' }}</td>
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
    <tr><td colspan="5">No students match these filters.</td></tr>
@endforelse
</tbody>
</table></div>
{{ $candidates->links('components.pagination') }}
<style>.candidate-filters{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;align-items:end}.candidate-filters button{min-height:44px}.bulk-actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap}.bulk-actions select{max-width:240px}.table td form label{font-size:.85rem}.table td form select{min-width:130px}</style>
<script>document.getElementById('select-page')?.addEventListener('change',event=>{document.querySelectorAll('.candidate-select').forEach(box=>box.checked=event.target.checked)})</script>
@endsection
