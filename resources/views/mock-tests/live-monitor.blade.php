@extends('layouts.workspace')
@section('title', $exam->title.' — Live monitor')
@section('content')
<div>
    <h1>🔴 Live monitor — {{ $exam->title }}</h1>
    <p>Refreshes every 1 second. Read-only — watching does not change any attempt.
       Admin only: students never see live marks or answer-change history.
       <a href="{{ route("tenant.$track.exam.results", [$tenant, $exam->id]) }}">← Total Results</a></p>
    <p>
        <button type="button" id="marks-toggle">Show live marks</button>
        <span role="status" id="live-updated">Last updated: just now</span>
    </p>
    <p id="live-summary"></p>
    <p>Flags: <strong>⏰ late</strong> = answer changed in final 10 minutes ·
       <strong>🔁 repeat</strong> = same question changed more than 3 times ·
       <strong>💤 idle</strong> = change after 20+ minutes with no change.
       Click a student name to see every answer change with time.</p>
    <table>
        <thead><tr>
            <th>Roll</th><th>Name</th><th>Batch</th><th>Status</th><th>Set</th><th>Answered</th>
            <th class="marks-col" hidden>Correct</th><th class="marks-col" hidden>Wrong</th>
            <th class="marks-col" hidden>Unanswered</th><th class="marks-col" hidden>Live marks</th>
            <th>Current Q</th><th>Time left</th><th>Violations</th>
            <th>Answer changes</th><th>Last change</th><th>Flags</th><th>Last activity</th>
        </tr></thead>
        <tbody id="live-rows"></tbody>
    </table>
    <div id="changes-panel" hidden>
        <h2 id="changes-title"></h2>
        <table>
            <thead><tr><th>#</th><th>Question</th><th>Old → New</th><th>Time (IST)</th>
            <th>Elapsed from start</th><th>Phase</th><th>Flags</th></tr></thead>
            <tbody id="changes-rows"></tbody>
        </table>
    </div>
</div>
<script>
const baseUrl = {{ \Illuminate\Support\Js::from(url()->current()) }};
let showMarks = false, etag = null, inFlight = false;
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function fmtElapsed(s){ if(s===null||s===undefined) return '—'; const h=String(Math.floor(s/3600)).padStart(2,'0'),m=String(Math.floor(s%3600/60)).padStart(2,'0'),x=String(s%60).padStart(2,'0'); return h+':'+m+':'+x; }
function fmtTime(ts){ if(!ts) return '—'; return new Date(ts*1000).toLocaleTimeString('en-IN',{timeZone:'Asia/Kolkata'}); }
const flagLabel = f => ({late:'⏰ late', repeat:'🔁 repeat', idle:'💤 idle'}[f] || f);
function render(data){
    const s = data.summary;
    document.getElementById('live-summary').textContent =
        `Candidates ${s.candidates} · In progress ${s.in_progress} · Submitted ${s.submitted} · Not started ${s.not_started} · Flagged ${s.flagged} · Total answer changes ${s.total_changes}`
        + (showMarks && s.average_marks !== null && s.average_marks !== undefined
            ? ` · Average live marks ${s.average_marks} · Top ${s.top.name} (${s.top.roll}) ${s.top.marks}` : '');
    document.querySelectorAll('.marks-col').forEach(el => el.hidden = !showMarks);
    document.getElementById('live-rows').innerHTML = data.rows.map(r => `<tr>
        <td>${esc(r.roll)}</td>
        <td><a href="#" class="student-link" data-record="${r.id}" data-name="${esc(r.name)}" data-roll="${esc(r.roll)}">${esc(r.name)}</a></td>
        <td>${esc(r.batch ?? '')}</td><td>${esc(r.status)}${r.phase && r.status==='in_progress' ? ' ('+esc(r.phase)+')' : ''}</td>
        <td>${esc(r.set ?? '—')}</td><td>${r.answered} / ${r.total}</td>
        ${showMarks ? `<td>${r.correct ?? '—'}</td><td>${r.wrong ?? '—'}</td><td>${r.unanswered ?? '—'}</td><td><strong>${r.marks ?? '—'}</strong> / ${r.max_marks}</td>` : ''}
        <td>${r.current_question ? 'Q'+r.current_question : '—'}</td>
        <td>${fmtElapsed(r.time_left)}</td><td>${r.violations} / ${r.violation_limit ?? 3}${r.extension_minutes ? ' (+'+r.extension_minutes+'m)' : ''}</td>
        <td>${r.changes}</td><td>${fmtTime(r.last_change_at)}</td>
        <td>${(r.flags||[]).map(flagLabel).join(' ')}</td>
        <td>${fmtTime(r.last_activity)}</td></tr>`).join('');
    document.querySelectorAll('.student-link').forEach(a => a.addEventListener('click', ev => {
        ev.preventDefault(); loadChanges(a.dataset.record, a.dataset.name, a.dataset.roll);
    }));
}
async function poll(){
    if (inFlight || document.hidden) return;
    inFlight = true;
    try {
        const res = await fetch(baseUrl + '?format=json' + (showMarks ? '&marks=1' : ''),
            {headers:{'Accept':'application/json', ...(etag ? {'If-None-Match': etag} : {})}});
        if (res.status === 304) {
            document.getElementById('live-updated').textContent =
                'Last updated: ' + new Date().toLocaleTimeString('en-IN',{timeZone:'Asia/Kolkata'}) + ' (no change)';
            return;
        }
        if (!res.ok) return;
        etag = res.headers.get('ETag');
        render(await res.json());
        document.getElementById('live-updated').textContent =
            'Last updated: ' + new Date().toLocaleTimeString('en-IN',{timeZone:'Asia/Kolkata'});
    } catch {} finally { inFlight = false; }
}
async function loadChanges(record, name, roll){
    const res = await fetch(baseUrl + '/changes/' + record, {headers:{'Accept':'application/json'}});
    if (!res.ok) return;
    const data = await res.json();
    document.getElementById('changes-panel').hidden = false;
    document.getElementById('changes-title').textContent =
        `Answer changes — ${name} (${roll}): ${data.count} change(s)`;
    document.getElementById('changes-rows').innerHTML = data.changes.length
        ? data.changes.map(c => `<tr><td>${c.n}</td><td>Q${c.question_number}</td>
            <td>${esc(c.old_answer ?? '—')} → ${esc(c.new_answer ?? 'cleared')}</td>
            <td>${esc(c.changed_at_ist)}</td><td>${esc(c.elapsed)}</td>
            <td>${esc(c.phase)}</td><td>${c.flags.map(flagLabel).join(' ')}</td></tr>`).join('')
        : '<tr><td colspan="7">No answer changes recorded yet.</td></tr>';
    document.getElementById('changes-panel').scrollIntoView({behavior:'smooth'});
}
document.getElementById('marks-toggle').addEventListener('click', () => {
    showMarks = !showMarks; etag = null;
    document.getElementById('marks-toggle').textContent = showMarks ? 'Hide live marks' : 'Show live marks';
    poll();
});
poll();
setInterval(poll, 1000);
</script>
@endsection
