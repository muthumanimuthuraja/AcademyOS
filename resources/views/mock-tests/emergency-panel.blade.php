@extends('layouts.workspace')
@section('title','Emergency Panel')
@section('content')
@include('jee.style')
<div class="jee-surface">
 <div class="jee-hero"><h1>🚨 Emergency Panel</h1>
 <p>Instant exam-day controls — no deploy needed. Today: <strong>{{ $counts['in_progress'] }} in progress</strong>,
 <strong>{{ $counts['submitted'] }} submitted</strong>@if($counts['paused']) · <strong>⏸ TIMER PAUSED</strong>@endif.
 Every action is audit-logged below. Answers are never wiped.
 <strong>Backup note:</strong> actions apply immediately to the live database; take a DB backup
 (run-artisan workflow) before/after a major emergency when time permits — audit log records who did what, when.</p></div>
 @if(session('emergency_result'))<div class="jee-card" style="border:2px solid #22c55e"><strong>✅ {{ session('emergency_result') }}</strong></div>@endif
 @if(session('emergency_error'))<div class="jee-card" style="border:2px solid #ef4444"><strong>⚠ {{ session('emergency_error') }}</strong></div>@endif

 <div class="jee-card"><h2>⏱ Extra time — all in-progress today</h2>
  @foreach([5,10,15] as $m)
  <form method="post" action="{{ route('tenant.emergency.action',$tenant) }}" class="emg-form" data-confirm="Add +{{ $m }} minutes to ALL in-progress students today?" style="display:inline">
   @csrf<input type="hidden" name="action" value="extend"><input type="hidden" name="minutes" value="{{ $m }}">
   <button class="jee-btn" type="submit">+{{ $m }} minutes</button></form>
  @endforeach</div>

 <div class="jee-card"><h2>⚠ Violation limit — next 3 hours</h2>
  @foreach([6=>'Limit 6',10=>'Limit 10',999999=>'Unlimited'] as $v=>$label)
  <form method="post" action="{{ route('tenant.emergency.action',$tenant) }}" class="emg-form" data-confirm="Set violation {{ $label }} for all in-progress students for 3 hours?" style="display:inline">
   @csrf<input type="hidden" name="action" value="violations"><input type="hidden" name="limit" value="{{ $v }}">
   <button class="jee-btn" type="submit">{{ $label }}</button></form>
  @endforeach</div>

 <div class="jee-card"><h2>🔓 Reopen submitted</h2>
  <form method="post" action="{{ route('tenant.emergency.action',$tenant) }}" class="emg-form" data-confirm="Reopen ALL submitted attempts today? Saved answers kept, remaining time restored." style="display:inline">
   @csrf<input type="hidden" name="action" value="reopen_submitted">
   <button class="jee-btn" type="submit">Reopen all submitted today</button></form>
  <form method="post" action="{{ route('tenant.emergency.action',$tenant) }}" class="emg-form" data-confirm="Reopen this roll number's submitted attempt?" style="display:inline-flex;gap:8px;margin-left:12px">
   @csrf<input type="hidden" name="action" value="reopen_roll">
   <input name="roll" required placeholder="Roll e.g. 13015" style="padding:8px;border-radius:8px">
   <button class="jee-btn" type="submit">Reopen one roll</button></form></div>

 <div class="jee-card"><h2>⏸ Pause / resume timer — all in-progress</h2>
  <form method="post" action="{{ route('tenant.emergency.action',$tenant) }}" class="emg-form" data-confirm="PAUSE timer for all in-progress students? Deadlines freeze until resume." style="display:inline">
   @csrf<input type="hidden" name="action" value="pause"><button class="jee-btn" type="submit">⏸ Pause all</button></form>
  <form method="post" action="{{ route('tenant.emergency.action',$tenant) }}" class="emg-form" data-confirm="Resume timer? Deadlines shift by the paused duration." style="display:inline">
   @csrf<input type="hidden" name="action" value="resume"><button class="jee-btn" type="submit">▶ Resume all</button></form></div>

 <div class="jee-card"><h2>🔐 Exam Entry Locks — GT 01–12</h2>
  <p><strong>Tick = entry OPEN (OK) · Untick = LOCKED.</strong> Click a switch, confirm, done.
  Schedule and batch rules are preserved (GT-12 opening still honours its date/time and batch).
  Faculty proofread preview works even when locked. Attempts and results are never touched.</p>
  @foreach(['jee'=>'JEE','neet'=>'NEET'] as $track=>$label)
  <h3>{{ $label }}</h3>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:10px">
  @foreach($gtExams[$track] ?? [] as $e)
   <form method="post" action="{{ route('tenant.emergency.action',$tenant) }}" class="emg-form gt-lock-form"
     data-confirm="{{ $e['entry_closed'] ? 'OPEN entry for' : 'LOCK entry for' }} {{ $e['title'] }}?"
     style="border:{{ $e['upcoming'] ? '3px solid #f59e0b' : '1px solid #334155' }};border-radius:12px;padding:12px">
    @csrf<input type="hidden" name="action" value="gt_entry">
    <input type="hidden" name="track" value="{{ $e['track'] }}">
    <input type="hidden" name="mock_id" value="{{ $e['id'] }}">
    <input type="hidden" name="open" value="{{ $e['entry_closed'] ? 1 : 0 }}">
    <label style="display:flex;gap:10px;align-items:center;cursor:pointer;font-weight:700">
     <input type="checkbox" class="gt-lock-toggle" data-open="{{ $e['entry_closed'] ? 0 : 1 }}"
       {{ $e['entry_closed'] ? '' : 'checked' }} style="width:26px;height:26px">
     <span>{{ $e['title'] }}@if($e['upcoming']) ⭐ NEXT EXAM @if($e['exam_date']){{ \Illuminate\Support\Carbon::parse($e['exam_date'])->format('d.m.Y') }}@endif @if($e['start_time']){{ $e['start_time'] }}@endif @endif</span>
    </label>
    <div style="margin-top:6px">{{ $e['entry_closed'] ? '🔒 Locked — students cannot enter' : '🟢 Open — students can enter' }}
     @if($e['batch_rules'])<br><small>Batches: {{ implode(', ',array_keys($e['batch_rules'])) }}</small>@endif</div>
   </form>
  @endforeach
  </div>
  @endforeach</div>

 <div class="jee-card"><h2>🚪 Entry open / close per exam &amp; batch</h2>
  @foreach($exams as $e)
  <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:8px 0">
   <strong>{{ strtoupper($e['track']) }} — {{ $e['title'] }}</strong>
   <span>{{ $e['entry_closed'] ? '🔴 entry closed' : '🟢 entry open' }}@if($e['batch_rules']) · batches: {{ implode(', ',array_keys($e['batch_rules'])) }}@endif</span>
   @foreach([1=>'Open entry',0=>'Close entry'] as $open=>$label)
   <form method="post" action="{{ route('tenant.emergency.action',$tenant) }}" class="emg-form" data-confirm="{{ $label }} for {{ $e['title'] }} (all batches)?" style="display:inline">
    @csrf<input type="hidden" name="action" value="entry"><input type="hidden" name="track" value="{{ $e['track'] }}">
    <input type="hidden" name="mock_id" value="{{ $e['id'] }}"><input type="hidden" name="open" value="{{ $open }}">
    <button class="jee-btn" type="submit">{{ $label }}</button></form>
   @endforeach
   <form method="post" action="{{ route('tenant.emergency.action',$tenant) }}" class="emg-form" data-confirm="Apply batch entry change for {{ $e['title'] }}?" style="display:inline-flex;gap:6px">
    @csrf<input type="hidden" name="action" value="entry"><input type="hidden" name="track" value="{{ $e['track'] }}">
    <input type="hidden" name="mock_id" value="{{ $e['id'] }}">
    <select name="batch" required style="padding:8px;border-radius:8px">
     @foreach($batches as $b)<option value="{{ $b }}">{{ $b }}</option>@endforeach</select>
    <select name="open" style="padding:8px;border-radius:8px"><option value="1">Open batch only</option><option value="0">Close batch</option></select>
    <button class="jee-btn" type="submit">Apply batch</button></form>
  </div>
  @endforeach</div>

 <div class="jee-card"><h2>🧾 Audit log</h2>
  @forelse($audit as $a)<div>{{ $a['at'] }} IST · <strong>{{ $a['action'] }}</strong> · {{ json_encode($a['details']) }}</div>
  @empty<p>No emergency actions yet.</p>@endforelse</div>
