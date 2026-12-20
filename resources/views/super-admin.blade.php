@extends('layouts.workspace')
@section('title','Super Admin')
@section('content')
<style>
.sa{--sa-accent:#e77e25}
.sa h1{margin-bottom:4px}.sa .sub{color:var(--muted);margin:0 0 18px}
.sa nav.chips{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 18px}
.sa nav.chips a{border:1px solid var(--line);border-radius:999px;padding:8px 14px;min-height:40px;display:inline-flex;align-items:center;color:var(--ink);font-weight:650;background:var(--panel)}
.sa nav.chips a:hover{border-color:var(--sa-accent);color:var(--sa-accent)}
.sa .nums{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,150px),1fr));gap:12px;margin-bottom:18px}
.sa .num{background:var(--panel);border:1px solid var(--line);border-top:3px solid var(--sa-accent);border-radius:14px;padding:14px}
.sa .num b{display:block;font-size:30px;line-height:1.1;letter-spacing:-.02em}
.sa .num span{color:var(--muted);font-size:.9em}
.sa section h2{margin-top:0}
.sa .badge{display:inline-block;border:1px solid var(--line);border-radius:999px;padding:1px 9px;font-size:.82em;font-weight:700;white-space:nowrap}
.sa .badge.open{border-color:#259b80;color:#259b80}.sa .badge.upcoming{border-color:var(--sa-accent);color:var(--sa-accent)}
.sa .badge.locked{color:var(--muted)}
.sa .links{display:flex;flex-wrap:wrap;gap:6px}
.sa .links a{border:1px solid var(--line);border-radius:8px;padding:5px 10px;min-height:36px;display:inline-flex;align-items:center;color:var(--ink);font-weight:600;font-size:.92em;white-space:nowrap}
.sa .links a:hover{border-color:var(--sa-accent);color:var(--sa-accent)}
.sa .grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:16px}
.sa ul.plain{list-style:none;margin:0;padding:0}.sa ul.plain li{padding:7px 0;border-bottom:1px solid var(--line)}
.sa ul.plain li:last-child{border-bottom:0}
.sa .warn{border-left:4px solid var(--sa-accent);padding:10px 14px;background:var(--panel);border-radius:0 12px 12px 0;margin-bottom:18px}
</style>
<div class="sa">
<h1>Super Admin</h1>
<p class="sub">Full control, one panel — {{ $tenant->name }}. Entry open/close and exam-day actions stay in the
<a href="{{ route('tenant.emergency.index',$tenant) }}">Emergency Panel</a> (audit-logged); everything else is one click from here.
Student login is not touched by this page.</p>

<nav class="chips" aria-label="Super Admin sections">
<a href="#overview">Overview</a><a href="#exams">Exam control</a><a href="#faculty">Faculty</a>
<a href="#people">Students &amp; staff</a><a href="#results">Results</a><a href="#system">All admin pages</a>
</nav>

<div class="nums" id="overview">
<div class="num"><b>{{ $d['counts']['open'] }}</b><span>exams entry open</span></div>
<div class="num"><b>{{ $d['counts']['upcoming'] }}</b><span>exams upcoming</span></div>
<div class="num"><b>{{ $d['counts']['locked'] }}</b><span>exams locked</span></div>
<div class="num"><b>{{ $d['today']['in_progress'] }}</b><span>writing now (today)</span></div>
<div class="num"><b>{{ $d['today']['submitted'] }}</b><span>submitted today</span></div>
<div class="num"><b>{{ $d['students'] }}</b><span>students in batches</span></div>
<div class="num"><b>{{ $d['faculty']['active'] }}/{{ $d['faculty']['total'] }}</b><span>faculty accounts active</span></div>
<div class="num"><b>{{ $d['staff']['active'] }}/{{ $d['staff']['total'] }}</b><span>staff active</span></div>
</div>

@if($d['next'])
<section><h2>Next exams</h2>
<div class="table"><table><thead><tr><th>Exam</th><th>When</th><th>Entry</th><th>Who can enter</th><th>Results</th><th>Control</th></tr></thead><tbody>
@foreach($d['next'] as $e)
<tr><td><strong>{{ $e['title'] }}</strong></td><td>{{ $e['exam_label'] }}</td>
<td><span class="badge upcoming">Upcoming</span>@if($e['entry_closed']) <span class="badge locked">entry locked</span>@endif</td>
<td>@if($e['roll_rules'])Only rolls {{ implode(', ', $e['roll_rules']['rolls'] ?? []) }}@elseif($e['batch_rules']){{ implode(', ', $e['batch_rules']) }}@else All candidate batches @endif</td>
<td>{{ $e['result_mode'] === 'immediate' ? 'Immediate' : 'Post later' }}@if($e['result_publish_at']) · {{ $e['result_publish_at'] }}@endif</td>
<td><div class="links"><a href="{{ route('tenant.emergency.index',[$tenant,'track'=>$e['track']]) }}">Entry control</a>
<a href="{{ route('tenant.'.$e['track'].'.questions.edit',[$tenant,'mock',$e['id'],1]) }}">Questions</a></div></td></tr>
@endforeach
</tbody></table></div></section>
@endif

