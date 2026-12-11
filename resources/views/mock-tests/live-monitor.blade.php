@extends('layouts.workspace')
@section('title', $exam->title.' — Live monitor')
@section('content')
<div>
    <h1>🔴 Live monitor — {{ $exam->title }}</h1>
    <p>Updates every 10 seconds. Read-only — watching does not change any attempt. <a href="{{ route("tenant.$track.exam.results", [$tenant, $exam->id]) }}">← Total Results</a></p>
    <p role="status" id="live-updated">Last updated: just now</p>
    <table>
        <thead><tr><th>Roll</th><th>Name</th><th>Batch</th><th>Status</th><th>Set</th><th>Answered</th><th>Current Q</th><th>Elapsed</th><th>Violations</th><th>Last activity</th></tr></thead>
        <tbody id="live-rows">
            @foreach($rows as $row)
            <tr><td>{{ $row['roll'] }}</td><td>{{ $row['name'] }}</td><td>{{ $row['batch'] }}</td><td>{{ $row['status'] }}</td><td>{{ $row['set'] ?? '—' }}</td><td>{{ $row['answered'] }} / 75</td><td>{{ $row['current_question'] ? 'Q'.$row['current_question'] : '—' }}</td><td>{{ $row['elapsed'] !== null ? gmdate('H:i:s', $row['elapsed']) : '—' }}</td><td>{{ $row['violations'] }}</td><td>{{ $row['last_activity'] ? \Illuminate\Support\Carbon::createFromTimestamp($row['last_activity'], 'Asia/Kolkata')->format('h:i:s A') : '—' }}</td></tr>
            @endforeach
        </tbody>
    </table>
</div>
<script>
const liveUrl = {{ \Illuminate\Support\Js::from(request()->fullUrlWithQuery(['format' => 'json'])) }};
function fmtElapsed(s){ if(s===null) return '—'; const h=String(Math.floor(s/3600)).padStart(2,'0'),m=String(Math.floor(s%3600/60)).padStart(2,'0'),x=String(s%60).padStart(2,'0'); return h+':'+m+':'+x; }
function fmtTime(ts){ if(!ts) return '—'; return new Date(ts*1000).toLocaleTimeString('en-IN',{timeZone:'Asia/Kolkata'}); }
setInterval(async () => {
    try {
        const res = await fetch(liveUrl, {headers:{'Accept':'application/json'}});
        if (!res.ok) return;
        const data = await res.json();
        document.getElementById('live-updated').textContent = 'Last updated: ' + new Date().toLocaleTimeString('en-IN',{timeZone:'Asia/Kolkata'});
        document.getElementById('live-rows').innerHTML = data.rows.map(r =>
            `<tr><td>${r.roll}</td><td>${r.name}</td><td>${r.batch ?? ''}</td><td>${r.status}</td><td>${r.set ?? '—'}</td><td>${r.answered} / 75</td><td>${r.current_question ? 'Q'+r.current_question : '—'}</td><td>${fmtElapsed(r.elapsed)}</td><td>${r.violations}</td><td>${fmtTime(r.last_activity)}</td></tr>`).join('');
    } catch {}
}, 10000);
</script>
@endsection
