@extends('exams.layout')
@section('title', 'Question analysis')
@section('content')
<h1>Question analysis</h1>
<p><a href="{{ route('tenant.exams.omr.index', $tenant) }}">Back to OMR review</a></p>
<section>
    <h2>Response distribution</h2>
    <div class="table"><table>
        <thead><tr><th scope="col">Question</th><th scope="col">Correct</th><th scope="col">Wrong</th><th scope="col">Omitted</th><th scope="col">Partial</th><th scope="col">Percent fully correct</th><th scope="col">Option distribution</th></tr></thead>
        <tbody>
        @foreach($analysis as $number => $row)
            @php
                $total = $isPercentage ? 100 : $row['correct'] + $row['wrong'] + $row['omitted'] + $row['partial'];
                $suffix = $isPercentage ? '%' : '';
            @endphp
            <tr><th scope="row">{{ $number }}</th><td>{{ $row['correct'] }}{{ $suffix }}</td><td>{{ $row['wrong'] }}{{ $suffix }}</td>
                <td>{{ $row['omitted'] }}{{ $suffix }}</td><td>{{ $row['partial'] }}{{ $suffix }}</td>
                <td>@if($total)<meter min="0" max="{{ $total }}" value="{{ $row['correct'] }}" aria-label="Fully correct responses"></meter> {{ number_format(100 * $row['correct'] / $total, 1) }}% @else — @endif</td>
                <td>@forelse($row['options'] as $label => $value) {{ $label }} {{ $value }}{{ $suffix }}@if(!$loop->last) · @endif @empty — @endforelse</td></tr>
        @endforeach
        </tbody>
    </table></div>
</section>
@endsection
