@extends('layouts.workspace')
@section('title', strtoupper($track).' PDF import preview')
@section('content')
@include($track.'.style')
@include('jee.math')
<div class="jee-surface">
    <div class="jee-hero">
        <h1>{{ $import->title }}</h1>
        <p>{{ strtoupper($track) }} · Class {{ $import->grade }} · PDF import preview · {{ str_replace('_', ' ', $import->status) }}</p>
    </div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif

    <section aria-label="Conversion report">
        <h2>Conversion report</h2>
        <p><strong>{{ $report['total'] }} of {{ $report['expected_total'] }} questions detected.</strong>
            @if($report['publishable'])
                The exact paper is complete and can be published after faculty review.
            @else
                This paper is not publishable yet. Download the Excel file, correct it, and import it through the question bank.
            @endif
        </p>
        <div class="grid">
            <div class="panel"><small>By subject</small>
                @forelse($report['by_subject'] as $subject => $count)<p>{{ $subject }}: {{ $count }}</p>@empty<p>None detected</p>@endforelse
            </div>
            <div class="panel"><small>By type</small>
                @forelse($report['by_kind'] as $kind => $count)<p>{{ $kind }}: {{ $count }}</p>@empty<p>None detected</p>@endforelse
            </div>
        </div>
        @if(!empty($report['errors']))
            <h3>Errors — must fix before publishing</h3>
            <ul>@foreach($report['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        @if(!empty($report['warnings']))
            <h3>Warnings — verify these</h3>
            <ul>@foreach($report['warnings'] as $warning)<li>{{ $warning }}</li>@endforeach</ul>
        @endif
        <p><a href="{{ route("tenant.$track.questions.index", [$tenant, 'source' => 'import', 'import_id' => $import->id, 'status' => 'errors']) }}">Rectify errored questions in the editor</a>
           · <a href="{{ route("tenant.$track.questions.index", [$tenant, 'source' => 'import', 'import_id' => $import->id]) }}">All questions in this import</a></p>
        <p><a href="{{ route("tenant.$track.pdf.excel", [$tenant, $import->id]) }}">Download converted Excel (.xlsx)</a>
           · <a href="{{ route("tenant.$track.index", $tenant) }}">Back to {{ strtoupper($track) }} mocks</a></p>
        <p><small>Conversion is from the PDF text layer only. Formulas, diagrams and scanned pages can be wrong or missing —
            always verify against the original PDF. This preview is not a claim that the paper is error-free.</small></p>
    </section>

    <section aria-label="First questions">
        <h2>First questions</h2>
        @forelse(array_slice($questions, 0, 10) as $question)
            <article class="panel" style="margin-bottom:1rem">
                <p><strong>Q{{ $question['source_number'] ?? '' }} · {{ $question['subject'] }} · {{ $question['kind'] }}</strong></p>
                <p><a href="{{ route("tenant.$track.questions.edit", ['tenant' => $tenant, 'source' => 'import', 'id' => $import->id, 'number' => $question['source_number'] ?? null]) }}">Edit Q{{ $question['source_number'] ?? '' }}</a></p>
                <div class="jee-math">@if(!empty($question['question_html'])){!! $question['question_html'] !!}@else{{ $question['question'] }}@endif</div>
                @if($question['kind'] === 'mcq')
                    <ol type="A">
                        @foreach(['a','b','c','d'] as $letter)
                            <li class="jee-math">@if(!empty($question['option_'.$letter.'_html'])){!! $question['option_'.$letter.'_html'] !!}@else{{ $question['option_'.$letter] }}@endif</li>
                        @endforeach
                    </ol>
                @endif
                <p><small>Answer: {{ $question['answer'] !== '' ? $question['answer'] : 'missing' }} ·
                    Chapter: {{ $question['chapter'] }} · Difficulty: {{ $question['difficulty'] }}</small></p>
                <div class="jee-math"><small>Solution: @if(!empty($question['solution_html'])){!! $question['solution_html'] !!}@else{{ \Illuminate\Support\Str::limit($question['solution'], 300) }}@endif</small></div>
            </article>
        @empty
            <p>No questions were detected. The PDF may be scanned/image-based; run OCR or use the Excel template.</p>
        @endforelse
    </section>

    @if($report['publishable'] && $import->status !== 'published')
        <section aria-label="Publish exact paper">
            <h2>Publish this exact paper</h2>
            <form method="post" action="{{ route("tenant.$track.pdf.publish", [$tenant, $import->id]) }}">
                @csrf
                <fieldset>
                    <legend>Eligible batches</legend>
                    @forelse($batches as $batch)
                        <label><input type="checkbox" name="batches[]" value="{{ $batch->id }}"
                            @checked(in_array($batch->id, old('batches', [])))> {{ $batch->name }} · {{ $batch->campus }}</label>
                    @empty
                        <p>Add a batch with students before publishing.</p>
                    @endforelse
                </fieldset>
                <div class="panel" style="margin-top:1rem;border-color:#f0b35b;background:linear-gradient(135deg,#fff8e8,#fff)">
                    <strong>Faculty review gate</strong>
                    <p>I compared the preview/Excel against the original PDFs and verified questions, options, answers and solutions.</p>
                    <label><input type="checkbox" name="review_confirmed" value="1" required> I reviewed and approved this exact paper for students.</label>
                    <label><input type="checkbox" name="replace_bank" value="1"> Delete old {{ strtoupper($track) }} bank questions for Class {{ $import->grade }} and replace them with this paper.</label>
                </div>
                <div class="actions"><button>Publish exact paper</button></div>
            </form>
        </section>
    @endif
</div>
@endsection
