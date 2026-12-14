@extends('layouts.workspace')
@section('title', 'Staff Management')
@section('content')
@include('jee.style')
<div class="jee-surface">
    <div class="jee-hero">
        <h1>👥 Staff Management</h1>
        <p>All Simplify staff in one place — directory, proofreader selection,
           attendance, leave &amp; permission. Staff details are imported by
           admin Excel upload and stay in this workspace only.</p>
    </div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
    @include('staff.nav')

    <section aria-label="Staff counts" style="display:flex;gap:.6rem;flex-wrap:wrap">
        <div class="panel"><strong>{{ $counts['total'] }}</strong><br>Total staff</div>
        <div class="panel"><strong>{{ $counts['proofreaders'] }}</strong><br>Proofreaders</div>
        <div class="panel"><strong>{{ $counts['present_today'] }}</strong><br>Present today</div>
        <div class="panel"><strong>{{ $counts['on_leave_today'] }}</strong><br>On leave / permission today</div>
        <div class="panel"><strong>{{ $counts['pending'] }}</strong><br>Pending leave requests</div>
        <div class="panel"><strong>{{ $counts['attendance_percent'] ?? 0 }}%</strong><br>Attendance today</div>
        <div class="panel"><strong>{{ $counts['reports_today'] ?? 0 }} / {{ $counts['total'] }}</strong><br>Work reports today</div>
        <div class="panel"><strong>{{ $counts['schedule_creators'] ?? 0 }} / 2</strong><br>Schedule Creators<br>
            <a href="{{ route('tenant.schedule.index', $tenant) }}">Open Daily Schedule builder</a></div>
    </section>

    <section aria-label="Import staff">
        <h2>Import staff Excel</h2>
        <form method="post" enctype="multipart/form-data" action="{{ route('tenant.staff.upload', $tenant) }}">
            @csrf
            <label>Staff Excel (.xlsx) / CSV — Emp. ID, Name, Designation / Role,
                   Department / Subject, Blood Group, Emergency Contact, Address,
                   City / District, Pincode, Source File (header row is found automatically;
                   existing Emp. ID updates, new Emp. ID adds)
                <input type="file" name="file" accept=".xlsx,.csv" required></label>
            <button type="submit">Preview import</button>
            <a class="button" href="{{ route('tenant.staff.download', $tenant) }}">⬇ Export staff Excel</a>
        </form>
        @if(!empty($preview))
        <div class="panel" role="status">
            <h3>Import preview</h3>
            @if(!empty($preview['errors']))<ul>@foreach($preview['errors'] as $error)<li class="error">{{ $error }}</li>@endforeach</ul>@endif
            <p>{{ count($preview['rows']) }} staff row(s) ready:
               {{ collect($preview['rows'])->map(fn ($r) => $r['emp_id'].' '.$r['name'])->implode(', ') }}</p>
            @if(!empty($preview['rows']))
            <form method="post" action="{{ route('tenant.staff.upload.confirm', $tenant) }}"
                  data-inline-confirm="Import these {{ count($preview['rows']) }} staff row(s) now?">
                @csrf <button type="submit">Confirm — import staff</button>
            </form>
            @endif
        </div>
        @endif
    </section>

    <form method="get" action="{{ route('tenant.staff.index', $tenant) }}"
          style="display:flex;gap:.4rem;flex-wrap:wrap;margin:.6rem 0">
        <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name / emp id / designation / city" aria-label="Search" style="min-width:16rem">
        <select name="department" aria-label="Department / subject">
            <option value="">All departments / subjects</option>
            @foreach($departments as $department)
                <option value="{{ $department }}" @selected(($filters['department'] ?? '') === $department)>{{ $department }}</option>
            @endforeach
        </select>
        <select name="proofreader" aria-label="Proofreader">
            <option value="">Proofreaders + others</option>
            <option value="1" @selected(($filters['proofreader'] ?? '') === '1')>Proofreaders only</option>
            <option value="0" @selected(($filters['proofreader'] ?? '') === '0')>Not proofreaders</option>
        </select>
        <select name="status" aria-label="Status">
            <option value="">Active + inactive</option>
            <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active only</option>
            <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive only</option>
        </select>
        <button type="submit">Filter</button>
    </form>

    <p>{{ $staff->count() }} staff shown</p>
    <table>
        <thead><tr><th>Emp. ID</th><th>Name</th><th>Designation / Department</th>
            <th>Emergency / Address</th><th>Proofreader / Login</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($staff as $s)
            <tr>
                <td>{{ $s->emp_id }}<br><small>{{ $s->status }}</small></td>
                <td>{{ $s->name }}@if($s->blood_group)<br><small>Blood {{ $s->blood_group }}</small>@endif</td>
                <td>{{ $s->designation ?: '—' }}<br><small>{{ $s->department ?: '—' }}</small></td>
                <td>{{ $s->emergency_contact ?: '—' }}<br><small>{{ collect([$s->address, $s->city, $s->pincode])->filter()->implode(', ') ?: '—' }}</small></td>
                <td>
                    @if($s->is_proofreader)<strong>✅ Proofreader</strong>@else Not proofreader @endif
                    @if(!empty($s->is_schedule_creator))<br><strong>🗓 Schedule Creator</strong>@endif
                    <br><small>@if($s->username)Login: {{ $s->username }}@elseif($s->user_id) Login linked @else Login not linked @endif</small>
                </td>
                <td>
                    <form method="post" action="{{ route('tenant.staff.proofreader', [$tenant, $s->id]) }}"
                          data-inline-confirm="{{ $s->is_proofreader ? 'Remove' : 'Make' }} {{ $s->name }} ({{ $s->emp_id }}) {{ $s->is_proofreader ? 'from proofreaders? Faculty reviewer access will be switched off.' : 'a proofreader?' }}">
                        @csrf <button type="submit">{{ $s->is_proofreader ? 'Remove proofreader' : '✅ Make proofreader' }}</button>
                    </form>
                    @if(!$s->user_id)
                    <form method="post" action="{{ route('tenant.staff.create-login', [$tenant, $s->id]) }}"
                          data-inline-confirm="Create proofreader login for {{ $s->name }} with username {{ strtolower($s->emp_id) }}? Password is shown once.">
                        @csrf <button type="submit">🔑 Create/link login</button>
                    </form>
                    @endif
                    <details>
                        <summary>Edit staff</summary>
                        <form method="post" action="{{ route('tenant.staff.update', [$tenant, $s->id]) }}">
                            @csrf
                            <label>Emp. ID <input name="emp_id" value="{{ $s->emp_id }}" required></label>
                            <label>Name <input name="name" value="{{ $s->name }}" required></label>
                            <label>Designation / Role <input name="designation" value="{{ $s->designation }}"></label>
                            <label>Department / Subject <input name="department" value="{{ $s->department }}"></label>
                            <label>Blood group <input name="blood_group" value="{{ $s->blood_group }}"></label>
                            <label>Emergency contact <input name="emergency_contact" value="{{ $s->emergency_contact }}"></label>
                            <label>Address <input name="address" value="{{ $s->address }}"></label>
                            <label>City / District <input name="city" value="{{ $s->city }}"></label>
                            <label>Pincode <input name="pincode" value="{{ $s->pincode }}"></label>
                            <label>Status
                                <select name="status">
                                    <option value="active" @selected($s->status === 'active')>active</option>
                                    <option value="inactive" @selected($s->status === 'inactive')>inactive</option>
                                </select></label>
                            <button type="submit">Save staff</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">No staff yet — import the staff Excel above.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@include('mock-tests.inline-confirm')
@endsection
