<article class="team-post">
    <strong>{{ $message->author?->name ?? 'Former staff member' }}</strong>
    <time datetime="{{ $message->created_at->toAtomString() }}">{{ $message->created_at->copy()->timezone($tenant->timezone)->format('j M, g:i a') }}</time>
    <p>{{ $message->body }}</p>
    @if($showThread)
        <a href="{{ route('tenant.team.thread', [$tenant, $channel, $message]) }}">
            {{ $message->replies_count ? $message->replies_count.' '.\Illuminate\Support\Str::plural('reply', $message->replies_count) : 'Reply' }}
        </a>
    @endif
</article>
