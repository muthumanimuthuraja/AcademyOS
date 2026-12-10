<ul class="topic-heatmap" role="list">
    @forelse($topics as $topic)
        @php
            $questionCount = $topic['correct'] + $topic['wrong'] + $topic['omitted'];
            $percent = $questionCount ? (int) round(100 * $topic['correct'] / $questionCount) : 0;
            $level = $percent >= 80 ? 'strong' : ($percent >= 50 ? 'moderate' : 'weak');
            $status = ['strong' => 'Strong', 'moderate' => 'Developing', 'weak' => 'Needs practice'][$level];
        @endphp
        @php($subjectKey = \Illuminate\Support\Str::slug(strtolower($topic['subject'])))
        <li class="topic-card topic-subject-{{ $subjectKey }}" data-level="{{ $level }}">
            <div class="topic-card-heading">
                <span class="topic-status">{{ $status }}</span>
                <strong>{{ $percent }}%</strong>
            </div>
            <h3>{{ $topic['label'] }}</h3>
            <p>{{ $topic['subject'] }} · Class {{ $topic['grade'] }}@if($topic['portion'] !== $topic['label']) · {{ $topic['portion'] }}@endif</p>
            <div class="topic-meter" role="progressbar" aria-label="{{ $topic['label'] }} correct answers" aria-valuemin="0" aria-valuemax="{{ $questionCount }}" aria-valuenow="{{ $topic['correct'] }}">
                <span style="--topic-width:{{ $percent }}%"></span>
            </div>
            <p class="topic-count">{{ $topic['correct'] }} correct · {{ $topic['wrong'] }} wrong · {{ $topic['omitted'] }} omitted</p>
            @if(!empty($topic['questions']))
                <div class="topic-questions" aria-label="All questions in {{ $topic['label'] }}">
                    @foreach($topic['questions'] as $question)
                        <button type="button" data-open="{{ $question['index'] }}" data-state="{{ $question['outcome'] }}" aria-label="Review question {{ $question['index'] + 1 }} in {{ $topic['label'] }}, {{ $question['outcome'] }}">Q{{ $question['index'] + 1 }}</button>
                    @endforeach
                </div>
            @endif
        </li>
    @empty
        <li class="topic-card"><h3>No topic results yet</h3><p>Complete a mock to see chapter-level results.</p></li>
    @endforelse
</ul>
