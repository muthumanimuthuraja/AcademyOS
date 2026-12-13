@extends('layouts.workspace')
@section('title', 'Certificate verified')
@section('content')
<div class="workspace-hero"><h1>✅ Certificate verified</h1>
<p>This Rank 1 certificate is genuine and matches Simplify Connect records.</p></div>
<section>
<h2>{{ $cert['name'] }}</h2>
<p>{{ $cert['track_label'] }} · {{ $cert['exam_title'] }} · Rank 1{{ $cert['joint_first'] ? ' (joint first)' : '' }}</p>
<p><strong>{{ $cert['score'] }} / {{ $cert['max'] }} marks</strong> · {{ $cert['batch'] }} · Roll {{ $cert['roll'] }} · {{ $cert['date'] }}</p>
<p>Certificate ID: {{ $cert['id'] }}</p>
</section>
@endsection
