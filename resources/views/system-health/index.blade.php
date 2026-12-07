@extends('layouts.workspace')
@section('title', 'System health')
@section('content')
<style>
.health-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:1rem}
.health-card{position:relative;min-height:125px;border-top:3px solid var(--line)}
.health-card.ok{border-top-color:#36c98f}.health-card.warning{border-top-color:#f3b44f}.health-card.error{border-top-color:#ee6678}
.health-card h2,.health-card p{margin:0}.health-card h2{font-size:1.05rem}.health-card p{margin-top:.5rem;color:var(--muted)}
.health-status{display:inline-flex;margin-bottom:.75rem;padding:.25rem .6rem;border-radius:999px;font-size:.78rem;font-weight:750}
.health-status.ok{background:#36c98f22;color:#36c98f}.health-status.warning{background:#f3b44f22;color:#b87800}.health-status.error{background:#ee667822;color:#c9364d}
</style>
<section class="workspace-hero">
    <p class="workspace-role">Platform readiness</p>
    <h1>System health</h1>
    <p>Review the checks that keep {{ $tenant->name }} reliable before an update or release.</p>
</section>
<div class="health-grid">
@foreach($checks as $check)
    <section class="panel health-card {{ $check['status'] }}">
        <span class="health-status {{ $check['status'] }}">{{ ucfirst($check['status']) }}</span>
        <h2>{{ $check['name'] }}</h2>
        <p>{{ $check['detail'] }}</p>
    </section>
@endforeach
</div>
@endsection
