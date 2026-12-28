@extends('layouts.workspace')
@section('title', 'My exam results')
@section('content')
<div class="workspace-hero">
    <h1>My exam results</h1>
    <p>Open a published result to review marks, answers and what to practise.</p>
    @if($publications->isNotEmpty())
        <a class="button" href="{{ route('student.results.progress') }}">Compare exam progress</a>
    @endif
</div>
@include('exams.partials.academic-progress-sections')
@if(!empty($mockResults))
<div class="workspace-hero">
    <h2>Mock test results</h2>
    <p>Every JEE, NEET and Prime exam you submitted appears here with your score.</p><p><a class="button" href="{{ route('student.certificates.index') }}">🏆 My certificates</a></p>
</div>
<section class="panel">@foreach($mockResults as $result)
    <a class="g11-row" style="display:flex;text-decoration:none;color:inherit" href="{{ $result['url'] }}">
        <small>{{ $result['track'] }} · {{ $result['batch'] }}</small>
        <h2>{{ $result['title'] }}</h2>
        <p>Submitted {{ $result['submitted_label'] }}</p>
        <p>Score: {{ $result['score'] }} / {{ $result['max'] }}@if(!empty($result['published'])) · Rank {{ $result['rank'] }} of {{ $result['cohort'] }}@else · Rank and solutions after result is published @endif</p>
        @if($result['subject_label'])<p>{{ $result['subject_label'] }}</p>@endif
        @if($result['certificate_url'])<p>🏆 Rank 1 certificate available</p>@endif
        <span>Open result <span aria-hidden="true">→</span></span>
    </a>
@endforeach
</section>
@endif
<div class="grid workspace-tiles">
@forelse($publications as $publication)
    <a class="panel tile workspace-tile visual-link-card" href="{{ route('student.results.show', $publication->id) }}">
        <small>{{ $publication->institution }}</small>
        <h2>{{ $publication->title }}</h2>
        <p>{{ $publication->batch }}</p>
        <span>Open result <span aria-hidden="true">→</span></span>
    </a>
@empty
    @if(empty($mockResults))
    <section>No submitted exam results linked to your account yet.</section>
    @endif
@endforelse
</div>
{{ $publications->links('components.pagination') }}
@endsection
