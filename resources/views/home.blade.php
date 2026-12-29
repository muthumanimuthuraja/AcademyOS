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
<script>/* no-blink-head-v58 */(function(){try{var t=localStorage.getItem('sc-theme');var l=t==='light';document.documentElement.classList.add(l?'sc-light':'sc-dark','sc-no-blink');document.documentElement.style.background=l?'#f8fafc':'#0b142b';document.documentElement.style.colorScheme=l?'light':'dark';}catch(e){document.documentElement.classList.add('sc-dark','sc-no-blink');document.documentElement.style.background='#0b142b';}})();</script>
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













<style>/* theme-header-v54 */
html.sc-dark header,html.sc-dark header *,html.sc-dark aside,html.sc-dark aside *{color:#e2e8f0!important}
html.sc-dark main h1{color:#ffffff!important}html.sc-dark main h1+p{color:#cbd5e1!important}
html.sc-light header,html.sc-light header *{color:#0f172a!important}
html.sc-light main h1{color:#0f172a!important}html.sc-light main h1+p{color:#334155!important}
html.sc-dark button[aria-label="Toggle light and dark mode"]{background:#1e293b!important;color:#ffffff!important}
html.sc-light button[aria-label="Toggle light and dark mode"]{background:#ffffff!important;color:#0f172a!important}
</style>


<style>/* scroll-drag-v57 */html{scroll-behavior:auto!important}body{-webkit-overflow-scrolling:touch;overscroll-behavior-y:auto;touch-action:pan-x pan-y}</style>
<style>/* tap-login-blink-v58 */
html{background:#0b142b}html.sc-light{background:#f8fafc}html.sc-no-blink *,html.sc-no-blink *::before,html.sc-no-blink *::after{transition:none!important;animation-duration:0.01ms!important}
a,button,[role=tab],summary,label,input,select,textarea{touch-action:manipulation;-webkit-tap-highlight-color:transparent}
html.sc-light input,html.sc-light textarea,html.sc-light select{background:#ffffff!important;color:#0f172a!important}
html.sc-dark input,html.sc-dark textarea,html.sc-dark select{background:#0b142b!important;color:#ffffff!important}
html.sc-dark body{background-color:#0b142b}html.sc-light body{background-color:#f8fafc}
</style>
<script>/* tap-login-blink-v58-js */(function(){var PAINT=['rgb(15, 23, 42)','rgb(51, 65, 85)','rgb(255, 255, 255)','rgb(226, 232, 240)','rgb(30, 58, 138)','rgb(224, 242, 254)','rgb(22, 35, 63)','rgb(239, 246, 255)','rgba(30, 48, 87, 0.9)'];
function clearPaints(){document.querySelectorAll('body *').forEach(function(el){if(!el.style)return;['color','background-color','background-image','border-color'].forEach(function(p){var v=el.style.getPropertyValue(p);if(v&&(PAINT.indexOf(v.trim())>=0||v.trim()==='none'&&p==='background-image'))el.style.removeProperty(p);});var b=el.style.getPropertyValue('background');if(b&&PAINT.indexOf(b.trim())>=0)el.style.removeProperty('background');});}
function lum(el){var cs=getComputedStyle(el);var s=(cs.backgroundColor||'')+' '+(cs.backgroundImage||'');var ms=s.match(/rgba?\([^)]+\)/g);if(!ms)return null;for(var i=0;i<ms.length;i++){var m=ms[i].match(/[0-9.]+/g);if(!m||m.length<3)continue;if(m.length>3&&parseFloat(m[3])<0.2)continue;return (0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;}return null;}
function bgLum(el){var n=el;while(n&&n!==document.documentElement){var L=lum(n);if(L!==null)return L;n=n.parentElement;}return document.documentElement.classList.contains('sc-light')?1:0;}
function paint(){var light=document.documentElement.classList.contains('sc-light');document.querySelectorAll('main div,main article,main section,main details,main li').forEach(function(el){var r=el.getBoundingClientRect();if(r.width<90||r.height<42)return;var cls=(el.className||'').toString().toLowerCase();if(/heat|bar|chart|tablist|progress|fill|track|circle|ring/.test(cls))return;if(el.querySelector('svg,canvas,table'))return;var L=lum(el);if(L===null)return;if(light&&L<0.4){el.style.setProperty('background','#ffffff','important');el.style.setProperty('background-image','none','important');}if(!light&&L>0.82){el.style.setProperty('background','#16233f','important');el.style.setProperty('background-image','none','important');}});
document.querySelectorAll('a,button,[role=tab],summary,label,h1,h2,h3,h4,p,span,li,td,th').forEach(function(el){if(el.children.length>3&&!/^(A|BUTTON)$/.test(el.tagName))return;var L=bgLum(el);var m=(getComputedStyle(el).color||'').match(/[0-9.]+/g);if(!m)return;var cl=(0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;if(Math.abs(cl-L)<0.45)el.style.setProperty('color',L<0.55?'#ffffff':'#0f172a','important');});
var c=light?'#0f172a':'#ffffff',mut=light?'#334155':'#cbd5e1';document.querySelectorAll('main h1').forEach(function(el){el.style.setProperty('color',c,'important');var p=el.nextElementSibling;if(p)p.style.setProperty('color',mut,'important');});
document.querySelectorAll('body *').forEach(function(el){var r=el.getBoundingClientRect();if(r.top>=-5&&r.top<80&&r.height>0&&r.height<80&&el.children.length<=2&&(el.textContent||'').trim())el.style.setProperty('color',light?'#0f172a':'#e2e8f0','important');});}
function apply(light){clearPaints();document.documentElement.classList.toggle('sc-light',light);document.documentElement.classList.toggle('sc-dark',!light);if(document.body){document.body.classList.toggle('sc-light',light);document.body.classList.toggle('sc-dark',!light);}document.documentElement.style.background=light?'#f8fafc':'#0b142b';document.documentElement.style.colorScheme=light?'light':'dark';try{localStorage.setItem('sc-theme',light?'light':'dark');}catch(e){}document.querySelectorAll('button,a').forEach(function(b){var t=(b.textContent||'').trim();if(/^(Light mode|Dark mode)$/.test(t))b.textContent=light?'Dark mode':'Light mode';});paint();}
document.addEventListener('click',function(e){var b=e.target.closest?e.target.closest('button,a'):null;if(!b)return;var t=(b.textContent||'').trim();var label=(b.getAttribute('aria-label')||'');if(/^(Light mode|Dark mode)$/.test(t)||/light and dark|theme/i.test(label)){e.preventDefault();e.stopImmediatePropagation();apply(!document.documentElement.classList.contains('sc-light'));}},true);
function init(){var saved=null;try{saved=localStorage.getItem('sc-theme');}catch(e){}apply(saved==='light');requestAnimationFrame(function(){requestAnimationFrame(function(){document.documentElement.classList.remove('sc-no-blink');});});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
var drag=null,suppress=false;
document.addEventListener('pointerdown',function(e){if(e.pointerType!=='mouse')return;if(e.target.closest&&e.target.closest('a,button,input,select,textarea,label,summary,[role=tab]'))return;drag={y:e.clientY,t:performance.now(),v:0,moved:0};},true);
document.addEventListener('pointermove',function(e){if(!drag||e.pointerType!=='mouse')return;var dy=drag.y-e.clientY;if(Math.abs(dy)>2){drag.moved+=Math.abs(dy);window.scrollBy(0,dy);var now=performance.now();if(now>drag.t)drag.v=dy/(now-drag.t);drag.y=e.clientY;drag.t=now;}},true);
document.addEventListener('pointerup',function(e){if(!drag||e.pointerType!=='mouse')return;var v=drag.v*16;if(drag.moved>12)suppress=true;drag=null;if(Math.abs(v)<4)return;function step(){v*=0.94;if(Math.abs(v)<0.5)return;window.scrollBy(0,v);requestAnimationFrame(step);}requestAnimationFrame(step);},true);
document.addEventListener('click',function(e){if(suppress){suppress=false;e.preventDefault();e.stopImmediatePropagation();}},true);})();</script>
</body>
</html>
