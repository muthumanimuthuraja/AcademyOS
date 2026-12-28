@extends('layouts.workspace')
@section('title','Student feedback')
@section('content')
<h1>💬 Faculty Feedback & Parent Suggestions</h1>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@foreach($errors->all() as $e)<p class="error">{{ $e }}</p>@endforeach
<h2>Give faculty feedback</h2>
<form method="post" action="{{ route('tenant.student-feedback.store',$tenant) }}">@csrf
<label>Student roll number<input name="roll" required placeholder="AA-11101"></label>
<label>Discipline score /100<input name="discipline_score" type="number" min="0" max="100"></label>
<label>Feedback<textarea name="message" required maxlength="2000" rows="3"></textarea></label>
<button>Save feedback</button></form>
<h2>All feedback & parent suggestions</h2>
@forelse($items as $f)<p><strong>{{ $f->kind==='faculty'?'👩‍🏫 Faculty':'👨‍👩‍👧 Parent' }}</strong> · {{ $f->roll }} · {{ $f->name }}
@if($f->author_name)· by {{ $f->author_name }}@endif
@if($f->discipline_score!==null)· Discipline {{ $f->discipline_score }}/100 @endif <br>{{ $f->message }}</p>
@empty<p>Nothing yet.</p>@endforelse
@endsection
