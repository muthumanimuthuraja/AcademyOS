@extends('layouts.workspace')
@section('title','Academic Progress')
@section('content')
<div class="workspace-hero"><h1>📈 Academic Progress</h1><p>My Results and My Attendance in one place.</p></div>
<section class="panel"><h2>My Attendance</h2>
@if($att['total'])<p><strong>{{ $att['percent'] }}%</strong> · Present {{ $att['present'] }} · Absent {{ $att['absent'] }} · Total days {{ $att['total'] }}</p>
<div style="height:14px;background:#334155;border-radius:8px;overflow:hidden"><div style="height:100%;width:{{ $att['percent'] }}%;background:#22c55e"></div></div>
<p>@foreach($att['recent'] as $a)<span title="{{ $a->attendance_date }} {{ $a->status }}">{{ $a->status==='absent'?'🔴':'🟢' }}</span>@endforeach</p>
@else<p>No attendance marked yet. Once your class attendance is entered, it will appear here.</p>@endif</section>

<section class="panel"><h2>🎯 Objective Test Portal — OT 1 to OT 16</h2>
<p>JEE / NEET objective marks. One CT after every 4 OTs.</p>
@php $done=collect($slots)->filter(fn($s)=>$s['result']); @endphp
@if($done->isNotEmpty())<div style="display:flex;align-items:flex-end;gap:6px;height:140px;overflow-x:auto;padding:8px 0">
@foreach($slots as $s)@php $r=$s['result']; $h=$r&&$r['max']?max(4,round($r['score']*110/$r['max'])):4; @endphp
<div style="text-align:center;min-width:42px"><small>{{ $r?$r['score']:'' }}</small><div title="{{ $s['label'] }}" style="height:{{ $h }}px;border-radius:6px 6px 0 0;background:{{ $s['type']==='CT'?'#f59e0b':($r?'#3b82f6':'#334155') }}"></div><small>{{ $s['label'] }}</small></div>@endforeach</div>@endif
<div style="overflow-x:auto"><table><thead><tr><th>Test</th><th>Exam</th><th>Total</th><th>Subjects</th><th>Rank</th></tr></thead><tbody>
@foreach($slots as $s)<tr><td><strong>{{ $s['label'] }}</strong></td>
@if($s['result'])<td><a href="{{ $s['result']['url'] }}">{{ $s['result']['track'] }} · {{ $s['result']['title'] }}</a></td><td>{{ $s['result']['score'] }}/{{ $s['result']['max'] }}</td><td>{{ $s['result']['subject_label'] }}</td><td>{{ $s['result']['published']?$s['result']['rank']:'After publish' }}</td>
@else<td colspan="4">Not written yet</td>@endif</tr>@endforeach
</tbody></table></div></section>

<section class="panel"><h2>✍️ Subjective Test Portal</h2>
@forelse($subjective as $m)<p><strong>{{ $m->title }}</strong> · {{ $m->subject }} — {{ $m->marks }}/{{ $m->max_marks }} @if($m->exam_date)· {{ $m->exam_date }}@endif</p>
@empty<p>No subjective test marks yet. Written/subjective marks entered by your teachers will appear here.</p>@endforelse</section>
@endsection
