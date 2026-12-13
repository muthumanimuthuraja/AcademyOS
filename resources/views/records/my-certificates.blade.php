@extends('layouts.workspace')
@section('title', 'My certificates')
@section('content')
<div class="workspace-hero"><h1>My certificates</h1><p>Rank 1 exam certificates and class completion certificates.</p></div>
<div class="grid workspace-tiles">
@foreach($topperCertificates ?? [] as $cert)
<a class="panel tile workspace-tile" href="{{ $cert['url'] }}">
<small>{{ $cert['track_label'] }} · {{ $cert['exam_title'] }}</small><h2>🏆 Rank 1{{ $cert['joint_first'] ? ' (joint first)' : '' }}</h2>
<p>{{ $cert['name'] }} · {{ $cert['score'] }} / {{ $cert['max'] }} · {{ $cert['batch'] }}</p>
<p>{{ $cert['id'] }}</p><span>Open / print certificate →</span></a>
@endforeach
@forelse($certificates as $certificate)
<a class="panel tile workspace-tile" href="{{ route('student.certificates.download', $certificate->id) }}">
<small>{{ $certificate->school_name }}</small><h2>{{ $certificate->class_name }}</h2>
<p>{{ $certificate->name }} · {{ $certificate->certificate_number }}</p><span>Download PDF →</span></a>
@empty @if(empty($topperCertificates))<section>No certificates yet. Rank 1 in an exam earns a certificate here after results publish.</section>@endif @endforelse
</div>
@endsection
