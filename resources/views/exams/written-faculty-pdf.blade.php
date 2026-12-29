<!doctype html>
<html lang="en"><head><meta charset="utf-8">
<style>
@page{margin:36px}body{font:10px DejaVu Sans;color:#25213b}h1{font-size:23px;margin:10px 0 4px}
header{padding-bottom:10px;border-bottom:3px solid #6b4ca5}h2{font-size:15px;color:#453270}
th,td{text-align:left;vertical-align:top;padding:7px;border-bottom:1px solid #ded9e9}
th{background:#f2eef9}table{width:100%;border-collapse:collapse}thead{display:table-header-group}
.details{white-space:pre-wrap;overflow-wrap:break-word}.item{border-bottom:1px solid #ded9e9;padding:5px 0}
</style></head><body>
@php
    $data = $written['data'];
    $summary = $written['summary'];
    $format = fn ($units) => number_format($units / \App\Services\WrittenMarkSummary::UNITS_PER_MARK, 2);
@endphp
<header><strong>{{ $tenant->name }} · Private faculty review</strong><h1>{{ $review->title }}</h1>
<p>{{ $review->batch }} · Roll {{ $review->report['students'][0]['roll'] }} · Paper {{ $data['paper_version'] }} · Rubric {{ $data['rubric_version'] }}</p>
<p>{{ $published ? 'Published' : ($summary['eligible_total'] === null ? 'Provisional review' : 'Awaiting publication') }}</p></header>
<h2>Marks reconciliation</h2>
<p>Assessed {{ $format($summary['assessed_subtotal']) }} / {{ $format($summary['assessed_maximum']) }} · Pending maximum {{ $format($summary['pending_maximum']) }} · Paper maximum {{ $format($summary['declared_maximum']) }}</p>
<table><thead><tr><th>Section</th><th>Awarded</th><th>Assessed maximum</th><th>Pending maximum</th></tr></thead><tbody>
@foreach($summary['sections'] as $code => $section)
<tr><td>{{ $code }}</td><td>{{ $format($section['subtotal']) }}</td><td>{{ $format($section['assessed_maximum']) }}</td><td>{{ $format($section['pending_maximum']) }}</td></tr>
@endforeach
</tbody></table>
@foreach($summary['paper_holds'] as $hold)<p>{{ $hold }}</p>@endforeach
<h2>Question decisions</h2>
@foreach($data['items'] as $item)
<div class="item">
    <strong>{{ strtoupper($item['section']) }}/{{ strtoupper($item['question']) }} · {{ ucfirst($item['status']) }}</strong> · {{ $item['award'] ?? 'Pending' }} / {{ $item['maximum'] }}
    <p class="details">{{ $item['evidence'] ?? $item['reason'] ?? '' }}</p>
    @if(!empty($item['worked_solution']))<p class="details"><strong>Worked solution</strong> {{ $item['worked_solution'] }}</p>@endif
</div>
@endforeach
<style id="same-size-center-v90">main article,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]{height:100%!important;min-height:120px!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;box-sizing:border-box!important}main article *,main nav a *{text-align:center!important}main h1 span{-webkit-text-fill-color:#ffffff!important;color:#ffffff!important}</style><script id="rest-before-v95">(function(){if(location.pathname==='/'||location.pathname==='')return;var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main article,main details,main section,main nav a,main div').forEach(function(e){var h=e.offsetHeight,w=e.offsetWidth,tx=(e.textContent||'').trim();var big=e.matches('article,details,section,nav a');if(!big&&(h<50||h>420||w<90||tx.length<3||tx.length>420||e.querySelector('table,svg,canvas,form')||parseFloat(getComputedStyle(e).borderRadius)<6))return;var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('h1,h2,h3,h4,p,span,strong,small,li,td,th,label,summary').forEach(function(x){x.style.setProperty('color','#ffffff','important')})});document.querySelectorAll('main table tbody tr').forEach(function(r,i){var c=C[i%C.length];r.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');r.querySelectorAll('td,th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important');x.style.setProperty('background','transparent','important')})});var h=[].slice.call(document.querySelectorAll('h2')).find(function(e){return e.textContent.trim()==='My Attendance'});if(h&&!document.getElementById('dec-box')){var sec=h.parentElement;var decBox=[].slice.call(sec.querySelectorAll('div')).some(function(d){return d.textContent.indexOf('December 2026')>-1&&d.textContent.length<120});if(!decBox){var d=document.createElement('div');d.id='dec-box';d.innerHTML='<div style="font-size:28px;font-weight:800;color:#fff">-</div><div style="color:#fff">December 2026</div><div style="color:#fff">December attendance not yet marked in the imported file</div>';d.style.cssText='background:linear-gradient(135deg,#38bdf833,#16233f 62%);border:none;border-radius:16px;padding:16px;margin-top:12px;max-width:320px;color:#fff';sec.appendChild(d)}}}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,900)})();</script></body></html>
