@extends('layouts.workspace')
@section('title', 'Faculty work log')
@section('content')
<h1>Faculty work log</h1>
<nav class="visual-jump" aria-label="Faculty work log sections">
    @unless($retryDraft)<a href="#add-update">Add a work update</a>@endunless
    <a href="#daily-reports">Daily reports</a>
</nav>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())
    <section class="error" role="alert"><ul>
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul></section>
@endif

@if($retryDraft)
    @include('faculty-work.review-form', $retryDraft)
@else
    <section>
        <h2 id="add-update">Add a work update</h2>
        <p>Paste one faculty member’s message. Choose the school and the date the work was done.</p>
        @if($branches->contains('active', true))
            <form method="post" action="{{ route('tenant.faculty-work.preview', $tenant) }}">
                @csrf
                <div class="grid">
                    <div><label for="school">School or branch</label>
                        <select id="school" name="branch_id" required>
                            <option value="">Choose a school or branch</option>
                            @foreach($branches->where('active', true) as $branch)
                                <option value="{{ $branch->id }}" @selected((string) old('branch_id', $branchId) === (string) $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label for="work-date">Date of work</label><input id="work-date" name="work_date" type="date" value="{{ old('work_date', $date) }}" required></div>
                    <div><label for="faculty">Faculty member</label><input id="faculty" name="faculty" value="{{ old('faculty') }}" maxlength="120" required></div>
                    <div><label for="subject">Subject</label><input id="subject" name="subject" value="{{ old('subject') }}" maxlength="80" required></div>
                </div>
                <label for="message">Work update</label>
                <textarea id="message" name="message" rows="7" maxlength="12000" required aria-describedby="message-help" placeholder="Grade 11 – Motion graphs&#10;12th Q&amp;A discussion">{{ old('message') }}</textarea>
                <small id="message-help">Paste only the work notes. Remove phone numbers and student details.</small>
                <div class="actions"><button>Review work update</button></div>
            </form>
        @else
            <p>Add an active school or branch in Student records to start recording work updates.</p>
        @endif
    </section>
@endif

<section>
    <h2 id="daily-reports">Daily reports</h2>
    <form method="get" action="{{ route('tenant.faculty-work.index', $tenant) }}">
        <div class="grid">
            <div><label for="filter-date">Report date</label><input id="filter-date" type="date" name="date" value="{{ $date }}" required></div>
            <div><label for="filter-branch">School or branch</label>
                <select id="filter-branch" name="branch_id">
                    <option value="">All schools and branches</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) $branchId === (string) $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div><label for="filter-faculty">Faculty name</label><input id="filter-faculty" name="faculty" value="{{ $faculty }}" maxlength="120" placeholder="Exact name"></div>
        </div>
        <div class="actions"><button class="secondary">Show reports</button></div>
    </form>

    @forelse($reports as $report)
        <article class="panel">
            <h3>{{ $report->faculty }} · {{ $report->subject }}</h3>
            <p>{{ $report->branch->name }}</p>
            <ul>
                @foreach($report->entries as $entry)
                    <li>
                        @if($entry['grade'])Grade {{ $entry['grade'] }} · @endif
                        <strong>{{ $entry['activity'] }}</strong>
                        <div>{{ $entry['notes'] }}</div>
                    </li>
                @endforeach
            </ul>
        </article>
    @empty
        <p>No work reports match these filters.</p>
    @endforelse
    @if($reports->hasPages())
        <nav class="actions" aria-label="Report pages">
            @if($reports->previousPageUrl())<a href="{{ $reports->previousPageUrl() }}">Previous reports</a>@endif
            @if($reports->nextPageUrl())<a href="{{ $reports->nextPageUrl() }}">Next reports</a>@endif
        </nav>
    @endif
</section>
@endsection
