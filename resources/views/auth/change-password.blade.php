<!doctype html>
<html lang="en">
<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Change your password · Simplify Connect</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:radial-gradient(ellipse at 70% 0%,#1a2850 0,transparent 57%),#090f20;font:16px/1.5 system-ui,sans-serif;color:#f0f5ff}
        main{width:min(100%,480px);padding:32px;background:linear-gradient(145deg,rgba(31,48,83,.82),rgba(17,26,48,.76));border:1px solid #536b96;border-top:3px solid #ff892f;border-radius:20px;box-shadow:0 24px 80px #05051455,inset 0 1px #ffffff18;-webkit-backdrop-filter:blur(18px);backdrop-filter:blur(18px)}
        .account-brand{display:inline-flex;padding:8px 12px;border-radius:12px;background:#fff}
        h1{margin:0 0 8px;font-size:1.8rem}p{color:#c4d2e9}.field{margin:18px 0}label{display:block;margin-bottom:6px;font-weight:700}
        input{width:100%;min-height:50px;padding:12px;border:1px solid #4a5e85;border-radius:10px;background:rgba(13,22,42,.68);color:#f0f5ff;font:inherit;-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}
        input:focus-visible,button:focus-visible{outline:3px solid #ff892f;outline-offset:2px}
        button{width:100%;min-height:50px;margin-top:10px;border:1px solid #bca9ff;border-radius:10px;background:linear-gradient(120deg,rgba(169,221,255,.38),rgba(132,104,235,.58));color:#fff;font:inherit;font-weight:800;cursor:pointer;-webkit-backdrop-filter:blur(12px);backdrop-filter:blur(12px)}
        .error,.error p{color:#ffb8c5}
    </style>
    @include('layouts.brand-head')
</head>
<body><main>
    <a class="account-brand" href="{{ route('home') }}" aria-label="Simplify Connect home">@include('components.brand-logo')</a>
    <div class="eyebrow">Simplify Connect · Account security</div>
    <h1>Choose your password</h1>
    <p>Your temporary password has worked. Set a private password of at least 12 characters before continuing.</p>
    @if($errors->any())<div class="error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <form method="post" action="{{ route('password.update') }}">
        @csrf
        <div class="field"><label for="password">New password</label><input id="password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
    @include('auth.password-visibility')</div>
        <div class="field"><label for="password_confirmation">Confirm new password</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></div>
        <button type="submit">Save password and continue</button>
    </form>
</main>

<style id="same-size-center-v90">main article,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]{height:100%!important;min-height:120px!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;box-sizing:border-box!important}main article *,main nav a *{text-align:center!important}main h1 span{-webkit-text-fill-color:#ffffff!important;color:#ffffff!important}</style><script id="rest-before-v95">(function(){if(location.pathname==='/'||location.pathname==='')return;var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main article,main details,main section,main nav a,main div').forEach(function(e){var h=e.offsetHeight,w=e.offsetWidth,tx=(e.textContent||'').trim();var big=e.matches('article,details,section,nav a');if(!big&&(h<50||h>420||w<90||tx.length<3||tx.length>420||e.querySelector('table,svg,canvas,form')||parseFloat(getComputedStyle(e).borderRadius)<6))return;var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('h1,h2,h3,h4,p,span,strong,small,li,td,th,label,summary').forEach(function(x){x.style.setProperty('color','#ffffff','important')})});document.querySelectorAll('main table tbody tr').forEach(function(r,i){var c=C[i%C.length];r.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');r.querySelectorAll('td,th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important');x.style.setProperty('background','transparent','important')})});var h=[].slice.call(document.querySelectorAll('h2')).find(function(e){return e.textContent.trim()==='My Attendance'});if(h&&!document.getElementById('dec-box')){var sec=h.parentElement;var decBox=[].slice.call(sec.querySelectorAll('div')).some(function(d){return d.textContent.indexOf('December 2026')>-1&&d.textContent.length<120});if(!decBox){var d=document.createElement('div');d.id='dec-box';d.innerHTML='<div style="font-size:28px;font-weight:800;color:#fff">-</div><div style="color:#fff">December 2026</div><div style="color:#fff">December attendance not yet marked in the imported file</div>';d.style.cssText='background:linear-gradient(135deg,#38bdf833,#16233f 62%);border:none;border-radius:16px;padding:16px;margin-top:12px;max-width:320px;color:#fff';sec.appendChild(d)}}}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,900)})();</script></body></html>
