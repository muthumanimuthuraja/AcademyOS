@extends('layouts.workspace')
@section('title', 'My exam results')
@section('content')
<h1>My exam results</h1>
<div class="grid">
@forelse($publications as $publication)
    <a class="panel tile" href="{{ route('student.results.show', $publication->id) }}">
        <h2>{{ $publication->title }}</h2>
        <p>{{ $publication->institution }} · {{ $publication->batch }}</p>
    </a>
@empty
    <p>No published exam results are available for this account.</p>
@endforelse
</div>
{{ $publications->links() }}
@endsection
