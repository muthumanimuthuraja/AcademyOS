@extends('layouts.workspace')
@section('title', strtoupper($track).' question editor')
@section('content')
@include(($track === 'prime' ? 'jee' : $track).'.style')
@include('jee.math')
@php
    $filterQuery = array_filter($filters ?? [], fn ($v) => $v !== null && $v !== '');
    $erroredUrl = route("tenant.$track.questions.index", array_merge(['tenant' => $tenant], $filterQuery, ['status' => 'errors']));
@endphp
<div class="jee-surface">
    <div class="jee-hero">
        <h1>{{ strtoupper($track) }} question editor</h1>
        <p>All questions — published mocks (GT 09 / GT 10), question bank and imports.
           Select a question number to rectify it. {{ $errorCount }} errored question(s) in this view.</p>
    </div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif

    <form method="get" action="{{ route("tenant.$track.questions.index", $tenant) }}">
        <div class="grid">
            <label>Source
                <select name="source">
                    @foreach(['all' => 'All sources', 'mock' => 'Published mocks', 'bank' => 'Question bank', 'import' => 'PDF/DOCX imports'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['source'] ?? 'all') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Mock
                <select name="mock_id">
                    <option value="">All mocks</option>
                    @foreach($sources['mocks'] as $mock)
                        <option value="{{ $mock->id }}" @selected(($filters['mock_id'] ?? '') == $mock->id)>{{ $mock->title }} · Class {{ $mock->grade }}</option>
                    @endforeach
                </select>
            </label>
            <label>Import
                <select name="import_id">
                    <option value="">All imports</option>
                    @foreach($sources['imports'] as $import)
                        <option value="{{ $import->id }}" @selected(($filters['import_id'] ?? '') == $import->id)>{{ $import->title }} · {{ $import->status }}</option>
                    @endforeach
                </select>
            </label>
            <label>Subject
                <select name="subject">
                    <option value="">All subjects</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject }}" @selected(($filters['subject'] ?? '') === $subject)>{{ $subject }}</option>
                    @endforeach
                </select>
            </label>
            <label>Question number
                <input type="number" name="number" min="1" max="1000" value="{{ $filters['number'] ?? '' }}">
            </label>
            <label>Status
                <select name="status">
                    @foreach(['all' => 'All', 'errors' => 'Errored only', 'ok' => 'No detected errors'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? 'all') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Search
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Text, chapter, error…">
            </label>
        </div>
        <div class="actions">
            <button>Filter questions</button>
            <a href="{{ $erroredUrl }}">Show errored questions</a>
            · <a href="{{ route("tenant.$track.index", $tenant) }}">Back to {{ strtoupper($track) }} mocks</a>
        </div>
    </form>

    <p><strong>{{ count($items) }} question(s)</strong></p>
    @forelse($items as $item)
        <article class="panel" style="margin-bottom:1rem">
            <p>
                <strong>Q{{ $item['number'] }} · {{ $item['row']['subject'] ?? '?' }} · {{ $item['row']['kind'] ?? '?' }}</strong>
                · {{ $item['source_label'] }} ({{ $item['source'] }} #{{ $item['source_id'] }})
                · Answer: {{ ($item['row']['answer'] ?? '') !== '' ? $item['row']['answer'] : 'missing' }}
                @if($item['errors'])<strong style="color:#b00020">· {{ count($item['errors']) }} error(s)</strong>@endif
            </p>
            <div class="jee-math">@if(!empty($item['row']['question_html'])){!! $item['row']['question_html'] !!}@else{{ \Illuminate\Support\Str::limit($item['row']['question'] ?? '', 400) }}@endif</div>
            @if($item['errors'])
                <ul>@foreach($item['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
            @endif
            @if($item['paper_errors'])
                <p><small>Paper-level: {{ implode(' ', $item['paper_errors']) }}</small></p>
            @endif
            @php $editUrl = route("tenant.$track.questions.edit", ['tenant' => $tenant, 'source' => $item['source'], 'id' => $item['source_id'], 'number' => $item['source'] === 'bank' ? null : $item['number']]).($filterQuery ? '?'.http_build_query($filterQuery) : ''); @endphp
            <p><a href="{{ $editUrl }}">Edit Q{{ $item['number'] }}</a></p>
        </article>
    @empty
        <p>No questions match these filters.</p>
    @endforelse
</div>
@endsection
