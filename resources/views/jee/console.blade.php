@extends('layouts.workspace')
@section('title', 'Live JEE mock')
@section('content')
@include('mock-tests.console', ['module' => 'jee'])
@endsection
