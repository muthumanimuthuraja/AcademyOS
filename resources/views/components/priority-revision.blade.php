@php
    $revisionTopics = array_values(array_filter($result['topics'], fn ($topic) => $topic['missed']));
    $totals = $result['totals'];
@endphp
@if($revisionTopics)
    <p class="jee-legend neet-legend">{{ $totals['wrong'] }} wrong · {{ $totals['omitted'] }} omitted · {{ $totals['correct'] }} correct. All {{ count($revisionTopics) }} portions with missed questions are listed below — revise the <strong>wrong</strong> questions first (fix the mistake), then the <strong>omitted</strong> questions. Tap any question number to see the question, answer and solution.</p>
    @foreach($revisionTopics as $topic)
        <div class="panel revision-topic-card revision-subject-{{ \Illuminate\Support\Str::slug(strtolower($topic['subject'])) }}">
            <h3>{{ $topic['subject'] }} · {{ $topic['label'] }} · {{ $topic['portion'] }}</h3>
            <p>{{ $topic['wrong'] }} wrong · {{ $topic['omitted'] }} omitted. Retry the questions before opening the worked solution.</p>
            <div class="{{ $paletteClass ?? 'jee-palette' }}">
                @foreach($topic['questions'] ?? [] as $question)
                    @if($question['outcome'] !== 'correct')
                        <button type="button" data-open="{{ $question['index'] }}" data-state="{{ $question['outcome'] }}" aria-label="Review question {{ $question['index'] + 1 }}, {{ $question['outcome'] }}">Q{{ $question['index'] + 1 }}</button>
                    @endif
                @endforeach
            </div>
        </div>
    @endforeach
@else
    <p>No missed questions on this mock.</p>
@endif
