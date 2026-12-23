@extends('layouts.workspace')
@section('title', 'JEE Mock LMS')
@section('content')
@include('jee.style')
<div class="jee-surface">
    <div class="jee-hero"><h1>JEE Mock LMS</h1><p>Exam list, settings, entry, results and live monitor.</p></div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
    <p><a class="button" href="{{ route('tenant.jee.questions.index', $tenant) }}">✎ JEE Question Paper Editor</a></p>
    <h2>Exams — tap one to open its controls</h2>
    @include('mock-tests.exam-controls', ['track' => 'jee'])
    {{ $mocks->links('components.pagination') }}
</div>
@endsection
