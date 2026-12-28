@if(!empty($gr11))
<style>
.g11{perspective:1200px;font-family:-apple-system,BlinkMacSystemFont,"SF Pro Display","Segoe UI",sans-serif}
.g11-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px}
.g11-card{--hue:209;position:relative;overflow:hidden;border-radius:22px;padding:18px;color:#fff;border:1px solid rgba(255,255,255,.38);background:linear-gradient(135deg,rgba(255,255,255,.28),rgba(255,255,255,.06) 42%,rgba(255,255,255,0) 60%),linear-gradient(155deg,hsl(var(--hue) 85% 46%/.62),hsl(var(--hue) 72% 20%/.58));-webkit-backdrop-filter:blur(22px) saturate(180%);backdrop-filter:blur(22px) saturate(180%);box-shadow:inset 0 1px 0 rgba(255,255,255,.55),inset 0 -12px 24px rgba(0,0,0,.14),0 12px 32px rgba(0,0,0,.22);transition:.35s cubic-bezier(.2,.8,.2,1);animation:g11in .7s both}
.g11-card::before{content:"";position:absolute;inset:0 0 55% 0;background:linear-gradient(180deg,rgba(255,255,255,.32),rgba(255,255,255,0));pointer-events:none}
.g11-card:hover{transform:translateY(-5px) scale(1.02);box-shadow:inset 0 1px 0 rgba(255,255,255,.65),0 0 0 3px #f47b3620,0 18px 38px rgba(0,0,0,.28)}
.g11 section,.g11.panel{border-radius:26px;border:1px solid rgba(255,255,255,.28);background:linear-gradient(135deg,rgba(255,255,255,.16),rgba(255,255,255,.04));-webkit-backdrop-filter:blur(24px) saturate(170%);backdrop-filter:blur(24px) saturate(170%);box-shadow:inset 0 1px 0 rgba(255,255,255,.4),0 16px 40px rgba(0,0,0,.2)}
@keyframes g11in{from{opacity:0;transform:translateY(20px) scale(.97)}to{opacity:1}}
@keyframes g11bar{from{height:4px}}
.g11-bars{display:flex;align-items:flex-end;gap:5px;height:170px;overflow-x:auto;padding:10px 2px}
.g11-bar{min-width:34px;text-align:center}.g11-bar i{display:block;border-radius:10px 10px 4px 4px;border:1px solid rgba(255,255,255,.35);box-shadow:inset 0 1px 0 rgba(255,255,255,.6),inset -6px 0 rgba(0,0,0,.18);animation:g11bar .9s both}
.g11-donut{width:150px;height:150px;border-radius:50%;display:grid;place-items:center;margin:auto;border:1px solid rgba(255,255,255,.4);box-shadow:inset 0 1px 0 rgba(255,255,255,.6),0 16px 34px rgba(0,0,0,.3)}
.g11-donut b{background:rgba(24,37,68,.72);-webkit-backdrop-filter:blur(18px) saturate(160%);backdrop-filter:blur(18px) saturate(160%);color:#edf3ff;border:1px solid rgba(255,255,255,.35);border-radius:50%;width:96px;height:96px;display:grid;place-items:center;font-size:24px}
.g11 svg{border:1px solid rgba(255,255,255,.28);border-radius:22px!important;-webkit-backdrop-filter:blur(20px) saturate(160%);backdrop-filter:blur(20px) saturate(160%)}
.g11-head{border-radius:26px;padding:22px;color:#fff;margin:18px 0 14px;border:1px solid rgba(255,255,255,.4);-webkit-backdrop-filter:blur(24px) saturate(180%);backdrop-filter:blur(24px) saturate(180%);box-shadow:inset 0 1px 0 rgba(255,255,255,.55),0 16px 40px rgba(0,0,0,.25)}
.g11-head h2{margin:0;font-size:30px;letter-spacing:.5px}.g11-head p{margin:6px 0 0;opacity:.92}
.g11-nav{display:flex;gap:12px;flex-wrap:wrap;margin:14px 0}.g11-nav a{flex:1;min-width:220px;text-align:center;padding:16px;border-radius:20px;color:#fff;text-decoration:none;font-weight:800;font-size:19px;border:1px solid rgba(255,255,255,.4);backdrop-filter:blur(20px) saturate(170%)}

/* Frosted glass on EVERY analytics box background */
.g11 section,.g11.panel,section.panel,.workspace-hero{position:relative;border-radius:26px;border:1px solid rgba(255,255,255,.30);background:radial-gradient(600px 220px at 12% -10%,hsl(209 85% 46%/.30),transparent 60%),radial-gradient(520px 200px at 95% 0%,hsl(155 85% 40%/.24),transparent 60%),radial-gradient(420px 180px at 55% 115%,hsl(29 85% 46%/.16),transparent 60%),linear-gradient(135deg,rgba(255,255,255,.17),rgba(255,255,255,.05) 45%,rgba(255,255,255,.02));-webkit-backdrop-filter:blur(24px) saturate(175%);backdrop-filter:blur(24px) saturate(175%);box-shadow:inset 0 1px 0 rgba(255,255,255,.45),inset 0 -14px 28px rgba(0,0,0,.12),0 16px 40px rgba(0,0,0,.20)}
.g11-bars,.g11 table,section.panel table{background:linear-gradient(135deg,rgba(255,255,255,.13),rgba(255,255,255,.04));-webkit-backdrop-filter:blur(18px) saturate(165%);backdrop-filter:blur(18px) saturate(165%);border:1px solid rgba(255,255,255,.24);border-radius:20px;box-shadow:inset 0 1px 0 rgba(255,255,255,.38)}
.g11 th,.g11 td,section.panel th,section.panel td{background:rgba(255,255,255,.055);-webkit-backdrop-filter:blur(12px) saturate(150%);backdrop-filter:blur(12px) saturate(150%);border-bottom:1px solid rgba(255,255,255,.14)}
.g11 li,section.panel li{background:linear-gradient(135deg,rgba(255,255,255,.13),rgba(255,255,255,.04));-webkit-backdrop-filter:blur(14px) saturate(160%);backdrop-filter:blur(14px) saturate(160%);border:1px solid rgba(255,255,255,.20);border-radius:14px;padding:6px 10px;margin:5px 0;box-shadow:inset 0 1px 0 rgba(255,255,255,.32)}
.g11 input,.g11 textarea,.g11 button,section.panel input,section.panel textarea,section.panel button{background:rgba(255,255,255,.13);-webkit-backdrop-filter:blur(16px) saturate(165%);backdrop-filter:blur(16px) saturate(165%);border:1px solid rgba(255,255,255,.34);border-radius:14px;box-shadow:inset 0 1px 0 rgba(255,255,255,.4)}
.g11-heat{border:1px solid rgba(255,255,255,.38);box-shadow:inset 0 1px 0 rgba(255,255,255,.55),inset 0 -6px 10px rgba(0,0,0,.16);-webkit-backdrop-filter:blur(10px) saturate(170%);backdrop-filter:blur(10px) saturate(170%)}
.g11-track{background:rgba(16,24,46,.38)!important;border:1px solid rgba(255,255,255,.24);box-shadow:inset 0 1px 0 rgba(255,255,255,.30);-webkit-backdrop-filter:blur(14px) saturate(160%);backdrop-filter:blur(14px) saturate(160%);overflow:hidden}
.g11-fill{box-shadow:inset 0 1px 0 rgba(255,255,255,.6),inset 0 -6px 10px rgba(0,0,0,.16)}
.g11-bar i{-webkit-backdrop-filter:blur(10px) saturate(170%);backdrop-filter:blur(10px) saturate(170%)}
.g11-donut{-webkit-backdrop-filter:blur(14px) saturate(170%);backdrop-filter:blur(14px) saturate(170%)}
.g11-nav a{background-image:linear-gradient(135deg,rgba(255,255,255,.30),rgba(255,255,255,.05) 45%);box-shadow:inset 0 1px 0 rgba(255,255,255,.55),0 14px 34px rgba(0,0,0,.24)}

.g11-simple{max-width:980px;margin:auto}
.g11-summary{padding:22px;color:#fff}
.g11-nums{display:grid;grid-template-columns:repeat(3,1fr);gap:0;margin:16px 0;border-top:1px solid rgba(255,255,255,.25);border-bottom:1px solid rgba(255,255,255,.25)}
.g11-nums div{padding:14px 10px;text-align:center}.g11-nums div+div{border-left:1px solid rgba(255,255,255,.25)}
.g11-nums b{display:block;font-size:30px}.g11-nums small{opacity:.9}
.g11-tabs{display:flex;gap:8px;overflow-x:auto;padding:6px;margin:14px 0;border-radius:20px;background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.28);backdrop-filter:blur(22px) saturate(175%)}
.g11-tabs button{flex:1;white-space:nowrap;border:0;border-radius:14px;padding:12px 16px;background:transparent;color:inherit;font-weight:800;cursor:pointer}
.g11-tabs button[aria-selected=true]{background:linear-gradient(155deg,hsl(209 85% 46%/.75),hsl(209 72% 22%/.7));color:#fff;box-shadow:inset 0 1px 0 rgba(255,255,255,.55)}
.g11-tabpanel{display:none;padding:20px}.g11-tabpanel.active{display:block;animation:g11in .45s both}
.g11-row{display:flex;justify-content:space-between;gap:16px;padding:12px 4px;border-bottom:1px solid rgba(255,255,255,.16)}
.g11-row small{display:block;opacity:.82;margin-top:3px}.g11-row b{text-align:right;white-space:nowrap}
.g11 details{margin:14px 0}.g11 summary{cursor:pointer;font-weight:800;padding:12px 4px}
.g11-prog{height:10px;border-radius:99px;background:rgba(16,24,46,.38);overflow:hidden;margin-top:6px}.g11-prog i{display:block;height:100%;border-radius:99px}
@media(max-width:640px){.g11-nums b{font-size:23px}.g11-row{flex-direction:column;gap:2px}.g11-row b{text-align:left}}
</style>

<div class="g11 g11-simple">
<section class="panel g11-summary">
 <small>{{ $gr11['roll'] }} · {{ $gr11['track'] }} · Grade 11</small>
 <h2 style="margin:4px 0">{{ $gr11['name'] }}</h2>
 <p style="margin:0">{{ $gr11['parent_summary'] ?? $gr11['one_view']['combined'] }}</p>
 <div class="g11-nums">
  <div><small>School · Quarterly</small><b>{{ $gr11['board_percent']??'—' }}%</b><small>{{ $gr11['band'] }}</small></div>
  <div><small>{{ $gr11['track'] }} Objective avg</small><b>{{ $gr11['ot_percent']??'—' }}%</b><small>{{ $gr11['obj_present'] }}/20 tests present</small></div>
  <div><small>Strong / Focus</small><b style="font-size:21px;padding-top:6px">{{ $gr11['strong'] }} / {{ $gr11['weak'] }}</b><small>subject average</small></div>
 </div>
 <small>{{ $gr11['source_note'] }} Detail venumna keela tab click pannunga.</small>
</section>

<nav class="g11-tabs" role="tablist" aria-label="My Results sections">
 @foreach(['summary'=>'Summary','objective'=>'Objective','subjective'=>'Subjective','metrics'=>'All Metrics','details'=>'Full Details'] as $id=>$label)
 <button type="button" role="tab" data-g11tab="{{ $id }}" aria-selected="{{ $id==='summary'?'true':'false' }}">{{ $label }}</button>
 @endforeach
</nav>

<section class="panel g11-tabpanel active" data-g11panel="summary">
 <h2>Summary</h2>
 @foreach($gr11['needed_cards'] as $c)
 <div class="g11-row"><span>{{ $c['title'] }}<small>{{ $c['meaning'] }}</small></span><b>{{ $c['value'] }}</b></div>
 @endforeach
 <details><summary>Excel facts</summary><ol>@foreach($gr11['recommendations'] as $r)<li>{{ $r }}</li>@endforeach</ol></details>
</section>

<section class="panel g11-tabpanel" data-g11panel="objective" id="objective-head">
 <h2>Objective — OT 1–16 + CT 1–4</h2>
 <div class="g11-row"><span>Objective average<small>Class average {{ $gr11['class_obj_mean']??'—' }}%</small></span><b>{{ $gr11['ot_percent']??'—' }}%</b></div>
 <div class="g11-row"><span>Percentile ({{ $gr11['track'] }} students-kulla)<small>Best rank {{ $gr11['best_rank']??'—' }} · Latest rank {{ $gr11['latest_rank']??'—' }}</small></span><b>{{ $gr11['percentile_ot']??'—' }}</b></div>
 <div class="g11-row"><span>OT vs CT<small>CT average {{ $gr11['ct_avg']??'—' }}%</small></span><b>OT {{ $gr11['ot_avg']??'—' }}%</b></div>
 <div class="g11-row"><span>Improvement (last 4 − first 4)</span><b>{{ $gr11['improvement']??'—' }}%</b></div>
 <div class="g11-row"><span>Best / weakest test</span><b>{{ $gr11['best_test']['label']??'—' }} {{ $gr11['best_test']['percent']??'' }}% / {{ $gr11['worst_test']['label']??'—' }} {{ $gr11['worst_test']['percent']??'' }}%</b></div>
 <h3>Test trend</h3><div class="g11-bars">
 @foreach($gr11['objective'] as $o)@php $h=$o['percent']!==null?max(5,round($o['percent']*1.35)):5; @endphp
 <div class="g11-bar"><small>{{ $o['total']??'AB' }}</small><i title="{{ $o['label'] }} {{ $o['date'] }}" style="height:{{ $h }}px;background:linear-gradient(180deg,{{ str_starts_with($o['label'],'CT')?'hsl(29 85% 46%/.78),hsl(29 72% 20%/.72)':($o['absent']?'hsl(209 20% 40%/.55),hsl(209 25% 20%/.55)':'hsl(209 85% 46%/.78),hsl(209 72% 20%/.72)') }})"></i><small>{{ $o['label'] }}</small></div>@endforeach</div>
 <h3>Subjects</h3>
 @foreach($gr11['subject_avg'] as $k=>$v)
 <div class="g11-row"><span style="flex:1">{{ $k }}{{ $k===$gr11['weak']?' · focus':($k===$gr11['strong']?' · strongest':'') }}<span class="g11-prog"><i style="width:{{ min(100,max(0,$v)) }}%;background:hsl({{ $k===$gr11['weak']?29:($k===$gr11['strong']?155:209) }} 85% 46%/.85)"></i></span></span><b>{{ $v }}%</b></div>
 @endforeach
 <details><summary>More charts — rolling average, rank, heatmap, targets</summary>
  <h3>Rolling 3-test average</h3>
  <svg viewBox="0 0 600 160" style="width:100%;background:rgba(16,24,46,.34);border-radius:20px" role="img" aria-label="Momentum line chart"><polyline fill="none" stroke="hsl(209 85% 60%)" stroke-width="4" points="@foreach($gr11['rolling3'] as $i=>$r){{ 20+$i*28 }},{{ 145-$r['avg']*1.3 }} @endforeach"/>@foreach($gr11['rolling3'] as $i=>$r)<circle cx="{{ 20+$i*28 }}" cy="{{ 145-$r['avg']*1.3 }}" r="5" fill="#f47b36"><title>{{ $r['label'] }} {{ $r['avg'] }}%</title></circle>@endforeach</svg>
  <h3>Rank journey (lower is better)</h3><div class="g11-bars">@foreach($gr11['rank_journey'] as $r)<div class="g11-bar"><small>#{{ $r['rank']??'—' }}</small><i style="height:{{ max(8,120-($r['rank']??40)*2) }}px;background:linear-gradient(180deg,hsl(155 85% 46%/.78),hsl(155 72% 20%/.72))"></i><small>{{ $r['label'] }}</small></div>@endforeach</div>
  <h3>Subject heatmap</h3>@foreach($gr11['heatmap'] as $subj=>$cells)<p><strong>{{ $subj }}</strong></p><div style="display:flex;gap:4px;flex-wrap:wrap">@foreach($cells as $c)<span class="g11-heat" title="{{ $c['label'] }} {{ $c['percent']??'AB' }}%" style="width:34px;height:34px;border-radius:8px;display:grid;place-items:center;font-size:10px;color:#fff;background:hsl(209 80% {{ $c['percent']===null?18:max(20,min(62,$c['percent']*.7)) }}%/.62)">{{ $c['percent']===null?'AB':round($c['percent']) }}</span>@endforeach</div>@endforeach
  <h3>Targets</h3>@foreach($gr11['targets'] as $t)<div class="g11-row"><span>{{ $t['target'] }}+ target</span><b>need {{ $t['need']??'—' }} marks</b></div>@endforeach
  <p><small>Below-zero subject scores: {{ $gr11['below_zero_subjects'] }} times (sum {{ $gr11['below_zero_marks_sum'] }}). Accuracy/time Excel-la illa.</small></p>
 </details>
</section>

<section class="panel g11-tabpanel" data-g11panel="subjective" id="subjective-head">
 <h2>Subjective — UT + Quarterly serthu</h2>
 <div class="g11-row"><span>All subjective exams combined</span><b>{{ $gr11['subjective_combined']['avg']??'—' }}%</b></div>
 <div class="g11-row"><span>Quarterly</span><b>{{ $gr11['board_percent']??'—' }}%</b></div>
 <div class="g11-row"><span>Growth UT1 → Quarterly</span><b>{{ ($gr11['subjective_combined']['growth']??0)>=0?'+':'' }}{{ $gr11['subjective_combined']['growth']??'—' }}%</b></div>
 <div class="g11-row"><span>Best / weakest exam</span><b>{{ $gr11['subjective_combined']['best']['label']??'—' }} / {{ $gr11['subjective_combined']['worst']['label']??'—' }}</b></div>
 <h3>Board journey</h3><div class="g11-bars">
 @foreach($gr11['subjective'] as $e)@php $h=$e['percent']!==null&&$e['complete']?max(5,round($e['percent']*1.35)):5; @endphp
 <div class="g11-bar" style="min-width:86px"><small>{{ $e['complete']?$e['percent'].'%':'pending' }}</small><i style="height:{{ $h }}px;background:linear-gradient(180deg,hsl(155 85% 46%/.78),hsl(155 72% 20%/.72))"></i><small>{{ $e['label'] }}</small></div>@endforeach</div>
 <h3>Subjects</h3>
 @foreach($gr11['board_subject_avg'] as $k=>$v)<div class="g11-row"><span style="flex:1">{{ $k }}<span class="g11-prog"><i style="width:{{ min(100,max(0,$v)) }}%;background:hsl(155 85% 42%/.85)"></i></span></span><b>{{ $v }}%</b></div>@endforeach
 <details><summary>Board subject heatmap</summary>
 @foreach($gr11['board_heatmap'] as $subj=>$cells)<p><strong>{{ $subj }}</strong></p><div style="display:flex;gap:4px;flex-wrap:wrap">@foreach($cells as $c)<span class="g11-heat" title="{{ $c['label'] }} {{ $c['percent']??'pending' }}%" style="width:44px;height:34px;border-radius:8px;display:grid;place-items:center;font-size:10px;color:#fff;background:hsl(155 70% {{ $c['percent']===null?18:max(20,min(58,$c['percent']*.65)) }}%/.62)">{{ $c['percent']===null?'—':round($c['percent']) }}</span>@endforeach</div>@endforeach
 <p><small>Half-Yearly marks incomplete — pending, combined average-la count pannala.</small></p></details>
</section>

<section class="panel g11-tabpanel" data-g11panel="metrics">
 <h2>All Metrics</h2><p><small>Duplicate merge panniyachu. Ella metric-um inga list-la irukku.</small></p>
 <details open><summary>Objective metrics ({{ count($gr11['objective_cards']) }})</summary>
 @foreach($gr11['objective_cards'] as $i=>[$title,$value,$meaning,$hue])<div class="g11-row"><span>{{ $i+1 }}. {{ $title }}<small>{{ $meaning }}</small></span><b>{{ $value }}</b></div>@endforeach</details>
 <details><summary>Subjective metrics ({{ count($gr11['subjective_cards']) }})</summary>
 @foreach($gr11['subjective_cards'] as $i=>[$title,$value,$meaning,$hue])<div class="g11-row"><span>{{ $i+1 }}. {{ $title }}<small>{{ $meaning }}</small></span><b>{{ $value }}</b></div>@endforeach</details>
 <details><summary>Metrics list ({{ $gr11['metrics_total'] }})</summary><ol>@foreach($gr11['metrics_catalog'] as $m)<li>{{ $m }}</li>@endforeach</ol></details>
</section>

<section class="panel g11-tabpanel" data-g11panel="details">
 <h2>Full Details — Excel</h2>
 <details open><summary>Objective — ella test-um</summary>
 <div style="overflow-x:auto"><table><thead><tr><th>Test</th><th>Date</th>@foreach(array_keys($gr11['objective'][0]['subjects']) as $subj)<th>{{ $subj }}</th>@endforeach<th>Total</th><th>%</th><th>Rank</th></tr></thead><tbody>
 @foreach($gr11['objective'] as $o)<tr><td><strong>{{ $o['label'] }}</strong></td><td>{{ $o['date']??'—' }}</td>@foreach($o['subjects'] as $k=>$v)<td>{{ $v===null?'AB':$v.'/'.$o['subject_max'][$k] }}</td>@endforeach<td>{{ $o['absent']?'AB':$o['total'].'/'.$o['max'] }}</td><td>{{ $o['percent']??'AB' }}</td><td>{{ $o['rank']??'—' }}</td></tr>@endforeach
 </tbody></table></div></details>
 <details><summary>Subjective — ella exam, ella subject-um</summary>
 @foreach($gr11['subjective'] as $e)<h3>{{ $e['label'] }} — {{ $e['complete']?$e['percent'].'%':'incomplete / pending' }}</h3>
 @if($e['subjects'])<div style="overflow-x:auto"><table><thead><tr><th>Subject</th><th>Marks</th><th>%</th></tr></thead><tbody>
 @foreach($e['subjects'] as $k=>$v)<tr><td>{{ $k }}</td><td>{{ $v['marks'] }}/{{ $v['max'] }}</td><td>{{ $v['percent'] }}%</td></tr>@endforeach
 </tbody></table></div>@else<p>Marks entered illa / absent.</p>@endif
 @endforeach</details>
</section>
</div>
<script>
document.querySelectorAll('[data-g11tab]').forEach(function(b){b.addEventListener('click',function(){
 document.querySelectorAll('[data-g11tab]').forEach(function(x){x.setAttribute('aria-selected',x===b?'true':'false')});
 document.querySelectorAll('[data-g11panel]').forEach(function(p){p.classList.toggle('active',p.dataset.g11panel===b.dataset.g11tab)});
});});
</script>
@endif
