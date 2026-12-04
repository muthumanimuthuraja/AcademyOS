@extends('exams.layout')
@section('title', 'Import student roster')
@section('content')
<p><a href="{{ route('tenant.records.index', $tenant) }}">Student records</a></p>
<h1>Import student roster</h1>
<p>Upload the EvalBee class roster as Excel or CSV. The import keeps each class name, roll number, name, phone, and email. Repeated roll numbers are allowed across classes; each class and roll pair must be unique.</p>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif

@if($preview)
<section class="panel">
    <h2>Check the roster before importing</h2>
    <p>{{ number_format($preview['total']) }} student rows across {{ count($preview['classes']) }} classes will be included. {{ number_format($preview['excluded']) }} rows from <strong>{{ $preview['excluded_class'] }}</strong> will be excluded.</p>
    <p>{{ number_format($preview['missing_phone']) }} rows have no phone number. {{ number_format($preview['missing_email']) }} rows have no email.</p>
    <div class="table"><table><thead><tr><th>Class</th><th>Students</th></tr></thead><tbody>
    @foreach($preview['classes'] as $class)
        <tr><td>{{ $class['name'] }}</td><td>{{ $class['count'] }}</td></tr>
    @endforeach
    </tbody></table></div>
    <p>Import updates matching class and roll records in place, preserving IDs and linked exam history. Download the unique temporary passwords for new students after importing. Students sign in with class, roll number and password, then choose a new password. Existing linked passwords are preserved. The NCRT class is excluded; no existing records are deleted.</p>
    <form action="{{ route('tenant.records.import.store', $tenant) }}" method="post" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="branch_id" value="{{ $branchId }}">
        <input type="hidden" name="academic_year" value="{{ $academicYear }}">
        <label for="confirm-roster">Select the same roster file again to confirm the roster and create eligible student accounts</label>
        <input id="confirm-roster" type="file" name="file" accept=".xlsx,.csv,.txt" required>
        <label class="check"><input type="checkbox" name="confirm" value="1" required> I checked the class totals and want to import these records.</label>
        <div class="actions"><button type="submit">Import roster and create student logins</button></div>
    </form>
</section>
@else
<section class="panel">
    @if($branches->isEmpty())
        <h2>No active campus is available</h2>
        <p>Create a campus before importing student records.</p>
    @else
    <h2>Choose the destination</h2>
    <form action="{{ route('tenant.records.import.preview', $tenant) }}" method="post" enctype="multipart/form-data">
        @csrf
        <label for="roster-branch">Campus</label>
        <select id="roster-branch" name="branch_id" required>
            @foreach($branches as $branch)
                <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
            @endforeach
        </select>
        <label for="roster-year">Academic year</label>
        <input id="roster-year" name="academic_year" value="{{ old('academic_year', '2026-2027') }}" pattern="20[0-9]{2}-20[0-9]{2}" placeholder="2026-2027" required>
        <label for="roster-file">EvalBee roster (.xlsx or .csv)</label>
        <input id="roster-file" type="file" name="file" accept=".xlsx,.csv,.txt" required>
        <p class="hint">Required headers: ROLLNO, CLASS, NAME. PHONENO and EMAILID are optional. Files are parsed for preview and are not retained.</p>
        <div class="actions"><button type="submit">Preview roster</button></div>
    </form>
    @endif
</section>
@endif
@endsection
