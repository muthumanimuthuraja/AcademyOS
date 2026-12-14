@extends('layouts.workspace')
@section('title', 'Reports')
@section('content')
<style>
.report-hero{margin-bottom:1.5rem}
.report-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem}
.report-card{display:flex;flex-direction:column;gap:.45rem;min-height:150px;transition:transform .18s ease,box-shadow .18s ease}
.report-card:hover{transform:translateY(-3px);box-shadow:0 14px 32px rgba(7,16,42,.25)}
.report-card h2,.report-card p{margin:0}.report-card span{margin-top:auto;color:var(--accent);font-weight:750}
.report-card small{color:var(--muted)}
</style>
<section class="workspace-hero report-hero">
    <p class="workspace-role">Operations intelligence</p>
    <h1>Reports</h1>
    <p>Open the reports available to your {{ \App\Support\PortalAccess::roleLabel($membership->role) }} workspace.</p>
</section>
<div class="report-grid">
    <a class="panel report-card" href="{{ route('tenant.records.index', $tenant) }}">
        <small>Students and attendance</small><h2>Student records</h2>
        <p>Open a class to review roster, daily attendance, monthly attendance, and CSV exports.</p><span>Open records →</span>
    </a>
    <a class="panel report-card" href="{{ route('tenant.faculty.results', $tenant) }}">
        <small>Performance</small><h2>Faculty results</h2>
        <p>Review student marks, subject performance, and result details for your workspace.</p><span>Open results →</span>
    </a>
    <a class="panel report-card" href="{{ route('tenant.exams.index', $tenant) }}">
        <small>Exams</small><h2>Exam intelligence</h2>
        <p>Score exams, publish results, and open detailed question-level analysis.</p><span>Open exam reports →</span>
    </a>
    @if($admin)
    <a class="panel report-card" href="{{ route('tenant.faculty-work.index', $tenant) }}">
        <small>Faculty operations</small><h2>Faculty work reports</h2>
        <p>Filter daily teaching updates by date, campus, and faculty member.</p><span>Open faculty reports →</span>
    </a>
    <a class="panel report-card" href="{{ route('tenant.staff-operations.index', $tenant) }}">
        <small>Staff operations</small><h2>Staff reports</h2>
        <p>Review staff attendance and daily work submissions.</p><span>Open staff reports →</span>
    </a>
    @endif
</div>
@endsection
