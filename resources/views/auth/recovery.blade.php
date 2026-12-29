<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Password recovery · Simplify Connect</title>
@include('layouts.portal-styles')
@include('layouts.brand-head')
<style>
body{margin:0;min-height:100vh;padding:24px;background:radial-gradient(ellipse at 70% 0%,#1a2850 0,transparent 57%),#090f20;color:#f0f5ff;font:16px/1.55 system-ui,sans-serif}
.recovery{max-width:500px;margin:6vh auto;padding:clamp(24px,5vw,40px);background:linear-gradient(145deg,rgba(31,48,83,.82),rgba(17,26,48,.76));border-radius:1.25rem;border:1px solid #536b96;border-top:3px solid #ff892f;box-shadow:0 20px 60px #05081566,inset 0 1px #ffffff18;-webkit-backdrop-filter:blur(18px);backdrop-filter:blur(18px)}
.recovery .account-brand{display:inline-flex;padding:8px 12px;border-radius:12px;background:#fff}
.recovery h1{line-height:1.1;letter-spacing:-.04em}
.recovery p{color:#c4d2e9}.recovery a{color:#9ddaff}.recovery [role=alert]{color:#ffb8c5}.recovery [role=status]{color:#b8f0d8}
.recovery label{display:block;margin-top:1rem;font-weight:650}
.recovery input{display:block;width:100%;padding:.75rem;border:1px solid #4a5e85;border-radius:.55rem;background:rgba(13,22,42,.68);color:#f0f5ff;font:inherit;-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}
.recovery button{margin-top:1rem;background:linear-gradient(120deg,rgba(169,221,255,.38),rgba(132,104,235,.58));color:#fff;border:1px solid #bca9ff;border-radius:.55rem;padding:.8rem 1rem;font:inherit;font-weight:750;cursor:pointer;-webkit-backdrop-filter:blur(12px);backdrop-filter:blur(12px)}
.recovery button:hover{filter:brightness(1.1)}.recovery-help{margin-top:1.25rem;padding:1rem;border:1px solid #46618d;border-radius:.75rem;background:rgba(16,27,49,.62);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}.recovery-help h2{margin:0;font-size:1rem}.recovery-help p{margin:.4rem 0 0}.recovery :focus-visible{outline:3px solid #ff892f;outline-offset:3px}
@media(max-width:540px){.recovery{margin:1rem}}
</style></head>
<body><main class="recovery">
<a class="account-brand" href="{{ route('home') }}" aria-label="Simplify Connect home">@include('components.brand-logo')</a>
<h1>{{ isset($token) ? 'Choose a new password' : 'Reset your password' }}</h1>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
@foreach ($errors->all() as $error) <p role="alert">{{ $error }}</p> @endforeach
<form method="post" action="{{ isset($token) ? route('password.reset.submit') : route('password.email') }}">
    @csrf
    @isset($token)<input type="hidden" name="token" value="{{ $token }}">@endisset
    <label for="email">Verified account email</label>
    <input id="email" name="email" value="{{ old('email', $email ?? '') }}" type="email" autocomplete="email" required>
    @isset($token)
        <label for="password">New password</label><input id="password" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
    @include('auth.password-visibility')
        <label for="confirmation">Confirm password</label><input id="confirmation" type="password" name="password_confirmation" minlength="12" maxlength="72" autocomplete="new-password" required>
    @endisset
    <button>{{ isset($token) ? 'Save new password' : 'Send reset link' }}</button>
</form>
<section class="recovery-help" aria-labelledby="recovery-help-title">
<h2 id="recovery-help-title">Are you a student?</h2>
<p>Student sign-in uses your <strong>class, roll number and password</strong>, not an email address. If you do not know your password, ask your institution administrator to reset it from Student records → Passwords.</p>
</section>
<p>For faculty and administrators, use the verified email address assigned to your workspace.
@if (config('academy.recovery_contact')) <a href="mailto:{{ config('academy.recovery_contact') }}">Contact recovery support</a>. @endif</p>
<p><a href="{{ route('login') }}">Back to sign in</a></p>
</main>

<script id="summary-box-v82">(function(){function paint(){var light=document.documentElement.getAttribute('data-box')==='light';var bg=light?'#ffffff':'#16233f';var bd=light?'1px solid rgba(100,116,139,.35)':'1px solid rgba(148,163,184,.35)';document.querySelectorAll('main nav a,main article,main details,main section,main div[class*="metric"],main div[class*="card"],main div[class*="box"]').forEach(function(e){e.style.setProperty('background',bg,'important');e.style.setProperty('background-image','none','important');e.style.setProperty('border',bd,'important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('outline','none','important')})}paint();document.addEventListener('DOMContentLoaded',paint);window.addEventListener('load',paint);document.addEventListener('click',function(){setTimeout(paint,80);setTimeout(paint,400)});setInterval(paint,1200)})();</script><script id="whole-site-v89">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main article,main details,main section,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]').forEach(function(e){var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('h1,h2,h3,h4,p,span,strong,small,li,td,th,label,summary').forEach(function(x){x.style.setProperty('color','#ffffff','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,700)})();</script><style id="same-size-center-v90">main article,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]{height:100%!important;min-height:120px!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;box-sizing:border-box!important}main article *,main nav a *{text-align:center!important}main h1 span{-webkit-text-fill-color:#ffffff!important;color:#ffffff!important}</style><script id="detailed-design-v92">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){document.querySelectorAll('main table').forEach(function(tb){tb.querySelectorAll('tbody tr').forEach(function(r,i){var c=C[i%C.length];r.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');r.style.setProperty('height','44px','important');r.querySelectorAll('td,th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important');x.style.setProperty('background','transparent','important')})});tb.querySelectorAll('thead th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,800)})();</script><script id="all-boxes-v93">(function(){var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main div').forEach(function(e){var h=e.offsetHeight,w=e.offsetWidth,tx=(e.textContent||'').trim();if(h<50||h>420||w<90||tx.length<3||tx.length>420)return;if(e.querySelector('table,svg,canvas,form'))return;var cs=getComputedStyle(e);if(parseFloat(cs.borderRadius)<6)return;var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('*').forEach(function(x){x.style.setProperty('color','#ffffff','important')})})}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,900)})();</script></body></html>
