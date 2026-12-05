@extends('exams.layout')
@section('title', 'Admissions')
@section('content')
<p><a href="{{ route('tenant.records.show', [$tenant, $record->id]) }}">{{ $record->name }}</a></p>
<h1>Admissions</h1>
<p>{{ $record->branch_name }} · {{ $record->name }} · {{ $record->academic_year }}</p>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
<section>
<h2>Record an application</h2>
<form method="post" action="{{ route('tenant.records.admissions.apply', [$tenant, $record->id]) }}">
@csrf
<div class="grid">
<div><label for="reference">Application reference</label><input id="reference" name="reference" value="{{ old('reference') }}" maxlength="40" required></div>
<div><label for="applicant">Applicant name</label><input id="applicant" name="applicant" value="{{ old('applicant') }}" maxlength="120" required></div>
</div>
<div class="actions"><button>Record application</button></div>
</form>
</section>
<section><h2>Applications</h2>
<div class="table"><table><thead><tr><th>Reference</th><th>Applicant</th><th>Status</th></tr></thead><tbody>
@forelse($applications as $application)
<tr><td>{{ $application->reference }}</td><td>{{ $application->applicant }}</td><td>
@if($application->student_record_id)
Enrolled · Roll {{ $application->roll }}
@else
<form method="post" action="{{ route('tenant.records.admissions.enroll', [$tenant, $record->id, $application->id]) }}">
@csrf
<label for="roll-{{ $application->id }}">Roll number</label>
<input name="roll" id="roll-{{ $application->id }}" maxlength="40" required>
<div class="actions"><button>Enroll student</button></div>
</form>
@endif
</td></tr>
@empty<tr><td colspan="3">No applications yet.</td></tr>
@endforelse
</tbody></table></div>
{{ $applications->links('components.pagination') }}
</section>
@endsection
