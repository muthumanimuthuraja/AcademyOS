@extends('layouts.workspace')
@section('title','Institutions')
@section('content')
<p class="muted">YOUR WORKSPACE</p><h1>Your institutions</h1><p class="muted">Choose an institution to manage academic operations.</p><div class="grid">@forelse($memberships as $membership)<a class="panel tile" href="{{ route('tenant.dashboard',$membership->tenant) }}"><small>INSTITUTION</small><h2>{{ $membership->tenant->name }}</h2><span>Open workspace →</span></a>@empty<section>No active institution access assigned.</section>@endforelse</div>
<p><a href="{{ route('student.results.index') }}">My exam results</a></p>
@endsection