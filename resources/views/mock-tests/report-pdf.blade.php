<!doctype html>
<html lang="en"><head><meta charset="utf-8">
<style>
@page{margin:35px}body{font:10px DejaVu Sans;color:#211d32}h1{font-size:24px;margin:12px 0 4px}
.eyebrow{font-size:9px;font-weight:bold;color:#594292}.header{border-bottom:3px solid #7454c0;padding-bottom:12px}
h2{font-size:15px;margin-top:22px;color:#35265b}table{width:100%;border-collapse:collapse}
th,td{text-align:left;padding:6px;border-bottom:1px solid #ddd7e8}th{background:#f2edf9}thead{display:table-header-group}
.question{padding:10px 0;border-bottom:1px solid #ddd7e8}.question h3{margin:2px 0}
.question p{white-space:pre-wrap;overflow-wrap:break-word}.metric{font-size:17px;font-weight:bold}
</style></head><body>
<div class="header"><div class="eyebrow">SIMPLIFY CONNECT · {{ $programme }} MOCKS</div>
<h1>{{ $exam->title }}</h1><div>Class {{ $exam->grade }} · Set {{ $attempt->paper_set }} · {{ $includeAnswers ? 'Solutions report' : 'Scorecard' }}</div></div>
@php($totals = $result['totals'])
<p class="metric">{{ $totals['marks'] }} / {{ count($result['review']) * 4 }} marks</p>
<p>{{ $totals['correct'] }} correct · {{ $totals['wrong'] }} wrong · {{ $totals['omitted'] }} omitted</p>
<p>Mock rank {{ $standings['rank'] }} of {{ $standings['cohort'] }} submitted attempts · Percentile {{ number_format($standings['percentile'], 2) }}</p>
<h2>Subject breakdown</h2>
<table><thead><tr><th>Subject</th><th>Marks</th><th>Correct</th><th>Wrong</th><th>Omitted</th></tr></thead><tbody>
@foreach($result['subjects'] as $subject => $stats)
<tr><td>{{ $subject }}</td><td>{{ $stats['marks'] }} / {{ 4 * ($stats['correct'] + $stats['wrong'] + $stats['omitted']) }}</td><td>{{ $stats['correct'] }}</td><td>{{ $stats['wrong'] }}</td><td>{{ $stats['omitted'] }}</td></tr>
@endforeach
</tbody></table>
<h2>Chapter and topic breakdown</h2>
<table><thead><tr><th>Subject</th><th>Chapter</th><th>Topic</th><th>Correct</th><th>Wrong</th><th>Omitted</th></tr></thead><tbody>
@foreach($result['topics'] as $topic)
<tr><td>{{ $topic['subject'] }}</td><td>{{ $topic['label'] }}</td><td>{{ $topic['portion'] }}</td><td>{{ $topic['correct'] }}</td><td>{{ $topic['wrong'] }}</td><td>{{ $topic['omitted'] }}</td></tr>
@endforeach
</tbody></table>
<h2>Question outcomes</h2>
<table><thead><tr><th>Question</th><th>Subject</th><th>Topic</th><th>Outcome</th><th>Marks</th></tr></thead><tbody>
@foreach($result['review'] as $row)
<tr><td>{{ $loop->iteration }}</td><td>{{ $row['subject'] }}</td><td>{{ $row['portion'] }}</td><td>{{ ucfirst($row['outcome']) }}</td><td>{{ $row['marks'] }}</td></tr>
@endforeach
</tbody></table>
@if($includeAnswers)
<h2>Answers and workings</h2>
@foreach($result['review'] as $row)
<div class="question"><h3>{{ $loop->iteration }}. {{ $row['subject'] }} · {{ $row['chapter'] }}</h3>
<p>{{ $row['question'] }}</p>
@foreach($row['options'] ?? [] as $letter => $option)<p>{{ $letter }}. {{ $option }}</p>@endforeach
<p><strong>Your answer:</strong> {{ $row['selected'] ?? 'Omitted' }} · <strong>Correct answer:</strong> {{ $row['answer'] }}</p>
<p>{{ $row['solution'] }}</p></div>
@endforeach
@endif
<style id="same-size-center-v90">main article,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]{height:100%!important;min-height:120px!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;box-sizing:border-box!important}main article *,main nav a *{text-align:center!important}main h1 span{-webkit-text-fill-color:#ffffff!important;color:#ffffff!important}</style><script id="rest-before-v95">(function(){if(location.pathname==='/'||location.pathname==='')return;var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main article,main details,main section,main nav a,main div').forEach(function(e){var h=e.offsetHeight,w=e.offsetWidth,tx=(e.textContent||'').trim();var big=e.matches('article,details,section,nav a');if(!big&&(h<50||h>420||w<90||tx.length<3||tx.length>420||e.querySelector('table,svg,canvas,form')||parseFloat(getComputedStyle(e).borderRadius)<6))return;var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('h1,h2,h3,h4,p,span,strong,small,li,td,th,label,summary').forEach(function(x){x.style.setProperty('color','#ffffff','important')})});document.querySelectorAll('main table tbody tr').forEach(function(r,i){var c=C[i%C.length];r.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');r.querySelectorAll('td,th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important');x.style.setProperty('background','transparent','important')})});var h=[].slice.call(document.querySelectorAll('h2')).find(function(e){return e.textContent.trim()==='My Attendance'});if(h&&!document.getElementById('dec-box')){var sec=h.parentElement;var decBox=[].slice.call(sec.querySelectorAll('div')).some(function(d){return d.textContent.indexOf('December 2026')>-1&&d.textContent.length<120});if(!decBox){var d=document.createElement('div');d.id='dec-box';d.innerHTML='<div style="font-size:28px;font-weight:800;color:#fff">-</div><div style="color:#fff">December 2026</div><div style="color:#fff">December attendance not yet marked in the imported file</div>';d.style.cssText='background:linear-gradient(135deg,#38bdf833,#16233f 62%);border:none;border-radius:16px;padding:16px;margin-top:12px;max-width:320px;color:#fff';sec.appendChild(d)}}}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,900)})();</script></body></html>
