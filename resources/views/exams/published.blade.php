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
<div class="grid workspace-tiles">
@forelse($publications as $publication)
    <a class="panel tile workspace-tile visual-link-card" href="{{ route('student.results.show', $publication->id) }}">
        <small>{{ $publication->institution }}</small>
        <h2>{{ $publication->title }}</h2>
        <p>{{ $publication->batch }}</p>
        <span>Open result <span aria-hidden="true">→</span></span>
    </a>
@empty
    <section>There are no published results linked to your account.</section>
@endforelse
</div>
@if($publications->hasPages())
    <nav class="actions" aria-label="Result pages">
        @if($publications->previousPageUrl())<a href="{{ $publications->previousPageUrl() }}">Previous results</a>@endif
        @if($publications->nextPageUrl())<a href="{{ $publications->nextPageUrl() }}">More results</a>@endif
    </nav>
@endif
@endsection
