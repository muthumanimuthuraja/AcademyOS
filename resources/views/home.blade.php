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
</head>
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
<style>/* every-page-theme-button-v44 */
#sc-theme-button{position:fixed;right:16px;bottom:16px;z-index:99998;border:1px solid rgba(125,211,252,.7);background:#6d28d9;color:#fff;border-radius:999px;padding:12px 18px;font-weight:800;cursor:pointer;box-shadow:0 14px 30px rgba(0,0,0,.35)}
html.sc-light #sc-theme-button{background:#111827;color:#fff}
html.sc-light body{background:#f8fafc!important;color:#0f172a!important}
html.sc-dark body{background:#0b142b;color:#fff}
</style>
<script>/* every-page-theme-button-v44-js */(function(){function existing(){return Array.prototype.slice.call(document.querySelectorAll('button')).find(function(b){return b.id!=='sc-theme-button'&&/dark mode|light mode/i.test(b.textContent);});}function isLight(){var b=existing();if(b)return /dark mode/i.test(b.textContent);return document.documentElement.classList.contains('sc-light');}function paint(){var light=isLight();document.documentElement.classList.toggle('sc-light',light);document.documentElement.classList.toggle('sc-dark',!light);var btn=document.getElementById('sc-theme-button');if(btn)btn.textContent=light?'Dark mode':'Light mode';document.querySelectorAll('main span,main div').forEach(function(el){var t=(el.textContent||'').trim();if(light&&/^(AA-|NEET -|Strong:|Focus:)/.test(t)&&el.children.length===0){el.style.setProperty('color','#1e3a8a','important');el.style.setProperty('background','#eff6ff','important');el.style.setProperty('border-color','#bfdbfe','important');}});}
function run(){if(!document.getElementById('sc-theme-button')){var btn=document.createElement('button');btn.id='sc-theme-button';btn.type='button';btn.setAttribute('aria-label','Toggle light and dark mode');btn.onclick=function(){var b=existing();if(b){b.click();}else{var light=!isLight();document.documentElement.classList.toggle('sc-light',light);document.documentElement.classList.toggle('sc-dark',!light);try{localStorage.setItem('sc-theme',light?'light':'dark');}catch(e){}}setTimeout(function(){try{localStorage.setItem('sc-theme',isLight()?'light':'dark');}catch(e){}paint();},150);};document.body.appendChild(btn);}
try{var saved=localStorage.getItem('sc-theme');var b=existing();if(saved==='light'&&b&&/light mode/i.test(b.textContent))b.click();if(saved==='dark'&&b&&/dark mode/i.test(b.textContent))b.click();if(!b&&saved){document.documentElement.classList.toggle('sc-light',saved==='light');document.documentElement.classList.toggle('sc-dark',saved!=='light');}}catch(e){}
paint();}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,600);document.addEventListener('click',function(){setTimeout(paint,150);},true);})();</script>
<style>/* scroll-anywhere-v46 */
html,body{overflow-x:hidden!important;overflow-y:auto!important;height:auto!important;touch-action:pan-x pan-y!important;-webkit-overflow-scrolling:touch;overscroll-behavior-y:auto!important}
body,main,main article,main section{touch-action:pan-x pan-y!important}
.sc-loading,#sc-loading{pointer-events:none!important}
</style>
<script>/* scroll-anywhere-v46-js */(function(){if(window.__scrollAnywhere)return;window.__scrollAnywhere=1;function skip(el){return !el||el.closest('input,textarea,select,option,[contenteditable],#pai-log,[role=tablist],table,.sc-loading');}
document.addEventListener('wheel',function(e){if(skip(e.target))return;if(Math.abs(e.deltaY)>Math.abs(e.deltaX)){window.scrollBy(0,e.deltaY);e.preventDefault();}},{passive:false});
var down=false,startY=0,startX=0,scrollY=0,moved=false;
document.addEventListener('pointerdown',function(e){if(e.pointerType==='mouse'&&e.button!==0)return;if(skip(e.target)||e.target.closest('a,button,summary,label'))return;down=true;moved=false;startY=e.clientY;startX=e.clientX;scrollY=window.scrollY;},{passive:true});
document.addEventListener('pointermove',function(e){if(!down)return;var dy=startY-e.clientY;var dx=startX-e.clientX;if(Math.abs(dy)>6&&Math.abs(dy)>Math.abs(dx)){moved=true;window.scrollTo(0,scrollY+dy);e.preventDefault();}},{passive:false});
document.addEventListener('pointerup',function(){down=false;},{passive:true});
document.addEventListener('pointercancel',function(){down=false;},{passive:true});
document.addEventListener('click',function(e){if(moved){e.preventDefault();e.stopPropagation();moved=false;}},true);})();</script>
<style>/* parents-ready-box-text-v47 */
html.sc-light main article,html.sc-light main section,html.sc-light main details,html.sc-light .student-card,html.sc-light #parent-ai{background:#ffffff!important;color:#0f172a!important}
html.sc-light main article *,html.sc-light main section *,html.sc-light .student-card *,html.sc-light #parent-ai *{color:#334155!important;text-shadow:none!important}
html.sc-light main h1,html.sc-light main h2,html.sc-light main h3,html.sc-light main h4,html.sc-light main strong,html.sc-light .student-card h2{color:#0f172a!important}
html.sc-light main a{color:#1d4ed8!important}html.sc-light main nav a,html.sc-light [role=tab]{color:#ffffff!important}
html.sc-dark main article,html.sc-dark main section,html.sc-dark main details,html.sc-dark .student-card,html.sc-dark #parent-ai{background:#16233f!important;color:#ffffff!important}
html.sc-dark main article *,html.sc-dark main section *,html.sc-dark .student-card *,html.sc-dark #parent-ai *{color:#e2e8f0!important;text-shadow:none!important}
html.sc-dark main h1,html.sc-dark main h2,html.sc-dark main h3,html.sc-dark main h4,html.sc-dark main strong{color:#ffffff!important}
html.sc-dark main a{color:#7dd3fc!important}html.sc-dark main nav a,html.sc-dark [role=tab]{color:#ffffff!important}
</style>
<script>/* parents-ready-box-text-v47-js */(function(){function paint(){var light=document.documentElement.classList.contains('sc-light');document.querySelectorAll('main span,main div,main p').forEach(function(el){var t=(el.textContent||'').trim();if(el.children.length===0&&/^(AA-|NEET -|Strong:|Focus:|PARENT DASHBOARD)/.test(t)){el.style.setProperty('color',light?'#1e3a8a':'#e0f2fe','important');if(light){el.style.setProperty('background','#eff6ff','important');el.style.setProperty('border-color','#bfdbfe','important');}}});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',paint);else paint();setTimeout(paint,500);document.addEventListener('click',function(){setTimeout(paint,200);},true);})();</script>
<style>/* parents-ready-contrast-v48 */body{-webkit-user-select:none;user-select:none}input,textarea,select,[contenteditable]{-webkit-user-select:text;user-select:text}</style>
<script>/* parents-ready-contrast-v48-js */(function(){function lum(c){var m=(c||'').match(/[0-9.]+/g);if(!m||m.length<3)return null;if(m.length>3&&parseFloat(m[3])<0.15)return null;return (0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;}
function paint(){var light=document.documentElement.classList.contains('sc-light');var dark=document.documentElement.classList.contains('sc-dark');if(!light&&!dark)return;
document.querySelectorAll('main div,main article,main section,main details,main li').forEach(function(el){var r=el.getBoundingClientRect();if(r.width<90||r.height<42)return;var cls=(el.className||'').toString().toLowerCase();if(/heat|bar|chart|tab|progress|fill|track|circle|ring/.test(cls))return;if(el.querySelector('svg,canvas,table'))return;var bg=getComputedStyle(el).backgroundColor;var L=lum(bg);if(L===null)return;
if(light&&L<0.35){el.style.setProperty('background','#ffffff','important');el.style.setProperty('color','#0f172a','important');el.querySelectorAll('*').forEach(function(n){if(!n.querySelector||!n.querySelector('svg'))n.style.setProperty('color','#334155','important');});}
if(dark&&L>0.82){el.style.setProperty('background','#16233f','important');el.style.setProperty('color','#ffffff','important');el.querySelectorAll('*').forEach(function(n){n.style.setProperty('color','#e2e8f0','important');});}});}
function run(){paint();setTimeout(paint,400);setTimeout(paint,1200);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
document.addEventListener('click',function(){setTimeout(paint,250);setTimeout(paint,700);},true);})();</script>
<script>/* parents-ready-gradient-v49 */(function(){function lum(el){var cs=getComputedStyle(el);var s=(cs.backgroundImage||'')+' '+(cs.backgroundColor||'');var m=s.match(/rgba?\(\s*([0-9.]+)[, ]+([0-9.]+)[, ]+([0-9.]+)(?:[,/ ]+([0-9.]+))?\)/);if(!m)return null;if(m[4]!==undefined&&parseFloat(m[4])<0.15&&s.indexOf('gradient')<0)return null;return (0.2126*m[1]+0.7152*m[2]+0.0722*m[3])/255;}
function paint(){var light=document.documentElement.classList.contains('sc-light');var dark=document.documentElement.classList.contains('sc-dark');if(!light&&!dark)return;
document.querySelectorAll('main div,main article,main section,main details,main li').forEach(function(el){var r=el.getBoundingClientRect();if(r.width<90||r.height<42)return;var cls=(el.className||'').toString().toLowerCase();if(/heat|bar|chart|tablist|progress|fill|track|circle|ring/.test(cls))return;if(el.querySelector('svg,canvas,table'))return;var L=lum(el);if(L===null)return;
if(light&&L<0.4){el.style.setProperty('background','#ffffff','important');el.style.setProperty('background-image','none','important');el.style.setProperty('color','#0f172a','important');el.querySelectorAll('*').forEach(function(n){n.style.setProperty('color','#334155','important');});}
if(dark&&L>0.82){el.style.setProperty('background','#16233f','important');el.style.setProperty('background-image','none','important');el.style.setProperty('color','#ffffff','important');el.querySelectorAll('*').forEach(function(n){n.style.setProperty('color','#e2e8f0','important');});}});}
function run(){paint();var n=0;var iv=setInterval(function(){paint();if(++n>6)clearInterval(iv);},700);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
document.addEventListener('click',function(){setTimeout(paint,200);setTimeout(paint,600);setTimeout(paint,1200);},true);})();</script>
<script>/* parents-ready-chips-v50 */(function(){function paint(){var light=document.documentElement.classList.contains('sc-light');document.querySelectorAll('main span,main div,main p,main li').forEach(function(el){var t=(el.textContent||'').trim();if(el.children.length===0&&/^(AA-|NEET -|Strong:|Focus:|PARENT DASHBOARD)/.test(t)){if(light){el.style.setProperty('background','#eff6ff','important');el.style.setProperty('color','#1e3a8a','important');el.style.setProperty('border-color','#bfdbfe','important');}else{el.style.setProperty('background','rgba(30,48,87,.9)','important');el.style.setProperty('color','#e0f2fe','important');el.style.setProperty('border-color','rgba(125,211,252,.4)','important');}}});}
function run(){paint();var n=0;var iv=setInterval(function(){paint();if(++n>6)clearInterval(iv);},700);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
document.addEventListener('click',function(){setTimeout(paint,200);setTimeout(paint,600);setTimeout(paint,1200);},true);})();</script>
<style>/* theme-deep-fix-v51 */
html.sc-light main nav a,html.sc-dark main nav a,html.sc-light [role=tab],html.sc-dark [role=tab]{background:#6d28d9!important;color:#ffffff!important}
html.sc-light input,html.sc-light textarea,html.sc-light select{background:#ffffff!important;color:#0f172a!important}
html.sc-dark input,html.sc-dark textarea,html.sc-dark select{background:#0b142b!important;color:#ffffff!important}
</style>
<script>/* theme-deep-fix-v51-js */(function(){function lum(el){var cs=getComputedStyle(el);var s=(cs.backgroundImage||'')+' '+(cs.backgroundColor||'');var m=s.match(/rgba?\(\s*([0-9.]+)[, ]+([0-9.]+)[, ]+([0-9.]+)(?:[,/ ]+([0-9.]+))?\)/);if(!m)return null;if(m[4]!==undefined&&parseFloat(m[4])<0.15&&s.indexOf('gradient')<0)return null;return (0.2126*m[1]+0.7152*m[2]+0.0722*m[3])/255;}
function paint(){document.querySelectorAll('a,button,[role=tab],summary,label').forEach(function(el){var L=lum(el);if(L===null)return;var c=L<0.55?'#ffffff':'#0f172a';el.style.setProperty('color',c,'important');el.querySelectorAll('*').forEach(function(n){if(n.tagName!=='IMG')n.style.setProperty('color',c,'important');});});}
function run(){paint();var n=0;var iv=setInterval(function(){paint();if(++n>8)clearInterval(iv);},500);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
document.addEventListener('click',function(){setTimeout(run,50);},true);
new MutationObserver(function(){setTimeout(paint,60);setTimeout(paint,350);}).observe(document.documentElement,{attributes:true,attributeFilter:['class']});})();</script>
<script>/* theme-ancestor-v52 */(function(){function lum(el){var cs=getComputedStyle(el);var s=(cs.backgroundImage||'')+' '+(cs.backgroundColor||'');var m=s.match(/rgba?\(\s*([0-9.]+)[, ]+([0-9.]+)[, ]+([0-9.]+)(?:[,/ ]+([0-9.]+))?\)/);if(!m)return null;if(m[4]!==undefined&&parseFloat(m[4])<0.2)return null;return (0.2126*m[1]+0.7152*m[2]+0.0722*m[3])/255;}
function bgLum(el){var n=el;while(n&&n!==document.documentElement){var L=lum(n);if(L!==null)return L;n=n.parentElement;}return document.documentElement.classList.contains('sc-light')?1:0;}
function paint(){document.querySelectorAll('a,button,[role=tab],summary,label,h1,h2,h3,h4,p,span,li,td,th').forEach(function(el){if(el.children.length>3&&!/^(A|BUTTON)$/.test(el.tagName))return;var L=bgLum(el);var c=L<0.55?'#ffffff':'#0f172a';var cur=getComputedStyle(el).color;var m=cur.match(/[0-9.]+/g);if(!m)return;var cl=(0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;if(Math.abs(cl-L)<0.45){el.style.setProperty('color',c,'important');}});}
function run(){paint();var n=0;var iv=setInterval(function(){paint();if(++n>8)clearInterval(iv);},500);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
document.addEventListener('click',function(){setTimeout(run,50);},true);
new MutationObserver(function(){setTimeout(paint,60);setTimeout(paint,350);setTimeout(paint,900);}).observe(document.documentElement,{attributes:true,attributeFilter:['class']});})();</script>
<style>/* theme-scroll-only-v53 */html{scroll-behavior:smooth}body{-webkit-overflow-scrolling:touch;overscroll-behavior-y:auto}main,section,article,div,nav{-webkit-overflow-scrolling:touch}</style>
<script>/* theme-scroll-only-v53-js */(function(){var PAINT=['rgb(15, 23, 42)','rgb(51, 65, 85)','rgb(255, 255, 255)','rgb(226, 232, 240)','rgb(30, 58, 138)','rgb(224, 242, 254)','rgb(22, 35, 63)','rgb(239, 246, 255)','rgba(30, 48, 87, 0.9)'];
function clearPaints(){document.querySelectorAll('body *').forEach(function(el){if(!el.style)return;['color','background-color','background-image','border-color'].forEach(function(p){var v=el.style.getPropertyValue(p);if(v&&(PAINT.indexOf(v.trim())>=0||v.trim()==='none'&&p==='background-image'))el.style.removeProperty(p);});if(el.style.getPropertyValue('background')&&PAINT.indexOf(el.style.getPropertyValue('background').trim())>=0)el.style.removeProperty('background');});}
function lum(el){var cs=getComputedStyle(el);var s=(cs.backgroundImage||'')+' '+(cs.backgroundColor||'');var m=s.match(/rgba?\(\s*([0-9.]+)[, ]+([0-9.]+)[, ]+([0-9.]+)(?:[,/ ]+([0-9.]+))?\)/);if(!m)return null;if(m[4]!==undefined&&parseFloat(m[4])<0.2)return null;return (0.2126*m[1]+0.7152*m[2]+0.0722*m[3])/255;}
function bgLum(el){var n=el;while(n&&n!==document.documentElement){var L=lum(n);if(L!==null)return L;n=n.parentElement;}return document.documentElement.classList.contains('sc-light')?1:0;}
function paint(){var light=document.documentElement.classList.contains('sc-light');document.querySelectorAll('main div,main article,main section,main details,main li').forEach(function(el){var r=el.getBoundingClientRect();if(r.width<90||r.height<42)return;var cls=(el.className||'').toString().toLowerCase();if(/heat|bar|chart|tablist|progress|fill|track|circle|ring/.test(cls))return;if(el.querySelector('svg,canvas,table'))return;var L=lum(el);if(L===null)return;if(light&&L<0.4){el.style.setProperty('background','#ffffff','important');el.style.setProperty('background-image','none','important');}if(!light&&L>0.82){el.style.setProperty('background','#16233f','important');el.style.setProperty('background-image','none','important');}});
document.querySelectorAll('a,button,[role=tab],summary,label,h1,h2,h3,h4,p,span,li,td,th').forEach(function(el){if(el.children.length>3&&!/^(A|BUTTON)$/.test(el.tagName))return;var L=bgLum(el);var cur=getComputedStyle(el).color;var m=cur.match(/[0-9.]+/g);if(!m)return;var cl=(0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;if(Math.abs(cl-L)<0.45)el.style.setProperty('color',L<0.55?'#ffffff':'#0f172a','important');});}
function apply(light){clearPaints();document.documentElement.classList.toggle('sc-light',light);document.documentElement.classList.toggle('sc-dark',!light);if(document.body){document.body.classList.toggle('sc-light',light);document.body.classList.toggle('sc-dark',!light);}document.documentElement.setAttribute('data-theme',light?'light':'dark');try{localStorage.setItem('sc-theme',light?'light':'dark');}catch(e){}
document.querySelectorAll('button,a').forEach(function(b){var t=(b.textContent||'').trim();if(/^(Light mode|Dark mode)$/.test(t))b.textContent=light?'Dark mode':'Light mode';});
setTimeout(paint,60);setTimeout(paint,350);setTimeout(paint,900);}
document.addEventListener('click',function(e){var b=e.target.closest?e.target.closest('button,a'):null;if(!b)return;var t=(b.textContent||'').trim();var label=(b.getAttribute('aria-label')||'');if(/^(Light mode|Dark mode)$/.test(t)||/light and dark|light\/dark|theme/i.test(label)){e.preventDefault();e.stopImmediatePropagation();apply(!document.documentElement.classList.contains('sc-light'));}},true);
function init(){var saved=null;try{saved=localStorage.getItem('sc-theme');}catch(e){}apply(saved==='light');}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
var lastY=0,lastT=0,vel=0,dragging=false;
document.addEventListener('pointerdown',function(e){dragging=true;lastY=e.clientY;lastT=performance.now();vel=0;},true);
document.addEventListener('pointermove',function(e){if(!dragging)return;var now=performance.now();var dt=now-lastT;if(dt>0)vel=(lastY-e.clientY)/dt;lastY=e.clientY;lastT=now;},true);
document.addEventListener('pointerup',function(){dragging=false;var v=vel*16;if(Math.abs(v)<4)return;function step(){v*=0.94;if(Math.abs(v)<0.5)return;window.scrollBy(0,v);requestAnimationFrame(step);}requestAnimationFrame(step);},true);})();</script>
<style>/* theme-header-v54 */
html.sc-dark header,html.sc-dark header *,html.sc-dark aside,html.sc-dark aside *{color:#e2e8f0!important}
html.sc-dark main h1{color:#ffffff!important}html.sc-dark main h1+p{color:#cbd5e1!important}
html.sc-light header,html.sc-light header *{color:#0f172a!important}
html.sc-light main h1{color:#0f172a!important}html.sc-light main h1+p{color:#334155!important}
html.sc-dark button[aria-label="Toggle light and dark mode"]{background:#1e293b!important;color:#ffffff!important}
html.sc-light button[aria-label="Toggle light and dark mode"]{background:#ffffff!important;color:#0f172a!important}
</style>
<script>/* theme-repaint-v55 */(function(){function paint(){var light=document.documentElement.classList.contains('sc-light');var c=light?'#0f172a':'#ffffff';var m=light?'#334155':'#cbd5e1';
document.querySelectorAll('main h1').forEach(function(el){el.style.setProperty('color',c,'important');var p=el.nextElementSibling;if(p)p.style.setProperty('color',m,'important');});
document.querySelectorAll('body *').forEach(function(el){var r=el.getBoundingClientRect();if(r.top>=-5&&r.top<80&&r.height>0&&r.height<80&&el.children.length<=2&&(el.textContent||'').trim()){el.style.setProperty('color',light?'#0f172a':'#e2e8f0','important');}});}
function run(){paint();var n=0;var iv=setInterval(function(){paint();if(++n>14)clearInterval(iv);},600);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
document.addEventListener('click',function(){setTimeout(run,80);},true);})();</script>
<script>/* theme-observer-v56 */(function(){function paint(){var light=document.documentElement.classList.contains('sc-light');var c=light?'#0f172a':'#ffffff';var m=light?'#334155':'#cbd5e1';
document.querySelectorAll('main h1').forEach(function(el){el.style.setProperty('color',c,'important');var p=el.nextElementSibling;if(p)p.style.setProperty('color',m,'important');});
document.querySelectorAll('body *').forEach(function(el){var r=el.getBoundingClientRect();if(r.top>=-5&&r.top<80&&r.height>0&&r.height<80&&el.children.length<=2&&(el.textContent||'').trim()){el.style.setProperty('color',light?'#0f172a':'#e2e8f0','important');}});}
function run(){paint();setTimeout(paint,200);setTimeout(paint,600);setTimeout(paint,1200);setTimeout(paint,2500);}
new MutationObserver(run).observe(document.documentElement,{attributes:true,attributeFilter:['class']});
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();})();</script>
<style>/* scroll-drag-v57 */html{scroll-behavior:auto!important}body{-webkit-overflow-scrolling:touch;overscroll-behavior-y:auto;touch-action:pan-x pan-y}</style>
</body>
</html>
