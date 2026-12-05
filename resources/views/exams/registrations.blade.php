@extends('exams.layout')
@section('title', 'Exam registration')
@section('content')
<h1>Exam registration</h1>
<p>{{ $tenant->name }}</p>
<section>
<h2>Schedule an exam</h2>
<form method="post" action="{{ route('tenant.exam-registrations.store', $tenant) }}">
    @csrf
    <label for="exam-title">Exam name</label>
    <input id="exam-title" name="title" value="{{ old('title') }}" maxlength="120" required>
    <label for="exam-date">Exam date</label>
    <input id="exam-date" type="date" name="exam_date" value="{{ old('exam_date') }}" required>
    <label for="exam-batch">Batch</label>
    <select id="exam-batch" name="batch_id" required>
        <option value="">Choose a batch</option>
        @foreach($batches as $batch)
            <option value="{{ $batch->id }}" @selected((string) old('batch_id') === (string) $batch->id)>{{ $batch->name }} · {{ $batch->branch_name }} · {{ $batch->academic_year }}</option>
        @endforeach
    </select>
    <label for="exam-sets">Paper set codes, separated by commas</label>
    <input id="exam-sets" name="paper_sets" value="{{ old('paper_sets', 'A, B') }}" maxlength="250" required>
    <button type="submit">Schedule exam</button>
</form>
</section>
<section>
<h2>Scheduled exams</h2>
<ul>
@forelse($sittings as $sitting)
    <li><a href="{{ route('tenant.exam-registrations.show', [$tenant, $sitting->id]) }}">{{ $sitting->title }}</a> · {{ $sitting->batch_name }} · {{ $sitting->exam_date }}</li>
@empty
    <li>No exams scheduled yet.</li>
@endforelse
</ul>
{{ $sittings->links('components.pagination') }}
</section>
@endsection
