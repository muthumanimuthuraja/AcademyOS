<h3>Revision priorities</h3>
@if($topics)
    <p>Start with the topics missed in the most exams. Each question opens its original answer and marks.</p>
    <ol class="revision-cards" role="list">
        @foreach($topics as $topic)
            @php($labels = $topic['labels'])
            <li class="revision-card">
                <h4>{{ $labels['topic'] }}</h4>
                <p><small>{{ $labels['subject'] }} / {{ $labels['syllabus'] }} / {{ $labels['portion'] }}</small></p>
                <p>Missed in {{ $topic['missedExams'] }} of {{ $topic['examCount'] }} {{ $topic['examCount'] === 1 ? 'exam' : 'exams' }}</p>
                @foreach(['wrong' => 'Rework incorrect answers', 'skipped' => 'Attempt omitted questions'] as $status => $action)
                    @continue(!isset($topic['practice'][$status]))
                    @php
                        $exam = $topic['practice'][$status];
                        $examUrl = route('student.results.show', ['publication' => $exam['id']]);
                        $topicUrl = route('student.results.show', ['publication' => $exam['id']] + $labels);
                    @endphp
                    <div>
                        <strong>{{ $action }}</strong><br>
                        <a class="revision-exam" href="{{ $topicUrl }}#question-map">{{ $exam['title'] }} · Topic questions</a>
                    </div>
                    <ul class="revision-questions" role="list">
                        @foreach($exam['numbers'] as $number)
                            <li><a href="{{ $examUrl }}#question-{{ $number }}" aria-label="Question {{ $number }} in {{ $exam['title'] }}">Q{{ $number }}</a></li>
                        @endforeach
                    </ul>
                @endforeach
            </li>
        @endforeach
    </ol>
@else
    <p>No missed questions with curriculum tags in these exam results.</p>
@endif
