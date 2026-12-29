@php
    $portals = [
        'school' => ['enrolments, classes and attendance', 'M3 21h18M5 21V9l7-5 7 5v12M9 21v-6h6v6M9 10v1m6-1v1'],
        'institute' => ['academy batches, exam papers and reporting', 'M3 6h18M4 10h16M6 10v8m4-8v8m4-8v8m4-8v8M3 21h18M4 6l8-3 8 3'],
        'admin' => ['institution settings and academic operations', 'M12 22s7-3.5 7-11V6l-7-4-7 4v5c0 7.5 7 11 7 11ZM9 12l2 2 4-4'],
        'faculty' => ['teaching and academic workspaces', 'M4 5h16v11H4zM9 20l3-4 3 4M9 9h6m-6 3h4'],
        'student' => ['your institution and learning workspace', 'm2 9 10-5 10 5-10 5-10-5Zm4 3v5c4 3 8 3 12 0v-5M22 9v6'],
    ];
@endphp
<!doctype html>
<html lang="en">
<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Simplify Connect · Choose your workspace</title>
    @include('layouts.portal-styles')
    @include('layouts.visual-styles')
    @include('layouts.brand-head')
<style id="green-remove-v79">body *{box-shadow:none!important;text-shadow:none!important}main article,main details,main section{background:#1f2a44!important;border-color:rgba(148,163,184,.35)!important}main article::before,main article::after,main section::before,main section::after,main details::before,main details::after{box-shadow:none!important;border:none!important;background:transparent!important}main section article:nth-of-type(-n+4){border:none!important;background:#1f2a44!important}html[data-box=light] main article,html[data-box=light] main details,html[data-box=light] main section{background:#ffffff!important}html[data-box=light] main section article:nth-of-type(-n+4){background:#ffffff!important;border:none!important}nav a,main a{box-shadow:none!important}</style><style id="landing-cards-v79">main nav a{background:#1f2a44!important;border:1px solid rgba(148,163,184,.35)!important;box-shadow:none!important;outline:none!important}main nav a:hover{border-color:rgba(249,115,22,.85)!important;box-shadow:0 0 0 2px rgba(249,115,22,.85),0 0 18px rgba(249,115,22,.55)!important}</style></head>
<body class="entry-page">@include('layouts.app-loading')
    <a class="entry-skip" href="#main">Skip to content</a>
    <header class="entry-header entry-wrap">
        <a class="entry-brand" href="{{ route('home') }}">@include('components.brand-logo')</a>
        <a class="entry-link" href="{{ route('login') }}">Sign in</a>
    </header>
    <main id="main" class="entry-wrap">
        <section class="entry-hero" aria-labelledby="welcome">
            <div class="entry-intro">
                <p class="sc-eyebrow">School, academy and student portal</p>
                <h1 id="welcome">Your academic world, <em>connected.</em></h1>
                <p>Run your institution, manage exams and see where every student can improve.</p>
                <div class="entry-actions">
                    <a class="entry-button" href="#choose">Choose your workspace</a>
                </div>
            </div>
            <div class="entry-workspaces">
                <h2 id="choose">Choose your workspace</h2>
                <nav class="sc-stack" aria-label="Workspace entry points">
                    @foreach (array_reverse($portals, true) as $key => [$description, $icon])
                        <a class="sc-layer sc-layer-{{ $key }}" href="{{ route('dashboard', ['portal' => $key]) }}">
                            <span class="entry-glyph" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="{{ $icon }}"/></svg>
                            </span>
                            <span class="sc-layer-text">
                                <strong>{{ \App\Support\PortalAccess::LABELS[$key] }}</strong>
                                <small>{{ ucfirst($description) }}</small>
                            </span>
                            <span class="sc-layer-arrow" aria-hidden="true">→</span>
                        </a>
                    @endforeach
                </nav>
            </div>
        </section>

        <section class="entry-section mock-entry" aria-labelledby="mock-tests">
            <div><p class="sc-eyebrow">For Class 11 and 12</p><h2 id="mock-tests">Mock Tests</h2>
            <p>Choose JEE or NEET, open your class, then sign in with your roll number and password.</p></div>
            <a class="entry-button" href="{{ route('mock.tests.index') }}">Open mock tests <span aria-hidden="true">→</span></a>
        </section>

    </main>
    <footer class="entry-wrap sc-footer"><img src="{{ route('brand.asset', ['file' => 'square'], false) }}" width="44" height="44" alt="Simplify Connect"></footer>


















<style>/* scroll-drag-v57 */html{scroll-behavior:auto!important}body{-webkit-overflow-scrolling:touch;overscroll-behavior-y:auto;touch-action:pan-x pan-y}</style>


<style>/* no-blue-shadow-v60 */main article,main section,main details,main div,main nav a,main button,main [role=tab]{box-shadow:none!important}main h1,main h2,main h3,main h4{text-shadow:none!important}</style>
<style>/* no-dark-shadow-v61 */body *,body *::before,body *::after{box-shadow:none!important;text-shadow:none!important}</style>
<script>/* white-mode-text-v61 */(function(){function lum(el){var cs=getComputedStyle(el);var s=(cs.backgroundColor||'')+' '+(cs.backgroundImage||'');var ms=s.match(/rgba?\([^)]+\)/g);if(!ms)return null;for(var i=0;i<ms.length;i++){var m=ms[i].match(/[0-9.]+/g);if(!m||m.length<3)continue;if(m.length>3&&parseFloat(m[3])<0.2)continue;return (0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;}return null;}
function bgLum(el){var n=el;while(n&&n!==document.documentElement){var L=lum(n);if(L!==null)return L;n=n.parentElement;}return 0;}
function paint(){document.querySelectorAll('main h1,main h2,main h3,main h4,main p,main span,main li,main td,main th,main a,main button,main summary,main label').forEach(function(el){if(el.children.length>3&&!/^(A|BUTTON)$/.test(el.tagName))return;var L=bgLum(el);var m=(getComputedStyle(el).color||'').match(/[0-9.]+/g);if(!m)return;var cl=(0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;if(Math.abs(cl-L)<0.45)el.style.setProperty('color',L<0.55?'#ffffff':'#0f172a','important');});}
function run(){paint();setTimeout(paint,80);setTimeout(paint,300);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
document.addEventListener('click',function(){setTimeout(run,60);},true);})();</script>
<script>/* white-mode-subtext-v62 */(function(){function lum(el){var cs=getComputedStyle(el);var s=(cs.backgroundColor||'')+' '+(cs.backgroundImage||'');var ms=s.match(/rgba?\([^)]+\)/g);if(!ms)return null;for(var i=0;i<ms.length;i++){var m=ms[i].match(/[0-9.]+/g);if(!m||m.length<3)continue;if(m.length>3&&parseFloat(m[3])<0.2)continue;return (0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;}return null;}
function bgLum(el){var n=el;while(n&&n!==document.documentElement){var L=lum(n);if(L!==null)return L;n=n.parentElement;}return 0;}
function paint(){document.querySelectorAll('main *').forEach(function(el){var direct='';el.childNodes.forEach(function(n){if(n.nodeType===3)direct+=n.textContent;});if(!direct.trim())return;var L=bgLum(el);var m=(getComputedStyle(el).color||'').match(/[0-9.]+/g);if(!m)return;var cl=(0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;if(Math.abs(cl-L)<0.5)el.style.setProperty('color',L<0.55?'#e2e8f0':'#334155','important');});}
function run(){paint();setTimeout(paint,80);setTimeout(paint,300);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
document.addEventListener('click',function(){setTimeout(run,60);},true);})();</script>
<style>/* no-offset-shadow-v63 */main article::before,main article::after,main section::before,main section::after,main details::before,main details::after{background:transparent!important;border:none!important;box-shadow:none!important;outline:none!important}</style>
<style>/* no-green-orange-glow-v67 */body *:hover{box-shadow:none!important;outline:none!important;filter:none!important}main article,main details,main section,main div{border-color:rgba(148,163,184,.4)!important;outline:none!important}main [role=tab]:hover,main button:hover,main a:hover,main [role=tab][aria-selected=true]{box-shadow:none!important;outline:none!important;filter:none!important}</style>
<style>/* no-hover-glow-bg-v68 */main [role=tab]:hover,main [role=tab]:focus{border-color:transparent!important;background-image:none!important}body a:hover,body button:hover{border-color:transparent!important}</style>
<style>/* orange-hover-glow-back-v69 */main [role=tab]:hover,main button:hover,main a:hover,body nav a:hover{box-shadow:0 0 0 2px rgba(249,115,22,.85),0 0 18px rgba(249,115,22,.55)!important;border-color:rgba(249,115,22,.9)!important;outline:none!important}</style>
<style>/* same-colour-boxes-v75 */body *:focus{outline:none!important}main article,main details,main section,main div{box-shadow:none!important}html[data-box=dark] main article,html[data-box=dark] main details,html[data-box=dark] main section{background:#1f2a44!important;border-color:rgba(148,163,184,.4)!important}html[data-box=light] main article,html[data-box=light] main details,html[data-box=light] main section{background:#ffffff!important;border-color:rgba(148,163,184,.4)!important}</style>
<script>/* same-colour-boxes-v75-js */(function(){function run(){var light=false;document.querySelectorAll('button').forEach(function(b){var l=(b.getAttribute('aria-label')||'')+' '+(b.textContent||'');if(/Switch to dark mode|Dark mode/.test(l))light=true;});document.documentElement.setAttribute('data-box',light?'light':'dark');}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();document.addEventListener('click',function(){setTimeout(run,60);},true);})();</script>
<style id="same-colour-v80">body main nav a[href]{background:#1f2a44!important;background-image:none!important;border:1px solid rgba(148,163,184,.35)!important;box-shadow:none!important;outline:none!important}body main nav a[href]:hover{border-color:rgba(249,115,22,.85)!important;box-shadow:0 0 0 2px rgba(249,115,22,.85),0 0 18px rgba(249,115,22,.55)!important}body *{box-shadow:none!important;text-shadow:none!important}body main article,body main details,body main section{background:#1f2a44!important;background-image:none!important;border-color:rgba(148,163,184,.35)!important}body main section article:nth-of-type(-n+4),body main article:nth-of-type(-n+4){background:#1f2a44!important;background-image:none!important;border:none!important;box-shadow:none!important;outline:none!important}html[data-box=light] body main article,html[data-box=light] body main details,html[data-box=light] body main section{background:#ffffff!important}html[data-box=light] body main section article:nth-of-type(-n+4){background:#ffffff!important;border:none!important}</style><script id="summary-box-v82">(function(){function paint(){var light=document.documentElement.getAttribute('data-box')==='light';var bg=light?'#ffffff':'#16233f';var bd=light?'1px solid rgba(100,116,139,.35)':'1px solid rgba(148,163,184,.35)';document.querySelectorAll('main nav a,main article,main details,main section,main div[class*="metric"],main div[class*="card"],main div[class*="box"]').forEach(function(e){e.style.setProperty('background',bg,'important');e.style.setProperty('background-image','none','important');e.style.setProperty('border',bd,'important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('outline','none','important')})}paint();document.addEventListener('DOMContentLoaded',paint);window.addEventListener('load',paint);document.addEventListener('click',function(){setTimeout(paint,80);setTimeout(paint,400)});setInterval(paint,1200)})();</script><script id="whole-site-v89">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main article,main details,main section,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]').forEach(function(e){var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('h1,h2,h3,h4,p,span,strong,small,li,td,th,label,summary').forEach(function(x){x.style.setProperty('color','#ffffff','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,700)})();</script><style id="same-size-center-v90">main article,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]{height:100%!important;min-height:120px!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;box-sizing:border-box!important}main article *,main nav a *{text-align:center!important}main h1 span{-webkit-text-fill-color:#ffffff!important;color:#ffffff!important}</style><script id="detailed-design-v92">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){document.querySelectorAll('main table').forEach(function(tb){tb.querySelectorAll('tbody tr').forEach(function(r,i){var c=C[i%C.length];r.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');r.style.setProperty('height','44px','important');r.querySelectorAll('td,th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important');x.style.setProperty('background','transparent','important')})});tb.querySelectorAll('thead th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,800)})();</script><script id="all-boxes-v93">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main div').forEach(function(e){var h=e.offsetHeight,w=e.offsetWidth,tx=(e.textContent||'').trim();if(h<50||h>420||w<90||tx.length<3||tx.length>420)return;if(e.querySelector('table,svg,canvas,form'))return;var cs=getComputedStyle(e);if(parseFloat(cs.borderRadius)<6)return;var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('*').forEach(function(x){x.style.setProperty('color','#ffffff','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,900)})();</script></body>
</html>
