@extends('layouts.workspace')
@section('title', 'JEE Mock LMS')
@section('content')
@include('jee.style')
<div class="jee-surface">
    <div class="jee-hero"><h1>JEE Mock LMS</h1><p>Build a question bank and publish a timed mock to your batches.</p></div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
<section class="mock-analytics" aria-label="JEE mock analytics">
        @php
            $bankQuestions = collect($counts)->sum('total');
            $subjectCoverage = collect($counts)->pluck('subject')->unique()->count();
            $publishedCount = method_exists($mocks, 'total') ? $mocks->total() : $mocks->count();
            $readyLabel = $bankQuestions > 0 && $subjectCoverage >= 3 ? 'Ready for review' : 'Needs coverage';
        @endphp
        <div class="grid">
            <div class="panel"><small>Question bank</small><strong class="metric">{{ $bankQuestions }}</strong><p>Imported questions available for this institution.</p></div>
            <div class="panel"><small>Subject coverage</small><strong class="metric">{{ $subjectCoverage }}</strong><p>Subjects represented in the current bank.</p></div>
            <div class="panel"><small>Published mocks</small><strong class="metric">{{ $publishedCount }}</strong><p>Immutable papers already assigned to batches.</p></div>
            <div class="panel"><small>Publishing health</small><strong class="metric">{{ $readyLabel }}</strong><p>Review the bank before publishing the next paper.</p></div>
        </div>
    </section>
    
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
    <div class="grid">
        <section>
            <h2>Question bank</h2>
            <p>Class 12 has a prepared 75-question paper based on the JEE Main syllabus. Choose an eligible Class 12 batch and publish a mock without uploading questions. Faculty can still import their reviewed questions.</p>
            <p>Import CSV, Excel XLSX or JSON. For Excel, put the template columns on the first sheet. Use Mathematics as the subject label for Maths.</p>
            <a href="{{ route('tenant.jee.template', $tenant) }}">Download CSV template</a>
            <form method="post" enctype="multipart/form-data" action="{{ route('tenant.jee.import', $tenant) }}">
                @csrf
                <label for="questions">Question bank file</label>
                <input id="questions" name="questions" type="file" accept=".csv,.xlsx,.json" required>
                <p><small>Use \( ... \) for inline math and \[ ... \] for display equations. Numerical answers must be integers.</small></p>
                <button>Import questions</button>
            </form>
        </section>
        <section>
            <h2>Publish a mock</h2>
            <p>Each subject has 25 questions. Choose a paper format and publish to the selected batches.</p>
            <form method="post" action="{{ route('tenant.jee.publish', $tenant) }}">
                @csrf
                <label for="title">Mock title</label><input id="title" name="title" maxlength="120" required value="{{ old('title', 'Class 12 JEE practice') }}">
                <label for="grade">Class</label><select id="grade" name="grade"><option value="12" @selected(old('grade', '12') == '12')>Class 12</option><option value="11" @selected(old('grade') == '11')>Class 11</option></select>
                <fieldset>
                    <legend>Eligible batches</legend>
                    @if($batches->isNotEmpty())<label><input type="checkbox" class="select-batches"> Select all shown batches</label>@endif
                    @forelse($batches as $batch)
                        <label><input type="checkbox" name="batches[]" value="{{ $batch->id }}" @checked(in_array($batch->id, old('batches', [])))> {{ $batch->name }} · {{ $batch->campus }}</label>
                    @empty
                        <p>Add a batch with students before publishing.</p>
                    @endforelse
                </fieldset>
                <label for="numerical">Question format per subject</label>
                <select id="numerical" name="numerical">
                    <option value="1" @selected(old('numerical', '1') === '1')>20 multiple-choice, then 5 numerical</option>
                    <option value="0" @selected(old('numerical') === '0')>25 multiple-choice</option>
                </select>
                <div class="panel" style="margin-top:1rem;border-color:#f0b35b;background:linear-gradient(135deg,#fff8e8,#fff)">
                    <strong>Faculty review gate</strong>
                    <p>Before publishing, confirm that the imported questions have verified answers, worked solutions, syllabus tags, and no placeholders.</p>
                    <label><input type="checkbox" name="review_confirmed" value="1" required> I reviewed and approved this question set for students.</label>
                </div>
                <div class="actions"><button>Publish mock</button></div>
            </form>
        </section>
    </div>
        <section aria-label="Question editor">
        <h2>Question editor — rectify mistaken questions</h2>
        <p>Show all JEE questions (GT 09 / GT 10 mocks, bank, imports), see errored questions with exact reasons,
           select a question number and edit it in the site. Class-12 papers are assigned only to
           12 JEE and CVM JEE.</p>
        <p><a href="{{ route('tenant.jee.questions.index', $tenant) }}">All JEE questions</a>
           · <a href="{{ route('tenant.jee.questions.index', [$tenant, 'status' => 'errors']) }}">Errored questions</a></p>
    </section>
@include('mock-tests.pdf-import-form', ['track' => 'jee'])
    <section aria-label="Participation analytics">
        <h2>Participation analytics</h2>
        @php
            $attempts = (int) ($attemptSummary->attempts ?? 0);
            $submitted = (int) ($attemptSummary->submitted ?? 0);
            $completion = $attempts ? round($submitted * 100 / $attempts) : 0;
            $averageScore = $attemptSummary->average_score !== null ? number_format((float) $attemptSummary->average_score, 1) : '—';
        @endphp
        <div class="grid">
            <div class="panel"><small>Assigned attempts</small><strong class="metric">{{ $attempts }}</strong><p>Students who opened a published paper.</p></div>
            <div class="panel"><small>Completed</small><strong class="metric">{{ $submitted }}</strong><p>{{ $completion }}% completion across the displayed mocks.</p></div>
            <div class="panel"><small>Average score</small><strong class="metric">{{ $averageScore }}</strong><p>Submitted attempts only.</p></div>
            <div class="panel"><small>Assigned cohort</small><strong class="metric">{{ $assignedStudents }}</strong><p>Students covered by the displayed published mocks.</p></div>
        </div>
    </section>
    <section>
        <h2>Available bank coverage</h2>
        <div class="table"><table>
            <thead><tr><th scope="col">Class</th><th scope="col">Subject</th><th scope="col">Type</th><th scope="col">Questions</th></tr></thead>
            <tbody>@forelse($counts as $row)
                <tr><td>{{ $row->grade }}</td><td>{{ $row->subject }}</td><td>{{ $row->kind }}</td><td>{{ $row->total }}</td></tr>
            @empty <tr><td colspan="4">No institution questions imported. The prepared Class 12 JEE paper remains available when publishing.</td></tr>@endforelse</tbody>
        </table></div>
    </section>
    <section>
        <h2>Published mocks</h2>
        <ul>@forelse($mocks as $mock)<li>{{ $mock->title }} · Class {{ $mock->grade }} · <a href="{{ route('tenant.jee.questions.index', [$tenant, 'source' => 'mock', 'mock_id' => $mock->id]) }}">Questions</a> · <a href="{{ route('tenant.jee.questions.index', [$tenant, 'source' => 'mock', 'mock_id' => $mock->id, 'status' => 'errors']) }}">Errored</a></li>@empty<li>No mocks yet.</li>@endforelse</ul>
        {{ $mocks->links('components.pagination') }}
    </section>
    @include('mock-tests.exam-controls', ['track' => 'jee'])
    <section hidden>
    </section>
</div>
<script>document.querySelector('.select-batches')?.addEventListener('change',event=>{document.querySelectorAll('input[name="batches[]"]').forEach(box=>box.checked=event.target.checked)})</script>
@endsection
