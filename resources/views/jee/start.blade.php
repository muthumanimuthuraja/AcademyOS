@extends('layouts.workspace')
@section('title', 'Get ready for your mock')
@section('content')
@include('jee.style')
<div class="jee-surface">
    <nav class="visual-jump"><a href="{{ route('jee.index') }}">Back to my mocks</a></nav>
    <div class="jee-hero"><span class="mock-kicker">SIMPLIFY CONNECT</span><h1>{{ $exam->title }}</h1><p>Class {{ $exam->grade }} · 75 questions · 300 marks</p></div>
    @include('mock-tests.entry-countdown', ['mock' => $exam, 'variant' => 'banner', 'recordId' => $student->id])
    <section>
        @php $sched = app(\App\Services\MockExamSettings::class)->scheduleLabel($exam); @endphp
        @if($sched)<p><strong>{{ $sched }}</strong></p>@endif
        @if(!empty($demo))<p><strong>Faculty demo:</strong> entry is open for you even when closed for students. No reading lock, no time limit, no fullscreen lock. Submit anytime to see answers and solutions, then reset to re-enter fresh.</p>@endif
        <h2>Before you begin</h2>
        <ul>
            @if(($readingMinutes ?? 15)>0)<li>Read and navigate for {{ $readingMinutes ?? 15 }} minutes before answers unlock.</li>@else<li>No reading time today — answers unlock immediately when you start.</li>@endif
            <li>You then have 180 minutes (3 hours) to answer. The server deadline keeps running if you leave the page.</li>
            <li>Each correct answer earns 4 marks (+4). A wrong answer is -1 mark. Skipping earns 0.</li>
            <li>The exam runs in fullscreen for the {{ ($readingMinutes ?? 15) > 0 ? ($readingMinutes ?? 15).'-minute reading time and the 3-hour answering time' : '3-hour answering time (no reading time today)' }}. Do not switch tabs, windows or browsers: each time is recorded as a violation, the questions blur, the timer keeps running, and {{ \App\Services\MockExamEmergencyExtend::violationLimitFor([], $exam, (string) $student->roll) }} violations auto-submit your exam.</li>
        </ul>
        @error('roll')<p class="error" role="alert">{{ $message }}</p>@enderror
        @php $entryState = app(\App\Services\MockExamSettings::class)->entryStateForRecord($exam, $student->id); @endphp
        @if(empty($demo) && empty($entryOpen) && $entryState['state'] === 'upcoming')
        <p role="status"><strong>Please wait calmly.</strong> Entry opens at {{ $entryState['opens_label'] }} IST — this page will refresh itself when the gate opens.</p>
        @elseif(empty($demo) && empty($entryOpen) && $entryState['state'] === 'closed')
        <p class="error" role="alert"><strong>Entry closed.</strong> This exam is not open for new entry. If you already submitted, open <a href="{{ route('student.results.index') }}">My exam results</a> to see your result.</p>
        @else
        <form method="post" id="cbt-start-form" action="{{ route('jee.start', [$exam->id, $student->id]) }}">
            @csrf
            <div class="actions"><button>{{ !empty($demo) ? 'Start demo (no time limit)' : (($readingMinutes ?? 15) > 0 ? 'Start '.($readingMinutes ?? 15).'-minute reading time' : 'Start exam (3 hours)') }}</button></div>
        </form>
        @endif
    </section>
</div>
<script>
document.getElementById('cbt-start-form')?.addEventListener('submit', event => {
    const form = event.currentTarget;
    if (form.dataset.fullscreenTried || typeof document.documentElement.requestFullscreen !== 'function') return;
    event.preventDefault();
    form.dataset.fullscreenTried = '1';
    document.documentElement.requestFullscreen()
        .catch(() => {})
        .finally(() => form.submit());
});
</script>
@endsection
