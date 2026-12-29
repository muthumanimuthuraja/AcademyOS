<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $track ? strtoupper($track).' mock test' : 'Mock tests' }} · Simplify Connect</title>@include('layouts.portal-styles') @include('layouts.brand-head')
<style>
.mock-page{min-height:100vh;background:radial-gradient(ellipse at 85% 5%,#263968 0,transparent 38%),radial-gradient(ellipse at 10% 80%,#28205e 0,transparent 42%),#0b142b;color:#edf3ff;font:16px/1.55 system-ui,sans-serif}
.mock-wrap{width:min(1080px,calc(100% - 32px));margin:auto}.mock-nav{display:flex;justify-content:space-between;align-items:center;padding:18px 0}
.mock-panel{max-width:920px;margin:clamp(24px,7vh,76px) auto;padding:clamp(22px,5vw,42px);border:1px solid #33466f;border-radius:24px;background:linear-gradient(145deg,#182544,#111a30);box-shadow:0 22px 70px #050a1855;transition:.22s ease}
.mock-panel:hover{border-color:#f47b36;box-shadow:0 0 0 4px #f47b3621,0 22px 60px #271a5218;transform:translateY(-2px)}
.mock-panel h1{color:#fff;font-size:clamp(2rem,6vw,3.4rem);line-height:1.03;letter-spacing:-.06em;margin:.35rem 0 .75rem}.mock-lede{color:#c6d3eb}
.mock-switch{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));grid-auto-rows:190px;align-items:stretch;gap:14px;margin:26px 0}
.mock-box{--hue:209;box-sizing:border-box;width:100%;height:100%;--glow:hsl(var(--hue) 87% 73%);position:relative;display:flex;flex-direction:column;justify-content:space-between;gap:14px;min-height:190px;padding:20px;border:1px solid hsl(var(--hue) 56% 49%);border-top:3px solid var(--glow);border-bottom-width:3px;border-radius:15px;background:radial-gradient(120% 140% at 15% 0%,hsl(var(--hue) 85% 46%),transparent 60%),linear-gradient(155deg,hsl(var(--hue) 78% 36%),hsl(var(--hue) 72% 20%));box-shadow:inset 0 5px 16px hsl(var(--hue) 87% 60%/.14),0 6px 22px hsl(var(--hue) 87% 59%/.19);color:#fff;text-decoration:none;transition:transform .18s ease,box-shadow .18s ease}
.mock-box-neet{--hue:29}.mock-box-prime{--hue:155}
.mock-box:hover,.mock-box:focus-visible{transform:translateY(-3px);box-shadow:0 0 22px hsl(var(--hue) 90% 70%/.4);outline:2px solid #ff892f;outline-offset:2px}
.mock-box[aria-current=page]{outline:3px solid var(--glow);outline-offset:2px;box-shadow:0 0 26px hsl(var(--hue) 90% 70%/.55)}
.mock-box .entry-glyph{width:52px;height:52px;border-radius:12px;background:#0b132d88;color:var(--glow);border:1px solid hsl(var(--hue) 60% 58%/.55)}
.mock-box .entry-glyph svg{width:30px;height:30px}
.mock-box strong{font-size:1.65rem;line-height:1.1;letter-spacing:-.02em}
.mock-box small{display:block;margin-top:6px;color:#e2eaff;font-size:.9rem;line-height:1.45}
.mock-box-arrow{align-self:flex-end;font-size:1.3rem;color:var(--glow);line-height:1}
.mock-box-sel{position:absolute;top:14px;right:14px;padding:3px 9px;border-radius:999px;background:var(--glow);color:#0b142b;font-size:.72rem;font-weight:800;letter-spacing:.04em}
@media(max-width:640px){.mock-switch{grid-template-columns:1fr;grid-auto-rows:132px;gap:12px}.mock-box{min-height:132px;padding:16px}.mock-box strong{font-size:1.45rem}}
.mock-field{margin:17px 0}.mock-field label{display:block;font-weight:700;margin-bottom:6px;color:#f4f7ff}
.mock-field select,.mock-field input{width:100%;min-height:52px;padding:12px 14px;border:1px solid #455779;border-radius:11px;background:#111a30;color:#edf3ff;font:inherit;transition:box-shadow .2s,border-color .2s}
.mock-field select:hover,.mock-field input:hover{border-color:#f47b36;box-shadow:0 0 0 3px #f47b3620}.mock-field select:focus-visible,.mock-field input:focus-visible{outline:3px solid #f47b36;outline-offset:2px}
.mock-submit{width:100%;min-height:54px;padding:12px 18px;border:1px solid #f47b36;border-radius:12px;background:linear-gradient(110deg,#5032bd,#332270);color:#fff;font:inherit;font-weight:800;cursor:pointer;transition:transform .18s,box-shadow .18s}
.mock-submit:hover{transform:translateY(-2px);box-shadow:0 0 0 3px #f47b3650,0 12px 28px #3b26772c}
.mock-alert{padding:12px 14px;border:1px solid #ff9b82;border-radius:12px;background:#422938;color:#ffe1d7}
.mock-note{margin:18px 0 0;padding-top:15px;border-top:1px solid #33466f;color:#b8c7e2;font-size:.88rem}.mock-kicker{font-size:.75rem;font-weight:800;letter-spacing:.15em;text-transform:uppercase;color:#9fc7ff}
.mock-classes{display:grid;gap:.75rem}.mock-classes a{display:flex;justify-content:space-between;padding:1rem;border:1px solid rgba(190,170,255,.42);border-radius:12px;background:linear-gradient(135deg,rgba(132,104,235,.34),rgba(89,65,196,.22));color:#edf3ff;text-decoration:none;font-weight:750;transition:.2s ease;-webkit-backdrop-filter:blur(12px);backdrop-filter:blur(12px)}.mock-classes a:hover,.mock-classes a:focus-visible{border-color:#d6c9ff;background:linear-gradient(135deg,rgba(132,104,235,.56),rgba(89,65,196,.38));box-shadow:0 0 0 3px #9b7aff24;transform:translateY(-1px)}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{transition:none!important}}
.mock-empty{padding:1.15rem;border:1px solid #455779;border-radius:14px;background:#172341}.mock-empty strong{color:#fff}.mock-empty p{color:#c6d3eb}.mock-empty a{color:#9fc7ff}
</style></head>
<body class="mock-page">@include('layouts.app-loading')<div class="mock-wrap">
<header class="mock-nav"><a href="{{ route('home') }}" class="entry-brand">@include('components.brand-logo')</a><a class="entry-link" href="{{ route('login') }}">Account sign in</a></header>
<main class="mock-panel"><div class="mock-kicker">SIMPLIFY CONNECT · MOCK TESTS</div>
<h1>{{ $track ? strtoupper($track === 'prime' ? 'SPF Prime' : $track) : 'Choose your exam' }}</h1>
<p class="mock-lede">{{ $track ? 'Enter your roll number. Your class and exams open automatically.' : 'Tap your exam to continue.' }}</p>
<nav class="mock-switch" aria-label="Choose exam">
<a class="mock-box mock-box-jee" href="{{ route('mock.tests.index', ['track' => 'jee']) }}" @if($track === 'jee') aria-current="page" @endif>@if($track === 'jee')<span class="mock-box-sel">Selected</span>@endif<span class="entry-glyph" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1.6"/><ellipse cx="12" cy="12" rx="10" ry="4.2"/><ellipse cx="12" cy="12" rx="10" ry="4.2" transform="rotate(60 12 12)"/><ellipse cx="12" cy="12" rx="10" ry="4.2" transform="rotate(120 12 12)"/></svg></span><span><strong>JEE</strong><small>Class 11 &amp; 12<br>75 questions</small></span><span class="mock-box-arrow" aria-hidden="true">→</span></a>
<a class="mock-box mock-box-neet" href="{{ route('mock.tests.index', ['track' => 'neet']) }}" @if($track === 'neet') aria-current="page" @endif>@if($track === 'neet')<span class="mock-box-sel">Selected</span>@endif<span class="entry-glyph" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7.5-4.6-9.3-9C1.2 8.2 3.4 5 6.6 5c2 0 3.9 1.1 5.4 3 1.5-1.9 3.4-3 5.4-3 3.2 0 5.4 3.2 3.9 7-1.8 4.4-9.3 9-9.3 9Z"/><path d="M4 12h4l2-3 3 5 2-2h5"/></svg></span><span><strong>NEET</strong><small>Class 11 &amp; 12<br>180 questions</small></span><span class="mock-box-arrow" aria-hidden="true">→</span></a>
<a class="mock-box mock-box-prime" href="{{ route('mock.tests.index', ['track' => 'prime']) }}" @if($track === 'prime') aria-current="page" @endif>@if($track === 'prime')<span class="mock-box-sel">Selected</span>@endif<span class="entry-glyph" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22v-8"/><path d="M12 14C12 9 8.5 5.5 3.5 5.5c0 5 3 8.5 8.5 8.5Z"/><path d="M12 11c0-4 3-7 8-7 0 4.5-2.7 7.5-8 7Z"/></svg></span><span><strong>SPF Prime</strong><small>Class 6 to 10<br>50 questions</small></span><span class="mock-box-arrow" aria-hidden="true">→</span></a>
</nav>
@foreach($errors->all() as $error)<p class="mock-alert" role="alert">{{ $error }}</p>@endforeach
@if ($track)
<form method="post" action="{{ route('mock.tests.access') }}">@csrf
<input type="hidden" name="track" value="{{ $track }}">
<div class="mock-field"><label for="roll">Roll number</label><input id="roll" name="roll" type="text" required maxlength="40" autocomplete="off" autofocus value="{{ old('roll') }}" placeholder="{{ $track === 'prime' ? 'Example: A-6001' : 'Example: AA-11101' }}"></div>
<div class="mock-field"><label for="password">Password</label><input id="password" name="password" type="password" required maxlength="72" autocomplete="current-password">
    @include('auth.password-visibility')</div>
<button class="mock-submit" type="submit">Continue <span aria-hidden="true">→</span></button>
<p class="mock-note">Password is your roll number, unless your institution gave you another password.</p></form>
<p class="mock-note"><a href="{{ route('password.request') }}">Forgot password?</a> · <a href="{{ route('login') }}">Faculty / Demo / Principal sign in</a></p>
@endif
</main></div><script id="summary-box-v82">(function(){function paint(){var light=document.documentElement.getAttribute('data-box')==='light';var bg=light?'#ffffff':'#16233f';var bd=light?'1px solid rgba(100,116,139,.35)':'1px solid rgba(148,163,184,.35)';document.querySelectorAll('main nav a,main article,main details,main section,main div[class*="metric"],main div[class*="card"],main div[class*="box"]').forEach(function(e){e.style.setProperty('background',bg,'important');e.style.setProperty('background-image','none','important');e.style.setProperty('border',bd,'important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('outline','none','important')})}paint();document.addEventListener('DOMContentLoaded',paint);window.addEventListener('load',paint);document.addEventListener('click',function(){setTimeout(paint,80);setTimeout(paint,400)});setInterval(paint,1200)})();</script></body></html>
