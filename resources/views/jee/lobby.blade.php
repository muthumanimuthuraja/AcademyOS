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
            <li class="jee-empty-state">
                <div>
                    <h2>No JEE mocks assigned yet</h2>
                    <p>Open a fictional demo workspace to try the timed 75-question console, answer saving, submission and result review.</p>
                    <small>Demo records are separate from your institution data. Sample questions demonstrate the workflow; they are not exam-ready.</small>
                </div>
                <form method="post" action="{{ route('demo-workspace.open') }}">
                    @csrf
                    <button type="submit">Open demo workspace <span aria-hidden="true">→</span></button>
                </form>
            </li>
        @endforelse
    </ul>
    {{ $mocks->links() }}
</div>
@endsection
