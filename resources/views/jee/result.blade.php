@extends('layouts.workspace')
@section('title', 'JEE mock results')
@section('content')
@include('jee.style') @include('exams.partials.old-result-style')
@include('jee.math')
@php
    $standingsUrl = !empty($adminPreview) ? route('tenant.jee.exam.results.preview', [$tenant, $exam->id, $record, 'format' => 'standings']) : route('jee.attempt', [$exam->id, $record, 'format' => 'standings']);
    $total = $result['totals'];
    $attempted = $total['correct'] + $total['wrong'];
@endphp
<div class="jee-surface jee-result-play">
    @if(!empty($adminPreview))<p role="status" style="background:#14532d;color:#fff;padding:.6rem 1rem;border-radius:.6rem;font-weight:700">Admin preview — student view{{ isset($previewStudent) ? ' · '.$previewStudent->name.' ('.$previewStudent->roll.')' : '' }} · <a style="color:#bbf7d0" href="{{ route('tenant.jee.exam.results', [$tenant, $exam->id]) }}">← Total Results</a></p>@endif
    <nav class="visual-jump" aria-label="Result sections">
        @if(empty($adminPreview))<a href="{{ route('jee.index') }}">My mocks</a>@endif
        <a href="#jee-review">Question review</a>
        <a href="#jee-mastery">Topic heatmap</a>
        <a href="#jee-revision">Revision priorities</a><a href="#cbt-result">CBT Result</a>
    </nav>
    <div class="jee-hero"><h1>{{ $exam->title }} results</h1><p>Class {{ $exam->grade }} · Set {{ $attempt->paper_set }}</p></div>
    {{-- OT old type detailed report: extra addon at end --}}
    <section>
        <h2>Scorecard</h2>
        <div class="actions">
            <a class="button secondary" href="{{ !empty($adminPreview) ? route('tenant.jee.exam.results.preview', [$tenant, $exam->id, $record, 'format' => 'scorecard']) : route('jee.attempt', [$exam->id, $record, 'format' => 'scorecard']) }}">Download scorecard PDF</a>
            <a class="button secondary" href="{{ !empty($adminPreview) ? route('tenant.jee.exam.solutions', [$tenant, $exam->id]) : route('jee.solutions', [$exam->id, $record]) }}">Download solutions PDF</a>
            @if(!empty($demo))
            <form method="post" action="{{ route('jee.reset', [$exam->id, $record]) }}" data-inline-confirm="Reset this demo attempt and start fresh?" style="display:inline">
                @csrf <button type="submit" class="button secondary">Reset demo attempt</button>
            </form>
            @endif
        </div>
        @if(!empty($demo))
        @php $demoTenantSlug = \Illuminate\Support\Facades\DB::table('tenants')->where('id', $exam->tenant_id)->value('slug'); @endphp
        <section aria-label="Report question error" class="panel">
            <h2>🚩 Report a question error</h2>
            <form method="post" action="{{ route('tenant.question-errors.store', $demoTenantSlug) }}">
                @csrf
                <input type="hidden" name="track" value="{{ 'jee' }}">
                <input type="hidden" name="source" value="mock">
                <input type="hidden" name="source_id" value="{{ $exam->id }}">
                <input type="hidden" name="exam_title" value="{{ $exam->title }}">
                <label>Question number <input type="number" name="question_number" min="1" required></label>
                <label>What is wrong? <textarea name="note" required maxlength="2000" rows="2"></textarea></label>
                <button type="submit">Report error</button>
                <a href="{{ route('tenant.question-errors.index', $demoTenantSlug) }}">My error reports</a>
            </form>
        </section>
        @endif
        <ul class="visual-chart jee-stats" role="list">
            @foreach([
                'Marks' => $total['marks'].' / 300',
                'All-batch rank' => $rank.' / '.$cohort,
                'Mock percentile' => number_format($percentile, 2),
                'Accuracy' => $attempted ? number_format($total['correct'] * 100 / $attempted, 1).'%' : '—',
                'Attempted' => $attempted, 'Correct' => $total['correct'], 'Wrong' => $total['wrong'], 'Omitted' => $total['omitted'], 'Invalid (+4 each)' => $total['invalid'] ?? 0,
            ] as $label => $value)
                <li><div class="visual-bar-card"><span>{{ $label }}</span><strong @if($label === 'All-batch rank') id="live-mock-rank" @elseif($label === 'Mock percentile') id="live-mock-percentile" @endif>{{ $value }}</strong></div></li>
            @endforeach
        </ul>
        <p class="jee-legend">Rank and percentile use submitted attempts across the selected batches and update as others finish. Accuracy measures correct answers among attempted questions.</p>
        <div class="visual-chart"><div class="visual-bar-card">
            <strong>Attempt efficiency</strong>
            @include('components.answer-outcome-bar', $total)
        </div></div>
    </section>

    <section id="jee-review">
        <h2>Review any question</h2>
        <p class="jee-legend">Correct · Wrong · Omitted. Every question includes the answer and worked solution.</p>
        <div class="result-legend" role="list" aria-label="Question outcome legend">
            <span data-state="correct" role="listitem"><i aria-hidden="true"></i>Correct</span>
            <span data-state="wrong" role="listitem"><i aria-hidden="true"></i>Wrong</span>
            <span data-state="omitted" role="listitem"><i aria-hidden="true"></i>Omitted</span>
            <span data-state="invalid" role="listitem"><i aria-hidden="true"></i>Invalid — +4 marks given to all</span>
        </div>
        <div class="jee-palette">
            @foreach($result['review'] as $index => $row)
                <button type="button" data-open="{{ $index }}" data-state="{{ $row['outcome'] }}" aria-label="Question {{ $index + 1 }}, {{ $row['outcome'] }}">{{ $index + 1 }}</button>
            @endforeach
        </div>
    </section>

    <section>
        <h2>Subject performance</h2>
        <ul class="visual-chart" role="list">
            @foreach($result['subjects'] as $subject => $stats)
                @php
                    $subjectAttempts = $stats['correct'] + $stats['wrong'];
                @endphp
                <li><div class="visual-bar-card">
                    <strong>{{ $subject }} · {{ $stats['marks'] }} / {{ 4 * ($stats['correct'] + $stats['wrong'] + $stats['omitted'] + ($stats['invalid'] ?? 0)) }}</strong>
                    @include('components.answer-outcome-bar', $stats)
                    <small>{{ $subjectAttempts ? number_format(100 * $stats['correct'] / $subjectAttempts, 1).'%' : '—' }} accuracy · {{ gmdate('H:i:s', $stats['seconds']) }} active time</small>
                </div></li>
            @endforeach
        </ul>
        <p class="jee-legend">Active time is estimated from navigation and save activity while the test is open.</p>
    </section>

    <section id="jee-mastery">
        <h2>Chapter and portion heatmap</h2>
        <p class="jee-legend">Based on this mock’s questions, including omissions. Strong 80%+, Moderate 50–79%, Needs practice below 50%.</p>
        @include('components.topic-heatmap', ['topics' => $result['topics']])
    </section>
    <section class="panel revision-cadence" aria-label="Revision schedule">
        <h2>Your next revision loop</h2>
        <p class="jee-legend">Turn this result into a simple spaced plan: retry missed questions today, revisit the same chapters in 3 days, then take a fresh mixed set in 7 days.</p>
        <div class="actions">
            <a class="button" href="#jee-revision">Start today’s priority review →</a>
            <a class="button secondary" href="#jee-mastery">Open chapter heatmap</a>
        </div>
    </section>
    <section id="jee-revision">
        <h2>Priority revision plan</h2>
        @include('components.priority-revision', ['result' => $result, 'paletteClass' => 'jee-palette'])
    </section>

    @foreach($result['review'] as $index => $row)
        <dialog class="jee-dialog" id="jee-review-{{ $index }}" aria-labelledby="jee-review-title-{{ $index }}">
            <header><h2 id="jee-review-title-{{ $index }}">Question {{ $index + 1 }} · {{ $row['subject'] }}</h2>
                <form method="dialog"><button class="secondary" aria-label="Close question review">Close</button></form>
            </header>
            <div class="jee-math">@if(!empty($row['question_html'])){!! $row['question_html'] !!}@else{{ $row['question'] }}@endif</div>
            @isset($row['options'])
                <ol type="A">@foreach($row['options'] as $letter => $option)
                    <li class="jee-math">@if(!empty($row['options_html'][$letter])){!! $row['options_html'][$letter] !!}@else{{ $option }}@endif @if($letter === $row['answer'])<strong> · Correct option</strong>@endif</li>
                @endforeach</ol>
            @endisset
            <p>Class {{ $row['grade'] }} · {{ $row['chapter'] }} · {{ $row['portion'] }}</p>
            @if(!empty($row['invalid']))<p role="status" style="background:#fef3c7;color:#92400e;padding:.5rem .8rem;border-radius:.5rem;font-weight:700">⚠ {{ ($row['invalid_mode'] ?? 'all') === 'attempted' ? 'This question/answer was wrong — +4 marks given because you attempted it.' : 'This question was marked invalid — +4 marks given to every student.' }}</p>@endif
            <p><strong>Your answer</strong> {{ $row['selected'] ?? 'Omitted' }} · <strong>Correct answer</strong> {{ $row['answer'] }} · {{ $row['marks'] }} marks{{ !empty($row['invalid']) ? ' (invalid question bonus)' : '' }}</p>
            <h3>Worked solution</h3><div class="jee-math">@if(!empty($row['solution_html'])){!! $row['solution_html'] !!}@else{{ $row['solution'] }}@endif</div>
        </dialog>
    @endforeach
</div>
<script>
const standingsUrl = {{ \Illuminate\Support\Js::from($standingsUrl) }};
setInterval(async () => {
    if (document.hidden) return;
    try {
        const response = await fetch(standingsUrl, {headers: {'Accept': 'application/json'}});
        if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;
        const {rank, cohort, percentile} = await response.json();
        document.getElementById('live-mock-rank').textContent = rank + ' / ' + cohort;
        document.getElementById('live-mock-percentile').textContent = Number(percentile).toFixed(2);
    } catch {}
}, 30000);

document.querySelectorAll('.jee-result-play [data-open]').forEach(button => {
    button.addEventListener('click', () => { const dialog = document.getElementById('jee-review-' + button.dataset.open); dialog.showModal(); if (window.typesetMath) window.typesetMath(dialog); });
});
</script>
@include('mock-tests.inline-confirm')
@include('exams.partials.detailed-result-report') @endsection
