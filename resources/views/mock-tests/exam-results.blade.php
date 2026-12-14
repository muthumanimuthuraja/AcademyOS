@extends('layouts.workspace')
@section('title', 'Exam results')
@section('content')
<div class="workspace-hero"><h1>Exam results</h1>
<p>All exams, all students. Admin and faculty see marks immediately; students see them after publish.</p>
<p><a class="button" href="{{ route('tenant.certificates.index', $tenant) }}">🏆 Certificates</a></p></div>
<form method="GET" class="panel" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:end">
<label>Exam<select name="exam"><option value="">All exams</option>
@foreach($examOptions as $option)<option value="{{ $option['key'] }}" @selected($examKey === $option['key'])>{{ $option['label'] }}</option>@endforeach</select></label>
<label>Class<select name="class"><option value="">All classes</option>
@foreach($classes as $c)<option value="{{ $c }}" @selected($class === $c)>{{ $c }}</option>@endforeach</select></label>
<label>Search name or roll<input name="search" value="{{ $search }}" placeholder="Name or roll"></label>
<button type="submit">Filter</button>
</form>
@forelse($exams as $exam)
<section>
<h2>{{ $exam['track_label'] }} · {{ $exam['title'] }}</h2>
<p>{{ $exam['published'] ? 'Published to students' : 'Not yet published to students (admin/faculty view)' }}
· {{ $exam['kpi']['finished'] }} finished / {{ $exam['kpi']['candidates'] }} candidates
@if($exam['top_score'] !== null) · First mark: {{ $exam['top_score'] }} / {{ $exam['kpi']['max'] }}@endif
· <a href="{{ route('tenant.'.$exam['track'].'.exam.results', [$tenant, $exam['mock_id']]) }}">Total Results</a></p>
<form method="GET" action="{{ route('tenant.'.$exam['track'].'.exam.report.pdf', [$tenant, $exam['mock_id']]) }}">
<input type="hidden" name="options_submitted" value="1">
<label><input type="checkbox" name="include_non_participants" value="1"> Include non-participants</label>
<label><input type="checkbox" name="subject_detail" value="1" checked> Subject detail</label>
<label><input type="checkbox" name="hardest" value="1" checked> Hardest</label>
<label><input type="checkbox" name="most_omitted" value="1" checked> Most omitted</label>
<button type="submit">⬇ Download A4 PDF Report</button></form>
<div class="table"><table>
<thead><tr><th>Rank</th><th>Roll</th><th>Student</th><th>Class</th><th>Status</th><th>Marks</th><th>Subject marks</th><th>Certificate</th></tr></thead>
<tbody>
@forelse($exam['rows'] as $row)
<tr><td>{{ $row['rank'] ?? '—' }}</td><td>{{ $row['roll'] }}</td><td>{{ $row['name'] }}</td><td>{{ $row['batch'] }}</td>
<td>{{ str_replace('_', ' ', $row['status']) }}</td>
<td>{{ $row['score'] === null ? '—' : $row['score'].' / '.$row['max'] }}</td>
<td>{{ $row['subject_label'] ?: '—' }}</td>
<td>@if($row['rank'] === 1)<a href="{{ route('tenant.certificates.show', [$tenant, $exam['track'], $exam['mock_id'], $row['id']]) }}">🏆 Certificate</a>@else — @endif</td></tr>
@empty<tr><td colspan="8">No students match this filter.</td></tr>@endforelse
</tbody></table></div>
</section>
@empty<section>No exams yet.</section>@endforelse
@endsection