</div>
<div id="emg-modal" hidden style="position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:9999;display:none;align-items:center;justify-content:center">
 <div style="background:#0f1e3d;color:#fff;padding:24px;border-radius:16px;max-width:420px;width:92%">
  <h3>🚨 Confirm emergency action</h3><p id="emg-modal-text"></p>
  <div style="display:flex;gap:10px;justify-content:flex-end">
   <button type="button" id="emg-cancel" class="jee-btn">Cancel</button>
   <button type="button" id="emg-confirm" class="jee-btn" style="background:#dc2626;color:#fff">Yes, apply now</button>
  </div></div></div>
<script>
(function(){var pending=null,modal=document.getElementById('emg-modal');
 document.querySelectorAll('.emg-form').forEach(function(f){
  f.addEventListener('submit',function(ev){ev.preventDefault();pending=f;
   document.getElementById('emg-modal-text').textContent=f.dataset.confirm||'Apply?';
   modal.hidden=false;modal.style.display='flex';});});
 document.querySelectorAll('.gt-lock-toggle').forEach(function(cb){
  cb.addEventListener('change',function(){cb.closest('form').requestSubmit();});});
 document.getElementById('emg-cancel').onclick=function(){modal.hidden=true;modal.style.display='none';
  if(pending){var cb=pending.querySelector('.gt-lock-toggle');
   if(cb)cb.checked=(cb.dataset.open==='1');}
  pending=null;};
 document.getElementById('emg-confirm').onclick=function(){modal.hidden=true;modal.style.display='none';if(pending)pending.submit();};
})();
</script>
@endsection
