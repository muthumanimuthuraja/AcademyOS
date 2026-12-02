@extends('layouts.workspace')
@section('title', 'Overview')
@section('content')
@php
    $admin = in_array($membership->role, ['owner', 'org_admin'], true);
    $shortcuts = [
        ['tenant.records.index', 'Student records', 'Manage batches, admissions and attendance.'],
        ['tenant.exam-registrations.index', 'Exam registrations', 'Schedule exams and assign paper sets.'],
        ['tenant.exams.paper.index', 'NEET paper builder', 'Prepare question papers, keys and solutions.'],
        ['tenant.exams.index', 'Exam intelligence', 'Score responses and review student results.'],
        ['tenant.faculty-work.index', 'Faculty work log', 'Review daily work updates by school and grade.'],
    ];
@endphp
<div class="workspace-hero">
    <p class="workspace-role">{{ \App\Support\PortalAccess::roleLabel($membership->role) }}</p>
    <h1>{{ $tenant->name }}</h1>
    <p>{{ $branches->count() }} {{ \Illuminate\Support\Str::plural('assigned branch', $branches->count()) }} · {{ ucfirst($tenant->status) }}</p>
</div>
@if($admin)
    <h2>Quick actions</h2>
    <div class="grid workspace-tiles">
        @foreach($shortcuts as [$name, $label, $description])
            @if(Route::has($name))
                <a class="panel tile workspace-tile" href="{{ route($name, $tenant) }}">
                    <h3>{{ $label }}</h3>
                    <p>{{ $description }}</p>
                    <span>Open <span aria-hidden="true">→</span></span>
                </a>
            @endif
        @endforeach
    </div>
@endif
@if(in_array($membership->role, ['owner', 'org_admin', 'branch_admin', 'faculty', 'teacher'], true) && Route::has('tenant.team.index'))
    <h2>Team</h2>
    <a class="panel tile workspace-tile" href="{{ route('tenant.team.index', $tenant) }}">
        <h3>Team channels</h3><p>Read and post updates in your institution.</p>
    </a>
@endif
@if($membership->role === 'student')
    <h2>Learning</h2>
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
