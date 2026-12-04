@extends('exams.layout')
@section('title', 'Review OMR responses')
@section('content')
<h1>Review OMR responses</h1>
<p><a href="{{ route('tenant.exams.index', $tenant) }}">Back to Exam intelligence</a></p>
@if($errors->any())
    <section class="error" role="alert"><ul>
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul></section>
@endif
@if(!isset($questions))
    <section>
        <h2>Open the reader report</h2>
        @if($sampleAvailable ?? false)
            <p><a class="button secondary" href="{{ route('tenant.exams.omr.index', [$tenant, 'sample' => 1]) }}">Open a fictional OMR scan</a></p>
        @endif
        <p>Upload the JSON produced by the AcademyOS OMR reader for one 180-question sheet.</p>
        <form method="post" enctype="multipart/form-data" action="{{ route('tenant.exams.omr.preview', $tenant) }}">
            @csrf
            <label for="scan">Reader report</label>
            <input id="scan" name="scan" type="file" accept=".json,application/json" required>
            <div class="actions"><button>Review responses</button></div>
        </form>
    </section>
@else
    @php
        $options = ['blank' => 'Blank', 'A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D',
            'AB' => 'A + B', 'AC' => 'A + C', 'AD' => 'A + D', 'BC' => 'B + C',
            'BD' => 'B + D', 'CD' => 'C + D', 'ABC' => 'A + B + C', 'ABD' => 'A + B + D',
            'ACD' => 'A + C + D', 'BCD' => 'B + C + D', 'ABCD' => 'A + B + C + D'];
        $unclear = array_keys(array_filter($questions, fn ($question) => $question['uncertain'] !== ''));
    @endphp
    <section>
        <h2>Check the sheet</h2>
        <p>Compare the marks with the original sheet. Upload the exported CSV in Exam intelligence with the matching paper set and key. A confirmed multiple mark scores as an incorrect response on a single-choice paper.</p>
        @if($unclear)
            <p><a href="#answer-{{ $unclear[0] }}">Review {{ count($unclear) }} unclear {{ count($unclear) === 1 ? 'question' : 'questions' }}</a></p>
        @endif
        <form method="post" action="{{ route('tenant.exams.omr.export', $tenant) }}">
            @csrf
            <label for="roll">Student roll number</label>
            <input id="roll" name="roll" type="text" maxlength="40" required autocomplete="off">
            <div class="table">
                <table>
                    <thead><tr><th scope="col">Question</th><th scope="col">Reader detected</th><th scope="col">Reviewed answer</th></tr></thead>
                    <tbody>
                        @foreach($questions as $number => $question)
                            <tr>
                                <th scope="row">Q{{ $number }}</th>
                                <td>
                                    {{ $question['detected'] ?: 'No firm mark' }}
                                    @if($question['uncertain'])<br><strong>Unclear {{ $question['uncertain'] }}</strong>@endif
                                </td>
                                <td>
                                    <select id="answer-{{ $number }}" name="answers[{{ $number }}]" aria-label="Reviewed answer for question {{ $number }}" required>
                                        <option value="">Choose answer</option>
                                        @foreach($options as $value => $label)
                                            <option value="{{ $value }}" @selected($question['resolution'] === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <label><input type="checkbox" name="reviewed" value="1" required> I compared the responses with the original sheet.</label>
            <div class="actions"><button>Download reviewed CSV</button></div>
        </form>
    </section>
@endif
<section>
    <h2>EvalBee question analysis</h2>
    <p>Import the question-wise Excel or CSV summary to compare correct, incorrect, omitted and partial responses.</p>
    <form action="{{ route('tenant.exams.omr.analysis', $tenant) }}" method="post" enctype="multipart/form-data">
        @csrf
        <label for="analysis-file">Question summary</label>
        <input id="analysis-file" name="file" type="file" accept=".xlsx,.xls,.csv" required>
        <div class="actions"><button>Analyze question summary</button></div>
    </form>
</section>
@endsection
