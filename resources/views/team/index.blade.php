@extends('layouts.workspace')
@section('title', 'Team channels')
@section('content')
@php
    $channels = \App\Http\Controllers\TeamChannelController::CHANNELS;
    [$title, $description] = $channels[$channel];
@endphp
<style>
    .team-shell{display:grid;grid-template-columns:minmax(190px,240px) minmax(0,1fr);gap:1rem;align-items:start}
    .team-nav{background:linear-gradient(155deg,#182544,#25163f);border-color:#34466a}
    .team-nav a{display:block;padding:.72rem .8rem;margin-bottom:.3rem;border:1px solid transparent;border-radius:11px;min-height:48px;color:#dbe7ff;text-decoration:none}
    .team-nav a small{display:block;color:inherit;line-height:1.35}
    .team-nav a[aria-current]{background:linear-gradient(120deg,#6847c9,#382b78);border-color:#9b7aff;color:#fff;font-weight:750;box-shadow:0 0 0 3px #9b7aff22}
    .team-nav a:hover{border-color:#ff892f;background:#33265d;color:#fff}
    .team-feed{display:grid;gap:.65rem;margin:1rem 0}
    .team-post{padding:1rem 1.1rem;border:1px solid #34466a;border-inline-start:3px solid #63b9ec;border-radius:13px;background:linear-gradient(145deg,#182544,#151c39);box-shadow:0 8px 24px #050a1824}
    .team-post:nth-child(3n){border-inline-start-color:#eaa45c}.team-post:nth-child(3n+1){border-inline-start-color:#df7492}
    .team-post:hover{border-color:#9ddaff;box-shadow:0 0 0 3px #9ddaff20,0 12px 28px #050a1844}
    .team-post strong{color:#fff}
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
