@extends('layouts.workspace')
@section('title', $track === 'prime' ? 'SPF Prime Foundation mock tests' : strtoupper($track).' mock tests')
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
.mock-lobby .visual-chart>li>a,.mock-lobby .visual-chart>li>.mock-card{height:100%;min-height:150px;display:flex;flex-direction:column;justify-content:space-between;gap:12px;padding:20px;border:1px solid var(--line);border-top:3px solid #e77e25;border-radius:17px;background:var(--panel);color:var(--ink);text-decoration:none;box-shadow:0 10px 32px #0001;transition:.2s ease}
.mock-lobby .visual-chart>li>a:hover,.mock-lobby .visual-chart>li>a:focus-visible{border-color:var(--lobby-orange);box-shadow:0 0 0 4px #f47b361c,0 16px 38px #271a5215;transform:translateY(-2px)}
.mock-lobby .visual-chart strong{font-size:1.15rem}.mock-lobby .visual-chart small{color:var(--muted);font-size:.9rem}.mock-lobby .visual-chart span{color:var(--accent);font-weight:750}
.mock-lobby .visual-chart>li.featured{grid-column:1/-1}.mock-lobby .visual-chart>li.featured>a,.mock-lobby .visual-chart>li.featured>.mock-card{border:2px solid var(--lobby-orange);background:linear-gradient(115deg,#182544,#3b1d5e);color:#fff;min-height:190px}.mock-lobby .featured small{color:#d6d9ef}.mock-lobby .featured-badge{align-self:flex-start;background:#f47b36;color:#fff;border-radius:999px;padding:4px 12px;font-weight:800}
.mock-lobby .jee-empty-state{background:var(--panel);border:1px solid var(--line);border-radius:17px;padding:24px;box-shadow:0 10px 32px #0001}
.mock-lobby .jee-empty-state button{background:linear-gradient(110deg,#5032bd,#332270);border-radius:12px}
@media(prefers-reduced-motion:reduce){.mock-lobby *{transition:none!important}}
</style>
<div class="jee-surface mock-lobby">
    <div class="jee-hero"><span class="mock-kicker">SIMPLIFY CONNECT · MOCK TESTS</span><h1>{{ $track === 'prime' ? 'SPF Prime Foundation mock tests' : strtoupper($track).' mock tests' }}</h1><p>Continue your assigned practice. Your answers save as you go.</p></div>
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
    @if(!empty($demo) || !empty($studentDemo) || in_array($track, ['jee','neet'], true))
    <nav class="mock-track" aria-label="Choose exam track">
        <a href="{{ route('jee.index') }}" @if($track === 'jee') aria-current="page" @endif>JEE</a>
        <a href="{{ route('neet.index') }}" @if($track === 'neet') aria-current="page" @endif>NEET</a>
        @if(!empty($demo) || !empty($studentDemo))<a href="{{ route('prime.index') }}" @if($track === 'prime') aria-current="page" @endif>Prime Foundation</a>@endif
    </nav>
    @else
    <p><small><a href="{{ route('mock.tests.index', ['change' => 1]) }}">Change class</a></small></p>
    @endif
    @if(empty($demo) && !empty($completedHidden))
    <p role="status" style="background:var(--panel);border:1px solid var(--line);border-radius:.7rem;padding:.7rem 1rem">
        ✅ {{ $completedHidden }} completed {{ $completedHidden === 1 ? 'exam is' : 'exams are' }} hidden here —
        see your marks in <a href="{{ route('student.results.index') }}">My Results</a>.
        Below are the exams you can still attend.
    </p>
    @endif
    @php
        // Newest GT featured at TOP with countdown; then older GTs
        // descending, practice/other last (Muthu 2026-12-15).
        $available = collect($available)->sortByDesc(function ($a) {
            return preg_match('/GT[-\s]*(\d+)/i', $a[0]->title, $m) ? (int) $m[1] : -1;
        })->values()->all();
    @endphp
    @php $featuredGt = collect($available)->map(fn ($a) => preg_match('/GT[-\s]*(\d+)/i', $a[0]->title, $m) ? (int) $m[1] : -1)->max(); @endphp
    <ul class="visual-chart" role="list">
        @forelse($available as [$mock, $student, $studentClass, $attemptStatus])
            @php $entryState = app(\App\Services\MockExamSettings::class)->entryStateForRecord($mock, $student->id)['state']; $entryClosed = empty($demo) && empty($studentDemo) && $entryState === 'closed' && !in_array($attemptStatus ?? '', ['in_progress','submitted'], true); @endphp
            <li @if(preg_match('/GT[-\s]*(\d+)\b/i', $mock->title, $gm) && (int) $gm[1] === $featuredGt) class="featured" @endif>@if($entryClosed)<div class="mock-card" aria-disabled="true">@else<a href="{{ route($track.'.attempt', [$mock->id, $student->id]) }}">@endif
                @if(preg_match('/GT[-\s]*(\d+)\b/i', $mock->title, $gm) && (int) $gm[1] === $featuredGt)<span class="featured-badge">⭐ NEXT EXAM · GT-{{ $featuredGt }}</span>@endif
                <strong>{{ $mock->title }}</strong>
                @php $sched = (!empty($demo) || !empty($studentDemo)) ? 'Entry open' : app(\App\Services\MockExamSettings::class)->scheduleLabel($mock); @endphp
                @if($sched)<small>{{ $sched }}</small>@endif
                @include('mock-tests.entry-countdown', ['mock' => $mock, 'variant' => 'card', 'recordId' => $student->id])
                <small>Class {{ $studentClass }} · {{ $student->institution }} · {{ $student->name }}</small>
                <span>{{ $track === 'prime' ? '50 questions · 50 marks' : ($track === 'jee' ? '75 questions · 300 marks' : '180 questions · 720 marks') }} &nbsp;
                    @if($entryClosed) 🔒 Entry closed
                    @elseif(($attemptStatus ?? '') === 'in_progress') ▶ Resume exam →
                    @elseif(($attemptStatus ?? '') === 'submitted') @if(preg_match('/(GT[-\s]*\d+|FP\s*OT\s*\d+)/i', $mock->title))<span style="display:inline-block;margin-top:.45rem;padding:.5rem 1rem;border-radius:999px;background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.45);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);box-shadow:0 8px 24px rgba(0,0,0,.18);font-weight:800">📊 CBT Result</span>@else ✅ Submitted · Open → @endif
                    @else Open mock → @endif</span>
            @if($entryClosed)</div>@else</a>@endif</li>
        @empty
            <li class="jee-empty-state">
                <div>
                    @if(!empty($completedHidden))
                    <h2>All assigned {{ $track === 'prime' ? 'Prime Foundation' : strtoupper($track) }} exams completed 🎉</h2>
                    <p>You have submitted every {{ $track === 'prime' ? 'Prime Foundation' : strtoupper($track) }} exam assigned to you. See your marks in <a href="{{ route('student.results.index') }}">My Results</a>.</p>
                    @else
                    <h2>No {{ $track === 'prime' ? 'Prime Foundation' : strtoupper($track) }} mocks assigned yet</h2>
                    <p>No {{ $track === 'prime' ? 'Prime Foundation' : strtoupper($track) }} mock is assigned to your linked student account yet. Ask your institution administrator to publish one to your class.</p>
                    @endif
                </div>
            </li>
        @endforelse
    </ul>
    @if(method_exists($mocks,'links')){{ $mocks->links('components.pagination') }}@endif
</div>
@endsection
