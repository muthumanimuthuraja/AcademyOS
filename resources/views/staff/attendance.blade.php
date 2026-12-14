@extends('layouts.workspace')
@section('title', 'Staff Attendance')
@section('content')
@include('jee.style')
<div class="jee-surface">
    <div class="jee-hero"><h1>🗓 Staff Attendance</h1>
        <p>Mark present / absent / late / half day / leave / permission / weekly off / holiday for every staff member.</p></div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
    @php $counts = ['proofreaders' => '']; @endphp
    @include('staff.nav')

    <form method="get" action="{{ route('tenant.staff.attendance', $tenant) }}"
          style="display:flex;gap:.4rem;flex-wrap:wrap;margin:.6rem 0">
        <label>Date <input type="date" name="date" value="{{ $date }}"></label>
        <label>Summary month <input type="month" name="month" value="{{ $month }}"></label>
        <button type="submit">Open</button>
    </form>
    @if($hodDepartment ?? false)<p>🎓 HOD view — {{ $hodDepartment }} department only (view only).</p>@endif
    @if($canEdit ?? true)
    <form method="post" action="{{ route('tenant.staff.attendance.all-present', $tenant) }}"
          data-inline-confirm="Mark ALL active staff present on {{ $date }}?">
        @csrf <input type="hidden" name="date" value="{{ $date }}">
        <button type="submit">✅ Mark all present ({{ $date }})</button>
    </form>
    @endif

    <form method="post" action="{{ route('tenant.staff.attendance.save', $tenant) }}">
        @csrf <input type="hidden" name="date" value="{{ $date }}">
        <table>
            <thead><tr><th>Emp. ID</th><th>Name</th><th>Status</th><th>Check in</th><th>Check out</th><th>Note</th></tr></thead>
            <tbody>
            @forelse($staff as $s)
                @php $mark = $marks[$s->id] ?? null; @endphp
                <tr>
                    <td>{{ $s->emp_id }}</td>
                    <td>{{ $s->name }}<br><small>{{ $s->department ?: '' }}</small></td>
                    <td><select @disabled(!($canEdit ?? true)) name="attendance[{{ $s->id }}][status]" aria-label="Status for {{ $s->name }}">
                        <option value="">— not marked —</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status }}" @selected(($mark->status ?? '') === $status)>{{ ucwords(str_replace('_',' ', $status)) }}</option>
                        @endforeach
                    </select></td>
                    <td><input type="time" @disabled(!($canEdit ?? true)) name="attendance[{{ $s->id }}][check_in]" value="{{ $mark && $mark->check_in ? substr($mark->check_in,0,5) : '' }}"></td>
                    <td><input type="time" @disabled(!($canEdit ?? true)) name="attendance[{{ $s->id }}][check_out]" value="{{ $mark && $mark->check_out ? substr($mark->check_out,0,5) : '' }}"></td>
                    <td><input @disabled(!($canEdit ?? true)) name="attendance[{{ $s->id }}][note]" value="{{ $mark->note ?? '' }}"></td>
                </tr>
            @empty
                <tr><td colspan="6">No active staff — import staff first.</td></tr>
            @endforelse
            </tbody>
        </table>
        @if($canEdit ?? true)<button type="submit">Save attendance</button>@endif
    </form>

    <section aria-label="Monthly summary">
        <h2>Monthly summary — {{ $month }}</h2>
        <table>
            <thead><tr><th>Emp. ID</th><th>Name</th>
                @foreach($statuses as $status)<th>{{ ucwords(str_replace('_',' ', $status)) }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse($staff as $s)
                <tr><td>{{ $s->emp_id }}</td><td>{{ $s->name }}</td>
                    @foreach($statuses as $status)<td>{{ $summary[$s->id][$status] ?? 0 }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ 2 + count($statuses) }}">No active staff.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</div>
@include('mock-tests.inline-confirm')
@endsection
