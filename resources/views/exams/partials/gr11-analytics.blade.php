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
</style>
<div class="g11 g11-nav"><a href="#objective-head" style="background:linear-gradient(155deg,hsl(209 85% 46%/.7),hsl(209 72% 20%/.65))">1 · OBJECTIVE<br><small>OT 1–16 + CT 1–4 mattum</small></a><a href="#subjective-head" style="background:linear-gradient(155deg,hsl(155 85% 40%/.7),hsl(155 72% 18%/.65))">2 · SUBJECTIVE<br><small>UT 1–4 + Quarterly + Half-Yearly serthu</small></a></div>
@if(!empty($gr11['one_view']))
<section class="panel g11"><div class="g11-head" style="background:linear-gradient(135deg,rgba(255,255,255,.28),rgba(255,255,255,.05) 45%),linear-gradient(155deg,hsl(209 85% 46%/.68),hsl(155 72% 18%/.62))"><h2>{{ $gr11['name'] }} · {{ $gr11['roll'] }}</h2><p>{{ $gr11['one_view']['combined'] }}<br><small>{{ $gr11['source_note'] }}</small></p></div>
<div class="g11-grid">
<div class="g11-card" style="--hue:155"><small>SCHOOL · Quarterly Exam</small><h2 style="font-size:24px">{{ $gr11['board_percent']??'—' }}%</h2><small>{{ $gr11['band'] }} · Growth UT1 to Quarterly {{ $gr11['growth_ut1_quarterly']??'—' }}%</small></div>
<div class="g11-card" style="--hue:209"><small>{{ $gr11['track'] }} · Objective average</small><h2 style="font-size:24px">{{ $gr11['ot_percent']??'—' }}%</h2><small>Present {{ $gr11['obj_present'] }}/20 · Absent {{ $gr11['obj_absent'] }} · Percentile within {{ $gr11['track'] }} {{ $gr11['percentile_ot']??'—' }}</small></div>
<div class="g11-card" style="--hue:29"><small>STRONGEST / WEAKEST SUBJECT</small><h2 style="font-size:20px">{{ $gr11['strong'] }} / {{ $gr11['weak'] }}</h2><small>Objective subject average-la irundhu</small></div>
</div>
<h3>Parents first paakanum ({{ $gr11['needed_count'] }})</h3>
<div class="g11-grid">
@foreach($gr11['needed_cards'] as $c)
<div class="g11-card" style="--hue:{{ $c['hue'] }}"><small>{{ $c['level'] }} · {{ $c['title'] }}</small><h2 style="font-size:20px;line-height:1.25">{{ $c['value'] }}</h2><small>{{ $c['meaning'] }}</small></div>
@endforeach
</div>
<p><small>Keela Objective, Subjective, apram Excel-la irukura ella detail-um table-la irukku.</small></p></section>
@endif
<section class="panel g11" id="objective-head"><div class="g11-head" style="background:linear-gradient(135deg,rgba(255,255,255,.28),rgba(255,255,255,.05) 45%),linear-gradient(155deg,hsl(209 85% 46%/.68),hsl(209 72% 20%/.62))"><h2>OBJECTIVE</h2><p>OT 1–16 + CT 1–4 mattum thaniya · {{ $gr11['roll'] }} · {{ $gr11['track'] }} · Present {{ $gr11['obj_present'] }}/20 · Absent {{ $gr11['obj_absent'] }}</p></div>
<p>Quarterly <strong>{{ $gr11['board_percent']??'—' }}%</strong> ({{ $gr11['band'] }}) · {{ $gr11['trend'] }} · Present {{ $gr11['obj_present'] }}/20 OT-CT · Absent {{ $gr11['obj_absent'] }}</p>
<div class="g11-grid">
@foreach([['Objective avg',$gr11['ot_percent'],209],['Class objective',$gr11['class_obj_mean'],209],['Improvement last4-first4',$gr11['improvement'],29]] as [$l,$v,$c])
<div class="g11-card" style="--hue:{{ $c }}"><small>{{ $l }}</small><h2>{{ $v!==null?$v.'%':'—' }}</h2></div>@endforeach
<div class="g11-donut" style="background:conic-gradient(hsl(209 85% 46%/.82) {{ ($gr11['ot_percent']??0)*3.6 }}deg,hsl(209 72% 20%/.55) 0)"><b>{{ $gr11['ot_percent']??'—' }}%</b></div>
</div>
<h3>OT 1–16 + CT 1–4 trend</h3><div class="g11-bars">
@foreach($gr11['objective'] as $o)@php $h=$o['percent']!==null?max(5,round($o['percent']*1.35)):5; @endphp
<div class="g11-bar"><small>{{ $o['total']??'AB' }}</small><i title="{{ $o['label'] }} {{ $o['date'] }}" style="height:{{ $h }}px;background:linear-gradient(180deg,{{ str_starts_with($o['label'],'CT')?'hsl(29 85% 46%/.78),hsl(29 72% 20%/.72)':($o['absent']?'hsl(209 20% 40%/.55),hsl(209 25% 20%/.55)':'hsl(209 85% 46%/.78),hsl(209 72% 20%/.72)') }})"></i><small>{{ $o['label'] }}</small></div>@endforeach</div>
<h3>Subject strength</h3><div class="g11-grid">
@foreach($gr11['subject_avg'] as $k=>$v)<div class="g11-card" style="--hue:{{ $k===$gr11['weak']?29:($k===$gr11['strong']?155:209) }}"><small>{{ $k }}{{ $k===$gr11['weak']?' weakest':($k===$gr11['strong']?' strongest':'') }}</small><h2>{{ $v }}%</h2></div>@endforeach</div>
<p>Objective SD: {{ $gr11['obj_stats']['sd']??'—' }}% · Below-zero subject scores: {{ $gr11['below_zero_subjects'] }} times (sum {{ $gr11['below_zero_marks_sum'] }}) ·
User-set targets: @foreach($gr11['targets'] as $t) {{ $t['target'] }}+ need {{ $t['need']??'—' }} marks ·@endforeach</p>
<h3>Excel facts</h3><ol>@foreach($gr11['recommendations'] as $r)<li>{{ $r }}</li>@endforeach</ol>
<p><small>Absent excluded from averages.</small></p></section>
@endif
@if(!empty($gr11['percentile_ot']))
<section class="panel g11"><h2>OBJECTIVE — Easy Summary</h2>
<p>{{ $gr11['track'] }} students-kulla position: <strong>{{ $gr11['percentile_ot'] }} percentile</strong> ({{ $gr11['track_n'] }} students-la) · Best rank {{ $gr11['best_rank'] }} · Latest rank {{ $gr11['latest_rank'] }}</p>
<p>OT average {{ $gr11['ot_avg'] }}% · CT average {{ $gr11['ct_avg'] }}% (CT-OT {{ $gr11['ct_vs_ot'] }}%) · SD {{ $gr11['obj_stats']['sd']??'—' }}%</p>
<p>Best test: {{ $gr11['best_test']['label'] }} {{ $gr11['best_test']['percent'] }}% · Weakest test: {{ $gr11['worst_test']['label'] }} {{ $gr11['worst_test']['percent'] }}%</p>
<p>Exam-to-exam change: @foreach($gr11['deltas'] as $d) {{ $d['to'] }} {{ $d['delta']>=0?'+':'' }}{{ $d['delta'] }}% ·@endforeach</p></section>
@endif
@if(!empty($gr11['subject_avg']))
<section class="panel g11"><h2>OBJECTIVE — Parent & Student Infographics</h2>
<p><strong>{{ $gr11['parent_summary'] }}</strong></p>
<div class="g11-grid">
<div class="g11-card" style="--hue:209"><small>Best streak above own average</small><h2>{{ $gr11['best_streak_above_avg'] }} tests</h2></div>
@foreach($gr11['subject_avg'] as $k=>$v)<div class="g11-card" style="--hue:{{ $k===$gr11['weak']?29:155 }}"><small>{{ $k }} average</small><h2 style="font-size:20px">{{ $v }}%</h2><small>Gap to 75%: {{ $gr11['gap_to_75'][$k] }}%</small></div>@endforeach
</div>
<h3>Subject share of scored marks</h3>
@php $acc=0;$cols=[209,155,29,209];$parts=[];foreach($gr11['subject_contribution'] as $k=>$v){$parts[]='hsl('.$cols[count($parts)%4].' 80% '.(46-count($parts)*7).'%/.80) '.$acc.'% '.($acc+$v).'%';$acc+=$v;} @endphp
<div class="g11-donut" style="background:conic-gradient({{ implode(',',$parts) }})"><b>Marks</b></div>
<p>@foreach($gr11['subject_contribution'] as $k=>$v) {{ $k }} {{ $v }}% ·@endforeach</p>
<h3>Rolling 3-test average (line)</h3>
<svg viewBox="0 0 600 160" style="width:100%;background:linear-gradient(135deg,rgba(255,255,255,.14),rgba(255,255,255,.04)),rgba(16,24,46,.34);border-radius:20px" role="img" aria-label="Momentum line chart">
<polyline fill="none" stroke="hsl(209 85% 60%)" stroke-width="4" points="@foreach($gr11['rolling3'] as $i=>$r){{ 20+$i*28 }},{{ 145-$r['avg']*1.3 }} @endforeach"/>
@foreach($gr11['rolling3'] as $i=>$r)<circle cx="{{ 20+$i*28 }}" cy="{{ 145-$r['avg']*1.3 }}" r="5" fill="#f47b36"><title>{{ $r['label'] }} {{ $r['avg'] }}%</title></circle>@endforeach</svg>
<h3>Rank journey (lower is better)</h3><div class="g11-bars">
@foreach($gr11['rank_journey'] as $r)<div class="g11-bar"><small>#{{ $r['rank']??'—' }}</small><i style="height:{{ max(8,120-($r['rank']??40)*2) }}px;background:linear-gradient(180deg,hsl(155 85% 46%/.78),hsl(155 72% 20%/.72))"></i><small>{{ $r['label'] }}</small></div>@endforeach</div>
<h3>Subject heatmap — every test (dark = weak, bright = strong)</h3>
@foreach($gr11['heatmap'] as $subj=>$cells)<p><strong>{{ $subj }}</strong></p><div style="display:flex;gap:4px;flex-wrap:wrap">
@foreach($cells as $c)<span class="g11-heat" title="{{ $c['label'] }} {{ $c['percent']??'AB' }}%" style="width:34px;height:34px;border-radius:8px;display:grid;place-items:center;font-size:10px;color:#fff;background:linear-gradient(135deg,rgba(255,255,255,.30),rgba(255,255,255,.04) 45%),hsl(209 80% {{ $c['percent']===null?18:max(20,min(62,$c['percent']*.7)) }}%/.62)">{{ $c['percent']===null?'AB':round($c['percent']) }}</span>@endforeach</div>@endforeach
<h3>Target ladder</h3>
@foreach($gr11['targets'] as $t)<p>{{ $t['target'] }}+ target — need {{ $t['need']??'—' }} more marks</p><p><small>Charts use only Excel marks matched by AA roll. Accuracy/time columns Excel-la illa, adhanala kaatala.</small></p></section>
@endforeach</section>
@endif
@if(!empty($gr11['parent_easy']))
<section class="panel g11"><h2>OBJECTIVE — Parents Easy-a Puriyum Metrics</h2>
<div class="g11-grid">
@foreach($gr11['objective_cards'] as $i=>[$title,$value,$meaning,$hue])
<div class="g11-card" style="--hue:{{ $hue }};animation-delay:{{ $i*30 }}ms"><small>{{ $i+1 }}. {{ $title }}</small><h2 style="font-size:21px;line-height:1.25">{{ $value }}</h2><small>{{ $meaning }}</small></div>
@endforeach
</div></section>
<section class="panel g11" id="subjective-head"><div class="g11-head" style="background:linear-gradient(135deg,rgba(255,255,255,.28),rgba(255,255,255,.05) 45%),linear-gradient(155deg,hsl(155 85% 40%/.68),hsl(155 72% 18%/.62))"><h2>SUBJECTIVE</h2><p>UT 1–4 + Quarterly + Half-Yearly/Annual ella exam-um onu serthu · Trend: {{ $gr11['trend'] }} · Band: {{ $gr11['band'] }}</p></div>
<div class="g11-grid">
<div class="g11-card" style="--hue:155"><small>All subjective exams combined average</small><h2>{{ $gr11['subjective_combined']['avg']??'—' }}%</h2><small>{{ $gr11['subjective_combined']['exams'] }} exams serthu</small></div>
<div class="g11-card" style="--hue:155"><small>Quarterly Exam</small><h2>{{ $gr11['board_percent']??'—' }}%</h2></div>
<div class="g11-card" style="--hue:29"><small>Growth UT1 → Quarterly</small><h2>{{ ($gr11['subjective_combined']['growth']??0)>=0?'+':'' }}{{ $gr11['subjective_combined']['growth']??'—' }}%</h2><small>Plus na valarchi</small></div>
<div class="g11-card" style="--hue:155"><small>Best subjective exam</small><h2 style="font-size:20px">{{ $gr11['subjective_combined']['best']['label']??'—' }} {{ $gr11['subjective_combined']['best']['percent']??'' }}%</h2></div>
<div class="g11-card" style="--hue:29"><small>Weakest subjective exam</small><h2 style="font-size:20px">{{ $gr11['subjective_combined']['worst']['label']??'—' }} {{ $gr11['subjective_combined']['worst']['percent']??'' }}%</h2></div>
<div class="g11-card" style="--hue:209"><small>Subjective consistency SD</small><h2>{{ $gr11['subj_stats']['sd']??'—' }}</h2><small>Kammi na steady</small></div>
</div>
<h3>Board journey UT → Quarterly</h3><div class="g11-bars">
@foreach($gr11['subjective'] as $e)@php $h=$e['percent']!==null&&$e['complete']?max(5,round($e['percent']*1.35)):5; @endphp
<div class="g11-bar" style="min-width:86px"><small>{{ $e['complete']?$e['percent'].'%':'pending' }}</small><i style="height:{{ $h }}px;background:linear-gradient(180deg,hsl(155 85% 46%/.78),hsl(155 72% 20%/.72))"></i><small>{{ $e['label'] }}</small></div>@endforeach</div>