<section id="exams"><h2>Exam control</h2>
<p class="muted">Open/close entry, batch or roll restriction, extra time, reopen, pause — in the
<a href="{{ route('tenant.emergency.index',$tenant) }}">Emergency Panel</a>, so rules are never cleared by accident here.</p>
@foreach(['jee'=>'JEE','neet'=>'NEET'] as $track=>$label)
<h3>{{ $label }} ({{ count($d['exams'][$track]) }})</h3>
<div class="table"><table><thead><tr><th>Exam</th><th>Entry</th><th>Schedule</th><th>Restriction</th><th>Results</th><th>Candidates</th><th>Attempts / submitted</th><th>Actions</th></tr></thead><tbody>
@foreach($d['exams'][$track] as $e)
<tr><td><strong>{{ $e['title'] }}</strong><br><small>{{ $e['questions'] }} questions</small></td>
<td><span class="badge {{ $e['bucket'] }}">{{ ucfirst($e['bucket']) }}</span>@if($e['bucket']==='upcoming' && $e['entry_closed'])<br><small>entry locked</small>@endif</td>
<td>{{ $e['exam_label'] ?? '—' }}</td>
<td>@if($e['roll_rules'])Rolls {{ implode(', ', $e['roll_rules']['rolls'] ?? []) }} only @elseif($e['batch_rules']){{ implode(', ', $e['batch_rules']) }}@else — @endif</td>
<td>{{ $e['result_posted'] ? 'Posted' : 'Not posted' }}<br><small>{{ $e['result_mode'] === 'immediate' ? 'Immediate' : 'Post later' }}@if($e['result_publish_at']) · {{ $e['result_publish_at'] }}@endif</small></td>
<td>{{ $e['candidates'] }}</td><td>{{ $e['attempts'] }} / {{ $e['submitted'] }}</td>
<td><div class="links">
<a href="{{ route('tenant.emergency.index',[$tenant,'track'=>$track]) }}">Entry</a>
<a href="{{ route('tenant.'.$track.'.questions.edit',[$tenant,'mock',$e['id'],1]) }}">Questions</a>
<a href="{{ route('tenant.'.$track.'.exam.live',[$tenant,$e['id']]) }}">Live</a>
<a href="{{ route('tenant.'.$track.'.exam.results',[$tenant,$e['id']]) }}">Results</a>
<a href="{{ route('tenant.'.$track.'.exam.report.pdf',[$tenant,$e['id']]) }}">A4 report</a>
</div></td></tr>
@endforeach
</tbody></table></div>
@endforeach
<div class="links" style="margin-top:14px">
<a href="{{ route('tenant.jee.index',$tenant) }}">JEE mocks admin</a>
<a href="{{ route('tenant.neet.index',$tenant) }}">NEET mocks admin</a>
<a href="{{ route('tenant.exams.index',$tenant) }}">Exam intelligence</a>
<a href="{{ route('tenant.exam-registrations.index',$tenant) }}">Exam registrations</a>
</div></section>

<div class="grid2">
<section id="faculty"><h2>Faculty control</h2>
<ul class="plain">
<li><strong>{{ $d['faculty']['active'] }}</strong> of {{ $d['faculty']['total'] }} faculty/demo accounts active</li>
<li><strong>{{ count($d['staff']['proofreaders']) }}</strong> staff proofreaders
@if($d['staff']['proofreaders'])<br><small>{{ implode(', ', array_column($d['staff']['proofreaders'],'name')) }}</small>@endif</li>
<li>Proofread done marks: <strong>{{ $d['faculty']['proofread_done'] }}</strong>
by {{ $d['faculty']['proofread_faculty'] }} faculty across {{ $d['faculty']['proofread_exams'] }} exams</li>
<li>Open question error reports: <strong>{{ $d['faculty']['open_errors'] }}</strong></li>
</ul>
<div class="links" style="margin-top:12px">
<a href="{{ route('tenant.faculty-reviewers.index',$tenant) }}">Faculty accounts</a>
<a href="{{ route('tenant.question-errors.index',$tenant) }}">Proofread progress &amp; errors</a>
<a href="{{ route('tenant.password-manager.index',$tenant) }}">Password Manager</a>
<a href="{{ route('tenant.faculty-work.index',$tenant) }}">Faculty work log</a>
</div></section>

