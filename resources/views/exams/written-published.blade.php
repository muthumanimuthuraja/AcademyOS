@extends('exams.layout')
@section('title', $exam->title)
@section('content')
@php($format = fn ($units) => number_format($units / \App\Services\WrittenMarkSummary::UNITS_PER_MARK, 2))
<p><a href="{{ route('student.results.index') }}">Back to my results</a></p>
<section>
    <h1>{{ $exam->title }}</h1>
    <p>{{ $result['name'] }} · {{ $institutionName }} · {{ $exam->batch }}</p>
    <p><strong>{{ $format($written['summary']['eligible_total']) }} / {{ $format($written['summary']['declared_maximum']) }} marks</strong></p>
    <h2>Marks by question</h2>
    <div class="table">
        <table>
            <thead><tr><th scope="col">Section</th><th scope="col">Question</th><th scope="col">Award</th><th scope="col">Maximum</th></tr></thead>
            <tbody>
                @foreach($written['data']['items'] as $item)
                    <tr><td>{{ strtoupper($item['section']) }}</td><th scope="row">{{ strtoupper($item['question']) }}</th><td>{{ $item['award'] }}</td><td>{{ $item['maximum'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if(collect($written['data']['items'])->contains(fn ($item) => !empty($item['worked_solution'])))
        <h2>Worked solutions</h2>
        @foreach($written['data']['items'] as $item)
            @if(!empty($item['worked_solution']))
                <details>
                    <summary>{{ strtoupper($item['section']) }}/{{ strtoupper($item['question']) }} · Worked solution</summary>
                    <p style="white-space:pre-wrap">{{ $item['worked_solution'] }}</p>
                </details>
            @endif
        @endforeach
    @endif
    <div class="actions"><button type="button" onclick="window.print()">Print or save PDF</button></div>
</section>
@endsection
