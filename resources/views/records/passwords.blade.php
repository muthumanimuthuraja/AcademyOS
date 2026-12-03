@extends('exams.layout')
@section('title', 'Bulk update student passwords')
@section('content')
<p><a href="{{ route('tenant.records.index', $tenant) }}">Student records</a></p>
<h1>Bulk update student passwords</h1>
<p>Upload a CSV or Excel file to change student passwords by class and roll number. The update is all-or-nothing: if a class, roll number, or login is missing, no password is changed.</p>
@if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
<section class="panel">
    @if($branches->isEmpty())
        <h2>No active campus is available</h2>
        <p>Create a campus before updating student passwords.</p>
    @else
    <p><a class="button" href="{{ route('tenant.records.passwords.template', $tenant) }}">Download CSV template</a></p>
    <form action="{{ route('tenant.records.passwords.update', $tenant) }}" method="post" enctype="multipart/form-data">
        @csrf
        <label for="password-campus">Campus</label>
        <select id="password-campus" name="branch_id" required>
            @foreach($branches as $branch)<option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>@endforeach
        </select>
        <label for="password-year">Academic year</label>
        <input id="password-year" name="academic_year" value="{{ old('academic_year', '2026-2027') }}" pattern="20[0-9]{2}-20[0-9]{2}" required>
        <label for="password-file">Password update file (.xlsx or .csv)</label>
        <input id="password-file" type="file" name="file" accept=".xlsx,.csv,.txt" required>
        <p class="hint">Required headers: CLASS, ROLLNO, NAME, PASSWORD. Each class + roll pair must identify one existing student login. The GR-12-NCRT (2026-2027) class is excluded.</p>
        <label class="check"><input type="checkbox" name="confirm" value="1" required> I checked the file and want to update these student passwords.</label>
        <div class="actions"><button type="submit">Update student passwords</button></div>
    </form>
    @endif
</section>
@endsection
