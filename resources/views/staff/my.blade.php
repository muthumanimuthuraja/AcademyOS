@extends('layouts.workspace')
@section('title', 'My Staff')
@section('content')
@include('jee.style')
<div class="jee-surface">
    <div class="jee-hero"><h1>🙋 My Staff — {{ $staff->name }}</h1>
        <p>{{ $staff->emp_id }} · {{ $staff->designation ?: 'Staff' }} · {{ $staff->department ?: '' }}
           @if($staff->is_proofreader) · ✅ Proofreader @endif
           @if($staff->is_schedule_creator) · 🗓 Schedule Creator @endif
           @if($staff->is_owner ?? false) · 👑 Owner @endif
           @if($staff->is_administrator ?? false) · 🛡 Administrator (all powers) @endif
           @if($staff->is_hod ?? false) · 🎓 HOD — {{ $staff->hod_department ?: $staff->department }} @endif</p></div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
    <section aria-label="Question Paper Editor"><h2>✎ Question Paper Editor</h2>
        <p>Exam select pannunga (JEE / NEET / Prime Foundation) → question edit → Save rectified.</p>
        <a class="button" href="{{ route('tenant.question-editor.index', $tenant) }}">✎ Open Question Paper Editor</a></section>
    @unless($todayReport)
        <section class="error" role="alert"><strong>⏰ Reminder:</strong> today's Work Done Report is not submitted yet. Please fill it below.</section>
    @endunless

    <section aria-label="Today" style="display:flex;gap:.6rem;flex-wrap:wrap">
        <div class="panel"><strong>{{ $attendance ? ucwords(str_replace('_',' ',$attendance->status)) : 'Not marked' }}</strong><br>Today attendance
            @if($attendance && $attendance->check_in)<br><small>In {{ substr($attendance->check_in,0,5) }}@if($attendance->check_out) · Out {{ substr($attendance->check_out,0,5) }}@endif</small>@endif
            <form method="post" action="{{ route('tenant.my-staff.attendance', $tenant) }}">@csrf
                <button name="action" value="check_in">✅ Check in</button>
                <button name="action" value="check_out">🏁 Check out</button></form></div>
        <div class="panel"><strong>{{ $proofreadCounts['total'] }}</strong><br>Questions proofread ({{ $date }})
            @foreach($proofreadCounts['by_exam'] as $line)<br><small>{{ $line }}</small>@endforeach</div>
        <div class="panel"><strong>{{ $requests->whereIn('status',['pending','pending_hod','pending_owner'])->count() }}</strong><br>My pending requests</div>
        <div class="panel"><a class="button" href="{{ route('tenant.schedule.index', $tenant) }}">🗓 Today's schedule</a>
            @if($schedule)<br><small>{{ $schedule->title }} published</small>@else<br><small>Not published yet</small>@endif</div>
    </section>

    @if(!empty($notifications) && $notifications->count())
    <section aria-label="Inbox"><h2>📥 Inbox ({{ $notifications->whereNull('read_at')->count() }} unread)</h2>
        <ul>@foreach($notifications as $n)
            <li>@unless($n->read_at)<strong>●</strong> @endunless{{ $n->title }}
                @if($n->body)<br><small>{{ $n->body }}</small>@endif
                <br><small>{{ $n->created_at }}</small></li>
        @endforeach</ul>
        <form method="post" action="{{ route('tenant.my-staff.notifications.read', $tenant) }}">
            @csrf <button type="submit">Mark inbox read</button></form>
    </section>
    @endif

    @if(!empty($dashboard))
    <section aria-label="Role dashboard">
        <h2>@if($staff->is_owner ?? false)👑 Owner dashboard — all reports
            @elseif($staff->is_administrator ?? false)🛡 Administrator dashboard — all reports
            @else🎓 HOD dashboard — {{ $dashboard['department'] }} @endif</h2>
        <div style="display:flex;gap:.6rem;flex-wrap:wrap">
            <div class="panel"><strong>{{ $dashboard['submitted']->count() }} / {{ $dashboard['staff']->count() }}</strong><br>Work reports today</div>
            <div class="panel"><strong>{{ $dashboard['missing']->count() }}</strong><br>Reports missing today</div>
            <div class="panel"><strong>{{ $dashboard['present'] }}</strong><br>Present today</div>
            <div class="panel"><strong>{{ $dashboard['on_leave'] }}</strong><br>On leave / permission today</div>
            <div class="panel"><strong>{{ $dashboard['pending_hod']->count() }}</strong><br>Pending HOD approval</div>
            <div class="panel"><strong>{{ $dashboard['pending_owner']->count() }}</strong><br>Pending Owner approval</div>
        </div>
        <p><a class="button" href="{{ route('tenant.staff.work-reports', $tenant) }}">📝 All work reports</a>
           <a class="button" href="{{ route('tenant.staff.attendance', $tenant) }}">🗓 Attendance</a>
           <a class="button" href="{{ route('tenant.staff.leave', $tenant) }}">🌴 Leave approvals</a>
           @if($actor['full'] ?? false)<a class="button" href="{{ route('tenant.staff.index', $tenant) }}">👥 Staff directory &amp; roles</a>@endif
           <a class="button" href="{{ route('tenant.schedule.index', $tenant) }}">🗓 Daily Schedule</a></p>
        <h3>✅ Submitted today ({{ $dashboard['submitted']->count() }})</h3>
        <ul>@forelse($dashboard['submitted'] as $s)
            <li>{{ $s->emp_id }} — {{ $s->name }}: {{ \Illuminate\Support\Str::limit($dashboard['reports'][$s->id]->work_done, 100) }}</li>
        @empty<li>None yet.</li>@endforelse</ul>
        <h3>⏳ Missing today ({{ $dashboard['missing']->count() }})</h3>
        <ul>@forelse($dashboard['missing'] as $s)
            <li>{{ $s->emp_id }} — {{ $s->name }} <small>{{ $s->department }}</small></li>
        @empty<li>Everyone submitted 🎉</li>@endforelse</ul>
        @if($dashboard['pending_hod']->count() || $dashboard['pending_owner']->count())
        <h3>🌴 Approval queue</h3>
        <ul>
            @foreach($dashboard['pending_hod'] as $r)<li>Pending HOD: {{ $r->emp_id }} {{ $r->staff_name }} — {{ ucwords(str_replace('_',' ',$r->type)) }}</li>@endforeach
            @foreach($dashboard['pending_owner'] as $r)<li>Pending Owner: {{ $r->emp_id }} {{ $r->staff_name }} — {{ ucwords(str_replace('_',' ',$r->type)) }}</li>@endforeach
        </ul>
        @endif
        @if($dashboard['approved_by_type'])
        <p><small>Approved leave summary:
            @foreach($dashboard['approved_by_type'] as $type => $count){{ ucwords(str_replace('_',' ',$type)) }}: {{ $count }}@if(!$loop->last) · @endif @endforeach</small></p>
        @endif
    </section>
    @endif

    @if($ownClasses)
    <section aria-label="My classes today"><h2>⭐ My classes today</h2>
        <ul>@foreach($ownClasses as $c)<li><strong>{{ $c['section'] }}</strong> · {{ $c['row'] }} · {{ $c['column'] }} — {{ $c['text'] }}</li>@endforeach</ul>
    </section>
    @endif

    <section aria-label="Work done report">
        <h2>📝 Daily Work Done Report</h2>
        <form method="get" action="{{ route('tenant.my-staff.index', $tenant) }}">
            <label>Report date <input type="date" name="date" value="{{ $date }}"></label>
            <button type="submit">Open date</button>
        </form>
        <form method="post" action="{{ route('tenant.my-staff.work-report', $tenant) }}">
            @csrf <input type="hidden" name="report_date" value="{{ $date }}">
            <label>Work done today *<textarea name="work_done" rows="4" required>{{ $report->work_done ?? '' }}</textarea></label>
            <label>Classes taken (count) <input type="number" name="classes_count" min="0" max="50" value="{{ $report->classes_count ?? '' }}"></label>
            <label>Class topics <textarea name="class_topics" rows="2">{{ $report->class_topics ?? '' }}</textarea></label>
            <label>Students handled (count) <input type="number" name="students_handled" min="0" value="{{ $report->students_handled ?? '' }}"></label>
            <label>Proofreading exam <input name="proofreading_exam" value="{{ $report->proofreading_exam ?? '' }}" placeholder="e.g. NEET GT-11"></label>
            <label>Proofreading questions done <input type="number" name="proofreading_questions" min="0" value="{{ $report->proofreading_questions ?? '' }}"></label>
            <label>Other work <textarea name="other_work" rows="2">{{ $report->other_work ?? '' }}</textarea></label>
            <label>Tomorrow plan <textarea name="tomorrow_plan" rows="2">{{ $report->tomorrow_plan ?? '' }}</textarea></label>
            <label>Issues / support needed <textarea name="issues" rows="2">{{ $report->issues ?? '' }}</textarea></label>
            <button type="submit">{{ $report ? 'Update report' : 'Submit report' }}</button>
            @if($report)<small>Submitted {{ $report->submitted_at }} · Updated {{ $report->updated_at }}</small>@endif
        </form>
        @if($recentReports->count())
        <h3>Recent reports</h3><ul>
            @foreach($recentReports as $r)<li><a href="{{ route('tenant.my-staff.index', [$tenant,'date'=>$r->report_date]) }}">{{ $r->report_date }}</a> — {{ \Illuminate\Support\Str::limit($r->work_done, 80) }}</li>@endforeach
        </ul>@endif
    </section>

    <section aria-label="Leave and permission">
        <h2>🌴 Apply leave / permission</h2>
        <p><small>Approved this year:
            @foreach($leaveSummary as $type => $days) {{ ucwords(str_replace('_',' ',$type)) }}: {{ rtrim(rtrim((string)$days,'0'),'.') }}{{ $type === 'permission' ? ' hrs' : ' day(s)' }}@if(!$loop->last) · @endif @endforeach</small></p>
        <form method="post" action="{{ route('tenant.my-staff.leave', $tenant) }}"
              style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:end">
            @csrf
            <label>Type <select name="type" required>
                @foreach($types as $type)<option value="{{ $type }}">{{ ucwords(str_replace('_',' ', $type)) }}</option>@endforeach
            </select></label>
            <label>Leave from <input type="date" name="from_date"></label>
            <label>Leave to <input type="date" name="to_date"></label>
            <label>Permission date <input type="date" name="permission_date"></label>
            <label>Permission hours <input type="number" name="permission_hours" min="0.5" max="12" step="0.5"></label>
            <label>Reason <input name="reason"></label>
            <button type="submit">Apply</button>
        </form>
        <table><thead><tr><th>Type</th><th>Dates / Hours</th><th>Reason</th><th>Status</th></tr></thead><tbody>
        @forelse($requests as $r)
            <tr><td>{{ ucwords(str_replace('_',' ',$r->type)) }}</td>
                <td>@if($r->type === 'permission'){{ $r->permission_date }} · {{ rtrim(rtrim((string)$r->permission_hours,'0'),'.') }} hrs @else{{ $r->from_date }} → {{ $r->to_date }}@endif</td>
                <td>{{ $r->reason ?: '—' }}</td>
                <td><strong>{{ ['pending'=>'Pending Owner','pending_hod'=>'Pending HOD approval','pending_owner'=>'Pending Owner approval','approved'=>'Approved','rejected'=>'Rejected'][$r->status] ?? ucfirst($r->status) }}</strong>
                    @if($r->rejected_stage ?? false)<br><small>Rejected at {{ strtoupper($r->rejected_stage) }} stage</small>@endif
                    @if($r->hod_review_note ?? false)<br><small>HOD: {{ $r->hod_review_note }}</small>@endif
                    @if($r->review_note)<br><small>{{ $r->review_note }}</small>@endif</td></tr>
        @empty<tr><td colspan="4">No requests yet.</td></tr>@endforelse
        </tbody></table>
    </section>
</div>
@endsection
