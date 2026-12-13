@extends('layouts.workspace')
@section('title', 'Faculty accounts')
@section('content')
@include('jee.style')
<div class="jee-surface">
    <div class="jee-hero">
        <h1>Faculty accounts</h1>
        <p><a class="button" href="{{ route('tenant.password-manager.index', $tenant) }}">🔐 Open Password Manager (all logins)</a></p>
        <p>faculty1–faculty50 + shared demo. Student view on every exam (incl. hidden GT-11),
           no time limit, question editor + error reports, excluded from results and rankings.
           Edit name / emp id / school / subject / status here or via Excel. Passwords are never shown.</p>
    </div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif

    <section aria-label="Excel download upload">
        <h2>Excel</h2>
        <p><a class="button" href="{{ route('tenant.faculty-reviewers.download', $tenant) }}">⬇ Download faculty Excel</a>
           Columns: Username, Password (blank = keep current; fill to set a new one), Name, Emp ID, School, Subject, Status.</p>
        <form method="post" enctype="multipart/form-data" action="{{ route('tenant.faculty-reviewers.upload', $tenant) }}">
            @csrf
            <label>Upload corrected Excel (.xlsx) or CSV <input type="file" name="file" accept=".xlsx,.csv" required></label>
            <button type="submit">Preview upload</button>
        </form>
        @if(!empty($preview))
        <div class="panel" role="status">
            <h3>Upload preview</h3>
            @if(!empty($preview['errors']))
            <ul>@foreach($preview['errors'] as $error)<li class="error">{{ $error }}</li>@endforeach</ul>
            @endif
            <p>{{ count($preview['rows']) }} row(s) ready to update:
               {{ collect($preview['rows'])->pluck('username')->implode(', ') }}</p>
            @if(!empty($preview['rows']))
            <form method="post" action="{{ route('tenant.faculty-reviewers.upload.confirm', $tenant) }}">
                @csrf <button type="submit">Confirm — apply Excel updates</button>
            </form>
            @endif
        </div>
        @endif
    </section>

    <table>
        <thead><tr><th>Username</th><th>Name</th><th>Emp ID</th><th>School</th><th>Subject</th><th>Status</th><th>Save</th><th>Password</th></tr></thead>
        <tbody>
        @forelse($reviewers as $reviewer)
            <tr>
                <td>{{ $reviewer['username'] }}</td>
                <td colspan="6">
                    <form method="post" action="{{ route('tenant.faculty-reviewers.update', [$tenant, $reviewer['id']]) }}" style="display:flex;gap:.4rem;flex-wrap:wrap">
                        @csrf
                        <input name="name" value="{{ $reviewer['name'] }}" required maxlength="120" aria-label="Name">
                        <input name="emp_id" value="{{ $reviewer['emp_id'] ?? '' }}" maxlength="40" placeholder="Emp ID" aria-label="Emp ID">
                        <input name="school" value="{{ $reviewer['school'] ?? '' }}" maxlength="160" placeholder="School" aria-label="School">
                        <select name="subject" aria-label="Subject">
                            <option value="">Subject…</option>
                            @foreach($subjects as $subject)
                            <option value="{{ $subject }}" @selected(($reviewer['faculty_subject'] ?? '') === $subject)>{{ $subject }}</option>
                            @endforeach
                        </select>
                        <select name="status" aria-label="Status">
                            <option value="active" @selected($reviewer['active'])>active</option>
                            <option value="inactive" @selected(!$reviewer['active'])>inactive</option>
                        </select>
                        <button type="submit">Save</button>
                    </form>
                </td>
                <td>
                    <form method="post" action="{{ route('tenant.faculty-reviewers.reset', [$tenant, $reviewer['id']]) }}"
                          onsubmit="return confirm('Reset password for {{ $reviewer['username'] }}?')">
                        @csrf
                        <input name="password" placeholder="New password (blank = reset to initial pattern)" minlength="6" maxlength="72" aria-label="New password">
                        <button type="submit">Reset password</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8">No faculty accounts yet. Seed with mock:seed-faculty-accounts.</td></tr>
        @endforelse
        </tbody>
    </table>
    <p><a href="{{ route('tenant.question-errors.index', $tenant) }}">Question error inbox</a></p>
</div>
@endsection
