@extends('layouts.workspace')
@section('title', 'Live Prime mock')
@section('content')
@include('mock-tests.console', ['module' => 'jee'])
@endsection
