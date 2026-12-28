@include('exams.partials.gr11-analytics')
<div class="workspace-hero"><h1>📈 Academic Progress</h1><p>My Results and My Attendance in one place.</p></div>
<section class="panel"><h2>My Attendance</h2>
@if($att['total'])<p><strong>{{ $att['percent'] }}%</strong> · Present {{ $att['present'] }} · Absent {{ $att['absent'] }} · Total days {{ $att['total'] }}</p>
<div class="g11-track" style="height:14px;border-radius:9px"><div class="g11-fill" style="height:100%;width:{{ $att['percent'] }}%;background:linear-gradient(90deg,hsl(155 85% 46%/.85),hsl(155 72% 26%/.80))"></div></div>
<p>@foreach($att['recent'] as $a)<span title="{{ $a->attendance_date }} {{ $a->status }}">{{ $a->status==='absent'?'🔴':'🟢' }}</span>@endforeach</p>
@else<p>No attendance marked yet. Once your class attendance is entered, it will appear here.</p>@endif</section>

<section class="panel"><h2>🎯 Website Objective Exams — separate</h2>
<p>Indha website-la ezhudhina exam marks. Mela irukura Grade 11 Excel analytics-oda mix pannala.</p>
@php $done=collect($slots)->filter(fn($s)=>$s['result']); @endphp
@if($done->isNotEmpty())<div class="g11-bars" style="height:150px">
@foreach($slots as $s)@php $r=$s['result']; $h=$r&&$r['max']?max(4,round($r['score']*110/$r['max'])):4; @endphp
<div style="text-align:center;min-width:42px"><small>{{ $r?$r['score']:'' }}</small><div title="{{ $s['label'] }}" style="height:{{ $h }}px;border-radius:6px 6px 0 0;background:{{ $s['type']==='CT'?'linear-gradient(180deg,hsl(29 85% 46%/.78),hsl(29 72% 20%/.72))':($r?'linear-gradient(180deg,hsl(209 85% 46%/.78),hsl(209 72% 20%/.72))':'linear-gradient(180deg,rgba(255,255,255,.20),rgba(255,255,255,.06))') }};border:1px solid rgba(255,255,255,.35);box-shadow:inset 0 1px 0 rgba(255,255,255,.55);backdrop-filter:blur(10px) saturate(170%)"></div><small>{{ $s['label'] }}</small></div>@endforeach</div>@endif
<div style="overflow-x:auto"><table><thead><tr><th>Test</th><th>Exam</th><th>Total</th><th>Subjects</th><th>Rank</th></tr></thead><tbody>
@foreach($slots as $s)<tr><td><strong>{{ $s['label'] }}</strong></td>
@if($s['result'])<td><a href="{{ $s['result']['url'] }}">{{ $s['result']['track'] }} · {{ $s['result']['title'] }}</a></td><td>{{ $s['result']['score'] }}/{{ $s['result']['max'] }}</td><td>{{ $s['result']['subject_label'] }}</td><td>{{ $s['result']['published']?$s['result']['rank']:'After publish' }}</td>
@else<td colspan="4">Not written yet</td>@endif</tr>@endforeach
</tbody></table></div></section>

<section class="panel"><h2>✍️ Entered Subjective Marks — separate</h2>
<p>Physics · Chemistry · Biology / Computer Science · Mathematics · English · Physical Education (optional subjects included).</p>
@foreach($subjectiveExams as $exam)<h3>{{ $exam['label'] }} @if($exam['percent']!==null)— entered subjects {{ $exam['percent'] }}%@endif </h3>
@if($exam['rows'])<div style="overflow-x:auto"><table><thead><tr><th>Subject</th><th>Marks</th><th>%</th><th>Date</th></tr></thead><tbody>
@foreach($exam['rows'] as $m)<tr><td>{{ $m->subject }}</td><td>{{ $m->marks }}/{{ $m->max_marks }}</td><td>{{ round($m->marks*100/max(1,$m->max_marks),1) }}%</td><td>{{ $m->exam_date }}</td></tr>@endforeach
</tbody></table></div>@else <p>Not entered yet.</p>@endif
@endforeach</section>

<section class="panel"><h2>🌟 Separate Records</h2><p>Objective, subjective, attendance, discipline thani thaniya. Ellathayum serthu oru invented overall % podala.</p>
<div class="g11-bars" style="height:180px;gap:14px">
@foreach($overall as $o)<div style="text-align:center;min-width:86px"><strong>{{ $o['percent']!==null?$o['percent'].'%':'—' }}</strong>
<div style="height:{{ $o['percent']!==null?max(6,round($o['percent']*1.2)):6 }}px;border-radius:8px 8px 0 0;background:{{ $o['percent']!==null?$o['color']:'linear-gradient(180deg,rgba(255,255,255,.20),rgba(255,255,255,.06))' }};opacity:.88;border:1px solid rgba(255,255,255,.35);box-shadow:inset 0 1px 0 rgba(255,255,255,.55);backdrop-filter:blur(10px) saturate(170%)"></div>
<small>{{ $o['label'] }}</small></div>@endforeach</div>
<p>Discipline comes from faculty feedback. Empty bars fill as marks, attendance and feedback are entered.</p></section>

<section class="panel"><h2>💬 Faculty Feedback & Parent Suggestions</h2>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@forelse($feedback as $f)<p><strong>{{ $f->kind==='faculty'?'👩‍🏫 Faculty':'👨‍👩‍👧 Parent' }}</strong>
@if($f->author_name)· {{ $f->author_name }}@endif
@if($f->discipline_score!==null)· Discipline {{ $f->discipline_score }}/100 @endif <br>{{ $f->message }}</p>
@empty<p>No feedback yet.</p>@endforelse
<h3>Parent suggestion</h3>
<form method="post" action="{{ route('student.parent-suggestion') }}">@csrf
<label>Parent name<input name="parent_name" required maxlength="100"></label>
<label>Suggestion<textarea name="message" required maxlength="2000" rows="3"></textarea></label>
<button>Send suggestion</button></form></section>
