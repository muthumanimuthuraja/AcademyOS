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
    @include('components.institution-setup', ['steps' => $setupSteps])
    @if($tenant->type === 'school')
    <section class="panel">
        <h2>School year workflow</h2>
        <ol>
            <li>Create a branch and class batch in <a href="{{ route('tenant.records.index', $tenant) }}">Student records</a>.</li>
            <li>Open the batch to record applications, enroll students, and mark daily attendance.</li>
            <li><a href="{{ route('tenant.exam-registrations.index', $tenant) }}">Register students for exams</a> and <a href="{{ route('tenant.exams.index', $tenant) }}">publish reviewed results</a>.</li>
            <li>At class completion, open the batch roster and issue each student's completion certificate.</li>
        </ol>
    </section>
    @endif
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
        <h2><a href="{{ route('tenant.faculty.results', $tenant) }}">Student results and reports</a></h2>
        <p>Review marks and question-level feedback for your assigned branches.</p>
        <h2><a href="{{ route('tenant.exams.written.index', $tenant) }}">Written-answer reviews</a></h2>
        <p>Open reviews for your assigned campuses and upload private PDF evidence.</p>
    </section>
@endif
@if(in_array($membership->role, ['owner', 'org_admin', 'branch_admin', 'faculty', 'teacher'], true) && Route::has('tenant.team.index'))
    <h2>Team</h2>
    <a class="panel tile workspace-tile" href="{{ route('tenant.team.index', $tenant) }}">
        <h3>Team channels</h3><p>Read and post updates in your institution.</p>
    </a>
    <a class="panel tile workspace-tile" href="{{ route('tenant.staff.index', $tenant) }}">
        <h3>Staff operations</h3><p>Manage staff profiles, attendance, and daily work reports.</p>
    </a>
@endif
@if($membership->role === 'student')
    <h2>Learning</h2>
    <a class="panel tile workspace-tile" href="{{ route('mock.tests.index') }}"><h3>JEE and NEET mock tests</h3><p>Choose your class and open an assigned practice paper.</p></a>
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
