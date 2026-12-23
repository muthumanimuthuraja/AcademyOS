@extends('layouts.workspace')
@section('title', 'SPF Prime Mock')
@section('content')
@include('jee.style')
<div class="jee-surface">
    <div class="jee-hero"><h1>SPF Prime Mock</h1><p>Exam list, settings, entry, results and live monitor.</p></div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
    <p><a class="button" href="{{ route('tenant.prime.questions.index', $tenant) }}">✎ Prime Foundation Question Paper Editor</a></p>
    <h2>Exams — tap one to open its controls</h2>
    @include('mock-tests.exam-controls', ['track' => 'prime'])
    {{ $mocks->links('components.pagination') }}
</div>
@endsection
