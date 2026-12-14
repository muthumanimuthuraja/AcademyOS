@extends('layouts.workspace')
@section('title', strtoupper($track).' mock tests')
@section('content')
@include('jee.style')
<style>
.mock-lobby{--lobby-purple:var(--accent);--lobby-orange:#f47b36;color:var(--ink)}
.mock-lobby .jee-hero{background:linear-gradient(115deg,#182544,#25163f);border:1px solid var(--line);border-top:3px solid var(--lobby-orange);border-radius:22px;color:#fff;padding:clamp(22px,5vw,42px);box-shadow:0 18px 55px #0002}
.mock-lobby .jee-hero p{color:#d6d9ef}.mock-lobby .mock-track{display:flex;gap:10px;margin:18px 0 24px}
.mock-lobby .mock-track a{padding:9px 16px;border:1px solid var(--line);border-radius:11px;text-decoration:none;color:var(--accent);font-weight:750;transition:.2s ease}
.mock-lobby .mock-track a:hover,.mock-lobby .mock-track a:focus-visible{border-color:var(--lobby-orange);box-shadow:0 0 0 3px #f47b3620;transform:translateY(-1px)}
.mock-lobby .mock-track a[aria-current=page]{background:var(--lobby-purple);color:white;border-color:var(--lobby-purple)}
.mock-lobby .visual-chart{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:14px;padding:0;list-style:none}
.mock-lobby .visual-chart>li>a{height:100%;min-height:150px;display:flex;flex-direction:column;justify-content:space-between;gap:12px;padding:20px;border:1px solid var(--line);border-top:3px solid #e77e25;border-radius:17px;background:var(--panel);color:var(--ink);text-decoration:none;box-shadow:0 10px 32px #0001;transition:.2s ease}
.mock-lobby .visual-chart>li>a:hover,.mock-lobby .visual-chart>li>a:focus-visible{border-color:var(--lobby-orange);box-shadow:0 0 0 4px #f47b361c,0 16px 38px #271a5215;transform:translateY(-2px)}
.mock-lobby .visual-chart strong{font-size:1.15rem}.mock-lobby .visual-chart small{color:var(--muted);font-size:.9rem}.mock-lobby .visual-chart span{color:var(--accent);font-weight:750}
.mock-lobby .jee-empty-state{background:var(--panel);border:1px solid var(--line);border-radius:17px;padding:24px;box-shadow:0 10px 32px #0001}
.mock-lobby .jee-empty-state button{background:linear-gradient(110deg,#5032bd,#332270);border-radius:12px}
@media(prefers-reduced-motion:reduce){.mock-lobby *{transition:none!important}}
</style>
<div class="jee-surface mock-lobby">
    <div class="jee-hero"><span class="mock-kicker">SIMPLIFY CONNECT · MOCK TESTS</span><h1>{{ strtoupper($track) }} mock tests</h1><p>Continue your assigned practice. Your answers save as you go.</p></div>
    @php
        $nextUpcoming = null; $nextTarget = null; $nextRecordId = null;
        foreach ($available as [$m, $rec]) {
            $st = app(\App\Services\MockExamSettings::class)->entryStateForRecord($m, $rec->id); $nextRecordId = $rec->id;
            if ($st['state'] === 'upcoming' && ($nextTarget === null || $st['target'] < $nextTarget)) {
                $nextUpcoming = $m; $nextTarget = $st['target'];
            }
        }
    @endphp
    @if($nextUpcoming)
        @include('mock-tests.entry-countdown', ['mock' => $nextUpcoming, 'variant' => 'banner', 'recordId' => $nextRecordId])
    @endif
    @if(!empty($demo))
    <p role="status" style="background:#14532d;color:#fff;padding:.7rem 1rem;border-radius:.7rem;font-weight:700">
        Faculty demo — student view. Entry is open for you on every exam, with no time limit.
        @if(!empty($tenantSlug))
        Rectify questions: <a style="color:#bbf7d0" href="{{ route('tenant.jee.questions.index', $tenantSlug) }}">JEE question editor</a> ·
        <a style="color:#bbf7d0" href="{{ route('tenant.neet.questions.index', $tenantSlug) }}">NEET question editor</a> ·
        <a style="color:#bbf7d0" href="{{ route('tenant.question-errors.index', $tenantSlug) }}">My error reports</a>
        @endif
    </p>
    @endif
    @if(!empty($demo))
    <nav class="mock-track" aria-label="Choose exam track">
        <a href="{{ route('jee.index') }}" @if($track === 'jee') aria-current="page" @endif>JEE</a>
        <a href="{{ route('neet.index') }}" @if($track === 'neet') aria-current="page" @endif>NEET</a>
    </nav>
    @else
    <p><small><a href="{{ route('mock.tests.index', ['change' => 1]) }}">Change class</a></small></p>
    @endif
    <ul class="visual-chart" role="list">
        @forelse($available as [$mock, $student, $studentClass])
            <li><a href="{{ route($track.'.attempt', [$mock->id, $student->id]) }}">
                <strong>{{ $mock->title }}</strong>
                @php $sched = app(\App\Services\MockExamSettings::class)->scheduleLabel($mock); @endphp
                @if($sched)<small>{{ $sched }}</small>@endif
                @include('mock-tests.entry-countdown', ['mock' => $mock, 'variant' => 'card', 'recordId' => $student->id])
                <small>Class {{ $studentClass }} · {{ $student->institution }} · {{ $student->name }}</small>
                <span>{{ $track === 'jee' ? '75 questions · 300 marks' : '180 questions · 720 marks' }} &nbsp; Open mock →</span>
            </a></li>
        @empty
            <li class="jee-empty-state">
                <div><h2>No {{ strtoupper($track) }} mocks assigned yet</h2>
                    <p>No {{ strtoupper($track) }} mock is assigned to your linked student account yet. Ask your institution administrator to publish one to your class.</p>
                </div>
            </li>
        @endforelse
    </ul>
    {{ $mocks->links('components.pagination') }}
</div>
@endsection
