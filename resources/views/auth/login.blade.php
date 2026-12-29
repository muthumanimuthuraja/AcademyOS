<!doctype html>
<html lang="en">
<head>
<script>/* no-blink-head-v58 */(function(){try{var t=localStorage.getItem('sc-theme');var l=t==='light';document.documentElement.classList.add(l?'sc-light':'sc-dark','sc-no-blink');document.documentElement.style.background=l?'#f8fafc':'#0b142b';document.documentElement.style.colorScheme=l?'light':'dark';}catch(e){document.documentElement.classList.add('sc-dark','sc-no-blink');document.documentElement.style.background='#0b142b';}})();</script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · Simplify Connect</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;font:16px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif;color:#172033;background:#f5f4fb}
        .sc-login a{color:#5941c4;text-decoration:none;font-weight:700}.sc-login a:hover{color:#c45f2a}
        .shell{min-height:100vh;display:grid;grid-template-columns:minmax(0,1fr) minmax(420px,1fr)}
        .hero{background:radial-gradient(ellipse at 88% 14%,#6855ad 0,transparent 42%),linear-gradient(145deg,#18173b,#282052 62%,#392456);color:#fff;padding:clamp(30px,7vw,100px);display:flex;flex-direction:column;justify-content:center}
        .brand{display:inline-flex;align-items:center;width:max-content;max-width:100%;padding:8px 12px;border-radius:13px;background:#fff}
        .brand:focus-visible{outline:3px solid #ffd0b1;outline-offset:5px}
        .hero h1{max-width:650px;margin:42px 0 14px;font-size:clamp(36px,5.2vw,68px);line-height:1.04;letter-spacing:-.055em}
        .hero p{max-width:560px;color:#e5e4f6;font-size:1.1rem}
        .hero-note{display:flex;gap:12px;align-items:center;margin-top:26px;color:#d8d4f0;font-size:.9rem}
        .hero-dot{width:10px;height:10px;border-radius:50%;background:#fe8542;box-shadow:0 0 16px #fe8542}
        .formside{display:grid;place-items:center;padding:clamp(24px,5vw,56px)}
        .card{width:min(100%,480px);padding:clamp(22px,4vw,36px);border:1px solid #d8d2f4;border-radius:22px;background:linear-gradient(145deg,rgba(255,255,255,.82),rgba(244,240,255,.66));box-shadow:0 24px 60px #24195518,inset 0 1px #fff;backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px)}
        .eyebrow{color:#6554bd;font-size:.76rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase}
        .card h2{margin:8px 0 4px;font-size:2rem;letter-spacing:-.04em}
        .intro{margin:0 0 20px;color:#667085}
        .account-types{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:18px 0 20px;padding:5px;border:1px solid #d8d2f4;border-radius:13px;background:rgba(236,234,243,.58);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px)}
        .visually-hidden{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
        .account-type{position:relative}
        .account-type input{position:absolute;opacity:0;width:1px;height:1px}
        .account-type span{display:grid;place-items:center;min-height:46px;padding:8px;border:1px solid transparent;border-radius:9px;color:#50596d;font-weight:700;text-align:center;cursor:pointer}
        .account-type input:checked+span{border-color:#d8d2f4;background:#fff;color:#4030a4;box-shadow:0 2px 8px #201a4512}
        .account-type input:focus-visible+span{outline:3px solid #8a7df0;outline-offset:2px}
        .field{margin:16px 0}
        label.field-label{display:block;margin:0 0 6px;font-size:.92rem;font-weight:700}
        input.text-input,select.text-input{width:100%;min-height:50px;padding:12px 14px;border:1px solid #cfd3df;border-radius:10px;background:rgba(255,255,255,.64);color:#172033;font:inherit;backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px)}
        input.text-input:focus-visible{outline:3px solid #8a7df0;outline-offset:2px;border-color:#6654d0}
        .help{margin:6px 0 0;color:#687386;font-size:.83rem}
        .error{color:#b4233e}
        .submit{width:100%;min-height:52px;margin-top:12px;border:1px solid #bca9ff;border-radius:11px;background:linear-gradient(120deg,rgba(89,65,196,.88),rgba(196,95,42,.72));color:#fff;font:inherit;font-weight:800;cursor:pointer;box-shadow:0 10px 24px #503cbd30;backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px)}
        .submit:hover{filter:brightness(1.08)}
        .submit:focus-visible{outline:3px solid #9288ff;outline-offset:3px}
        .security-note{margin:16px 0 0;color:#697386;font-size:.82rem;text-align:center}
        [hidden]{display:none!important}
        @media(max-width:820px){.shell{grid-template-columns:1fr}.hero{padding:28px 24px 34px}.hero h1{margin-top:28px;font-size:38px}.hero p{font-size:1rem}.formside{padding:34px 24px}}
    </style>
    @include('layouts.brand-head')
</head>
<body class="sc-login">@include('layouts.app-loading')
<div class="shell">
    <aside class="hero">
        <a class="brand" href="{{ route('home') }}">@include('components.brand-logo')</a>
        <h1>One learning space. Every next step.</h1>
        <p>Sign in to reach your classes, JEE mocks, published results, and institution workspace.</p>
        <div class="hero-note"><span class="hero-dot" aria-hidden="true"></span><span>Choose Student or Faculty / Admin to continue.</span></div>
    </aside>
    <main class="formside">
        <div class="card">
            <div class="eyebrow">Simplify Connect</div>
            <h2>Welcome back</h2>
            <p class="intro">Use the account details linked to your institution.</p>
            @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
            <form method="POST" action="{{ route('login.submit') }}">
                @csrf
                <fieldset class="account-types">
                    <legend class="visually-hidden">Choose account type</legend>
                    <label class="account-type">
                        <input type="radio" name="account_type" value="student" @checked(old('account_type', 'student') === 'student')>
                        <span>Student</span>
                    </label>
                    <label class="account-type">
                        <input type="radio" name="account_type" value="staff" @checked(old('account_type') === 'staff')>
                        <span>Faculty / Admin</span>
                    </label>
                </fieldset>
                <div class="field" id="email-field" @if(old('account_type', 'student') === 'student') hidden @endif>
                    <label class="field-label" for="email">Email address or faculty username</label>
                    <input class="text-input" id="email" type="text" name="email" value="{{ old('email') }}" autocomplete="username">
                </div>
                <div class="field" id="student-class-field" @if(old('account_type', 'student') !== 'student') hidden @endif>
                    <label class="field-label" for="class-id">Class</label>
                    <select class="text-input" id="class-id" name="class_id">
                        <option value="">Choose your class</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" @selected((string) old('class_id') === (string) $class->id)>{{ $class->name }} ({{ $class->academic_year }}) · {{ $class->branch_name }} · {{ $class->institution_name }}</option>
                        @endforeach
                        @if($spfClasses->isNotEmpty())
                            <option value="prime" @selected(in_array(old('class_id'), ['prime','spf'], true))>Prime Foundation</option>
                        @endif
                    </select>
                </div>
                <div class="field" id="student-roll-field" @if(old('account_type', 'student') !== 'student') hidden @endif>
                    <label class="field-label" for="roll">Student roll number</label>
                    <input class="text-input" id="roll" type="text" name="roll" value="{{ old('roll') }}" autocomplete="username" maxlength="40">
                    <p class="help" id="roll-help">Use the roll number provided by your institute.</p>
                </div>
                <div class="field">
                    <label class="field-label" for="password">Password</label>
                    <input class="text-input" id="password" type="password" name="password" autocomplete="current-password" required>
    @include('auth.password-visibility')
                </div>
                @foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
                <button class="submit" type="submit">Sign in</button>
                <p class="security-note" id="signin-note">Students choose their class, then enter their roll number and password.</p>
            </form>
            <p><a href="{{ route('password.request') }}">Forgot password?</a></p>
        </div>
    </main>
</div>
<script>
(() => {
    const emailField = document.getElementById('email-field');
    const emailInput = document.getElementById('email');
    const classField = document.getElementById('student-class-field');
    const classInput = document.getElementById('class-id');
    const rollField = document.getElementById('student-roll-field');
    const rollInput = document.getElementById('roll');
    const rollHelp = document.getElementById('roll-help');
    const sync = () => {
        const student = document.querySelector('input[name="account_type"]:checked')?.value === 'student';
        emailField.hidden = student;
        emailInput.required = !student;
        classField.hidden = !student;
        classInput.disabled = !student;
        classInput.required = student;
        const ready = student && !!classInput.value;
        rollHelp.textContent = classInput.value === 'prime'
            ? 'Prime Foundation: enter your roll number like A-6001 or B-6001. Password is your roll number.'
            : 'Simplify JEE: enter your roll number like A-12101, AA-11101, B-12101, BB-11101 or E-12101. Password is your roll number.';
        rollField.hidden = !ready;
        rollInput.disabled = !ready;
        rollInput.required = ready;
    };
    document.querySelectorAll('input[name="account_type"]').forEach(input => input.addEventListener('change', sync));
    classInput.addEventListener('change', () => {
        rollInput.value = '';
        document.getElementById('password').value = '';
        sync();
        if (classInput.value) rollInput.focus();
    });
    sync();
})();
</script>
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
