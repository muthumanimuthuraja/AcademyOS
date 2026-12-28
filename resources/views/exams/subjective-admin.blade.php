@extends('layouts.workspace')
@section('title','Subjective marks entry')
@section('content')
<h1>✍️ Subjective Test — Marks Entry</h1>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@foreach($errors->all() as $e)<p class="error">{{ $e }}</p>@endforeach
<form method="post" action="{{ route('tenant.subjective.store',$tenant) }}">@csrf
<label>Student roll number<input name="roll" required placeholder="AA-11101"></label>
<label>Test title<input name="title" required placeholder="Subjective Test 1"></label>
<label>Subject<input name="subject" required placeholder="Physics"></label>
<label>Marks<input name="marks" type="number" step="0.5" min="0" required></label>
<label>Max marks<input name="max_marks" type="number" step="0.5" min="1" required></label>
<label>Date<input name="exam_date" type="date"></label>
<button>Save marks</button></form>
<h2>Recent entries</h2>
@foreach($marks as $m)<p>{{ $m->roll }} · {{ $m->name }} — {{ $m->title }} · {{ $m->subject }}: {{ $m->marks }}/{{ $m->max_marks }}</p>@endforeach
@endsection
