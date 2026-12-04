@extends('exams.layout')
@section('title', 'Question analysis')
@section('content')
<h1>Question analysis</h1>
<p><a href="{{ route('tenant.exams.omr.index', $tenant) }}">Back to OMR review</a></p>
<section>
    <h2>Response distribution</h2>
    <div class="table"><table>
        <thead><tr><th scope="col">Question</th><th scope="col">Correct</th><th scope="col">Wrong</th><th scope="col">Omitted</th><th scope="col">Partial</th><th scope="col">Percent fully correct</th></tr></thead>
        <tbody>
        @foreach($analysis as $number => $row)
            @php($total = array_sum($row))
            <tr><th scope="row">{{ $number }}</th><td>{{ $row['correct'] }}</td><td>{{ $row['wrong'] }}</td>
                <td>{{ $row['omitted'] }}</td><td>{{ $row['partial'] }}</td>
                <td>@if($total)<meter min="0" max="{{ $total }}" value="{{ $row['correct'] }}" aria-label="Fully correct responses"></meter> {{ number_format(100 * $row['correct'] / $total, 1) }}% @else — @endif</td></tr>
        @endforeach
        </tbody>
    </table></div>
</section>
@endsection
