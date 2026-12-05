@extends('exams.layout')
@section('title', 'Student results and reports')
@section('content')
<h1>Student results and reports</h1>
<p>Exam reports for your assigned branches. Open a report to review marks, student answers and revision priorities.</p>
<div class="grid workspace-tiles">
@forelse($runs as $run)
<a class="panel tile workspace-tile" href="{{ route('tenant.exams.show', [$tenant, $run->id]) }}">
    <h2>{{ $run->title }}</h2>
    <p>{{ $run->batch }}</p>
    <span>Open report →</span>
</a>
@empty
<section>No exam reports are available for your assigned branches yet.</section>
@endforelse
</div>
{{ $runs->links('components.pagination') }}
@endsection
