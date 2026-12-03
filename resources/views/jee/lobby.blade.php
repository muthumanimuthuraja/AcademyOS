@extends('layouts.workspace')
@section('title', 'JEE mock tests')
@section('content')
@include('jee.style')
<div class="jee-surface">
    <div class="jee-hero"><h1>JEE mock tests</h1><p>Open a mock assigned to your student account.</p></div>
    <ul class="visual-chart" role="list">
        @forelse($available as [$mock, $student])
            <li><a href="{{ route('jee.attempt', [$mock->id, $student->id]) }}">
                <strong>{{ $mock->title }}</strong><small>Class {{ $mock->grade }} · {{ $student->institution }} · {{ $student->name }}</small>
                <span>Open mock →</span>
            </a></li>
        @empty
            <li>No assigned mocks on this page.</li>
        @endforelse
    </ul>
    {{ $mocks->links() }}
</div>
@endsection
