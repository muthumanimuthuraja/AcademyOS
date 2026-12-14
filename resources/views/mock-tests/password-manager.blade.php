@extends('layouts.workspace')
@section('title', 'Password Manager')
@section('content')
@include('jee.style')
<div class="jee-surface">
    <div class="jee-hero">
        <h1>🔐 Password Manager</h1>
        <p>Every login in one page — admin, faculty, students, all batches and
           schools/institutes. <strong>Existing passwords cannot be shown</strong>:
           they are stored hashed (one-way) for safety, so nobody — not even
           admin — can read them. Reset or generate a new password here
           (shown once), or set a student password to their roll number.</p>
    </div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif

    @if(!empty($generated))
    <section class="panel" role="alert" aria-label="Generated passwords shown once">
        <h2>Generated passwords — copy now, shown once only</h2>
        <table><thead><tr><th>Login ID</th><th>Name</th><th>New password</th></tr></thead>
        <tbody>@foreach($generated as $g)
            <tr><td>{{ $g['login_id'] }}</td><td>{{ $g['name'] }}</td><td><code>{{ $g['password'] }}</code></td></tr>
        @endforeach</tbody></table>
    </section>
    @endif

    <nav aria-label="Account type">
        @foreach(['all' => 'All', 'admin' => 'Admin', 'faculty' => 'Faculty', 'student' => 'Students'] as $key => $label)
            <a class="button" href="{{ route('tenant.password-manager.index', array_merge([$tenant], array_filter($filters), ['type' => $key])) }}"
               @if(($filters['type'] ?? 'all') === $key) aria-current="page" @endif>
               {{ $label }} ({{ $counts[$key] ?? 0 }})</a>
        @endforeach
    </nav>

    <form method="get" action="{{ route('tenant.password-manager.index', $tenant) }}"
          style="display:flex;gap:.4rem;flex-wrap:wrap;margin:.6rem 0">
        <input type="hidden" name="type" value="{{ $filters['type'] ?? 'all' }}">
        <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name / login id / roll / email / emp id" aria-label="Search" style="min-width:16rem">
        <select name="batch" aria-label="Batch/class">
            <option value="">All batches/classes</option>
            @foreach($batches as $batch)
                <option value="{{ $batch }}" @selected(($filters['batch'] ?? '') === $batch)>{{ $batch }}</option>
            @endforeach
        </select>
        <select name="school" aria-label="School/institute">
            <option value="">All schools/institutes</option>
            @foreach($schools as $school)
                <option value="{{ $school }}" @selected(($filters['school'] ?? '') === $school)>{{ $school }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="Status">
            <option value="">Active + inactive</option>
            <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active only</option>
            <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive only</option>
        </select>
        <button type="submit">Filter</button>
        <a class="button" href="{{ route('tenant.password-manager.download', array_merge([$tenant], array_filter($filters))) }}">⬇ Excel (this list)</a>
    </form>

    <section aria-label="Excel import">
        <form method="post" enctype="multipart/form-data" action="{{ route('tenant.password-manager.upload', $tenant) }}">
            @csrf
            <label>Import passwords from Excel (.xlsx) / CSV — columns Login ID + Password
                   (blank password = keep current)
                <input type="file" name="file" accept=".xlsx,.csv" required></label>
            <button type="submit">Preview import</button>
        </form>
        @if(!empty($preview))
        <div class="panel" role="status">
            <h3>Import preview</h3>
            @if(!empty($preview['errors']))
            <ul>@foreach($preview['errors'] as $error)<li class="error">{{ $error }}</li>@endforeach</ul>
            @endif
            <p>{{ count($preview['rows']) }} password(s) ready to set for:
               {{ collect($preview['rows'])->map(fn ($r) => $r['login_id'].' ('.$r['name'].')')->implode(', ') }}</p>
            @if(!empty($preview['rows']))
            <form method="post" action="{{ route('tenant.password-manager.upload.confirm', $tenant) }}"
                  data-inline-confirm="Set these {{ count($preview['rows']) }} password(s) now?">
                @csrf <button type="submit">Confirm — set passwords</button>
            </form>
            @endif
        </div>
        @endif
    </section>

    <form method="post" action="{{ route('tenant.password-manager.bulk', $tenant) }}" id="bulk-form">
        @csrf
        <p>
            <button type="submit" name="action" value="reset_to_roll"
                data-inline-confirm="Reset selected students password to their roll number?">Bulk: selected → password = roll number</button>
            <button type="submit" name="action" value="generate"
                data-inline-confirm="Generate new passwords for selected accounts? Old passwords stop working.">Bulk: generate passwords for selected</button>
            <span>{{ count($accounts) }} account(s) shown</span>
        </p>
    </form>
        <table>
            <thead><tr>
                <th><input type="checkbox" aria-label="Select all"
                    onclick="document.querySelectorAll('.pm-check').forEach(c => c.checked = this.checked)"></th>
                <th>Name</th><th>Login ID</th><th>Type</th><th>Batch/Class</th>
                <th>School/Institute</th><th>Subject</th><th>Status</th>
                <th>Last login</th><th>Active session</th><th>Actions</th>
            </tr></thead>
            <tbody>
            @forelse($accounts as $a)
                <tr>
                    <td><input type="checkbox" class="pm-check" form="bulk-form" name="user_ids[]" value="{{ $a['id'] }}"
                               aria-label="Select {{ $a['name'] }}"></td>
                    <td>{{ $a['name'] }}@if($a['emp_id'])<br><small>Emp {{ $a['emp_id'] }}</small>@endif</td>
                    <td>{{ $a['login_id'] }}@if($a['email'] && $a['email'] !== $a['login_id'])<br><small>{{ $a['email'] }}</small>@endif</td>
                    <td>{{ ucfirst($a['type']) }}@if($a['role'])<br><small>{{ $a['role'] }}</small>@endif</td>
                    <td>{{ implode(', ', $a['batches']) ?: '—' }}</td>
                    <td>{{ $a['school'] ?: '—' }}</td>
                    <td>{{ $a['subject'] ?: '—' }}</td>
                    <td>{{ $a['active'] ? 'active' : 'inactive' }}</td>
                    <td>{{ $a['last_login_at'] ? \Illuminate\Support\Carbon::parse($a['last_login_at'])->timezone('Asia/Kolkata')->format('d M Y, h:i A') : '—' }}</td>
                    <td>@if($a['session_exempt'] ?? false) shared demo (exempt)
                        @elseif($a['session_active'] ?? false) 🟢 logged in<br><small>{{ \Illuminate\Support\Carbon::parse($a['session_at'])->timezone('Asia/Kolkata')->format('d M, h:i A') }}@if($a['session_ip']) · {{ $a['session_ip'] }}@endif</small>
                        @else — @endif</td>
                    <td>
                        <form method="post" action="{{ route('tenant.password-manager.reset', [$tenant, $a['id']]) }}"
                              style="display:flex;gap:.3rem;flex-wrap:wrap"
                              data-inline-confirm="Set a new password for {{ $a['login_id'] }}? Old password stops working.">
                            @csrf
                            <input type="text" name="password" minlength="6" maxlength="72"
                                   placeholder="New password" aria-label="New password for {{ $a['name'] }}" autocomplete="off">
                            <button type="submit">Set</button>
                            <button type="submit" name="generate" value="1"
                                    data-inline-confirm="Generate a new password for {{ $a['login_id'] }}? Old password stops working.">Generate</button>
                        </form>
                        @if($a['type'] === 'student' && $a['rolls'])
                        <form method="post" action="{{ route('tenant.password-manager.set-roll', [$tenant, $a['id']]) }}"
                              data-inline-confirm="Set password = roll number {{ $a['rolls'][0] }} for {{ $a['name'] }}?">
                            @csrf <button type="submit">Password = roll</button>
                        </form>
                        @endif
                        @unless($a['session_exempt'] ?? false)
                        <form method="post" action="{{ route('tenant.password-manager.force-logout', [$tenant, $a['id']]) }}"
                              data-inline-confirm="Force logout {{ $a['login_id'] }} now? Saved exam answers stay safe.">
                            @csrf <button type="submit">Force logout</button>
                        </form>
                        @endunless
                        <form method="post" action="{{ route('tenant.password-manager.toggle', [$tenant, $a['id']]) }}"
                              data-inline-confirm="{{ $a['active'] ? 'Deactivate' : 'Activate' }} login for {{ $a['login_id'] }}?">
                            @csrf
                            <input type="hidden" name="active" value="{{ $a['active'] ? 0 : 1 }}">
                            <button type="submit">{{ $a['active'] ? 'Deactivate' : 'Activate' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="11">No accounts match this filter.</td></tr>
            @endforelse
            </tbody>
        </table>

    <section aria-label="Recent password activity">
        <h2>Recent password activity (audit)</h2>
        <table>
            <thead><tr><th>When (IST)</th><th>Action</th><th>Account</th><th>By</th></tr></thead>
            <tbody>
            @forelse($audit as $row)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($row['at'])->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                    <td>{{ str_replace(['password_manager.', '_'], ['', ' '], $row['action']) }}</td>
                    <td>{{ $row['target']['login_id'] ?? ($row['target']['count'] ?? '—') }}
                        @if(!empty($row['target']['name']))({{ $row['target']['name'] }})@endif</td>
                    <td>{{ $row['actor'] ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No password changes recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p><small>Passwords themselves are never stored in this log.</small></p>
    </section>
</div>
@include('mock-tests.inline-confirm')
@endsection
