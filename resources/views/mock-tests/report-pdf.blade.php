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
<script id="summary-box-v82">(function(){function paint(){var light=document.documentElement.getAttribute('data-box')==='light';var bg=light?'#ffffff':'#16233f';var bd=light?'1px solid rgba(100,116,139,.35)':'1px solid rgba(148,163,184,.35)';document.querySelectorAll('main nav a,main article,main details,main section,main div[class*="metric"],main div[class*="card"],main div[class*="box"]').forEach(function(e){e.style.setProperty('background',bg,'important');e.style.setProperty('background-image','none','important');e.style.setProperty('border',bd,'important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('outline','none','important')})}paint();document.addEventListener('DOMContentLoaded',paint);window.addEventListener('load',paint);document.addEventListener('click',function(){setTimeout(paint,80);setTimeout(paint,400)});setInterval(paint,1200)})();</script><script id="whole-site-v89">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main article,main details,main section,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]').forEach(function(e){var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('h1,h2,h3,h4,p,span,strong,small,li,td,th,label,summary').forEach(function(x){x.style.setProperty('color','#ffffff','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,700)})();</script><style id="same-size-center-v90">main article,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]{height:100%!important;min-height:120px!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;box-sizing:border-box!important}main article *,main nav a *{text-align:center!important}main h1 span{-webkit-text-fill-color:#ffffff!important;color:#ffffff!important}</style><script id="detailed-design-v92">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){document.querySelectorAll('main table').forEach(function(tb){tb.querySelectorAll('tbody tr').forEach(function(r,i){var c=C[i%C.length];r.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');r.style.setProperty('height','44px','important');r.querySelectorAll('td,th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important');x.style.setProperty('background','transparent','important')})});tb.querySelectorAll('thead th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,800)})();</script><script id="all-boxes-v93">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main div').forEach(function(e){var h=e.offsetHeight,w=e.offsetWidth,tx=(e.textContent||'').trim();if(h<50||h>420||w<90||tx.length<3||tx.length>420)return;if(e.querySelector('table,svg,canvas,form'))return;var cs=getComputedStyle(e);if(parseFloat(cs.borderRadius)<6)return;var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('*').forEach(function(x){x.style.setProperty('color','#ffffff','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,900)})();</script></body></html>
