@extends('layouts.workspace')
@section('title', 'Your workspaces')
@section('content')
@php($portalLabels = \App\Support\PortalAccess::LABELS)
<div class="workspace-hero">
    <h1>{{ $portal === null ? 'Your workspaces' : $portalLabels[$portal].' workspaces' }}</h1>
    <p>Choose one of the institutions assigned to your account.</p>
</div>
<nav class="workspace-filters" aria-label="Filter workspaces">
    <a href="{{ route('dashboard') }}" @if($portal === null) aria-current="page" @endif>All</a>
    @foreach($portalLabels as $key => $label)
        <a href="{{ route('dashboard', ['portal' => $key]) }}" @if($portal === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
@if($portal === 'student' || $portal === null)
    <a class="panel tile workspace-tile visual-link-card" href="{{ route('jee.index') }}">
        <h2>JEE mock tests</h2>
        <p>Open the online tests assigned to your student account.</p>
    </a>
    <a class="panel tile workspace-tile visual-link-card" href="{{ route('student.results.index') }}">
        <h2>My exam results</h2>
        <p>Open the results your institution has shared with you.</p>
        <span>View results <span aria-hidden="true">→</span></span>
    </a>
@endif
<div class="grid workspace-tiles">
    @forelse($memberships as $membership)
        <a class="panel tile workspace-tile" href="{{ route('tenant.dashboard', $membership->tenant) }}">
            <small>{{ \App\Support\PortalAccess::roleLabel($membership->role) }}</small>
            <h2>{{ $membership->tenant->name }}</h2>
            <span>Open workspace <span aria-hidden="true">→</span></span>
        </a>
    @empty
        <section>
            @if($portal)
                <p>Your account has no active assignments for this workspace.</p>
                <a href="{{ route('dashboard') }}">See all assigned workspaces</a>
            @elseif($canOpenDemo)
                <p>Your account has no active institution assignments. Start with a fictional workspace to explore AcademyOS.</p>
                <form method="post" action="{{ route('demo-workspace.open') }}">
                    @csrf
                    <button type="submit">Open demo workspace</button>
                </form>
            @else
                <p>Your student or staff account does not have an active workspace assignment yet. Ask your institution administrator to link or activate your account.</p>
            @endif
        </section>
    @endforelse
</div>
@endsection
