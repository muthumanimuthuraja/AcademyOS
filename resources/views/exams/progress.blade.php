@extends('layouts.workspace')
@section('title', 'Exam progress')
@section('content')
<style>
    .progress-exams { display:grid; grid-template-columns:minmax(0,1fr); gap:8px; list-style:none; padding:0; margin:0; }
    .progress-exams a { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:6px 18px; align-items:center; }
    .progress-exams .progress-outcomes { display:grid; gap:6px; }
    .progress-exams .progress-marks { font-weight:700; }
    .progress-topics td { white-space:normal; overflow-wrap:anywhere; min-width:114px; }
    .progress-topics a { display:inline-block; padding:8px 0; }
    @media(max-width:640px) { .progress-exams a { grid-template-columns:1fr; } }
</style>
<nav class="visual-jump" aria-label="Results navigation">
    <a href="{{ route('student.results.index') }}">Back to my exam results</a>
</nav>
<h1>Exam progress</h1>
<p>Compare your 12 most recent published objective exam results, ordered by publication date.</p>

@forelse($groups as $group)
    <section>
        <h2>{{ $group['student'] }} · {{ $group['institution'] }}</h2>
        <h3>Exam results</h3>
        <ul class="visual-chart progress-exams">
            @foreach($group['exams'] as $exam)
                <li><a href="{{ route('student.results.show', $exam['id']) }}">
                    <span>
                        <strong>{{ $exam['title'] }}</strong><br>
                        <small>Published {{ \Illuminate\Support\Carbon::parse($exam['date'])->format('j M Y') }}</small>
                    </span>
                    <span class="progress-outcomes">
                        <span class="progress-marks">{{ $exam['score'] }} / {{ $exam['maximum'] }} marks</span>
                        @include('components.answer-outcome-bar', $exam)
                    </span>
                </a></li>
            @endforeach
        </ul>

        <h3>Topic progress</h3>
        @if($group['topics'])
            <p>Accuracy compares the two latest exams that covered each topic. Wrong and omitted counts show how many of the listed exams contained each outcome.</p>
            <div class="table"><table class="progress-topics">
                <thead><tr><th scope="col">Topic</th><th scope="col">Latest compared with previous</th><th scope="col">Wrong or omitted</th><th scope="col">Review</th></tr></thead>
                <tbody>
                    @foreach($group['topics'] as $topic)
                        @php($labels = $topic['labels'])
                        <tr>
                            <td><strong>{{ $labels['topic'] }}</strong><br><small>{{ $labels['subject'] }} / {{ $labels['syllabus'] }} / {{ $labels['portion'] }}</small></td>
                            <td>
                                {{ number_format($topic['latestAccuracy'], 1) }}% vs {{ number_format($topic['previousAccuracy'], 1) }}%
                                <br><small>{{ $topic['change'] == 0 ? 'No change' : sprintf('%+.1f percentage points', $topic['change']) }}</small>
                            </td>
                            <td>
                                {{ $topic['missedExams'] }} of {{ $topic['examCount'] }} exams
                                <br><small>Wrong in {{ $topic['wrongExams'] }} · Omitted in {{ $topic['omittedExams'] }}</small>
                            </td>
                            <td><a href="{{ route('student.results.show', ['publication' => $topic['latestId']] + $labels) }}#question-map">
                                Review {{ $labels['topic'] }} in {{ $topic['latestTitle'] }}
                            </a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @else
            <p>Topic comparisons appear when the same tagged topic is covered in at least two published exams.</p>
        @endif
    </section>
@empty
    <section>No published objective exam results are available to compare yet.</section>
@endforelse
@endsection
