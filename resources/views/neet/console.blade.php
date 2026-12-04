@extends('layouts.workspace')
@section('title', 'Live NEET mock')
@section('content')
@include('mock-tests.console', ['module' => 'neet'])
@endsection
