<!DOCTYPE html><html><head><meta charset="utf-8"><style>
@page{margin:24px 26px 34px}body{font-family:'DejaVu Sans',sans-serif;color:#172554;font-size:10px}
h1{margin:0;color:#fff;font-size:22px}h2{font-size:12px;margin:0 0 5px;color:#1e3a8a}h3{font-size:10px;margin:0 0 4px}
.hero{background:#1e3a8a;color:#dbeafe;border-radius:10px;padding:11px 14px}.hero p{margin:3px 0}
.hero-table{width:100%;border-collapse:collapse}.hero-table td{vertical-align:middle}
.logo-cell{width:332px;text-align:right}
.logo-box{background:#ffffff;border-radius:12px;padding:7px 10px;text-align:center}
.logo-box img{width:300px;height:auto}
.kpis{width:100%;border-collapse:separate;border-spacing:5px;margin:6px -5px}.kpis td{background:#eef2ff;border:1px solid #c7d2fe;border-radius:8px;padding:7px;text-align:center}
.kpis small{display:block;color:#4338ca;text-transform:uppercase;font-size:7.5px}.kpis b{font-size:16px}
.grid{width:100%;border-collapse:separate;border-spacing:6px;margin:0 -6px}.grid>tbody>tr>td{vertical-align:top;background:#f8fafc;border:1px solid #dbeafe;border-radius:8px;padding:8px}
.bar{height:8px;background:#e2e8f0;border-radius:8px}.bar i{display:block;height:8px;background:#0f766e;border-radius:8px}
table.data{width:100%;border-collapse:collapse;margin-top:6px}table.data th{background:#172554;color:#fff;padding:4px 3px;font-size:7.6px;text-align:left}
table.data td{border-bottom:1px solid #dbeafe;padding:3.5px 3px;font-size:8.2px}tr:nth-child(even) td{background:#f8fafc}
.badge{font-weight:bold}.fin{color:#166534}.prog{color:#92400e}.abs{color:#991b1b}.small{font-size:8px;color:#475569}
.footer{position:fixed;bottom:-20px;left:0;right:0;color:#64748b;font-size:8px}.page:after{content:counter(page)}
.section{margin-top:10px}.avoid{page-break-inside:avoid}
.rank-section{page-break-before:always;margin-top:0}
</style></head><body>
<div class="footer">Simplify Connect · {{ strtoupper($track) }} Exam Report · Generated {{ $generated }} · Page <span class="page"></span></div>
<div class="hero"><table class="hero-table"><tr>
<td><small>SIMPLIFY CONNECT · {{ strtoupper($track) }} EXAM REPORT</small><h1>{{ $exam->title }}</h1>
<p>Class {{ $exam->grade }} · Exam date {{ $exam_date ? \Illuminate\Support\Carbon::parse($exam_date)->format('d-m-Y') : '—' }} · Max {{ $kpi['max'] }} marks · Generated {{ $generated }}</p></td>
<td class="logo-cell">@include('mock-tests.partials.report-logo')</td>
</tr></table></div>
<table class="kpis"><tr>
@foreach(['Candidates'=>$kpi['candidates'],'Submitted'=>$kpi['finished'],'In progress'=>$kpi['in_progress'],'Absent'=>$kpi['absent'],'Attendance'=>$kpi['attendance'].'%','Average'=>$kpi['average']??'—','Median'=>$kpi['median']??'—','Highest'=>$kpi['highest']??'—','Lowest'=>$kpi['lowest']??'—','Avg time'=>\App\Services\MockTotalResults::duration($kpi['avg_time'])] as $l=>$v)
<td><small>{{ $l }}</small><b>{{ $v }}</b></td>@endforeach</tr></table>

<table class="grid"><tr>
<td width="24%"><h2>🏆 Top 5</h2>@forelse($top5 as $i=>$r)<p><b>{{ $i+1 }}. {{ $r['name'] }}</b> ({{ $r['roll'] }})<br>{{ $r['score'] }}/{{ $r['max'] }} ({{ $r['percent'] }}%)</p>@empty<p>No submissions yet.</p>@endforelse</td>
<td width="34%"><h2>📚 Subject analytics</h2>
@foreach($subjects as $name=>$s)@php $tot=max(1,$s['correct']+$s['wrong']+$s['omitted']); @endphp
<p><b>{{ $name }}</b> avg {{ $s['avg']??'—' }}/{{ $s['max'] }} ({{ $s['avg_percent']??'—' }}%)<br>
<span class="small">Correct {{ $s['correct'] }} ({{ round(100*$s['correct']/$tot,1) }}%) · Wrong {{ $s['wrong'] }} ({{ round(100*$s['wrong']/$tot,1) }}%) · Omitted {{ $s['omitted'] }} ({{ round(100*$s['omitted']/$tot,1) }}%)</span></p>@endforeach
@if($strongest)<p>💪 Strongest <b>{{ $strongest }}</b> · 🌱 Weakest <b>{{ $weakest }}</b></p>@endif </td>
<td width="18%"><h2>📊 Score bands</h2>@php $bm=max(1,max($bands)); @endphp
@foreach($bands as $l=>$c)<p>{{ $l }} — <b>{{ $c }}</b></p><div class="bar"><i style="width:{{ round(100*$c/$bm) }}%"></i></div>@endforeach</td>
<td width="24%">
@if($options['hardest'])<h2>🧠 Hardest questions</h2>@forelse(array_slice($hardest,0,6) as $q)<p>{{ $q['label'] }} · {{ $q['subject'] }} — {{ $q['correct_percent'] }}% correct <span class="small">({{ $q['correct'] }}✓ {{ $q['wrong'] }}✗ {{ $q['omitted'] }} omitted)</span></p>@empty<p>—</p>@endforelse
@endif
@if($options['most_omitted'])<h2 style="margin-top:8px">⏭️ Most omitted</h2>@forelse(array_slice($most_omitted,0,6) as $q)<p>{{ $q['label'] }} · {{ $q['subject'] }} — omitted by {{ $q['omitted'] }}</p>@empty<p>—</p>@endforelse
@endif
</td></tr></table>

<div class="section rank-section"><h2>Rank table — participants ({{ count($participants) }})</h2>
<table class="data"><thead><tr><th>Rank</th><th>Roll</th><th>Name</th><th>Batch</th><th>Status</th><th>Set</th><th>Score</th><th>%</th>
@foreach($subject_names as $s)<th>{{ $s }}@if($options['subject_detail'])<br><span class="small">marks · C/W/O</span>@endif</th>@endforeach
<th>Correct</th><th>Wrong</th><th>Omitted</th><th>Answered</th></tr></thead><tbody>
@forelse($participants as $r)<tr><td>{{ $r['rank']??'—' }}</td><td>{{ $r['roll'] }}</td><td><b>{{ $r['name'] }}</b></td><td>{{ $r['batch']??'—' }}</td>
<td class="badge {{ $r['status']==='finished'?'fin':'prog' }}">{{ $r['status']==='finished'?'Finished':'In progress' }}</td><td>{{ $r['paper_set']??'—' }}</td>
<td>{{ $r['score']!==null?$r['score'].'/'.$r['max']:'—' }}</td><td>{{ $r['percent']!==null?$r['percent'].'%':'—' }}</td>
@foreach($subject_names as $s)@php $d=$r['subject_detail'][$s]??null; @endphp<td>{{ $d?$d['marks']:'—' }}@if($options['subject_detail']&&$d) <span class="small">· {{ $d['correct'] }}/{{ $d['wrong'] }}/{{ $d['omitted'] }}</span>@endif </td>@endforeach
<td>{{ $r['correct']??'—' }}</td><td>{{ $r['wrong']??'—' }}</td><td>{{ $r['omitted']??'—' }}</td><td>{{ $r['answered'] }}</td></tr>
@empty<tr><td colspan="20">No participants yet.</td></tr>@endforelse</tbody></table></div>

@if($options['include_non_participants'])
<div class="section"><h2>Non-participants — absent / not started ({{ count($nonParticipants) }})</h2>
<table class="data"><thead><tr><th>Roll</th><th>Name</th><th>Batch</th><th>Status</th></tr></thead><tbody>
@forelse($nonParticipants as $r)<tr><td>{{ $r['roll'] }}</td><td>{{ $r['name'] }}</td><td>{{ $r['batch']??'—' }}</td><td class="badge abs">Absent / not started</td></tr>
@empty<tr><td colspan="4">Everyone participated.</td></tr>@endforelse</tbody></table></div>
@else
<p class="small section">Non-participants excluded ({{ $kpi['absent'] }} absent / not started) — tick “Include non-participants” when downloading to list them.</p>
@endif
<script id="summary-box-v82">(function(){function paint(){var light=document.documentElement.getAttribute('data-box')==='light';var bg=light?'#ffffff':'#16233f';var bd=light?'1px solid rgba(100,116,139,.35)':'1px solid rgba(148,163,184,.35)';document.querySelectorAll('main nav a,main article,main details,main section,main div[class*="metric"],main div[class*="card"],main div[class*="box"]').forEach(function(e){e.style.setProperty('background',bg,'important');e.style.setProperty('background-image','none','important');e.style.setProperty('border',bd,'important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('outline','none','important')})}paint();document.addEventListener('DOMContentLoaded',paint);window.addEventListener('load',paint);document.addEventListener('click',function(){setTimeout(paint,80);setTimeout(paint,400)});setInterval(paint,1200)})();</script><script id="whole-site-v89">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main article,main details,main section,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]').forEach(function(e){var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('h1,h2,h3,h4,p,span,strong,small,li,td,th,label,summary').forEach(function(x){x.style.setProperty('color','#ffffff','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,700)})();</script><style id="same-size-center-v90">main article,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]{height:100%!important;min-height:120px!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;box-sizing:border-box!important}main article *,main nav a *{text-align:center!important}main h1 span{-webkit-text-fill-color:#ffffff!important;color:#ffffff!important}</style><script id="detailed-design-v92">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){document.querySelectorAll('main table').forEach(function(tb){tb.querySelectorAll('tbody tr').forEach(function(r,i){var c=C[i%C.length];r.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');r.style.setProperty('height','44px','important');r.querySelectorAll('td,th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important');x.style.setProperty('background','transparent','important')})});tb.querySelectorAll('thead th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,800)})();</script><script id="all-boxes-v93">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main div').forEach(function(e){var h=e.offsetHeight,w=e.offsetWidth,tx=(e.textContent||'').trim();if(h<50||h>420||w<90||tx.length<3||tx.length>420)return;if(e.querySelector('table,svg,canvas,form'))return;var cs=getComputedStyle(e);if(parseFloat(cs.borderRadius)<6)return;var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('*').forEach(function(x){x.style.setProperty('color','#ffffff','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,900)})();</script></body></html>
