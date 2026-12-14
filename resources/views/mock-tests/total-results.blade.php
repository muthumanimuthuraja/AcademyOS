@extends('layouts.workspace')
@section('title', strtoupper($track).' Total Results')
@section('content')
@php $fmt = \App\Services\MockTotalResults::class; @endphp
<style>
.tr-wrap{--glass:rgba(30,41,82,.55);--line:rgba(147,197,253,.35);color:#e2e8f0}
.tr-hero{background:linear-gradient(120deg,#1e3a8a,#6d28d9 55%,#0f766e);border-radius:1.2rem;padding:1.4rem 1.6rem;box-shadow:0 18px 45px rgba(0,0,0,.35)}
.tr-hero h1{margin:.2rem 0;color:#fff}.tr-hero p{color:#dbeafe;margin:.2rem 0}
.tr-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.8rem;margin:1rem 0}
.tr-card{background:var(--glass);border:1px solid var(--line);border-radius:1rem;padding:1rem;backdrop-filter:blur(8px)}
.tr-card small{display:block;color:#93c5fd;text-transform:uppercase;letter-spacing:.06em}
.tr-card strong{font-size:1.7rem;color:#fff}
.tr-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:1rem;margin:1rem 0}
.tr-bar-row{display:grid;grid-template-columns:90px 1fr 40px;gap:.6rem;align-items:center;margin:.45rem 0}
.tr-bar{height:14px;background:rgba(148,163,184,.25);border-radius:99px;overflow:hidden}
.tr-bar i{display:block;height:100%;background:linear-gradient(90deg,#38bdf8,#34d399);border-radius:99px}
.tr-table-wrap{overflow-x:auto;background:var(--glass);border:1px solid var(--line);border-radius:1rem;padding:.6rem}
.tr-table{border-collapse:collapse;width:100%;min-width:1180px;font-size:.92rem}
.tr-table th,.tr-table td{padding:.5rem .55rem;border-bottom:1px solid rgba(147,197,253,.18);text-align:left;white-space:nowrap}
.tr-table th{color:#93c5fd;position:sticky;top:0;background:#172554}
.tr-badge{padding:.15rem .55rem;border-radius:99px;font-weight:700}
.tr-finished{background:#14532d;color:#bbf7d0}.tr-in_progress{background:#713f12;color:#fde68a}.tr-absent{background:#450a0a;color:#fecaca}
.tr-tools{display:flex;flex-wrap:wrap;gap:.6rem;margin:1rem 0}.tr-tools input,.tr-tools select{padding:.55rem .7rem;border-radius:.6rem}
.tr-subject-head{margin:1.4rem 0 .2rem;color:#fff}
.tr-subject-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:1rem;margin:.6rem 0 1rem}
.tr-subject-card{background:var(--glass);border:1px solid var(--line);border-radius:1rem;padding:.8rem;overflow-x:auto}
.tr-subject-card h3{margin:.2rem 0 .6rem;color:#fff}
.tr-subject-table{min-width:0}
@media print{.tr-tools,.tr-noprint{display:none}body{background:#fff}.tr-wrap{color:#111}.tr-subject-card{break-inside:avoid;background:#fff}.tr-subject-head,.tr-subject-card h3{color:#111}}
</style>
<div class="tr-wrap">
  <div class="tr-hero">
    <small>{{ strtoupper($track) }} · TOTAL RESULTS</small>
    <h1>{{ $exam->title }}</h1>
    <p>Class {{ $exam->grade }} · {{ $kpi['candidates'] }} candidates · Max {{ $kpi['max'] }} marks · Admin view (immediate)</p>
    <p class="tr-noprint"><a style="color:#bbf7d0" href="{{ route("tenant.$track.index", $tenant) }}">← Back to {{ strtoupper($track) }} mocks</a></p>
    @if(!empty($exam_date))
      <p>Exam date: {{ \Illuminate\Support\Carbon::parse($exam_date)->format('d-m-Y') }} ·
      @if($include_earlier) Including earlier test attempts in all numbers.
        <a style="color:#bbf7d0" href="{{ route("tenant.$track.exam.results", [$tenant, $exam->id]) }}">Show exam day only</a>
      @else Numbers below are exam-day attempts only{{ $earlier_count ? ' · '.$earlier_count.' earlier test attempt(s) excluded' : '' }}.
        @if($earlier_count)<a style="color:#bbf7d0" href="{{ route("tenant.$track.exam.results", [$tenant, $exam->id, 'include_earlier' => 1]) }}">Include earlier test attempts</a>@endif
      @endif</p>
    @endif
  </div>

  <section class="tr-kpis" aria-label="Key numbers">
    @foreach(['Candidates'=>$kpi['candidates'],'Started'=>$kpi['started'],'Finished'=>$kpi['finished'],
      'In progress'=>$kpi['in_progress'],'Absent / not started'=>$kpi['absent'],
      'Attendance'=>$kpi['attendance'].'%','Average'=>$kpi['average'] ?? '—','Median'=>$kpi['median'] ?? '—',
      'Highest'=>$kpi['highest'] ?? '—','Lowest'=>$kpi['lowest'] ?? '—',
      'Average time'=>$fmt::duration($kpi['avg_time']),'Violations'=>$kpi['violations']] as $label=>$value)
      <div class="tr-card"><small>{{ $label }}</small><strong>{{ $value }}</strong></div>
    @endforeach
  </section>

  <div class="tr-grid">
    <section class="tr-card"><h2>🏆 Top 5</h2>
      @forelse($top5 as $i=>$r)<p><strong>{{ $i+1 }}. {{ $r['name'] }}</strong> ({{ $r['roll'] }}) — {{ $r['score'] }}/{{ $r['max'] }} ({{ $r['percent'] }}%)</p>
      @empty<p>No finished attempts yet.</p>@endforelse
    </section>
    <section class="tr-card"><h2>📚 Subject analytics</h2>
      @foreach($subjects as $name=>$s)
        <p><strong>{{ $name }}</strong> · avg {{ $s['avg'] ?? '—' }}/{{ $s['max'] }} ({{ $s['avg_percent'] ?? '—' }}%)<br>
        <small>Correct {{ $s['correct'] }} · Wrong {{ $s['wrong'] }} · Omitted {{ $s['omitted'] }}</small></p>
      @endforeach
      @if($strongest)<p>💪 Strongest: <strong>{{ $strongest }}</strong> · 🌱 Weakest: <strong>{{ $weakest }}</strong></p>@endif
    </section>
    <section class="tr-card"><h2>📊 Score bands</h2>
      @php $bandMax=max(1,max($bands)); @endphp
      @foreach($bands as $label=>$count)
        <div class="tr-bar-row"><span>{{ $label }}</span><span class="tr-bar"><i style="width:{{ round(100*$count/$bandMax) }}%"></i></span><strong>{{ $count }}</strong></div>
      @endforeach
    </section>
    <section class="tr-card"><h2>🧠 Hardest questions</h2>
      @forelse($hardest as $q)<p>{{ $q['label'] }} · {{ $q['subject'] }} — {{ $q['correct_percent'] }}% correct <small>({{ $q['correct'] }}✓ {{ $q['wrong'] }}✗ {{ $q['omitted'] }} omitted)</small></p>
      @empty<p>No finished attempts yet.</p>@endforelse
    </section>
    <section class="tr-card"><h2>⏭️ Most omitted</h2>
      @forelse($most_omitted as $q)<p>{{ $q['label'] }} · {{ $q['subject'] }} — omitted by {{ $q['omitted'] }}</p>
      @empty<p>No finished attempts yet.</p>@endforelse
    </section>
  </div>

  <form method="GET" action="{{ route("tenant.$track.exam.report.pdf", [$tenant, $exam->id]) }}" class="tr-card" style="margin:1rem 0">
    <input type="hidden" name="options_submitted" value="1">@if($include_earlier)<input type="hidden" name="include_earlier" value="1">@endif
    <strong>📄 A4 Exam Report PDF</strong>
    <label style="margin-left:1rem"><input type="checkbox" name="include_non_participants" value="1"> Include non-participants</label>
    <label style="margin-left:1rem"><input type="checkbox" name="subject_detail" value="1" checked> Subject detail</label>
    <label style="margin-left:1rem"><input type="checkbox" name="hardest" value="1" checked> Hardest</label>
    <label style="margin-left:1rem"><input type="checkbox" name="most_omitted" value="1" checked> Most omitted</label>
    <button type="submit" style="margin-left:1rem">⬇ Download A4 PDF Report</button>
    <small style="display:block;margin-top:.4rem">Ready immediately after submissions — non-participants excluded unless ticked.</small>
  </form>
  <div class="tr-tools">
    <input id="tr-search" type="search" placeholder="Search name or roll…" aria-label="Search name or roll">
    <select id="tr-status" aria-label="Filter by status">
      <option value="">All statuses</option><option value="finished">Finished</option>
      <option value="in_progress">In progress</option><option value="absent">Absent / not started</option>
    </select>
    <a class="button" href="{{ route("tenant.$track.exam.results.csv", array_filter([$tenant, $exam->id, 'include_earlier' => $include_earlier ? 1 : null])) }}">⬇ Export CSV</a>
    <button type="button" onclick="window.print()">🖨 Print</button>
  </div>

  <div class="tr-table-wrap"><table class="tr-table" id="tr-table">
    <thead><tr><th>Rank</th><th>Roll</th><th>Name</th><th>Batch</th><th>Status</th><th>Set</th><th>Score</th><th>%</th>
      @foreach($subject_names as $s)<th>{{ $s }}</th>@endforeach
      <th>Correct</th><th>Wrong</th><th>Omitted</th><th>Answered</th><th>Started (IST)</th><th>Submitted (IST)</th><th>Duration</th><th>Violations</th><th></th></tr></thead>
    <tbody>
    @foreach($rows as $r)
      <tr data-status="{{ $r['status'] }}" data-search="{{ strtolower($r['name'].' '.$r['roll']) }}">
        <td>{{ $r['rank'] ?? '—' }}</td><td>{{ $r['roll'] }}</td><td>{{ $r['name'] }}</td><td>{{ $r['batch'] ?? '—' }}</td>
        <td><span class="tr-badge tr-{{ $r['status'] }}">{{ ['finished'=>'Finished','in_progress'=>'In progress','absent'=>'Absent'][$r['status']] }}</span></td>
        <td>{{ $r['paper_set'] ?? '—' }}</td>
        <td>{{ $r['score'] !== null ? $r['score'].' / '.$r['max'] : '—' }}</td><td>{{ $r['percent'] !== null ? $r['percent'].'%' : '—' }}</td>
        @foreach($subject_names as $s)<td>{{ $r['subject_marks'][$s] ?? '—' }}</td>@endforeach
        <td>{{ $r['correct'] ?? '—' }}</td><td>{{ $r['wrong'] ?? '—' }}</td><td>{{ $r['omitted'] ?? '—' }}</td>
        <td>{{ $r['answered'] }}</td><td>{{ $fmt::ist($r['started_at']) }}</td><td>{{ $fmt::ist($r['submitted_at']) }}</td>
        <td>{{ $fmt::duration($r['duration']) }}</td><td>{{ $r['violations'] }}</td>
        <td>@if($r['status']==='finished')<a href="{{ route("tenant.$track.exam.results.preview", [$tenant, $exam->id, $r['id']]) }}">View as student</a>@endif</td>
      </tr>
    @endforeach
    </tbody></table></div>

  <h2 class="tr-subject-head">📐 Subject-wise marks</h2>
  <p><small>Submitted students ranked within each subject. Absent / not started and in-progress students have no subject score yet, so they are counted below each subject, not ranked.</small></p>
  <div class="tr-subject-grid">
  @foreach($subject_wise as $subject=>$table)
    <section class="tr-subject-card">
      <h3>{{ $subject }} <small>(max {{ $table['max'] }} marks)</small></h3>
      @if($table['rows'])
      <table class="tr-table tr-subject-table">
        <thead><tr><th>{{ $subject }} rank</th><th>Roll</th><th>Name</th><th>{{ $subject }} marks</th>
          <th>Correct</th><th>Wrong</th><th>Omitted</th><th>Total score</th></tr></thead>
        <tbody>
        @foreach($table['rows'] as $r)
          <tr>
            <td>{{ $r['subject_rank'] }}</td><td>{{ $r['roll'] }}</td><td>{{ $r['name'] }}</td>
            <td><strong>{{ $r['marks'] }} / {{ $r['max'] }}</strong></td>
            <td>{{ $r['correct'] }}</td><td>{{ $r['wrong'] }}</td><td>{{ $r['omitted'] }}</td>
            <td>{{ $r['score'] }} / {{ $r['score_max'] }}@if($r['rank']) <small>(overall rank {{ $r['rank'] }})</small>@endif</td>
          </tr>
        @endforeach
        </tbody>
      </table>
      @else
      <p>No submitted attempts yet.</p>
      @endif
      <p><small>{{ $table['finished'] }} submitted · {{ $table['in_progress'] }} in progress · {{ $table['absent'] }} absent / not started</small></p>
    </section>
  @endforeach
  </div>

  @if(!empty($earlier_rows))
  <section class="tr-card" style="margin-top:1rem"><h2>🧪 Earlier test attempts ({{ $earlier_count }})</h2>
    <p><small>Started before the exam date — excluded from the numbers above.</small></p>
    @foreach($earlier_rows as $r)
      <p><strong>{{ $r['name'] }}</strong> ({{ $r['roll'] }}) ·
        {{ $r['status']==='finished' ? 'Finished · '.$r['score'].' / '.$r['max'].' ('.$r['percent'].'%)' : 'In progress' }} ·
        Started {{ $fmt::ist($r['started_at']) }}
        @if($r['status']==='finished')· <a href="{{ route("tenant.$track.exam.results.preview", [$tenant, $exam->id, $r['id']]) }}">View as student</a>@endif</p>
    @endforeach
  </section>
  @endif
</div>
<script>
(function(){
  var q=document.getElementById('tr-search'),st=document.getElementById('tr-status');
  function filter(){document.querySelectorAll('#tr-table tbody tr').forEach(function(tr){
    tr.style.display=(!q.value||tr.dataset.search.includes(q.value.toLowerCase()))
      &&(!st.value||tr.dataset.status===st.value)?'':'none';});}
  q.addEventListener('input',filter);st.addEventListener('change',filter);
})();
</script>
@endsection
