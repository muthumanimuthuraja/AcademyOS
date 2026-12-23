@extends('layouts.workspace')
@section('title', 'Question error reports')
@section('content')
@include('jee.style')
<div class="jee-surface">
    <div class="jee-hero">
        <h1>Question error reports</h1>
        <p>{{ $admin ? 'Faculty error inbox — open a report in the editor, rectify, mark fixed.' : 'Your reported question errors and their status.' }}
           {{ $openCount }} open.</p>
    </div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
    <form method="get" action="{{ route('tenant.question-errors.index', $tenant) }}">
        <label>Exam track
            <select name="track"><option value="">JEE + NEET</option>
                <option value="jee" @selected(($filters['track'] ?? '') === 'jee')>JEE</option>
                <option value="neet" @selected(($filters['track'] ?? '') === 'neet')>NEET</option></select></label>
        <label>Subject
            <select name="subject"><option value="">All subjects</option>
                @foreach($subjects as $subject)<option value="{{ $subject }}" @selected(($filters['subject'] ?? '') === $subject)>{{ $subject }}</option>@endforeach</select></label>
        <label>Status
            <select name="status"><option value="">Open + fixed</option>
                <option value="open" @selected(($filters['status'] ?? '') === 'open')>Open</option>
                <option value="fixed" @selected(($filters['status'] ?? '') === 'fixed')>Fixed</option></select></label>
        <label>Search <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Exam, note or faculty"></label>
        <button>Filter</button>
    </form>
    <table>
        <thead><tr><th>Status</th><th>Exam</th><th>Q</th><th>Subject</th><th>Error note</th><th>Reported by</th><th>When (IST)</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($reports as $report)
            <tr>
                <td>{{ $report->status === 'open' ? '🔴 Open' : '✅ Fixed' }}</td>
                <td>{{ strtoupper($report->track) }} · {{ $report->exam_title ?? '—' }}</td>
                <td>{{ $report->question_number ? 'Q'.$report->question_number : '—' }}</td>
                <td>{{ $report->subject ?? '—' }}</td>
                <td>@if(!empty($report->error_type))<strong>{{ $report->error_type }}:</strong> @endif{{ $report->note }}</td>
                <td>{{ $report->reporter_name }}</td>
                <td>{{ \Illuminate\Support\Carbon::parse($report->created_at)->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                <td>
                    @if($report->source_id)
                    <a href="{{ route('tenant.'.$report->track.'.questions.edit', [$tenant, $report->source, $report->source_id, $report->question_number]) }}">Open in editor</a>
                    @endif
                    @if($admin && $report->status === 'open')
                    <form method="post" action="{{ route('tenant.question-errors.fixed', [$tenant, $report->id]) }}" style="display:inline">@csrf<button>Mark fixed</button></form>
                    @elseif($admin)
                    <form method="post" action="{{ route('tenant.question-errors.reopen', [$tenant, $report->id]) }}" style="display:inline">@csrf<button>Reopen</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8">No error reports in this view.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $reports->links('components.pagination') }}
    @if($admin)
    <h2>Faculty proofread progress</h2>
    <table>
        <thead><tr><th>Exam</th><th>Faculty</th><th>Proofread done</th><th>Last tick (IST)</th></tr></thead>
        <tbody>
        @forelse($proofreadProgress ?? [] as $row)
            <tr><td>{{ strtoupper($row['track']) }} · {{ $row['exam_title'] }}</td>
                <td>{{ $row['faculty'] }} ({{ $row['username'] }})</td>
                <td>{{ $row['done'] }}/{{ $row['total'] }}</td>
                <td>{{ $row['last_done_at'] ? \Illuminate\Support\Carbon::parse($row['last_done_at'])->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') : '—' }}</td></tr>
        @empty
            <tr><td colspan="4">No faculty proofread ticks yet.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Faculty activity — who edited what</h2>
    <p>Every proofread tick, error mention and question change by faculty — who, which exam, which question, what changed, when (IST).</p>
    <form method="get" action="{{ route('tenant.question-errors.index', $tenant) }}">
        <label>Faculty
            <select name="act_faculty"><option value="">All faculty</option>
                @foreach($activityFaculty ?? [] as $f)<option value="{{ $f['id'] }}" @selected((string) ($filters['act_faculty'] ?? '') === (string) $f['id'])>{{ $f['name'] }}@if($f['username']) ({{ $f['username'] }})@endif</option>@endforeach</select></label>
        <label>Exam
            <select name="act_exam"><option value="">All exams</option>
                @foreach($activityExams ?? [] as $e)<option value="{{ $e['value'] }}" @selected(($filters['act_exam'] ?? '') === $e['value'])>{{ $e['label'] }}</option>@endforeach</select></label>
        <label>Action
            <select name="act_action"><option value="">All actions</option>
                <option value="done" @selected(($filters['act_action'] ?? '') === 'done')>Proofread done</option>
                <option value="error" @selected(($filters['act_action'] ?? '') === 'error')>Error mentioned</option>
                <option value="change" @selected(($filters['act_action'] ?? '') === 'change')>Changed</option></select></label>
        <label>Date <input type="date" name="act_date" value="{{ $filters['act_date'] ?? '' }}"></label>
        <button>Filter activity</button>
    </form>
    <table>
        <thead><tr><th>When (IST)</th><th>Faculty</th><th>Action</th><th>Exam</th><th>Q</th><th>Details</th></tr></thead>
        <tbody>
        @forelse($facultyActivity ?? [] as $item)
            <tr>
                <td>{{ \Illuminate\Support\Carbon::parse($item['at'])->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                <td>{{ $item['faculty'] }}@if(!empty($item['emp_id'])) ({{ $item['emp_id'] }})@endif</td>
                <td>{{ $item['icon'] }} {{ $item['label'] }}</td>
                <td>{{ strtoupper($item['track']) }} · {{ $item['exam_title'] }}</td>
                <td>{{ $item['question_number'] ? 'Q'.$item['question_number'] : '—' }}</td>
                <td>{{ $item['detail'] }}
                    @if(!empty($item['changes']))
                    <ul>@foreach($item['changes'] as $change)
                        <li><strong>{{ $change['label'] }}:</strong> {{ $change['old'] === '' ? '(blank)' : $change['old'] }} → {{ $change['new'] === '' ? '(blank)' : $change['new'] }}</li>
                    @endforeach</ul>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6">No faculty activity in this view.</td></tr>
        @endforelse
        </tbody>
    </table>
    @endif
</div>
@endsection
