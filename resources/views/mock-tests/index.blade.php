<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $track ? strtoupper($track).' mock test' : 'Mock tests' }} · Simplify Connect</title>@include('layouts.portal-styles') @include('layouts.brand-head')
<style>
.mock-page{min-height:100vh;background:radial-gradient(ellipse at 85% 5%,#263968 0,transparent 38%),radial-gradient(ellipse at 10% 80%,#28205e 0,transparent 42%),#0b142b;color:#edf3ff;font:16px/1.55 system-ui,sans-serif}
.mock-wrap{width:min(1080px,calc(100% - 32px));margin:auto}.mock-nav{display:flex;justify-content:space-between;align-items:center;padding:18px 0}
.mock-panel{max-width:760px;margin:clamp(24px,7vh,76px) auto;padding:clamp(22px,5vw,42px);border:1px solid #33466f;border-radius:24px;background:linear-gradient(145deg,#182544,#111a30);box-shadow:0 22px 70px #050a1855;transition:.22s ease}
.mock-panel:hover{border-color:#f47b36;box-shadow:0 0 0 4px #f47b3621,0 22px 60px #271a5218;transform:translateY(-2px)}
.mock-panel h1{color:#fff;font-size:clamp(2rem,6vw,3.4rem);line-height:1.03;letter-spacing:-.06em;margin:.35rem 0 .75rem}.mock-lede{color:#c6d3eb}
.mock-switch{display:flex;gap:8px;margin:22px 0}.mock-switch a{padding:9px 15px;border:1px solid #455779;border-radius:11px;text-decoration:none;font-weight:750;color:#c8d6f0;transition:.2s ease}
.mock-switch a:hover{border-color:#f47b36;box-shadow:0 0 0 3px #f47b3620;transform:translateY(-1px)}.mock-switch a[aria-current=page]{background:linear-gradient(120deg,rgba(132,104,235,.74),rgba(89,65,196,.54));color:#fff;border-color:#bca9ff;box-shadow:0 8px 22px #6545cf45}.mock-switch a:last-child[aria-current=page]{background:linear-gradient(120deg,rgba(132,104,235,.74),rgba(89,65,196,.54));border-color:#bca9ff}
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
<nav class="mock-switch" aria-label="Choose exam"><a href="{{ route('mock.tests.index', ['track' => 'jee']) }}" @if($track === 'jee') aria-current="page" @endif>JEE</a><a href="{{ route('mock.tests.index', ['track' => 'neet']) }}" @if($track === 'neet') aria-current="page" @endif>NEET</a><a href="{{ route('mock.tests.index', ['track' => 'prime']) }}" @if($track === 'prime') aria-current="page" @endif>SPF Prime</a></nav>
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
</main></div></body></html>
