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

 <div class="jee-card" id="exam-entry"><h2>🔐 Exam Entry — JEE / NEET</h2>
  <p>Tap <strong>JEE</strong> or <strong>NEET</strong> to go inside. Inside: <strong>tick = entry OPEN (OK) ·
  untick = LOCKED</strong>, Open all / Close all, or select batches and apply.
  Schedule and batch rules are preserved (GT-12 opening still honours its date/time and batch).
  Faculty proofread preview works even when locked. Attempts and results are never touched.</p>
  <style>
   .emg-track-cards{display:grid;grid-template-columns:1fr 1fr;gap:12px}
   .emg-track-card{display:block;border:2px solid #334155;border-radius:16px;padding:20px;
     text-decoration:none;color:inherit}
   .emg-track-card h3{font-size:34px;margin:0 0 6px}
   .emg-exam{border:1px solid #334155;border-radius:12px;padding:12px;margin:10px 0}
   .emg-exam.next{border:3px solid #f59e0b}
   .emg-batches{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0}
   .emg-batches label{border:1px solid #475569;border-radius:999px;padding:6px 12px;cursor:pointer}
   @media(max-width:640px){.emg-track-cards{grid-template-columns:1fr}
     .emg-track-card h3{font-size:28px}.emg-exam .jee-btn{margin:4px 0}}
  </style>
  @if(!$openTrack)
  <div class="emg-track-cards">
   @foreach(['jee'=>'JEE','neet'=>'NEET','prime'=>'SPF Prime'] as $track=>$label)
   @php($d=$trackExams[$track])
   <a class="emg-track-card" href="{{ route('tenant.emergency.index',['tenant'=>$tenant,'track'=>$track]) }}#exam-entry">
    <h3>{{ $label }} →</h3>
    <div>🔒 <strong>{{ $d['locked'] }} locked</strong> · 🟢 <strong>{{ $d['open'] }} open</strong>
     · {{ $d['total'] }} exams</div>
    @if($d['next'])<div style="margin-top:8px">⭐ Next: <strong>{{ $d['next']['title'] }}</strong>
     @if($d['next']['exam_date']){{ \Illuminate\Support\Carbon::parse($d['next']['exam_date'])->format('d.m.Y') }}@endif
     @if($d['next']['start_time']){{ $d['next']['start_time'] }}@endif
     · {{ $d['next']['entry_closed'] ? '🔒 Locked' : '🟢 Open' }}</div>@endif
    <div style="margin-top:8px"><small>Tap to open / close entries inside</small></div>
   </a>
   @endforeach
  </div>
  @else
  @php($label=strtoupper($openTrack)) @php($d=$trackExams[$openTrack])
  <p><a class="jee-btn" href="{{ route('tenant.emergency.index',$tenant) }}#exam-entry">← Back to JEE / NEET</a></p>
  <h3 style="font-size:26px">{{ $label }} exams — 🔒 {{ $d['locked'] }} locked · 🟢 {{ $d['open'] }} open</h3>
  <div style="display:flex;flex-wrap:wrap;gap:10px;margin:10px 0">
   @foreach([1=>'🟢 Open all '.$label,0=>'🔒 Close all '.$label] as $open=>$btn)
   <form method="post" action="{{ route('tenant.emergency.action',$tenant) }}" class="emg-form"
     data-confirm="{{ $btn }} exams? Schedule and batch rules are preserved.">
    @csrf<input type="hidden" name="action" value="exam_entry_all">
    <input type="hidden" name="track" value="{{ $openTrack }}">
    <input type="hidden" name="open" value="{{ $open }}">
    <button class="jee-btn" type="submit">{{ $btn }}</button></form>
   @endforeach
  </div>
  @foreach($d['exams'] as $e)
  <div class="emg-exam{{ $e['upcoming'] ? ' next' : '' }}">
   <form method="post" action="{{ route('tenant.emergency.action',$tenant) }}" class="emg-form gt-lock-form"
     data-confirm="{{ $e['entry_closed'] ? 'OPEN entry for' : 'LOCK entry for' }} {{ $e['title'] }}?">
    @csrf<input type="hidden" name="action" value="exam_entry">
    <input type="hidden" name="track" value="{{ $e['track'] }}">
    <input type="hidden" name="mock_id" value="{{ $e['id'] }}">
    <input type="hidden" name="open" value="{{ $e['entry_closed'] ? 1 : 0 }}">
    <label style="display:flex;gap:10px;align-items:center;cursor:pointer;font-weight:700;font-size:18px">
     <input type="checkbox" class="gt-lock-toggle" data-open="{{ $e['entry_closed'] ? 0 : 1 }}"
       {{ $e['entry_closed'] ? '' : 'checked' }} style="width:28px;height:28px;flex:none">
     <span>{{ $e['title'] }}@if($e['upcoming']) ⭐ NEXT EXAM
       @if($e['exam_date']){{ \Illuminate\Support\Carbon::parse($e['exam_date'])->format('d.m.Y') }}@endif
       @if($e['start_time']){{ $e['start_time'] }}@endif @endif</span>
    </label>
    <div style="margin-top:6px">{{ $e['entry_closed'] ? '🔒 Locked — students cannot enter' : '🟢 Open — students can enter' }}
     @if($e['batch_rules'])<br><small>Allowed batches: {{ implode(', ',array_keys($e['batch_rules'])) }}</small>
     @elseif(!$e['entry_closed'])<br><small>Allowed batches: all candidate batches</small>@endif
     @if(!empty($e['roll_rules']['rolls']))<br><small>Allowed rolls only: {{ implode(', ',$e['roll_rules']['rolls']) }}</small>@endif</div>
   </form>
   <details style="margin-top:10px">
    <summary style="cursor:pointer;font-weight:700">Selected batches only…</summary>
    <form method="post" action="{{ route('tenant.emergency.action',$tenant) }}" class="emg-form"
      data-confirm="Apply selected-batch entry change for {{ $e['title'] }}?">
     @csrf<input type="hidden" name="action" value="exam_batches">
     <input type="hidden" name="track" value="{{ $e['track'] }}">
     <input type="hidden" name="mock_id" value="{{ $e['id'] }}">
     <div class="emg-batches">
      @foreach($e['candidate_batches'] as $b)
      <label><input type="checkbox" name="batches[]" value="{{ $b }}"
        {{ $e['batch_rules'] && array_key_exists($b,$e['batch_rules']) ? 'checked' : '' }}> {{ $b }}</label>
      @endforeach
     </div>
     <button class="jee-btn" type="submit" name="open" value="1">🟢 Open selected batches only</button>
     <button class="jee-btn" type="submit" name="open" value="0">🔒 Close selected batches</button>
    </form>
   </details>
  </div>
  @endforeach
  @endif
 </div>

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
