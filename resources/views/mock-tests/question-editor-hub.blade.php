@extends('layouts.workspace')
@section('title', 'Question Paper Editor')
@section('content')
<h1>✎ Question Paper Editor</h1>
<p>Select exam → question student view-la theriyum → edit → <strong>Save rectified</strong>. Neenga enna edit panninga-nu admin-ku theriyum (Faculty Edit Activity).</p>
@if($isAdmin)<p><a class="button" href="{{ route('tenant.question-errors.index', $tenant) }}">👁 Faculty Edit Activity (who edited what)</a></p>@endif
@foreach(['jee' => 'JEE', 'neet' => 'NEET', 'prime' => 'Prime Foundation'] as $track => $label)
<section>
  <h2>{{ $label }}</h2>
  @forelse(collect($exams)->where('track', $track) as $exam)
    <div class="panel" style="display:flex;gap:.8rem;flex-wrap:wrap;align-items:center;justify-content:space-between">
      <span><strong>{{ $exam['title'] }}</strong> · Grade {{ $exam['grade'] }} · {{ $exam['questions'] }} questions
        @if($exam['locked'])<span>🔒 Locked</span>@endif</span>
      <span>
        <a class="button" href="{{ route('tenant.'.$track.'.questions.edit', [$tenant, 'mock', $exam['id'], 1]) }}?source=mock&mock_id={{ $exam['id'] }}">✎ Edit Questions</a>
        <a class="button secondary" href="{{ route('tenant.'.$track.'.questions.index', $tenant) }}?source=mock&mock_id={{ $exam['id'] }}">All questions</a>
      </span>
    </div>
  @empty
    <p>No {{ $label }} exams yet.</p>
  @endforelse
</section>
@endforeach
@endsection
