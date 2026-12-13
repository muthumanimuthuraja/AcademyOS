@extends('layouts.workspace')
@section('title', 'Certificates')
@section('content')
<div class="workspace-hero"><h1>Certificates</h1>
<p>Rank 1 (first mark) certificate for every exam. Joint firsts each get a certificate.</p>
<p><a class="button" href="{{ route('tenant.exam-results.index', $tenant) }}">Exam results</a></p></div>
<div class="grid workspace-tiles">
@forelse($certificates as $cert)
<a class="panel tile workspace-tile" href="{{ $cert['url'] }}">
<small>{{ $cert['track_label'] }} · {{ $cert['exam_title'] }}</small>
<h2>🏆 {{ $cert['name'] }}</h2>
<p>Rank 1{{ $cert['joint_first'] ? ' (joint first)' : '' }} · {{ $cert['score'] }} / {{ $cert['max'] }} · {{ $cert['batch'] }} · Roll {{ $cert['roll'] }}</p>
<p>{{ $cert['published'] ? 'Published to student' : 'Admin/faculty only until results publish' }} · {{ $cert['id'] }}</p>
<span>Open certificate →</span></a>
@empty<section>No Rank 1 certificates yet — they appear automatically when an exam has a finished first mark.</section>@endforelse
</div>
@endsection
