@extends('exams.layout')
@section('title', 'Student records')
@section('content')
<h1>Student records</h1>
<p class="actions"><a class="button" href="{{ route('tenant.records.import', $tenant) }}">Import EvalBee roster</a> <a class="button" href="{{ route('tenant.records.passwords', $tenant) }}">Bulk update student passwords</a></p>
<nav class="visual-jump" aria-label="Student records sections">
    <a href="#batches">Browse batches</a>
    <a href="#add-branch">Add a branch</a>
    <a href="#add-batch">Add a batch</a>
</nav>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if(session('student_credential_export'))
<p><a class="button" href="{{ route('tenant.records.import.credentials', [$tenant, session('student_credential_export')]) }}">Download temporary student passwords</a> The export expires in one hour.</p>
@endif

@if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
<div class="grid">
<section><h2 id="add-branch">Add a branch</h2>
<form action="{{ route('tenant.records.branch', $tenant) }}" method="post">
@csrf
<label for="branch-code">Branch code</label><input id="branch-code" name="code" required maxlength="30">
<label for="branch-name">Branch name</label><input id="branch-name" name="name" required maxlength="120">
<div class="actions"><button>Add branch</button></div>
</form></section>
<section><h2 id="add-batch">Add a batch</h2>
@if($branches->isEmpty())<p>Add a branch to create its first batch.</p>@else
<form action="{{ route('tenant.records.batch', $tenant) }}" method="post">
@csrf
<label for="branch">Branch</label><select id="branch" name="branch_id" required>@foreach($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach</select>
<label for="batch-name">Batch name</label><input id="batch-name" name="name" required maxlength="80">
<label for="academic-year">Academic year</label><input id="academic-year" name="academic_year" required maxlength="9" placeholder="2026-2027">
<div class="actions"><button>Add batch</button></div>
</form>@endif
</section>
</div>
<section><h2 id="batches">Batches</h2><ul class="visual-chart">
@forelse($batches as $batch)
<li><a href="{{ route('tenant.records.show', [$tenant, $batch->id]) }}">
    <strong>{{ $batch->name }} <span aria-hidden="true">→</span></strong>
    <small>{{ $batch->branch_name }} · {{ $batch->academic_year }}</small>
</a></li>
@empty<li>No batches yet.</li>@endforelse
</ul></section>
@endsection
