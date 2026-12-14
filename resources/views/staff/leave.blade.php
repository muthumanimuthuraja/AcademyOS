@extends('layouts.workspace')
@section('title', 'Staff Leave and Permission')
@section('content')
@include('jee.style')
<div class="jee-surface">
    <div class="jee-hero"><h1>🌴 Leave &amp; Permission</h1>
        <p>Casual, sick, earned, maternity, paternity, loss of pay, comp off leave,
           and hourly permission. Approval chain: <strong>HOD first → Owner final</strong>
           (Administrator/site admin can approve any stage). Attendance reflects only after final approval.
           @if($hodDepartment ?? false)<br>🎓 HOD view — {{ $hodDepartment }} department only.@endif</p></div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
    @php $counts = ['proofreaders' => '']; @endphp
    @include('staff.nav')

    <section aria-label="Approval queues" style="display:flex;gap:.6rem;flex-wrap:wrap">
        <div class="panel"><strong>{{ $queueCounts['pending_hod'] ?? 0 }}</strong><br>Pending HOD approval</div>
        <div class="panel"><strong>{{ $queueCounts['pending_owner'] ?? 0 }}</strong><br>Pending Owner approval</div>
    </section>
    @if($canCreate ?? true)
    <section aria-label="New request">
        <h2>New leave / permission request</h2>
        <form method="post" action="{{ route('tenant.staff.leave.store', $tenant) }}"
              style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:end">
            @csrf
            <label>Staff
                <select name="staff_member_id" required>
                    <option value="">— choose staff —</option>
                    @foreach($staff as $s)<option value="{{ $s->id }}">{{ $s->emp_id }} — {{ $s->name }}</option>@endforeach
                </select></label>
            <label>Type
                <select name="type" required>
                    @foreach($types as $type)<option value="{{ $type }}">{{ ucwords(str_replace('_',' ', $type)) }}</option>@endforeach
                </select></label>
            <label>Leave from <input type="date" name="from_date"></label>
            <label>Leave to <input type="date" name="to_date"></label>
            <label>Permission date <input type="date" name="permission_date"></label>
            <label>Permission hours <input type="number" name="permission_hours" min="0.5" max="12" step="0.5"></label>
            <label>Reason <input name="reason"></label>
            <button type="submit">Create request</button>
        </form>
        <p><small>For permission, fill permission date + hours. For leave, fill from/to dates.</small></p>
    </section>
    @endif

    <form method="get" action="{{ route('tenant.staff.leave', $tenant) }}"
          style="display:flex;gap:.4rem;flex-wrap:wrap;margin:.6rem 0">
        <select name="status" aria-label="Status">
            <option value="">All statuses</option>
            @foreach(['pending_hod'=>'Pending HOD','pending_owner'=>'Pending Owner','approved'=>'Approved','rejected'=>'Rejected'] as $status => $label)
                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="type" aria-label="Type">
            <option value="">All types</option>
            @foreach($types as $type)
                <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ ucwords(str_replace('_',' ', $type)) }}</option>
            @endforeach
        </select>
        <button type="submit">Filter</button>
    </form>

    <table>
        <thead><tr><th>Staff</th><th>Type</th><th>Dates / Hours</th><th>Reason</th><th>Status</th><th>Review</th></tr></thead>
        <tbody>
        @forelse($requests as $r)
            <tr>
                <td>{{ $r->emp_id }}<br>{{ $r->staff_name }}<br><small>{{ $r->department ?? '' }}</small></td>
                <td>{{ ucwords(str_replace('_',' ', $r->type)) }}</td>
                <td>@if($r->type === 'permission'){{ $r->permission_date }} · {{ rtrim(rtrim((string) $r->permission_hours,'0'),'.') }} hrs
                    @else{{ $r->from_date }} → {{ $r->to_date }}@endif</td>
                <td>{{ $r->reason ?: '—' }}</td>
                <td><strong>{{ ['pending'=>'Pending Owner','pending_hod'=>'Pending HOD approval','pending_owner'=>'Pending Owner approval','approved'=>'Approved','rejected'=>'Rejected'][$r->status] ?? ucfirst($r->status) }}</strong>
                    @if($r->hod_name ?? false)<br><small>HOD: {{ $r->hod_emp_id }} {{ $r->hod_name }}</small>@endif
                    @if($r->hod_review_note ?? false)<br><small>HOD note: {{ $r->hod_review_note }}</small>@endif
                    @if($r->rejected_stage ?? false)<br><small>Rejected at {{ strtoupper($r->rejected_stage) }} stage</small>@endif
                    @if($r->review_note)<br><small>{{ $r->review_note }}</small>@endif</td>
                <td>
                    @if(in_array($r->status, ['pending','pending_hod','pending_owner'], true))
                    <form method="post" action="{{ route('tenant.staff.leave.review', [$tenant, $r->id]) }}"
                          style="display:flex;gap:.3rem;flex-wrap:wrap">
                        @csrf
                        <input name="review_note" placeholder="Review note (optional)">
                        <button type="submit" name="decision" value="approved">✅ {{ $r->status === 'pending_hod' ? 'HOD approve' : 'Owner approve' }}</button>
                        <button type="submit" name="decision" value="rejected">Reject</button>
                    </form>
                    @else — @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6">No leave / permission requests match.</td></tr>
        @endforelse
        </tbody>
    </table>

    <section aria-label="Leave calendar">
        <h2>📅 Leave calendar — {{ $month }}</h2>
        <form method="get" action="{{ route('tenant.staff.leave', $tenant) }}">
            <label>Month <input type="month" name="month" value="{{ $month }}"></label>
            <button type="submit">Open month</button>
        </form>
        @forelse($calendar ?? [] as $day => $rows)
            <h3>{{ \Illuminate\Support\Carbon::parse($day)->format('D, d M Y') }}</h3>
            <ul>@foreach($rows as $r)
                <li>{{ $r->emp_id }} {{ $r->staff_name }} — {{ ucwords(str_replace('_',' ',$r->type)) }}
                    ({{ ['pending'=>'Pending Owner','pending_hod'=>'Pending HOD','pending_owner'=>'Pending Owner','approved'=>'Approved'][$r->status] ?? $r->status }})</li>
            @endforeach</ul>
        @empty<p>No approved/pending leave or permission in this month.</p>@endforelse
    </section>
</div>
@include('mock-tests.inline-confirm')
@endsection
