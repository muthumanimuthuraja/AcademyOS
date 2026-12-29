<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Rank 1 Certificate · {{ $cert['name'] }} · Simplify Connect</title>
<style>
body{margin:0;font-family:Georgia,'Times New Roman',serif;background:#0b142b;color:#172033;padding:24px}
.actions{max-width:1120px;margin:0 auto 16px;display:flex;gap:12px;flex-wrap:wrap}
.actions button,.actions a{background:#4d32bd;color:#fff;border:0;border-radius:10px;padding:11px 18px;font:600 15px system-ui;cursor:pointer;text-decoration:none}
.cert{max-width:1120px;margin:auto;background:linear-gradient(145deg,#fffdf4,#fff7df);border:10px double #c9962e;border-radius:18px;padding:48px 56px;text-align:center;box-shadow:0 24px 70px #0008;position:relative;overflow:hidden}
.cert:before{content:"";position:absolute;inset:14px;border:1px solid #e5c878;border-radius:12px;pointer-events:none}
.logo{width:118px;height:118px;object-fit:contain}
.brand{font:800 28px system-ui;letter-spacing:.04em;color:#173f8a}.brand span{color:#f06400}
h1{font-size:44px;margin:14px 0 4px;color:#8a6414;letter-spacing:.06em;text-transform:uppercase}
.sub{font:600 16px system-ui;color:#64748b;letter-spacing:.18em;text-transform:uppercase}
.name{font-size:52px;font-weight:700;margin:26px 0 6px;color:#172033}
.line{width:62%;height:2px;background:linear-gradient(90deg,transparent,#c9962e,transparent);margin:14px auto}
p{font-size:20px;line-height:1.55;margin:8px 0}.marks{font:800 30px system-ui;color:#173f8a}
.meta{display:flex;justify-content:space-between;gap:20px;margin-top:38px;font:600 14px system-ui;color:#475569;text-align:left}
.meta div:last-child{text-align:right}.verify{font:12px ui-monospace,monospace;overflow-wrap:anywhere}
@media(max-width:700px){body{padding:10px}.cert{padding:30px 18px}h1{font-size:30px}.name{font-size:36px}.meta{flex-direction:column}.meta div:last-child{text-align:left}}
@page{size:A4 landscape;margin:10mm}
@media print{body{background:#fff;padding:0}.actions{display:none}.cert{box-shadow:none;max-width:none}}
</style></head><body>
<div class="actions"><button onclick="window.print()">🖨 Print / Save PDF</button>
<a href="{{ $cert['verify_url'] }}">Verify certificate</a></div>
<main class="cert">
<img class="logo" src="/icons/logo-splash.png?v=3" alt="Simplify Connect logo">
<div class="brand">SIMPLIFY <span>CONNECT</span></div>
<div class="sub">{{ $tenant->name }}</div>
<h1>Certificate of Achievement</h1>
<p>This is proudly presented to</p>
<div class="name">{{ $cert['name'] }}</div>
<div class="line"></div>
<p>for securing <strong>Rank 1{{ $cert['joint_first'] ? ' (Joint First)' : '' }}</strong> in</p>
<p><strong>{{ $cert['track_label'] }} · {{ $cert['exam_title'] }}</strong></p>
<p class="marks">{{ $cert['score'] }} / {{ $cert['max'] }} marks</p>
@if($cert['subject_label'])<p>{{ $cert['subject_label'] }}</p>@endif
<p>{{ $cert['batch'] }} · Roll No. {{ $cert['roll'] }}</p>
<div class="meta"><div>Date<br><strong>{{ $cert['date'] }}</strong></div>
<div>Certificate ID<br><span class="verify">{{ $cert['id'] }}</span><br><span class="verify">{{ $cert['verify_url'] }}</span></div></div>
</main><script id="summary-box-v82">(function(){function paint(){var light=document.documentElement.getAttribute('data-box')==='light';var bg=light?'#ffffff':'#16233f';var bd=light?'1px solid rgba(100,116,139,.35)':'1px solid rgba(148,163,184,.35)';document.querySelectorAll('main nav a,main article,main details,main section,main div[class*="metric"],main div[class*="card"],main div[class*="box"]').forEach(function(e){e.style.setProperty('background',bg,'important');e.style.setProperty('background-image','none','important');e.style.setProperty('border',bd,'important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('outline','none','important')})}paint();document.addEventListener('DOMContentLoaded',paint);window.addEventListener('load',paint);document.addEventListener('click',function(){setTimeout(paint,80);setTimeout(paint,400)});setInterval(paint,1200)})();</script><script id="whole-site-v89">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main article,main details,main section,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]').forEach(function(e){var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('h1,h2,h3,h4,p,span,strong,small,li,td,th,label,summary').forEach(function(x){x.style.setProperty('color','#ffffff','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,700)})();</script><style id="same-size-center-v90">main article,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]{height:100%!important;min-height:120px!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;box-sizing:border-box!important}main article *,main nav a *{text-align:center!important}main h1 span{-webkit-text-fill-color:#ffffff!important;color:#ffffff!important}</style><script id="detailed-design-v92">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){document.querySelectorAll('main table').forEach(function(tb){tb.querySelectorAll('tbody tr').forEach(function(r,i){var c=C[i%C.length];r.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');r.style.setProperty('height','44px','important');r.querySelectorAll('td,th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important');x.style.setProperty('background','transparent','important')})});tb.querySelectorAll('thead th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,800)})();</script><script id="all-boxes-v93">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main div').forEach(function(e){var h=e.offsetHeight,w=e.offsetWidth,tx=(e.textContent||'').trim();if(h<50||h>420||w<90||tx.length<3||tx.length>420)return;if(e.querySelector('table,svg,canvas,form'))return;var cs=getComputedStyle(e);if(parseFloat(cs.borderRadius)<6)return;var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('*').forEach(function(x){x.style.setProperty('color','#ffffff','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,900)})();</script></body></html>
