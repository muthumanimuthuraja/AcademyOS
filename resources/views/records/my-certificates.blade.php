@extends('layouts.workspace')
@section('title', 'My certificates')
@section('content')
<div class="workspace-hero"><h1>My certificates</h1><p>Download class completion certificates issued by your school.</p></div>
<div class="grid workspace-tiles">
@forelse($certificates as $certificate)
<a class="panel tile workspace-tile" href="{{ route('student.certificates.download', $certificate->id) }}">
<small>{{ $certificate->school_name }}</small><h2>{{ $certificate->class_name }}</h2>
<p>{{ $certificate->name }} · {{ $certificate->certificate_number }}</p><span>Download PDF →</span></a>
@empty<section>No class completion certificates have been issued to your account.</section>@endforelse
</div>
@endsection
