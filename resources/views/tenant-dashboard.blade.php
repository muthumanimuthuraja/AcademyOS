@extends('layouts.workspace')
@section('title', 'Overview')
@section('content')
@php
    $admin = in_array($membership->role, ['owner', 'org_admin'], true);
@endphp
<div class="workspace-hero">
    <p class="workspace-role">{{ \App\Support\PortalAccess::roleLabel($membership->role) }}</p>
    <h1>{{ $tenant->name }}</h1>
    <p>{{ $branches->count() }} {{ \Illuminate\Support\Str::plural('assigned branch', $branches->count()) }} · {{ ucfirst($tenant->status) }}</p>
</div>
@if($admin)
    @if(str_starts_with($tenant->slug, 'demo-workspace-'))
        <section>
            <h2>Demo workspace</h2>
            <p>Everything here uses fictional records, including a 75-question JEE console walkthrough. The sample questions are for product demonstration; use faculty-reviewed content before a real exam.</p>
            <div class="actions">
                <a class="button" href="{{ route('jee.index') }}">Try the JEE mock console</a>
                <a class="button secondary" href="{{ route('tenant.jee.index', $tenant) }}">Manage JEE mock bank</a>
                <a class="button secondary" href="{{ route('student.results.index') }}">Open sample student reports</a>
                <a class="button secondary" href="{{ route('tenant.exams.omr.index', $tenant) }}">Try OMR review</a>
                <a class="button secondary" href="{{ route('tenant.exams.written.index', $tenant) }}">Open written moderation</a>
            </div>
        </section>
    @else
        <section>
            <h2>Explore with demo data</h2>
            <p>Open a separate workspace with fictional students, attendance, exams and staff activity.</p>
            <form method="post" action="{{ route('tenant.demo-workspace.store', $tenant) }}">
                @csrf
                <button type="submit">Open demo workspace</button>
            </form>
        </section>
    @endif
    @include('components.institution-setup', ['steps' => $setupSteps])
    <h2 id="overview-quick-actions">Quick actions</h2>
    @include('components.workflow-map', ['heading' => 'overview-quick-actions', 'steps' => [
        [route('tenant.records.index', $tenant), 'Student records', 'Manage batches, admissions and attendance.'],
        [route('tenant.exam-registrations.index', $tenant), 'Exam registrations', 'Schedule exams and assign paper sets.'],
        [route('tenant.exams.paper.index', $tenant), 'NEET paper builder', 'Prepare papers, keys and solutions.'],
        [route('tenant.jee.index', $tenant), 'JEE Mock LMS', 'Import a question bank and publish online mocks.'],
        [route('tenant.exams.index', $tenant), 'Exam intelligence', 'Score responses and review student results.'],
        [route('tenant.faculty-work.index', $tenant), 'Faculty work log', 'Review daily work updates by school and grade.'],
    ]])
@endif
@if(in_array($membership->role, ['faculty', 'teacher'], true))
    <section class="panel">
        <h2><a href="{{ route('tenant.exams.written.index', $tenant) }}">Written-answer reviews</a></h2>
        <p>Open reviews for your assigned campuses and upload private PDF evidence.</p>
    </section>
@endif
@if(in_array($membership->role, ['owner', 'org_admin', 'branch_admin', 'faculty', 'teacher'], true) && Route::has('tenant.team.index'))
    <h2>Team</h2>
    <a class="panel tile workspace-tile" href="{{ route('tenant.team.index', $tenant) }}">
        <h3>Team channels</h3><p>Read and post updates in your institution.</p>
    </a>
@endif
@if($membership->role === 'student')
    <h2>Learning</h2>
    <a class="panel tile workspace-tile" href="{{ route('jee.index') }}"><h3>JEE mock tests</h3></a>
    <a class="panel tile workspace-tile" href="{{ route('student.results.index') }}">
        <h3>My exam results</h3><p>Review results published to your account.</p>
    </a>
@endif
<h2>Assigned branches</h2>
<div class="grid workspace-tiles">
    @forelse($branches as $branch)
        <a class="panel tile workspace-tile" href="{{ route('tenant.branch', [$tenant, $branch]) }}">
            <h3>{{ $branch->name }}</h3>
            <span>Open branch <span aria-hidden="true">→</span></span>
        </a>
    @empty
        <section>There are no active branches assigned to this workspace.</section>
    @endforelse
</div>
@endsection