<section id="people"><h2>Students &amp; staff</h2>
<ul class="plain">
@foreach($d['batches'] as $b)<li>{{ $b['name'] }} — <strong>{{ $b['students'] }}</strong> students</li>@endforeach
<li>Staff: <strong>{{ $d['staff']['active'] }}</strong> active of {{ $d['staff']['total'] }};
pending leave/permission: <strong>{{ $d['staff']['pending_leave'] }}</strong></li>
</ul>
<div class="links" style="margin-top:12px">
<a href="{{ route('tenant.records.index',$tenant) }}">Student records</a>
<a href="{{ route('tenant.records.import',$tenant) }}">Student import</a>
<a href="{{ route('tenant.password-manager.index',$tenant) }}">Logins &amp; passwords</a>
<a href="{{ route('tenant.staff.index',$tenant) }}">Staff Management</a>
<a href="{{ route('tenant.staff.attendance',$tenant) }}">Attendance</a>
<a href="{{ route('tenant.staff.leave',$tenant) }}">Leave</a>
<a href="{{ route('tenant.staff.work-reports',$tenant) }}">Work reports</a>
<a href="{{ route('tenant.schedule.index',$tenant) }}">Daily Schedule</a>
<a href="{{ route('tenant.schedule.yearly',$tenant) }}">Yearly timetable</a>
<a href="{{ route('tenant.staff-operations.index',$tenant) }}">Staff operations</a>
</div></section>
</div>

<section id="results"><h2>Results &amp; certificates</h2>
<p>Results posted/visible: <strong>{{ $d['results_posted'] }}</strong> exams.
Pending publish: <strong>{{ count($d['pending_results']) }}</strong>.</p>
@if($d['pending_results'])
<ul class="plain">
@foreach($d['pending_results'] as $e)
<li><strong>{{ $e['title'] }}</strong> — {{ $e['submitted'] }} submitted,
{{ $e['result_mode'] === 'immediate' ? 'immediate' : 'post later' }}@if($e['result_publish_at']), publish {{ $e['result_publish_at'] }}@endif
· <a href="{{ route('tenant.'.$e['track'].'.exam.results',[$tenant,$e['id']]) }}">open results</a></li>
@endforeach
</ul>
@endif
<div class="links" style="margin-top:12px">
<a href="{{ route('tenant.exam-results.index',$tenant) }}">Exam results</a>
<a href="{{ route('tenant.certificates.index',$tenant) }}">Certificates</a>
<a href="{{ route('tenant.reports.index',$tenant) }}">Reports</a>
</div></section>

<section id="system"><h2>All admin pages</h2>
<div class="links">
<a href="{{ route('tenant.dashboard',$tenant) }}">Overview</a>
<a href="{{ route('tenant.emergency.index',$tenant) }}">Emergency Panel</a>
<a href="{{ route('tenant.jee.index',$tenant) }}">JEE mocks</a>
<a href="{{ route('tenant.neet.index',$tenant) }}">NEET mocks</a>
<a href="{{ route('tenant.jee.questions.index',$tenant) }}">JEE question editor</a>
<a href="{{ route('tenant.neet.questions.index',$tenant) }}">NEET question editor</a>
<a href="{{ route('tenant.exams.index',$tenant) }}">Exam intelligence</a>
<a href="{{ route('tenant.exam-registrations.index',$tenant) }}">Exam registrations</a>
<a href="{{ route('tenant.exam-results.index',$tenant) }}">Exam results</a>
<a href="{{ route('tenant.certificates.index',$tenant) }}">Certificates</a>
<a href="{{ route('tenant.reports.index',$tenant) }}">Reports</a>
<a href="{{ route('tenant.records.index',$tenant) }}">Student records</a>
<a href="{{ route('tenant.records.import',$tenant) }}">Student import</a>
<a href="{{ route('tenant.password-manager.index',$tenant) }}">Password Manager</a>
<a href="{{ route('tenant.faculty-reviewers.index',$tenant) }}">Faculty accounts</a>
<a href="{{ route('tenant.question-errors.index',$tenant) }}">Question errors</a>
<a href="{{ route('tenant.staff.index',$tenant) }}">Staff Management</a>
<a href="{{ route('tenant.staff.attendance',$tenant) }}">Staff attendance</a>
<a href="{{ route('tenant.staff.leave',$tenant) }}">Staff leave</a>
<a href="{{ route('tenant.staff.work-reports',$tenant) }}">Work reports</a>
<a href="{{ route('tenant.schedule.index',$tenant) }}">Daily Schedule</a>
<a href="{{ route('tenant.schedule.yearly',$tenant) }}">Yearly timetable</a>
<a href="{{ route('tenant.faculty-work.index',$tenant) }}">Faculty work log</a>
<a href="{{ route('tenant.staff-operations.index',$tenant) }}">Staff operations</a>
<a href="{{ route('tenant.team.index',$tenant) }}">Team channels</a>
<a href="{{ route('tenant.system-health.index',$tenant) }}">System health</a>
<a href="{{ route('dashboard') }}">Institutions</a>
</div>
@if($d['audit'])
<h3>Recent emergency actions (audit)</h3>
<ul class="plain">
@foreach($d['audit'] as $a)
<li><strong>{{ str_replace('_',' ',$a['action']) }}</strong> · {{ $a['at'] }} IST
@if(!empty($a['details']['title'])) · {{ $a['details']['title'] }}@endif
@if(!empty($a['details']['track'])) · {{ strtoupper($a['details']['track']) }}@endif</li>
@endforeach
</ul>
@endif
</section>
</div>
@endsection
