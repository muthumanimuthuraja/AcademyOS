@extends('layouts.workspace')
@section('title', 'Team channels')
@section('content')
@php
    $channels = \App\Http\Controllers\TeamChannelController::CHANNELS;
    [$title, $description] = $channels[$channel];
    $query = request('q', '');
@endphp
<style>
    .team-shell{display:grid;grid-template-columns:minmax(140px,190px) minmax(0,1fr);gap:1rem;align-items:start}
    .team-nav a{display:block;padding:.6rem .75rem;margin-bottom:.2rem;border-radius:8px;min-height:44px}
    .team-nav a small{display:block;color:inherit;line-height:1.35}
    .team-nav a[aria-current]{background:#ece4ff;color:#4625a6;font-weight:750}
    .team-feed{display:grid;gap:.65rem;margin:1rem 0}
    .team-search{margin:1rem 0;padding:1rem;border:1px solid var(--line);border-radius:11px;background:color-mix(in srgb,var(--panel) 82%,transparent)}
    .team-search .actions{align-items:end}
    .team-search input{flex:1;min-width:180px}
    .team-post{padding:.7rem .85rem;border:1px solid var(--line);border-radius:11px}
    .team-post p{white-space:pre-wrap;overflow-wrap:anywhere;margin:.35rem 0}
    .team-post time{margin-inline-start:.65rem;color:var(--muted);font-size:.84rem}
    .team-post a{display:inline-flex;align-items:center;min-height:44px}
    @media(max-width:720px){.team-shell{grid-template-columns:1fr}.team-nav{display:flex;flex-wrap:wrap;gap:.25rem}}
</style>
<h1>Team channels</h1>
<p class="muted">Visible to authorized staff at {{ $tenant->name }}.</p>
<div class="team-shell">
    <nav class="panel team-nav" aria-label="Team channels">
        @foreach($channels as $key => [$label, $channelDescription])
            <a href="{{ route('tenant.team.index', [$tenant, $key]) }}" @if($channel === $key) aria-current="location" @endif><strong>{{ $label }}</strong><small>{{ $channelDescription }}</small></a>
        @endforeach
    </nav>
    <section>
        @if($thread)
            <a href="{{ route('tenant.team.index', [$tenant, $channel]) }}">Back to {{ $title }}</a>
            <h2>Discussion in {{ $title }}</h2>
            @include('team.message', ['message' => $thread, 'showThread' => false])
        @else
            <h2>{{ $title }}</h2>
            <p class="muted">{{ $description }}</p>
            <form class="team-search" method="get" action="{{ route('tenant.team.index', [$tenant, $channel]) }}">
                <label for="team-search">Search this channel</label>
                <div class="actions"><input id="team-search" name="q" type="search" value="{{ $query }}" maxlength="120" placeholder="Search updates"><button>Search</button>@if($query)<a href="{{ route('tenant.team.index', [$tenant, $channel]) }}">Clear</a>@endif</div>
            </form>
        @endif
        @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
        @if($errors->any())
            <ul class="error" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        <div class="actions">
            <a href="#team-message">{{ $thread ? 'Write a reply' : 'Write an update' }}</a>
            @if($messages->nextPageUrl())<a href="{{ $messages->nextPageUrl() }}">Older messages</a>@endif
            @if($messages->previousPageUrl())<a href="{{ $messages->previousPageUrl() }}">Newer messages</a>@endif
        </div>
        <div class="team-feed">
            @forelse($messages->getCollection()->reverse() as $message)
                @include('team.message', ['showThread' => !$thread])
            @empty
                <p class="muted">{{ $thread ? 'No replies yet.' : 'No updates in this channel yet.' }}</p>
            @endforelse
        </div>
        <form method="post" action="{{ route('tenant.team.store', [$tenant, $channel]) }}">
            @csrf
            <input type="hidden" name="request_id" value="{{ \Illuminate\Support\Str::uuid() }}">
            @if($thread)<input type="hidden" name="parent_id" value="{{ $thread->id }}">@endif
            <label for="team-message">{{ $thread ? 'Write a reply' : 'Write an update' }}</label>
            <textarea id="team-message" name="body" rows="4" maxlength="4000" required>{{ old('body') }}</textarea>
            <div class="actions"><button>{{ $thread ? 'Post reply' : 'Post update' }}</button></div>
        </form>
    </section>
</div>
@endsection
