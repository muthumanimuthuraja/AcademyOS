{{-- Entry status + HH:MM:SS countdown + calm breathing animation.
     Lobby/waiting only, never in the exam console. Server time is
     authoritative: data-server-now/data-target are epochs, client ticks
     from the offset. Variant: banner (under logo/header) or card. --}}
@php
    $entryState = app(\App\Services\MockExamSettings::class)->entryStateForRecord($mock, $recordId ?? null);
    $variant = $variant ?? 'banner';
    $remaining = $entryState['target'] ? max(0, $entryState['target'] - $entryState['server_now']) : 0;
    $hhmmss = sprintf('%02d:%02d:%02d', intdiv($remaining, 3600), intdiv($remaining % 3600, 60), $remaining % 60);
@endphp
@once
<style>
.entry-calm{position:relative;overflow:hidden;display:flex;align-items:center;gap:18px;border:1px solid var(--line,#33466f);border-radius:18px;padding:18px 22px;margin:16px 0;background:linear-gradient(120deg,#14264a,#1d2b52 45%,#123a3a);color:#edf3ff}
.entry-calm::before,.entry-calm::after{content:"";position:absolute;inset:auto -20% -70% -20%;height:130%;border-radius:50%;background:radial-gradient(closest-side,#4f9cf955,transparent);animation:entry-wave 11s ease-in-out infinite alternate;pointer-events:none}
.entry-calm::after{background:radial-gradient(closest-side,#2dd4bf44,transparent);animation-duration:15s;animation-delay:-6s}
@keyframes entry-wave{from{transform:translateX(-4%) translateY(3%) scale(1)}to{transform:translateX(4%) translateY(-2%) scale(1.08)}}
.entry-breath{position:relative;z-index:1;flex:0 0 auto;width:64px;height:64px;border-radius:50%;background:radial-gradient(circle at 38% 34%,#bfe3ff,#5aa7e8 55%,#2b6cb0);box-shadow:0 0 0 0 #5aa7e855,0 10px 30px #0005;animation:entry-breathe 8s ease-in-out infinite}
@keyframes entry-breathe{0%,100%{transform:scale(.86);box-shadow:0 0 0 0 #5aa7e844}50%{transform:scale(1.08);box-shadow:0 0 0 18px #5aa7e800}}
.entry-calm-text{position:relative;z-index:1;min-width:0}
.entry-calm-title{font-weight:800;letter-spacing:.02em}
.entry-countdown{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:clamp(1.7rem,5vw,2.5rem);font-weight:800;letter-spacing:.08em;line-height:1.1;font-variant-numeric:tabular-nums}
.entry-calm small{color:#c7d7f2}
.entry-pill{display:inline-flex;align-items:center;gap:8px;font-weight:750}
.entry-pill .entry-breath{width:14px;height:14px;box-shadow:none}
.entry-pill .entry-countdown{font-size:1.05rem}
.entry-open-dot{color:#4ade80}.entry-closed-dot{color:#fca5a5}
@media(prefers-reduced-motion:reduce){.entry-calm::before,.entry-calm::after,.entry-breath{animation:none!important}}
</style>
<script>
document.addEventListener('DOMContentLoaded',function(){
  document.querySelectorAll('[data-entry-countdown]').forEach(function(el){
    var target=+el.dataset.target,offset=(+el.dataset.serverNow)*1000-Date.now(),done=false;
    function tick(){
      var left=Math.max(0,Math.round((target*1000-(Date.now()+offset))/1000));
      var h=String(Math.floor(left/3600)).padStart(2,'0'),m=String(Math.floor(left%3600/60)).padStart(2,'0'),s=String(left%60).padStart(2,'0');
      el.textContent=h+':'+m+':'+s;
      if(left<=0&&!done){done=true;setTimeout(function(){location.reload();},1200);}
    }
    tick();setInterval(tick,1000);
  });
});
</script>
@endonce
@if($variant === 'card')
    @if($entryState['state'] === 'upcoming')
        <small class="entry-pill"><span class="entry-breath" aria-hidden="true"></span>
            Entry opens in <span class="entry-countdown" data-entry-countdown data-server-now="{{ $entryState['server_now'] }}" data-target="{{ $entryState['target'] }}">{{ $hhmmss }}</span>
            · {{ $entryState['opens_label'] }} IST</small>
    @elseif($entryState['state'] === 'open')
        <small class="entry-pill"><span class="entry-open-dot" aria-hidden="true">●</span> Entry open</small>
    @else
        <small class="entry-pill"><span class="entry-closed-dot" aria-hidden="true">●</span> Entry closed</small>
    @endif
@else
    <div class="entry-calm" role="status" aria-label="Exam entry status">
        <span class="entry-breath" aria-hidden="true"></span>
        <div class="entry-calm-text">
            @if($entryState['state'] === 'upcoming')
                <div class="entry-calm-title">{{ $mock->title }} — entry opens in</div>
                <div class="entry-countdown" data-entry-countdown data-server-now="{{ $entryState['server_now'] }}" data-target="{{ $entryState['target'] }}">{{ $hhmmss }}</div>
                <small>Opens {{ $entryState['opens_label'] }} IST · Relax, breathe in slowly… breathe out slowly. You are ready.</small>
            @elseif($entryState['state'] === 'open')
                <div class="entry-calm-title">{{ $mock->title }} — <span class="entry-open-dot">Entry open</span></div>
                <small>Take one calm breath, then begin when you are ready.</small>
            @else
                <div class="entry-calm-title">{{ $mock->title }} — <span class="entry-closed-dot">Entry closed</span></div>
                <small>This exam is not open for new entry. Submitted results stay in My exam results.</small>
            @endif
        </div>
    </div>
@endif
