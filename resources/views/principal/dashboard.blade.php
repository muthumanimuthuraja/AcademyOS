<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>MVM Principal Dashboard</title>@include('layouts.brand-head')<style>
*{box-sizing:border-box}body{margin:0;font-family:system-ui,sans-serif;background:#0b142b;color:#eef3ff;padding:20px}
h1{font-size:clamp(26px,5vw,42px);margin:0}.sub{opacity:.85}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:16px;margin:18px 0;perspective:900px}
.card{background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.22);border-radius:18px;padding:18px;backdrop-filter:blur(14px);transform:rotateX(2deg) rotateY(-2deg);box-shadow:0 18px 40px rgba(0,0,0,.35);transition:transform .35s}
.card:hover{transform:rotateX(0) rotateY(0) translateY(-4px)}.card b{font-size:34px;display:block}
section{margin:26px 0}table{width:100%;border-collapse:collapse;background:rgba(255,255,255,.06);border-radius:14px;overflow:hidden}
th,td{padding:10px;text-align:left;border-bottom:1px solid rgba(255,255,255,.14);font-size:14px}.wrap{overflow:auto}
.pill{border:1px solid #4dc6a1;border-radius:999px;padding:2px 9px;color:#b1f0da}
@media(prefers-reduced-motion:reduce){.card{transition:none;transform:none}}
</style></head><body>
<h1>MVM Principal Dashboard</h1><p class="sub">View only · A school + Prime Foundation · Live exams, approach, subject time, results &amp; certificates · Refresh page for latest</p>
<div class="grid">
 <div class="card"><b>{{ $students }}</b>Students in scope</div>
 <div class="card"><b>{{ count($live) }}</b>Writing / reading now</div>
 <div class="card"><b>{{ count($exams) }}</b>Exams with attempts</div>
 <div class="card"><b>{{ count($certificates) }}</b>Rank-1 certificates</div>
</div>
<section><h2>Live now — how exams are going</h2><div class="wrap"><table><tr><th>Exam</th><th>Student</th><th>Batch</th><th>Status</th><th>Answered</th><th>First subject</th><th>Changes</th><th>Review</th><th>Violations</th></tr>
@forelse($live as $r)<tr><td>{{ $r['track'] }} {{ $r['exam'] }}</td><td>{{ $r['roll'] }} {{ $r['name'] }}</td><td>{{ $r['batch'] }}</td><td><span class="pill">{{ $r['status'] }}</span></td><td>{{ $r['answered'] }}/{{ $r['total'] }}</td><td>{{ $r['first_subject'] ?? '—' }}</td><td>{{ $r['changes'] }}</td><td>{{ $r['review'] }}</td><td>{{ $r['violations'] }}</td></tr>
@empty<tr><td colspan="9">No student is writing right now.</td></tr>@endforelse</table></div></section>
<section><h2>Subject time — where time goes</h2><div class="grid">
@forelse($subject_time as $s)<div class="card"><b>{{ $s['avg_minutes'] }} min</b>{{ $s['subject'] }} average</div>
@empty<div class="card">Subject time appears after answer changes are recorded.</div>@endforelse</div></section>
<section><h2>Results by exam</h2>@foreach($exams as $e)<div class="card" style="margin-bottom:14px">
<h3>{{ $e['track'] }} · {{ $e['title'] }}</h3><p>Submitted {{ $e['submitted'] }} · Writing {{ $e['writing'] }} · Reading {{ $e['reading'] }} · Average {{ $e['average'] ?? '—' }}
@if($e['top'])· Top: {{ $e['top']['roll'] }} {{ $e['top']['name'] }} ({{ $e['top']['score'] ?? '—' }})@endif</p>
<div class="wrap"><table><tr><th>Roll</th><th>Name</th><th>Status</th><th>Score</th><th>Answered</th><th>Subject time</th><th>Approach</th></tr>
@foreach($e['rows'] as $r)<tr><td>{{ $r['roll'] }}</td><td>{{ $r['name'] }}</td><td>{{ $r['status'] }}</td><td>{{ $r['score'] ?? '—' }}</td><td>{{ $r['answered'] }}/{{ $r['total'] }}</td>
<td>@foreach($r['subject_seconds'] as $s=>$sec){{ $s }} {{ round($sec/60) }}m @endforeach</td>
<td>First {{ $r['first_subject'] ?? '—' }} · {{ $r['changes'] }} changes · {{ $r['review'] }} review</td></tr>@endforeach</table></div></div>@endforeach</section>
<section><h2>Certificates — Rank 1</h2><div class="grid">@forelse($certificates as $c)
<div class="card"><b>{{ $c['score'] ?? '—' }}</b>{{ $c['track'] }} {{ $c['exam'] }}<br>{{ $c['roll'] }} {{ $c['name'] }}</div>
@empty<div class="card">No submitted exam yet.</div>@endforelse</div></section>
<section><h2>Research insights — improve students</h2><div class="grid">
@foreach($suggestions as $s)<div class="card">{{ $s }}</div>@endforeach</div></section>
<form method="post" action="{{ route('logout') }}">@csrf<button>Sign out</button></form>
<script id="summary-box-v82">(function(){function paint(){var light=document.documentElement.getAttribute('data-box')==='light';var bg=light?'#ffffff':'#16233f';var bd=light?'1px solid rgba(100,116,139,.35)':'1px solid rgba(148,163,184,.35)';document.querySelectorAll('main nav a,main article,main details,main section,main div[class*="metric"],main div[class*="card"],main div[class*="box"]').forEach(function(e){e.style.setProperty('background',bg,'important');e.style.setProperty('background-image','none','important');e.style.setProperty('border',bd,'important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('outline','none','important')})}paint();document.addEventListener('DOMContentLoaded',paint);window.addEventListener('load',paint);document.addEventListener('click',function(){setTimeout(paint,80);setTimeout(paint,400)});setInterval(paint,1200)})();</script><script id="whole-site-v89">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main article,main details,main section,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]').forEach(function(e){var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('h1,h2,h3,h4,p,span,strong,small,li,td,th,label,summary').forEach(function(x){x.style.setProperty('color','#ffffff','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,700)})();</script><style id="same-size-center-v90">main article,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]{height:100%!important;min-height:120px!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;box-sizing:border-box!important}main article *,main nav a *{text-align:center!important}main h1 span{-webkit-text-fill-color:#ffffff!important;color:#ffffff!important}</style></body></html>
