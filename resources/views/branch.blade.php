@extends('layouts.workspace')
@section('title','Branch')
@section('content')
<p><a href="{{ route('tenant.dashboard',$tenant) }}">← Back to institution</a></p><h1>{{ $branch->name }}</h1><section><small>Branch code</small><h2>{{ $branch->code }}</h2></section>
@endsection