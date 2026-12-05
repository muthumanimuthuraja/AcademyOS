@extends('exams.layout')
@section('title', 'Monthly attendance report')
@section('content')
<style>
    .attendance-days { grid-template-columns:repeat(auto-fit,minmax(min(100%,225px),1fr)); }
    .attendance-days .present { --bar-color:#008676; }
    .attendance-days .absent { --bar-color:#bc465c; }
    .attendance-days .late { --bar-color:#a96b10; }
    .attendance-days .excused { --bar-color:#6156d8; }
    .attendance-totals strong { font-size:1.45rem; }
</style>
<nav class="visual-jump" aria-label="Attendance navigation">
    <a href="{{ route('tenant.records.show', [$tenant, $record->id]) }}">Back to batch</a>
    <a href="{{ route('tenant.records.attendance', [$tenant, $record->id]) }}">Daily register</a>
    <a href="#student-attendance">Student attendance</a>
</nav>
<h1>Monthly attendance report</h1>
<p>{{ $record->branch_name }} · {{ $record->name }} · {{ $record->academic_year }}</p>
<section>
    <form method="get" action="{{ route('tenant.records.attendance.report', [$tenant, $record->id]) }}">
        <div class="grid">
            <div>
                <label for="report-month">Month</label>
                <input type="month" id="report-month" name="month" value="{{ $month }}" required>
            </div>
            <div>
                <label for="report-students">Students to show</label>
                <select id="report-students" name="students">
                    <option value="all" @selected($studentFilter === 'all')>All students</option>
                    <option value="absences" @selected($studentFilter === 'absences')>Students with an absence</option>
                </select>
            </div>
        </div>
        <div class="actions">
            <button type="submit">Show report</button>
            <a class="button secondary" href="{{ route('tenant.records.attendance.report', [$tenant, $record->id, 'month' => $month, 'students' => $studentFilter, 'format' => 'csv']) }}">Download student CSV</a>
        </div>
    </form>
</section>

@php
    $statuses = ['present', 'absent', 'late', 'excused'];
    $totals = [];
    foreach ($statuses as $status) {
        $totals[$status] = $days->sum($status);
    }
@endphp
<section>
    <h2>Batch totals for {{ $month }}</h2>
    <p>{{ $days->count() }} {{ \Illuminate\Support\Str::plural('day', $days->count()) }} with recorded attendance</p>
    <ul class="visual-chart attendance-totals" role="list">
        @foreach($totals as $status => $count)
            <li><div class="visual-bar-card"><span>{{ ucfirst($status) }} marks</span><strong>{{ $count }}</strong></div></li>
        @endforeach
    </ul>
    <h3>Daily attendance</h3>
    @if($days->isNotEmpty())
        <p>Select a day to open its register.</p>
        <ul class="visual-chart attendance-days" role="list">
            @foreach($days as $day)
                @php
                    $total = array_sum(array_intersect_key((array) $day, $totals));
                @endphp
                <li><a href="{{ route('tenant.records.attendance', [$tenant, $record->id, 'date' => $day->attendance_date]) }}">
                    <strong>{{ $day->attendance_date }}</strong>
                    <span class="visual-bar" aria-hidden="true">
                        @foreach($statuses as $status)
                            <span class="{{ $status }}" style="--bar-width:{{ 100 * $day->$status / max(1, $total) }}%"></span>
                        @endforeach
                    </span>
                    <small>{{ $day->present }} present · {{ $day->absent }} absent · {{ $day->late }} late · {{ $day->excused }} excused</small>
                </a></li>
            @endforeach
        </ul>
    @else
        <p>No attendance has been recorded for this month.</p>
    @endif
</section>

<section aria-labelledby="student-attendance">
    <h2 id="student-attendance">Student attendance</h2>
    <p>Attendance rate counts present and late marks as attended. It excludes excused and unmarked days.</p>
    <div class="table"><table>
        <thead><tr><th scope="col">Roll</th><th scope="col">Student</th><th scope="col">Present</th><th scope="col">Absent</th><th scope="col">Late</th><th scope="col">Excused</th><th scope="col">Attendance rate</th></tr></thead>
        <tbody>
            @forelse($students as $student)
                @php
                    $attended = $student->present + $student->late;
                    $required = $attended + $student->absent;
                @endphp
                <tr>
                    <td>{{ $student->roll }}</td><th scope="row">{{ $student->name }}</th>
                    <td>{{ $student->present }}</td><td>{{ $student->absent }}</td><td>{{ $student->late }}</td><td>{{ $student->excused }}</td>
                    <td>{{ $required ? number_format(100 * $attended / $required, 1) . '%' : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No students match this filter.</td></tr>
            @endforelse
        </tbody>
    </table></div>
    {{ $students->links('components.pagination') }}
</section>
@endsection
