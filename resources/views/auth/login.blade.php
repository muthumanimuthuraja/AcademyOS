<!doctype html>
<html lang="en">
<head>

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


<script id="summary-box-v82">(function(){function paint(){var light=document.documentElement.getAttribute('data-box')==='light';var bg=light?'#ffffff':'#16233f';var bd=light?'1px solid rgba(100,116,139,.35)':'1px solid rgba(148,163,184,.35)';document.querySelectorAll('main nav a,main article,main details,main section,main div[class*="metric"],main div[class*="card"],main div[class*="box"]').forEach(function(e){e.style.setProperty('background',bg,'important');e.style.setProperty('background-image','none','important');e.style.setProperty('border',bd,'important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('outline','none','important')})}paint();document.addEventListener('DOMContentLoaded',paint);window.addEventListener('load',paint);document.addEventListener('click',function(){setTimeout(paint,80);setTimeout(paint,400)});setInterval(paint,1200)})();</script><script id="whole-site-v89">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main article,main details,main section,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]').forEach(function(e){var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('h1,h2,h3,h4,p,span,strong,small,li,td,th,label,summary').forEach(function(x){x.style.setProperty('color','#ffffff','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,700)})();</script><style id="same-size-center-v90">main article,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]{height:100%!important;min-height:120px!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;box-sizing:border-box!important}main article *,main nav a *{text-align:center!important}main h1 span{-webkit-text-fill-color:#ffffff!important;color:#ffffff!important}</style><script id="detailed-design-v92">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){document.querySelectorAll('main table').forEach(function(tb){tb.querySelectorAll('tbody tr').forEach(function(r,i){var c=C[i%C.length];r.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');r.style.setProperty('height','44px','important');r.querySelectorAll('td,th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important');x.style.setProperty('background','transparent','important')})});tb.querySelectorAll('thead th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,800)})();</script><script id="all-boxes-v93">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main div').forEach(function(e){var h=e.offsetHeight,w=e.offsetWidth,tx=(e.textContent||'').trim();if(h<50||h>420||w<90||tx.length<3||tx.length>420)return;if(e.querySelector('table,svg,canvas,form'))return;var cs=getComputedStyle(e);if(parseFloat(cs.borderRadius)<6)return;var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('*').forEach(function(x){x.style.setProperty('color','#ffffff','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,900)})();</script></body>
</html>
