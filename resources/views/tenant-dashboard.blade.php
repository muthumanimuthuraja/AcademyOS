@extends('layouts.workspace')
@section('title','Overview')
@section('content')
<p class="muted">ACADEMIC OPERATIONS</p><h1>{{ $tenant->name }}</h1><p class="muted">Manage your institution and authorized branches.</p><div class="grid"><section><small>Authorized branches</small><div class="metric">{{ $branches->count() }}</div></section><section><small>Institution status</small><h2>{{ ucfirst($tenant->status) }}</h2></section></div>
@if(in_array(request()->attributes->get('tenantMembership')->role,['owner','org_admin'],true))<h2>Quick actions</h2><div class="grid"><a class="panel tile" href="{{ route('tenant.records.index',$tenant) }}"><h2>Student records</h2><p class="muted">Manage batches, admissions and attendance.</p></a><a class="panel tile" href="{{ route('tenant.exams.index',$tenant) }}"><h2>Exam intelligence</h2><p class="muted">Evaluate examinations and review results.</p></a></div>@endif
<h2>Authorized branches</h2><div class="grid">@forelse($branches as $branch)<a class="panel tile" href="{{ route('tenant.branch',[$tenant,$branch]) }}"><h2>{{ $branch->name }}</h2><small>Open branch →</small></a>@empty<section>No authorized branches.</section>@endforelse</div>
@endsection