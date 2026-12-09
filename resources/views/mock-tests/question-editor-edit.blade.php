@extends('layouts.workspace')
@section('title', 'Edit '.strtoupper($track).' question')
@section('content')
@include($track.'.style')
@include('jee.math')
@php $row = $found['row']; @endphp
<div class="jee-surface">
    <div class="jee-hero">
        <h1>Edit {{ strtoupper($track) }} Q{{ $number ?? ($row['source_number'] ?? $sourceId) }}</h1>
        <p>{{ $found['label'] }} · {{ $source }} #{{ $sourceId }}</p>
    </div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
    @if($found['attempts'] > 0)
        <section class="panel" role="alert" style="border-color:#f0b35b;background:#fff8e8">
            <strong>{{ $found['attempts'] }} attempt(s) already exist for this mock.</strong>
            Saving updates the question for future viewing; attempts and scores are not changed or re-scored.
        </section>
    @endif
    @if($found['errors'])
        <section aria-label="Detected errors">
            <h2>Detected errors — rectify these</h2>
            <ul>@foreach($found['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
        </section>
    @else
        <p>No detected errors for this question. Still verify against the original paper.</p>
    @endif
    @if($found['paper_errors'])
        <p><small>Paper-level issues: {{ implode(' ', $found['paper_errors']) }}</small></p>
    @endif

    <section aria-label="Rich preview">
        <h2>Preview (as students see it)</h2>
        <article class="panel">
            <div class="jee-math">@if(!empty($row['question_html'])){!! $row['question_html'] !!}@else{{ $row['question'] ?? '' }}@endif</div>
            @if(($row['kind'] ?? '') === 'mcq')
                <ol type="A">
                    @foreach(['a','b','c','d'] as $letter)
                        <li class="jee-math">@if(!empty($row['option_'.$letter.'_html'])){!! $row['option_'.$letter.'_html'] !!}@else{{ $row['option_'.$letter] ?? '' }}@endif</li>
                    @endforeach
                </ol>
            @endif
            <p><small>Answer: {{ $row['answer'] ?? 'missing' }}</small></p>
            <div class="jee-math"><small>Solution: @if(!empty($row['solution_html'])){!! $row['solution_html'] !!}@else{{ $row['solution'] ?? '' }}@endif</small></div>
        </article>
    </section>

    <form method="post" action="{{ route("tenant.$track.questions.update", [$tenant, $source, $sourceId, $number]) }}">
        @csrf
        <div class="grid">
            <label>Subject
                <select name="subject" required>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject }}" @selected(old('subject', $row['subject'] ?? '') === $subject)>{{ $subject }}</option>
                    @endforeach
                </select>
            </label>
            <label>Class
                <select name="grade" required>
                    <option value="12" @selected(old('grade', $row['grade'] ?? 12) == 12)>Class 12</option>
                    <option value="11" @selected(old('grade', $row['grade'] ?? 12) == 11)>Class 11</option>
                </select>
            </label>
            <label>Type
                <select name="kind" required>
                    <option value="mcq" @selected(old('kind', $row['kind'] ?? 'mcq') === 'mcq')>Multiple-choice</option>
                    @if($track === 'jee')
                        <option value="numerical" @selected(old('kind', $row['kind'] ?? '') === 'numerical')>Numerical (integer)</option>
                    @endif
                </select>
            </label>
            <label>Chapter <input name="chapter" maxlength="200" value="{{ old('chapter', $row['chapter'] ?? '') }}"></label>
            <label>Portion <input name="portion" maxlength="200" value="{{ old('portion', $row['portion'] ?? '') }}"></label>
            <label>Difficulty <input name="difficulty" maxlength="40" value="{{ old('difficulty', $row['difficulty'] ?? '') }}"></label>
        </div>
        <p><small>LaTeX: use \( ... \) inline and \[ ... \] display (or $...$ / $$...$$).
            Keep [Image] / [Table] placeholders where figures/tables belong — they are preserved on save.</small></p>
        <label>Question
            <textarea name="question" rows="8" required maxlength="10000">{{ old('question', $row['question'] ?? '') }}</textarea>
        </label>
        @foreach(['a','b','c','d'] as $letter)
            <label>Option {{ strtoupper($letter) }}
                <textarea name="option_{{ $letter }}" rows="2" maxlength="2000">{{ old('option_'.$letter, $row['option_'.$letter] ?? '') }}</textarea>
            </label>
        @endforeach
        <label>Answer (A-D for MCQ, integer for numerical)
            <input name="answer" maxlength="20" required value="{{ old('answer', $row['answer'] ?? '') }}">
        </label>
        <label>Solution
            <textarea name="solution" rows="8" required maxlength="12000">{{ old('solution', $row['solution'] ?? '') }}</textarea>
        </label>
        <label>Editor note (audit, optional)
            <input name="editor_note" maxlength="500" value="{{ old('editor_note', $row['_editor_note'] ?? '') }}">
        </label>
        @if(!empty($row['_edited_at']))
            <p><small>Last edited {{ $row['_edited_at'] }}@if(!empty($row['_edited_by'])) by user #{{ $row['_edited_by'] }}@endif</small></p>
        @endif
        <div class="actions">
            <button>Save rectified question</button>
            <a href="{{ route("tenant.$track.questions.index", [$tenant, 'status' => 'errors']) }}">Back to errored questions</a>
            · <a href="{{ route("tenant.$track.questions.index", $tenant) }}">All questions</a>
        </div>
    </form>
</div>
@endsection
