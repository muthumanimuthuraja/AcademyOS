<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ strtoupper($track) }} mock test · Simplify Connect</title>@include('layouts.portal-styles') @include('layouts.brand-head')
<style>
.mock-page{min-height:100vh;background:radial-gradient(ellipse at 85% 5%,#ffeadc 0,transparent 32%),#f7f5fb;color:#241945;font:16px/1.55 system-ui,sans-serif}
.mock-wrap{width:min(1080px,calc(100% - 32px));margin:auto}.mock-nav{display:flex;justify-content:space-between;align-items:center;padding:18px 0}
.mock-panel{max-width:650px;margin:clamp(24px,7vh,76px) auto;padding:clamp(22px,5vw,42px);border:1px solid #e5deef;border-radius:24px;background:#fff;box-shadow:0 18px 55px #271a5212;transition:.22s ease}
.mock-panel:hover{border-color:#f47b36;box-shadow:0 0 0 4px #f47b3621,0 22px 60px #271a5218;transform:translateY(-2px)}
.mock-panel h1{font-size:clamp(2rem,6vw,3.4rem);line-height:1.03;letter-spacing:-.06em;margin:.35rem 0 .75rem}.mock-lede{color:#655d78}
.mock-switch{display:flex;gap:8px;margin:22px 0}.mock-switch a{padding:9px 15px;border:1px solid #dfd8eb;border-radius:11px;text-decoration:none;font-weight:750;color:#3b2a7c;transition:.2s ease}
.mock-switch a:hover{border-color:#f47b36;box-shadow:0 0 0 3px #f47b3620;transform:translateY(-1px)}.mock-switch a[aria-current=page]{background:#392477;color:#fff;border-color:#392477}
.mock-field{margin:17px 0}.mock-field label{display:block;font-weight:700;margin-bottom:6px}
.mock-field select,.mock-field input{width:100%;min-height:52px;padding:12px 14px;border:1px solid #d7d1e3;border-radius:11px;background:#fff;color:#201a35;font:inherit;transition:box-shadow .2s,border-color .2s}
.mock-field select:hover,.mock-field input:hover{border-color:#f47b36;box-shadow:0 0 0 3px #f47b3620}.mock-field select:focus-visible,.mock-field input:focus-visible{outline:3px solid #f47b36;outline-offset:2px}
.mock-submit{width:100%;min-height:54px;padding:12px 18px;border:1px solid #f47b36;border-radius:12px;background:linear-gradient(110deg,#5032bd,#332270);color:#fff;font:inherit;font-weight:800;cursor:pointer;transition:transform .18s,box-shadow .18s}
.mock-submit:hover{transform:translateY(-2px);box-shadow:0 0 0 3px #f47b3650,0 12px 28px #3b26772c}
.mock-alert{padding:12px 14px;border:1px solid #f6ae84;border-radius:12px;background:#fff6f0;color:#842f08}
.mock-note{margin:18px 0 0;padding-top:15px;border-top:1px solid #eee8f4;color:#6d657d;font-size:.88rem}.mock-kicker{font-size:.75rem;font-weight:800;letter-spacing:.15em;text-transform:uppercase;color:#5b45bc}
.mock-classes{display:grid;gap:.75rem}.mock-classes a{display:flex;justify-content:space-between;padding:1rem;border:1px solid #dfd8eb;border-radius:12px;color:#392477;text-decoration:none;font-weight:750}.mock-classes a:hover,.mock-classes a:focus-visible{border-color:#f47b36;background:#fff6ef}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{transition:none!important}}
</style></head>
<body class="mock-page"><div class="mock-wrap">
<header class="mock-nav"><a href="{{ route('home') }}" class="entry-brand">@include('components.brand-logo')</a><a class="entry-link" href="{{ route('login') }}">Account sign in</a></header>
<main class="mock-panel"><div class="mock-kicker">SIMPLIFY CONNECT · MOCK TESTS</div>
<h1>Start your {{ strtoupper($track) }} mock</h1>
<p class="mock-lede">Choose your class and sign in to your assigned mock. {{ $track === 'jee' ? '75' : '180' }} questions.</p>
<nav class="mock-switch" aria-label="Choose exam"><a href="{{ route('mock.tests.index', ['track' => 'jee']) }}" @if($track === 'jee') aria-current="page" @endif>JEE</a><a href="{{ route('mock.tests.index', ['track' => 'neet']) }}" @if($track === 'neet') aria-current="page" @endif>NEET</a></nav>
@foreach($errors->all() as $error)<p class="mock-alert" role="alert">{{ $error }}</p>@endforeach
@if ($chosenClass)
<p><strong>{{ $chosenClass->label }}</strong> · <a href="{{ route('mock.tests.index', ['track' => $track]) }}">Change class</a></p>
<form method="post" action="{{ route('mock.tests.access') }}">@csrf
<input type="hidden" name="track" value="{{ $track }}">
<input type="hidden" name="batch_id" value="{{ $chosenClass->id }}">
<div class="mock-field"><label for="roll">Student roll number</label><input id="roll" name="roll" type="text" required maxlength="40" autocomplete="off" value="{{ old('roll') }}" placeholder="Enter your roll number"></div>
<div class="mock-field"><label for="password">Password</label><input id="password" name="password" type="password" required maxlength="72" autocomplete="current-password">
    @include('auth.password-visibility')</div>
<button class="mock-submit" type="submit">Continue to mock test <span aria-hidden="true">→</span></button>
<p class="mock-note">Use the student password provided by your institution.</p></form>
<p class="mock-note"><a href="{{ route('password.request') }}">Forgot password?</a></p>
@else
<nav class="mock-classes" aria-label="Choose your class">
@forelse ($classes as $class)
    <a href="{{ route('mock.tests.index', ['track' => $track, 'class' => $class->id]) }}">{{ $class->label }} <span aria-hidden="true">→</span></a>
@empty
    <p>No eligible classes have a published {{ strtoupper($track) }} mock yet.</p>
@endforelse
</nav>
@endif
</main></div></body></html>