<p>Board subject average: @foreach($gr11['board_subject_avg'] as $k=>$v) {{ $k }} {{ $v }}% ·@endforeach</p>

<h3>Board subject heatmap</h3>
@foreach($gr11['board_heatmap'] as $subj=>$cells)<p><strong>{{ $subj }}</strong></p><div style="display:flex;gap:4px;flex-wrap:wrap">
@foreach($cells as $c)<span class="g11-heat" title="{{ $c['label'] }} {{ $c['percent']??'pending' }}%" style="width:44px;height:34px;border-radius:8px;display:grid;place-items:center;font-size:10px;color:#fff;background:linear-gradient(135deg,rgba(255,255,255,.30),rgba(255,255,255,.04) 45%),hsl(155 70% {{ $c['percent']===null?18:max(20,min(58,$c['percent']*.65)) }}%/.62)">{{ $c['percent']===null?'—':round($c['percent']) }}</span>@endforeach</div>@endforeach

<h3>SUBJECTIVE — Parents Easy-a Puriyum Metrics</h3>
<div class="g11-grid">
@foreach($gr11['subjective_cards'] as $i=>[$title,$value,$meaning,$hue])
<div class="g11-card" style="--hue:{{ $hue }}"><small>{{ $i+1 }}. {{ $title }}</small><h2 style="font-size:21px;line-height:1.25">{{ $value }}</h2><small>{{ $meaning }}</small></div>
@endforeach
</div>
<p><small>Half-Yearly Excel marks incomplete (Biology only) — pending, combined average-la count pannala. Ella subjective exam-um serthu dhaan indha head.</small></p>
<h3>Excel-la irundhu kanakku panna metrics ({{ $gr11['metrics_total'] }})</h3>
<ol>@foreach($gr11['metrics_catalog'] as $m)<li>{{ $m }}</li>@endforeach</ol>
</section>
<section class="panel g11"><h2>Excel Full Details — Objective (ella test-um)</h2>
<p><small>GR 11 {{ $gr11['track'] }} OT RESULT Excel-la irukura ella row-um. AB = absent, average-la seraadhu.</small></p>
<div style="overflow-x:auto"><table><thead><tr><th>Test</th><th>Date</th>@foreach(array_keys($gr11['objective'][0]['subjects']) as $subj)<th>{{ $subj }}</th>@endforeach<th>Total</th><th>%</th><th>Rank</th></tr></thead><tbody>
@foreach($gr11['objective'] as $o)<tr><td><strong>{{ $o['label'] }}</strong></td><td>{{ $o['date']??'—' }}</td>@foreach($o['subjects'] as $k=>$v)<td>{{ $v===null?'AB':$v.'/'.$o['subject_max'][$k] }}</td>@endforeach<td>{{ $o['absent']?'AB':$o['total'].'/'.$o['max'] }}</td><td>{{ $o['percent']??'AB' }}</td><td>{{ $o['rank']??'—' }}</td></tr>@endforeach
</tbody></table></div></section>
<section class="panel g11"><h2>Excel Full Details — Subjective (ella exam, ella subject-um)</h2>
<p><small>UT1-4, Quarterly, Half-Yearly Excel details. % = Excel % column (subject % average). Incomplete exam % average-la seraadhu. Half-Yearly incomplete.</small></p>
@foreach($gr11['subjective'] as $e)<h3>{{ $e['label'] }} — {{ $e['complete']?$e['percent'].'%':'incomplete / pending' }}</h3>
@if($e['subjects'])<div style="overflow-x:auto"><table><thead><tr><th>Subject</th><th>Marks</th><th>%</th></tr></thead><tbody>
@foreach($e['subjects'] as $k=>$v)<tr><td>{{ $k }}</td><td>{{ $v['marks'] }}/{{ $v['max'] }}</td><td>{{ $v['percent'] }}%</td></tr>@endforeach
<tr><td><strong>Total (entered subjects)</strong></td><td><strong>{{ collect($e['subjects'])->sum('marks') }}/{{ collect($e['subjects'])->sum('max') }}</strong></td><td>{{ $e['complete']?$e['percent'].'% (Excel %)':'not counted' }}</td></tr>
</tbody></table></div>@else<p>Marks entered illa / absent.</p>@endif
@endforeach</section>
@endif
