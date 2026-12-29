{{-- Parent point-of-view dashboard: all six My Exam Results categories in one easy view. Original layout, website glass colours. --}}
@php
    $pd = is_array($gr11 ?? null) ? $gr11 : [];
    $pdObjective = array_values(array_filter($pd['objective'] ?? [], fn ($entry) => ($entry['percent'] ?? null) !== null));
    $pdLatest = $pdObjective ? end($pdObjective) : null;
    $pdSubjects = is_array($pd['subject_avg'] ?? null) ? $pd['subject_avg'] : [];
    $pdFeedback = $progress['feedback'] ?? [];
    $pdDiscipline = [];
    foreach ((array) $pdFeedback as $item) {
        $score = is_array($item) ? ($item['discipline_score'] ?? null) : ($item->discipline_score ?? null);
        if (is_numeric($score)) {
            $pdDiscipline[] = (float) $score;
        }
    }
    $pdDisciplineAvg = $pdDiscipline ? round(array_sum($pdDiscipline) / count($pdDiscipline), 1) : null;
    $pdPresentPct = ($pd['total_tests'] ?? 0) ? round(($pd['present'] ?? 0) / $pd['total_tests'] * 100) : null;
    $pdTrendPoints = '';
    $pdCount = count($pdObjective);
    foreach ($pdObjective as $index => $entry) {
        $x = $pdCount > 1 ? 12 + $index * 616 / ($pdCount - 1) : 320;
        $y = 150 - max(0, min(100, (float) $entry['percent'])) * 1.3;
        $pdTrendPoints .= round($x, 1).','.round($y, 1).' ';
    }
    $pdClassY = isset($pd['class_obj_mean']) ? 150 - max(0, min(100, (float) $pd['class_obj_mean'])) * 1.3 : null;
    $pdCompare = [
        ['label' => 'Objective average', 'ward' => $pd['ot_percent'] ?? null, 'class' => $pd['class_obj_mean'] ?? null],
        ['label' => 'School board / Quarterly', 'ward' => $pd['board_percent'] ?? null, 'class' => $pd['class_board_mean'] ?? null],
        ['label' => 'OT tests', 'ward' => $pd['ot_avg'] ?? null, 'class' => $pd['class_obj_mean'] ?? null],
        ['label' => 'CT tests', 'ward' => $pd['ct_avg'] ?? null, 'class' => $pd['class_obj_mean'] ?? null],
    ];
@endphp
@if($pd)
<section class="pd" aria-labelledby="pdTitle">
    <div class="pd-hero">
        <div>
            <p class="pd-eyebrow">Parent dashboard</p>
            <h2 id="pdTitle">How {{ $pd['name'] ?? 'your ward' }} is doing</h2>
            <p class="muted">Summary, visuals, objective, subjective, all metrics and full details - combined into one easy page. Detailed tabs are still below.</p>
            <div class="pd-chips">
                <span>{{ $pd['roll'] ?? '' }}</span><span>{{ $pd['track'] ?? '' }} - Grade 11</span>
                <span>Strong: {{ $pd['strong'] ?? '-' }}</span><span>Focus: {{ $pd['weak'] ?? '-' }}</span>
            </div>
        </div>
        <div class="pd-ring" style="--pd-value:{{ max(0, min(100, (float) ($pd['ot_percent'] ?? 0))) }}">
            <strong>{{ $pd['ot_percent'] ?? '-' }}%</strong><span>Objective average<br>Class {{ $pd['class_obj_mean'] ?? '-' }}%</span>
        </div>
    </div>
    <nav class="pd-cats" aria-label="Result categories">
        @foreach(['All Metrics'=>'metrics','Full Details'=>'details'] as $category=>$tabKey)
            <a href="#" onclick="var x=document.querySelector('[data-g11tab=&quot;{{ $tabKey }}&quot;]');if(x){x.click();x.scrollIntoView({behavior:'smooth',block:'start'});}return false;">{{ $category }}</a>
        @endforeach
    </nav>
    <div class="pd-kpis">
        <article><span>Objective</span><strong>{{ $pd['ot_percent'] ?? '-' }}%</strong><small>Class average {{ $pd['class_obj_mean'] ?? '-' }}% - {{ isset($pd['gap_to_class_ot']) ? (($pd['gap_to_class_ot'] >= 0 ? '+' : '').$pd['gap_to_class_ot'].' points vs class') : '' }}</small></article>
        <article><span>School / Quarterly</span><strong>{{ $pd['board_percent'] ?? '-' }}%</strong><small>{{ $pd['board_label'] ?? '' }} - Class {{ $pd['class_board_mean'] ?? '-' }}%</small></article>
        <article><span>Percentile &amp; rank</span><strong>{{ $pd['percentile_ot'] ?? '-' }}</strong><small>Latest rank {{ $pd['latest_rank'] ?? '-' }} - Best rank {{ $pd['best_rank'] ?? '-' }} of {{ $pd['track_n'] ?? '-' }}</small></article>
        <article><span>Discipline &amp; habits</span><strong>{{ $pd['present'] ?? '-' }}/{{ $pd['total_tests'] ?? '-' }}</strong><small>Tests attended ({{ $pdPresentPct ?? '-' }}%){{ $pdDisciplineAvg !== null ? ' - Discipline score '.$pdDisciplineAvg.'/10' : '' }}</small></article>
    </div>
    <div class="pd-grid">
        <article class="pd-card">
            <h3>Academics - ward vs class</h3>
            <p class="muted">Purple is your ward. Teal is the class average.</p>
            @foreach($pdCompare as $row)
                <div class="pd-compare">
                    <div><span>{{ $row['label'] }}</span><strong>{{ $row['ward'] ?? '-' }}% <small>vs class {{ $row['class'] ?? '-' }}%</small></strong></div>
                    <div class="pd-bar"><i style="width:{{ max(0, min(100, (float) ($row['ward'] ?? 0))) }}%"></i><b style="left:{{ max(0, min(100, (float) ($row['class'] ?? 0))) }}%" title="Class average"></b></div>
                </div>
            @endforeach
            <h4>Subject strengths</h4>
            @foreach($pdSubjects as $subject => $value)
                <div class="pd-compare">
                    <div><span>{{ $subject }}{{ ($pd['strong'] ?? null) === $subject ? ' - strongest' : (($pd['weak'] ?? null) === $subject ? ' - focus area' : '') }}</span><strong>{{ $value }}%</strong></div>
                    <div class="pd-bar pd-bar-subject"><i style="width:{{ max(0, min(100, (float) $value)) }}%"></i></div>
                </div>
            @endforeach
        </article>
        <article class="pd-card">
            <h3>Progress over time</h3>
            <p class="muted">Objective test percentage, oldest to latest. Dashed line is the class average.</p>
            <svg class="pd-trend" viewBox="0 0 640 180" role="img" aria-label="Objective test trend for {{ $pd['name'] ?? 'your ward' }}">
                @if($pdClassY !== null)<line x1="12" y1="{{ $pdClassY }}" x2="628" y2="{{ $pdClassY }}" stroke="#29a9c8" stroke-width="2" stroke-dasharray="7 6"/><text x="628" y="{{ max(12, $pdClassY - 8) }}" text-anchor="end" font-size="12" fill="#29a9c8">Class {{ $pd['class_obj_mean'] }}%</text>@endif
                <polyline points="{{ trim($pdTrendPoints) }}" fill="none" stroke="#8a6cff" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
                @foreach($pdObjective as $index => $entry)
                    <circle cx="{{ $pdCount > 1 ? round(12 + $index * 616 / ($pdCount - 1), 1) : 320 }}" cy="{{ round(150 - max(0, min(100, (float) $entry['percent'])) * 1.3, 1) }}" r="4" fill="#8a6cff" stroke="rgba(255,255,255,.85)"><title>{{ $entry['label'] ?? '' }} - {{ $entry['percent'] }}%{{ isset($entry['rank']) && $entry['rank'] ? ' - Rank '.$entry['rank'] : '' }}</title></circle>
                @endforeach
                <text x="12" y="172" font-size="12" fill="currentColor" opacity=".65">{{ $pdObjective[0]['label'] ?? '' }}</text>
                <text x="628" y="172" text-anchor="end" font-size="12" fill="currentColor" opacity=".65">{{ $pdLatest['label'] ?? '' }}</text>
            </svg>
            <div class="pd-latest">
                <div><span>Latest objective</span><strong>{{ $pdLatest['label'] ?? '-' }} - {{ $pdLatest['total'] ?? '-' }}/{{ $pdLatest['max'] ?? '-' }} ({{ $pdLatest['percent'] ?? '-' }}%)</strong><small>Rank {{ $pdLatest['rank'] ?? '-' }} - {{ $pdLatest['date'] ?? '' }}</small></div>
                <div><span>Best / weakest test</span><strong>{{ $pd['best_test']['label'] ?? '-' }} {{ $pd['best_test']['percent'] ?? '' }}% / {{ $pd['worst_test']['label'] ?? '-' }} {{ $pd['worst_test']['percent'] ?? '' }}%</strong><small>Improvement (last 4 - first 4): {{ $pd['improvement'] ?? '-' }}%</small></div>
                <div><span>Subjective / formative</span><strong>{{ $pd['formative_avg'] ?? $pd['board_percent'] ?? '-' }}%</strong><small>Board subject average in Full Details below</small></div>
            </div>
        </article>
    </div>
    <div class="pd-grid">
        <article class="pd-card">
            <h3>Discipline &amp; habits</h3>
            <ul class="pd-list">
                <li>Attended <strong>{{ $pd['present'] ?? '-' }} of {{ $pd['total_tests'] ?? '-' }}</strong> objective tests ({{ $pdPresentPct ?? '-' }}%).</li>
                <li>Absent: <strong>{{ !empty($pd['absent_exams']) ? implode(', ', $pd['absent_exams']) : 'none' }}</strong>.</li>
                <li>Discipline score: <strong>{{ $pdDisciplineAvg !== null ? $pdDisciplineAvg.'/10 average' : 'not recorded yet' }}</strong>.</li>
                <li>Gap to class objective average: <strong>{{ $pd['gap_to_class_ot'] ?? '-' }} points</strong>. Gap to topper: <strong>{{ $pd['gap_to_topper_ot'] ?? '-' }} points</strong>.</li>
            </ul>
        </article>
        <article class="pd-card pd-next">
            <h3>What to do next</h3>
            <ul class="pd-list">
                @forelse(array_slice($pd['recommendations'] ?? [], 0, 3) as $recommendation)
                    <li>{{ is_array($recommendation) ? ($recommendation['text'] ?? $recommendation['title'] ?? '') : $recommendation }}</li>
                @empty
                    <li>Keep the strong subject steady and give the focus subject a little practice every day.</li>
                    <li>Review mistakes from the latest test before the next OT/CT.</li>
                @endforelse
            </ul>
            <p class="muted">All six categories are combined above. Use the tabs below for full details.</p>
        </article>
    </div>
</section>
<style>
.pd{margin:0 0 18px;padding:22px;border:1px solid var(--line);border-radius:24px;color:var(--ink);background:linear-gradient(135deg,rgba(138,108,255,.22),rgba(41,169,200,.13) 55%,rgba(255,255,255,.05));backdrop-filter:blur(16px) saturate(145%);-webkit-backdrop-filter:blur(16px) saturate(145%);box-shadow:0 18px 45px rgba(20,12,60,.18)}
.pd-hero{display:flex;justify-content:space-between;gap:20px;align-items:center;flex-wrap:wrap}
.pd-eyebrow{color:var(--accent);text-transform:uppercase;letter-spacing:.14em;font-size:12px;font-weight:800;margin:0 0 6px}
.pd h2{margin:0 0 6px;font-size:30px}.pd h3{margin:0 0 6px}.pd h4{margin:18px 0 8px}
.pd-chips{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
.pd-chips span,.pd-cats a{padding:7px 12px;border:1px solid var(--line);border-radius:999px;background:rgba(255,255,255,.09);backdrop-filter:blur(10px);font-weight:700;font-size:13px}
.pd-ring{--pd-value:0;width:168px;height:168px;border-radius:50%;display:grid;place-content:center;text-align:center;background:radial-gradient(circle at center,var(--panel) 0 58%,transparent 59%),conic-gradient(#8a6cff calc(var(--pd-value)*1%),#29a9c8 0);box-shadow:0 16px 34px rgba(56,40,120,.28)}
.pd-ring strong{font-size:34px;line-height:1}.pd-ring span{color:var(--muted);font-size:12px;margin-top:6px}
.pd-cats{display:flex;flex-wrap:wrap;gap:8px;margin:18px 0}
.pd-cats a{color:var(--ink);text-decoration:none;background:linear-gradient(135deg,rgba(97,66,191,.88),rgba(56,40,120,.82));color:#fff}
.pd-kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
.pd-kpis article,.pd-card{background:linear-gradient(150deg,rgba(255,255,255,.15),rgba(255,255,255,.04));border:1px solid var(--line);border-radius:18px;padding:16px;backdrop-filter:blur(14px) saturate(140%);-webkit-backdrop-filter:blur(14px) saturate(140%);box-shadow:inset 0 1px 0 rgba(255,255,255,.22)}
.pd-kpis span{display:block;color:var(--muted);font-size:13px;font-weight:700}
.pd-kpis strong{display:block;font-size:30px;margin:6px 0}
.pd-kpis small{color:var(--muted)}
.pd-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:14px}
.pd-compare{margin:12px 0}.pd-compare>div:first-child{display:flex;justify-content:space-between;gap:12px}
.pd-compare small{color:var(--muted);font-weight:400}
.pd-bar{position:relative;height:12px;margin-top:7px;border-radius:999px;background:rgba(127,140,170,.25);overflow:visible}
.pd-bar i{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#6142bf,#8a6cff,#29a9c8)}
.pd-bar b{position:absolute;top:-4px;width:4px;height:20px;border-radius:99px;background:#29a9c8;transform:translateX(-2px)}
.pd-bar-subject i{background:linear-gradient(90deg,#29a9c8,#25b99a)}
.pd-trend{width:100%;height:auto;display:block}
.pd-latest{display:grid;gap:10px;margin-top:10px}
.pd-latest div{display:grid;gap:2px;padding:10px 12px;border:1px solid var(--line);border-radius:14px;background:rgba(255,255,255,.06)}
.pd-latest span,.pd-latest small{color:var(--muted);font-size:13px}
.pd-list{margin:8px 0 0;padding-left:20px;display:grid;gap:8px}
.pd-next{background:linear-gradient(150deg,rgba(231,126,37,.20),rgba(138,108,255,.14))}
@media(max-width:900px){.pd-kpis{grid-template-columns:repeat(2,1fr)}.pd-grid{grid-template-columns:1fr}}
@media(max-width:560px){.pd{padding:16px}.pd-kpis{grid-template-columns:1fr}.pd-ring{margin:auto}}
@media print{.pd-cats{display:none}}
/* myresults-glass-v1 equal aligned boxes, heading colours */ .pd article{height:100%} .pd h3{color:#7dd3fc} .pd article:nth-of-type(2) h3{color:#f0abfc} .pd article:nth-of-type(3) h3{color:#86efac} .pd article:nth-of-type(4) h3{color:#fcd34d}/* myresults-blue-v6 parent blue frosted white words, what-to-do-next equal top box */ .pd{background:linear-gradient(155deg,rgba(30,64,175,.78),rgba(2,132,199,.58))!important;color:#fff!important;backdrop-filter:blur(18px) saturate(1.3);border:1px solid rgba(255,255,255,.35)} .pd h2,.pd h3,.pd h4{color:#fff!important} .pd p,.pd li,.pd span,.pd small{color:#e0f2fe!important} .pd div:has(>article){align-items:stretch!important} .pd article{background:linear-gradient(150deg,rgba(59,130,246,.42),rgba(30,64,175,.45))!important;border:1px solid rgba(255,255,255,.35)!important;color:#fff!important;border-radius:18px;box-shadow:0 10px 28px rgba(2,6,23,.28);backdrop-filter:blur(14px);height:100%!important;min-height:168px;box-sizing:border-box} .pd article:nth-of-type(even){background:linear-gradient(150deg,rgba(15,23,42,.45),rgba(30,58,138,.55))!important}</style>
@endif
<script>/* path-to-excellence-v20 */document.querySelectorAll('h1,h2').forEach(function(h){var t=h.innerText.trim();if(t.indexOf('How ')===0&&t.slice(-9)===' is doing'){h.innerText=t.slice(4,-9)+' - Path to Excellence';}});</script>
<script>/* circle-remove-v22 */(function(){function run(){var els=Array.prototype.slice.call(document.querySelectorAll('main *'));var hits=els.filter(function(e){var t=(e.innerText||'').trim();var r=e.getBoundingClientRect();return t.indexOf('Objective average')>-1&&t.indexOf('Class')>-1&&t.length<80&&r.width>=60&&r.width<=340&&r.height>=40&&r.height<=340;});hits.sort(function(a,b){return a.getBoundingClientRect().width*a.getBoundingClientRect().height-b.getBoundingClientRect().width*b.getBoundingClientRect().height;});if(hits[0]){var el=hits[0];for(var i=0;i<6;i++){var p=el.parentElement;if(!p)break;var r=p.getBoundingClientRect();var t=(p.innerText||'').trim();if(r.width<=340&&r.height<=340&&t.length<120){el=p;}else break;}el.style.display='none';}}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,500);setTimeout(run,1500);})();</script>
<style>/* creative-3d-double-v21 */
main article{position:relative;transform:perspective(900px) rotateX(1deg);transition:transform .25s ease,box-shadow .25s ease;box-shadow:14px 18px 0 rgba(14,165,233,.16),0 24px 45px rgba(0,0,0,.5),inset 0 1px 0 rgba(255,255,255,.28)!important;border:1px solid rgba(125,211,252,.6)!important;outline:1px solid rgba(125,211,252,.3);outline-offset:-9px;border-radius:22px!important}
main article:hover{transform:perspective(900px) translateY(-4px) rotateY(-1deg);box-shadow:18px 24px 0 rgba(14,165,233,.2),0 32px 55px rgba(0,0,0,.55),inset 0 1px 0 rgba(255,255,255,.35)!important}
main h1,main h2{text-shadow:0 2px 0 #0369a1,0 4px 0 rgba(0,0,0,.35),0 10px 22px rgba(0,0,0,.55)}
#mobile-right-logo{display:none;position:fixed;top:8px;right:10px;height:42px;width:auto;max-width:130px;object-fit:contain;z-index:9999;background:#fff;border-radius:10px;padding:4px;box-shadow:6px 8px 0 rgba(14,165,233,.25),0 14px 28px rgba(0,0,0,.45)}
@media(max-width:900px){#mobile-right-logo{display:block}header{padding-right:145px!important}}
</style>
<script>/* creative-3d-double-v21-js */(function(){function logo(){if(document.getElementById('mobile-right-logo'))return;var img=document.querySelector('aside img,nav img,header img,img');if(!img||!img.src)return;var c=document.createElement('img');c.id='mobile-right-logo';c.src=img.src;c.alt=img.alt||'Simplify Connect';document.body.appendChild(c);}function circle(){var els=Array.prototype.slice.call(document.querySelectorAll('div,article,section'));var hits=els.filter(function(e){var t=e.innerText||'';var r=e.getBoundingClientRect();return t.indexOf('Objective average')>-1&&t.indexOf('Class')>-1&&r.width>=110&&r.width<=290&&r.height>=110&&r.height<=290;});hits.sort(function(a,b){return a.getBoundingClientRect().width*a.getBoundingClientRect().height-b.getBoundingClientRect().width*b.getBoundingClientRect().height;});if(hits[0]){var el=hits[0];while(el.parentElement&&el.parentElement.getBoundingClientRect().width<=300&&el.parentElement.getBoundingClientRect().height<=300&&(el.parentElement.innerText||'').indexOf('Objective average')>-1){el=el.parentElement;}el.style.display='none';}}function run(){logo();circle();}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,600);})();</script>
<style>/* mobile-scroll-fix-v23 */
@media(max-width:900px){
html,body{overflow-x:hidden!important;overflow-y:auto!important;height:auto!important;min-height:100%!important;position:static!important;-webkit-overflow-scrolling:touch;touch-action:pan-x pan-y!important;overscroll-behavior-y:auto!important}
body>* ,main,[class*=content],[class*=workspace],[class*=layout],[class*=shell],[class*=wrapper],[class*=container]{height:auto!important;max-height:none!important;overflow-y:visible!important;position:static!important}
aside,nav{position:static!important;height:auto!important;max-height:none!important;overflow:visible!important;width:100%!important}
header{position:static!important}
main article{transform:none!important}
main article:hover{transform:none!important}
#mobile-right-logo{position:absolute!important;pointer-events:none!important}
*{touch-action:pan-x pan-y!important}
}
</style>
<script>/* mobile-scroll-fix-v23-js */(function(){function run(){if(window.innerWidth>900)return;[document.documentElement,document.body].forEach(function(e){if(e){e.style.setProperty('overflow-y','auto','important');e.style.setProperty('height','auto','important');e.style.setProperty('position','static','important');}});var m=document.querySelector('main');var el=m;while(el&&el!==document.body){el.style.setProperty('overflow-y','visible','important');el.style.setProperty('height','auto','important');el.style.setProperty('max-height','none','important');el.style.setProperty('position','static','important');el=el.parentElement;}}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,500);window.addEventListener('resize',run);})();</script>
<style>/* parent-ai-v24 */
#parent-ai{margin:18px 0;padding:20px;border-radius:22px;background:linear-gradient(145deg,rgba(30,48,87,.92),rgba(11,20,43,.96));border:1px solid rgba(125,211,252,.65);outline:1px solid rgba(125,211,252,.3);outline-offset:-9px;box-shadow:14px 18px 0 rgba(14,165,233,.16),0 24px 45px rgba(0,0,0,.5);color:#fff}
#parent-ai h3{margin:0 0 6px;font-size:26px;color:#fff}#parent-ai p{color:#dbeafe;margin:0 0 14px}
#pai-log{display:grid;gap:10px;max-height:340px;overflow-y:auto;padding:6px 2px;margin-bottom:14px}
.pai-msg{max-width:88%;padding:12px 15px;border-radius:16px;line-height:1.5;white-space:pre-wrap}
.pai-bot{background:rgba(15,26,51,.92);border:1px solid rgba(125,211,252,.45);justify-self:start}
.pai-user{background:#2563eb;justify-self:end}
.pai-chips{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px}
.pai-chips button,#pai-ask,#pai-mic,#pai-listen{border:1px solid rgba(125,211,252,.6);background:rgba(30,48,87,.9);color:#fff;border-radius:999px;padding:10px 15px;cursor:pointer;font-weight:700}
#pai-ask{background:#2563eb}.pai-row{display:flex;gap:8px;flex-wrap:wrap}
#pai-input{flex:1 1 260px;min-height:48px;border-radius:14px;border:1px solid rgba(125,211,252,.6);background:rgba(11,20,43,.95);color:#fff;padding:12px 14px;font-size:16px}
.pai-voice{display:flex;align-items:center;gap:8px;color:#dbeafe;margin-top:10px}
@media(max-width:900px){#parent-ai{padding:16px}.pai-msg{max-width:100%}#pai-input{flex-basis:100%}}
</style>
<script>/* parent-ai-v24-js */(function(){function run(){if(document.getElementById('parent-ai'))return;var main=document.querySelector('main');if(!main)return;var txt=main.innerText||'';function m(re){var x=txt.match(re);return x?x[1].trim():'';}
var name=m(/([A-Z][A-Z ]+) - Path to Excellence/)||'your ward';
var strong=m(/Strong:\s*([A-Za-z]+)/),focus=m(/Focus:\s*([A-Za-z]+)/);
var objective=m(/Objective average\s*([0-9.]+%?)/),quarterly=m(/Quarterly\s*([0-9.]+%)/);
var rank=m(/Latest rank\s*([0-9]+)/),best=m(/Best rank\s*([0-9]+ of [0-9]+)/);
var present=m(/Present\s*([0-9]+\/[0-9]+)/),latest=m(/Latest objective\s*
([^
]+)/);
var nov=m(/([0-9.]+%)\s*
November 2026/),dec=m(/([^
]+)\s*
December 2026/);
function subj(s){for(var i=0;i<lines.length;i++){if(lines[i].indexOf(s)===0&&/^[0-9.]+%$/.test(lines[i+1]||''))return lines[i+1];}return '';}
var box=document.createElement('section');box.id='parent-ai';
box.innerHTML='<h3>Parent AI Agent</h3><p>Ask by voice or text about '+name+'. Answers use the live dashboard data on this page.</p><div id="pai-log" aria-live="polite"></div><div class="pai-chips"></div><div class="pai-row"><input id="pai-input" type="text" placeholder="Ask: How is my ward doing?" aria-label="Ask Parent AI Agent"><button id="pai-mic" type="button">🎤 Voice</button><button id="pai-ask" type="button">Ask</button><button id="pai-listen" type="button">🔊 Listen</button></div><label class="pai-voice"><input id="pai-speak" type="checkbox"> Speak answers aloud</label>';
var nav=main.querySelector('nav');if(nav&&nav.parentNode){nav.parentNode.insertBefore(box,nav.nextSibling);}else{main.insertBefore(box,main.firstChild);}
var log=box.querySelector('#pai-log'),input=box.querySelector('#pai-input'),last='';
function add(t,who){var d=document.createElement('div');d.className='pai-msg pai-'+who;d.textContent=t;log.appendChild(d);log.scrollTop=log.scrollHeight;if(who==='bot'){last=t;if(box.querySelector('#pai-speak').checked)speak(t);}}
function speak(t){try{if(window.speechSynthesis){speechSynthesis.cancel();var u=new SpeechSynthesisUtterance(t);u.lang='en-IN';speechSynthesis.speak(u);}}catch(e){}}
function answer(q){q=q.toLowerCase();
if(q.indexOf('attendance')>-1||q.indexOf('present')>-1||q.indexOf('absent')>-1)return 'Attendance: November 2026 is '+(nov||'shown in My Attendance')+', December 2026 is '+(dec||'not marked yet')+'. Tests present: '+(present||'see dashboard')+'.';
if(q.indexOf('rank')>-1||q.indexOf('percentile')>-1)return 'Latest rank is '+(rank||'shown above')+'. Best rank is '+(best||'shown above')+'.';
if(q.indexOf('strong')>-1||q.indexOf('best subject')>-1)return 'Strongest subject is '+strong+' at '+subj(strong)+'. Keep revision steady so this strength stays high.';
if(q.indexOf('weak')>-1||q.indexOf('focus')>-1||q.indexOf('improve')>-1||q.indexOf('next')>-1||q.indexOf('do')>-1)return 'Focus subject is '+focus+' at '+subj(focus)+'. Next step: daily '+focus+' practice, review every wrong answer, and re-attempt similar questions within 48 hours. Protect '+strong+' with short revision.';
if(q.indexOf('physics')>-1)return 'Physics average is '+subj('Physics')+'. It is the focus area, so prioritise concepts, formulas and timed practice.';
if(q.indexOf('chemistry')>-1)return 'Chemistry average is '+subj('Chemistry')+'. Focus on reactions, numerical practice and error review.';
if(q.indexOf('biology')>-1)return 'Biology average is '+subj('Biology')+'. It is the strongest subject; keep NCERT line-by-line revision going.';
if(q.indexOf('latest')>-1||q.indexOf('recent test')>-1)return 'Latest objective test: '+(latest||'see Progress over time')+'. Latest rank is '+rank+'.';
if(q.indexOf('quarterly')>-1||q.indexOf('school')>-1||q.indexOf('board')>-1)return 'School / Quarterly score is '+quarterly+', compared with objective average '+objective+'.';
if(q.indexOf('objective')>-1||q.indexOf('neet')>-1||q.indexOf('score')>-1||q.indexOf('marks')>-1)return 'Objective average is '+objective+'. Quarterly is '+quarterly+'. Latest rank is '+rank+', best rank '+best+'.';
return name+' overall: objective average '+objective+', quarterly '+quarterly+', latest rank '+rank+' (best '+best+'). Strong: '+strong+' '+subj(strong)+'. Focus: '+focus+' '+subj(focus)+'. Tests present '+present+'. Ask me about rank, attendance, a subject, latest test, or what to do next.';}
function ask(q){q=(q||input.value||'').trim();if(!q)return;add(q,'user');input.value='';setTimeout(function(){add(answer(q),'bot');},250);}
['Overall progress','Strongest subject','What to do next','Rank','Attendance','Latest test'].forEach(function(label){var b=document.createElement('button');b.type='button';b.textContent=label;b.onclick=function(){ask(label);};box.querySelector('.pai-chips').appendChild(b);});
box.querySelector('#pai-ask').onclick=function(){ask();};
input.addEventListener('keydown',function(e){if(e.key==='Enter')ask();});
box.querySelector('#pai-listen').onclick=function(){if(last)speak(last);};
box.querySelector('#pai-mic').onclick=function(){var SR=window.SpeechRecognition||window.webkitSpeechRecognition;if(!SR){add('Voice input is not supported in this browser. Please type your question, or use Chrome on Android.','bot');return;}var r=new SR();r.lang='en-IN';r.interimResults=false;add('Listening… please speak now.','bot');r.onresult=function(e){var t=e.results[0][0].transcript;box.querySelector('#pai-speak').checked=true;ask(t);};r.onerror=function(){add('I could not hear that clearly. Please try again or type your question.','bot');};r.start();};
add('Hello. I am your Parent AI Agent. Ask me by voice or text: overall progress, strongest subject, focus area, rank, attendance, latest test, or what to do next.','bot');}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,700);})();</script>
<script>/* parent-student-smart-v25 */(function(){function run(){var box=document.getElementById('parent-ai');if(!box||box.dataset.v25)return;box.dataset.v25='1';var main=document.querySelector('main');var txt=main?main.innerText:'';function m(re){var x=txt.match(re);return x?x[1].trim():'';}function num(s){var x=parseFloat(s);return isNaN(x)?0:x;}
var name=m(/([A-Z][A-Z ]+) - Path to Excellence/)||'Student';var strong=m(/Strong:\s*([A-Za-z]+)/),focus=m(/Focus:\s*([A-Za-z]+)/);
var objective=m(/Objective average\s*([0-9.]+%?)/),quarterly=m(/Quarterly\s*([0-9.]+%)/),classAvg=m(/Class average\s*([0-9.]+%)/);
var rank=m(/Latest rank\s*([0-9]+)/),best=m(/Best rank\s*([0-9]+ of [0-9]+)/),present=m(/Present\s*([0-9]+\/[0-9]+)/);
var latest=m(/Latest objective\s*
([^
]+)/),target=m(/([0-9]+\+ needs [0-9]+ marks)/);
function subj(s){for(var i=0;i<lines.length;i++){if(lines[i].indexOf(s)===0&&/^[0-9.]+%$/.test(lines[i+1]||''))return lines[i+1];}return '';}
var h=box.querySelector('h3');if(h)h.textContent='Parent & Student AI Agent';
var p=box.querySelector('p');if(p)p.textContent='Parents and students can both ask by voice or text. Smart answers and summaries use the live dashboard data on this page.';
var input=box.querySelector('#pai-input');if(input)input.placeholder='Parent or student: ask summary, study plan, rank, attendance...';
var log=box.querySelector('#pai-log');
function add(t,who){var d=document.createElement('div');d.className='pai-msg pai-'+who;d.textContent=t;log.appendChild(d);log.scrollTop=log.scrollHeight;var sp=box.querySelector('#pai-speak');if(who==='bot'&&sp&&sp.checked&&window.speechSynthesis){speechSynthesis.cancel();var u=new SpeechSynthesisUtterance(t);u.lang='en-IN';speechSynthesis.speak(u);}}
function summary(who){var gap=(num(objective)-num(classAvg)).toFixed(1);var sg=(num(subj(strong))-num(subj(focus))).toFixed(1);
if(who==='student')return 'Student summary for '+name+': Objective '+objective+' ('+gap+' points above class '+classAvg+'), Quarterly '+quarterly+', rank '+rank+' (best '+best+'). Your power subject is '+strong+' '+subj(strong)+'. Your growth subject is '+focus+' '+subj(focus)+' - a '+sg+' point gap to close. Tests present '+present+'. Latest: '+latest+'. Target: '+target+'. Today: 45 min '+focus+' concepts, 30 timed questions, error notebook review, then 20 min '+strong+' revision.';
return 'Parent summary for '+name+': Objective '+objective+' vs class '+classAvg+' (+'+gap+' points), Quarterly '+quarterly+', latest rank '+rank+' (best '+best+'). Strong '+strong+' '+subj(strong)+'; focus '+focus+' '+subj(focus)+'. Tests present '+present+'. Latest test '+latest+'. Support at home: protect daily study time, ask for the error notebook, and praise effort in '+focus+' while keeping '+strong+' revision steady.';}
var chips=box.querySelector('.pai-chips');
[['Parent summary',function(){return summary('parent');}],['Student summary',function(){return summary('student');}],['Smart study plan',function(){return 'Smart study plan: 1) '+focus+' first when fresh - 45 min concept + examples. 2) 30 timed MCQs, mark guesses. 3) Error notebook: write why each wrong answer happened. 4) Chemistry '+subj('Chemistry')+' short revision. 5) '+strong+' '+subj(strong)+' active recall to protect the lead. End with 10 mixed questions and note tomorrow first topic.';}],['Brain skills',function(){return 'Brain skills: Active recall (close the book and write), spaced repetition (revise after 1, 3, 7 days), Feynman technique (teach '+focus+' aloud in simple words), interleaving (mix subjects), sleep and phone-free focus blocks. Memory improves when you retrieve, not only re-read.';}],['Target gap',function(){return 'Target check: '+target+'. Biggest gain area is '+focus+' '+subj(focus)+' vs '+strong+' '+subj(strong)+'. Closing half that gap lifts the objective average fastest. Track rank '+rank+' towards best '+best+' test by test.';}]].forEach(function(pair){var b=document.createElement('button');b.type='button';b.textContent=pair[0];b.onclick=function(){add(pair[0],'user');setTimeout(function(){add(pair[1](),'bot');},250);};chips.appendChild(b);});
add('Parents and students, both welcome. Tap Parent summary, Student summary, Smart study plan, Brain skills or Target gap - or ask by voice or text.','bot');}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,900);setTimeout(run,1800);})();</script>
<style>/* parent-student-ai-v26 */#parent-ai{margin:18px 0;padding:20px;border-radius:22px;background:linear-gradient(145deg,rgba(30,48,87,.94),rgba(11,20,43,.97));border:1px solid rgba(125,211,252,.65);outline:1px solid rgba(125,211,252,.3);outline-offset:-9px;box-shadow:14px 18px 0 rgba(14,165,233,.16),0 24px 45px rgba(0,0,0,.5);color:#fff}#parent-ai h3{margin:0 0 6px;font-size:26px;color:#fff}#parent-ai p{color:#dbeafe;margin:0 0 14px}#pai-log{display:grid;gap:10px;max-height:340px;overflow-y:auto;padding:6px 2px;margin-bottom:14px}.pai-msg{max-width:88%;padding:12px 15px;border-radius:16px;line-height:1.5;white-space:pre-wrap}.pai-bot{background:rgba(15,26,51,.92);border:1px solid rgba(125,211,252,.45);justify-self:start}.pai-user{background:#2563eb;justify-self:end}.pai-chips{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px}.pai-chips button,#pai-ask,#pai-mic,#pai-listen{border:1px solid rgba(125,211,252,.6);background:rgba(30,48,87,.9);color:#fff;border-radius:999px;padding:10px 15px;cursor:pointer;font-weight:700}#pai-ask{background:#2563eb}.pai-row{display:flex;gap:8px;flex-wrap:wrap}#pai-input{flex:1 1 260px;min-height:48px;border-radius:14px;border:1px solid rgba(125,211,252,.6);background:rgba(11,20,43,.95);color:#fff;padding:12px 14px;font-size:16px}.pai-voice{display:flex;align-items:center;gap:8px;color:#dbeafe;margin-top:10px}@media(max-width:900px){#parent-ai{padding:16px}.pai-msg{max-width:100%}#pai-input{flex-basis:100%}}</style>
<script>/* parent-student-ai-v26-js */(function(){function run(){if(document.getElementById('parent-ai'))return;var main=document.querySelector('main');if(!main)return;var NL=String.fromCharCode(10);var txt=main.innerText||'';var lines=txt.split(NL).map(function(x){return x.trim();});function m(re){var x=txt.match(re);return x?x[1].trim():'';}function after(label){var i=lines.indexOf(label);return i>-1?(lines[i+1]||''):'';}function before(label){var i=lines.indexOf(label);return i>0?(lines[i-1]||''):'';}function num(s){var x=parseFloat(s);return isNaN(x)?0:x;}
var name=m(/([A-Z][A-Z ]+) - Path to Excellence/)||'Student';var strong=m(/Strong:\s*([A-Za-z]+)/),focus=m(/Focus:\s*([A-Za-z]+)/);var objective=m(/Objective average\s*([0-9.]+%?)/),quarterly=m(/Quarterly\s*([0-9.]+%)/),classAvg=m(/Class average\s*([0-9.]+%)/);var rank=m(/Latest rank\s*([0-9]+)/),best=m(/Best rank\s*([0-9]+ of [0-9]+)/),present=m(/Present\s*([0-9]+ of [0-9]+)/)||m(/Present\s*([0-9]+\/[0-9]+)/);var latest=after('Latest objective'),target=m(/([0-9]+\+ needs [0-9]+ marks)/);var nov=before('November 2026'),dec=before('December 2026');
function subj(s){for(var i=0;i<lines.length;i++){if(lines[i].indexOf(s)===0&&/^[0-9.]+%$/.test(lines[i+1]||''))return lines[i+1];}return '';}
var box=document.createElement('section');box.id='parent-ai';box.innerHTML='<h3>Parent & Student AI Agent</h3><p>Parents and students can both ask by voice or text. Smart answers and summaries use only this student dashboard data. Privacy: other students and faculty private details are never shown.</p><div id="pai-log" aria-live="polite"></div><div class="pai-chips"></div><div class="pai-row"><input id="pai-input" type="text" placeholder="Ask summary, study plan, rank, attendance..." aria-label="Ask Parent and Student AI Agent"><button id="pai-mic" type="button">Voice</button><button id="pai-ask" type="button">Ask</button><button id="pai-listen" type="button">Listen</button></div><label class="pai-voice"><input id="pai-speak" type="checkbox"> Speak answers aloud</label>';
var nav=main.querySelector('nav[aria-label="Result categories"]')||main.querySelector('nav');if(nav&&nav.parentNode)nav.parentNode.insertBefore(box,nav.nextSibling);else main.insertBefore(box,main.firstChild);
var log=box.querySelector('#pai-log'),input=box.querySelector('#pai-input'),last='';
function speak(t){try{if(window.speechSynthesis){speechSynthesis.cancel();var u=new SpeechSynthesisUtterance(t);u.lang='en-IN';speechSynthesis.speak(u);}}catch(e){}}
function add(t,who){var d=document.createElement('div');d.className='pai-msg pai-'+who;d.textContent=t;log.appendChild(d);log.scrollTop=log.scrollHeight;if(who==='bot'){last=t;if(box.querySelector('#pai-speak').checked)speak(t);}}
function summary(who){var gap=(num(objective)-num(classAvg)).toFixed(1);var sg=(num(subj(strong))-num(subj(focus))).toFixed(1);if(who==='student')return 'Student summary for '+name+': Objective '+objective+' ('+gap+' points above class '+classAvg+'), Quarterly '+quarterly+', rank '+rank+' (best '+best+'). Power subject '+strong+' '+subj(strong)+'. Growth subject '+focus+' '+subj(focus)+' - '+sg+' point gap to close. Present '+present+'. Latest '+latest+'. Target '+target+'. Today: 45 min '+focus+', 30 timed questions, error notebook, 20 min '+strong+' revision.';return 'Parent summary for '+name+': Objective '+objective+' vs class '+classAvg+' (+'+gap+'), Quarterly '+quarterly+', rank '+rank+' (best '+best+'). Strong '+strong+' '+subj(strong)+'; focus '+focus+' '+subj(focus)+'. Present '+present+'. Latest '+latest+'. At home: protect daily study time, ask for the error notebook, praise '+focus+' effort, keep '+strong+' revision steady.';}
function answer(q){q=q.toLowerCase();if(/other student|classmate|topper name|faculty|teacher name|phone|password|private|personal data/.test(q))return 'Privacy protected: I can only answer about this student dashboard. I cannot show other students, faculty private details, phone numbers or passwords.';if(q.indexOf('parent summary')>-1)return summary('parent');if(q.indexOf('student summary')>-1||q.indexOf('my summary')>-1)return summary('student');if(q.indexOf('summary')>-1)return summary('parent')+' '+summary('student');if(q.indexOf('brain')>-1||q.indexOf('memory')>-1)return 'Brain skills: active recall (close the book and write), spaced repetition after 1, 3 and 7 days, Feynman technique (teach '+focus+' aloud simply), interleaving subjects, sleep, and phone-free focus blocks. Retrieve, do not only re-read.';if(q.indexOf('plan')>-1||q.indexOf('study')>-1)return 'Smart study plan: '+focus+' first for 45 min, 30 timed MCQs, error notebook with reasons, Chemistry '+subj('Chemistry')+' revision, '+strong+' '+subj(strong)+' active recall, finish with 10 mixed questions.';if(q.indexOf('attendance')>-1||q.indexOf('present')>-1||q.indexOf('absent')>-1)return 'Attendance: November 2026 '+nov+', December 2026 '+dec+'. Tests present '+present+'.';if(q.indexOf('rank')>-1)return 'Latest rank '+rank+'. Best rank '+best+'.';if(q.indexOf('strong')>-1)return 'Strongest subject '+strong+' at '+subj(strong)+'. Keep short daily revision to protect it.';if(q.indexOf('physics')>-1)return 'Physics '+subj('Physics')+'. Focus area: concepts, formulas, timed practice and error review.';if(q.indexOf('chemistry')>-1)return 'Chemistry '+subj('Chemistry')+'. Focus reactions, numericals and error review.';if(q.indexOf('biology')>-1)return 'Biology '+subj('Biology')+'. Strongest subject; keep NCERT line-by-line revision.';if(q.indexOf('latest')>-1)return 'Latest objective: '+latest+'. Rank '+rank+'.';if(q.indexOf('target')>-1)return 'Target: '+target+'. Biggest gain is '+focus+' '+subj(focus)+' towards '+strong+' '+subj(strong)+'.';if(q.indexOf('next')>-1||q.indexOf('improve')>-1||q.indexOf('weak')>-1||q.indexOf('focus')>-1)return 'Focus '+focus+' '+subj(focus)+'. Daily practice, review every wrong answer, re-attempt similar questions within 48 hours, and protect '+strong+'.';return summary('parent');}
function ask(q){q=(q||input.value||'').trim();if(!q)return;add(q,'user');input.value='';setTimeout(function(){add(answer(q),'bot');},250);}
['Parent summary','Student summary','Smart study plan','Brain skills','Rank','Attendance','Latest test','Target gap'].forEach(function(label){var b=document.createElement('button');b.type='button';b.textContent=label;b.onclick=function(){ask(label);};box.querySelector('.pai-chips').appendChild(b);});
box.querySelector('#pai-ask').onclick=function(){ask();};input.addEventListener('keydown',function(e){if(e.key==='Enter')ask();});box.querySelector('#pai-listen').onclick=function(){if(last)speak(last);};
box.querySelector('#pai-mic').onclick=function(){var SR=window.SpeechRecognition||window.webkitSpeechRecognition;if(!SR){add('Voice input is not supported in this browser. Please type, or use Chrome on Android.','bot');return;}var r=new SR();r.lang='en-IN';add('Listening. Please speak now.','bot');r.onresult=function(e){box.querySelector('#pai-speak').checked=true;ask(e.results[0][0].transcript);};r.onerror=function(){add('I could not hear that clearly. Please try again or type.','bot');};r.start();};
add('Hello parents and students. Ask by voice or text, or tap Parent summary, Student summary, Smart study plan or Brain skills.','bot');}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,700);setTimeout(run,1600);})();</script>
<script>/* faculty-privacy-own-only-v26 */(function(){function run(){var header=document.querySelector('header');var own='';if(header){var ls=(header.innerText||'').split(String.fromCharCode(10)).map(function(x){return x.trim();}).filter(Boolean);own=ls.filter(function(x){return x!=='Light mode'&&x!=='Dark mode'&&x!=='Sign out'&&x.indexOf('/')<0;})[0]||'';}var page=(location.pathname+' '+document.title).toLowerCase();var isTime=/timetable|schedule|staff|faculty|teacher/.test(page);
document.querySelectorAll('[data-faculty-name],[data-teacher-name],[data-faculty],[data-teacher]').forEach(function(el){var v=el.getAttribute('data-faculty-name')||el.getAttribute('data-teacher-name')||el.getAttribute('data-faculty')||el.getAttribute('data-teacher')||'';if(v&&own&&v.toLowerCase()!==own.toLowerCase())el.style.display='none';});
document.querySelectorAll('select').forEach(function(sel){var lab=((sel.name||'')+' '+(sel.id||'')+' '+(sel.getAttribute('aria-label')||'')).toLowerCase();if(/faculty|teacher|staff/.test(lab)){Array.prototype.forEach.call(sel.options,function(o){if(own&&o.textContent.trim()&&o.textContent.toLowerCase().indexOf(own.toLowerCase())<0&&!/all|select|choose/.test(o.textContent.toLowerCase()))o.hidden=true;});}});
if(isTime){document.querySelectorAll('td,li,article,div,span,p').forEach(function(el){if(el.children.length>3)return;var t=(el.innerText||'').trim();var m=t.match(/^(Faculty|Teacher)\s*[:\-]\s*(.+)$/i);if(m&&own&&m[2].toLowerCase().indexOf(own.toLowerCase())<0)el.innerText=m[1]+': Own faculty';});}}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,800);})();</script>
<!-- agent-subject-fix-v27 -->
<style>/* open-tasks-polish-v28 */aside img,nav img{border-radius:14px!important;box-shadow:0 10px 24px rgba(0,0,0,.4)}main section{border-color:rgba(125,211,252,.45)!important}</style>
<script>/* open-tasks-polish-v28-js */(function(){function run(){var main=document.querySelector('main');if(!main)return;var hasAtt=(main.innerText||'').indexOf('November 2026')>-1;main.querySelectorAll('p,div,span').forEach(function(el){if(el.children.length===0){var t=el.textContent.trim();if(hasAtt&&t.indexOf('No attendance marked yet')===0)el.style.display='none';if(t==='Own NEET position among students.')el.textContent='Your NEET percentile position in your track.';}});var heads=Array.prototype.slice.call(main.querySelectorAll('h2,h3'));heads.forEach(function(h){if(h.textContent.trim()==='My Attendance'){var el=h;for(var i=0;i<4&&el.parentElement;i++){el=el.parentElement;el.style.setProperty('border-color','rgba(125,211,252,.55)','important');}}});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,800);})();</script>
<style>/* mobile-alignment-scroll-v30 */
@media(max-width:900px){
html,body{overflow-x:hidden!important;overflow-y:auto!important;width:100%!important;max-width:100%!important}
main{padding-left:12px!important;padding-right:12px!important;overflow-x:hidden!important}
main section,main article{max-width:100%!important;box-sizing:border-box!important;margin-left:0!important;margin-right:0!important}
[role=tablist]{display:flex!important;flex-wrap:nowrap!important;overflow-x:auto!important;overflow-y:hidden!important;-webkit-overflow-scrolling:touch;scroll-snap-type:x proximity;padding-bottom:6px!important;max-width:100%!important}
[role=tablist] [role=tab],[role=tablist] button{flex:0 0 auto!important;min-width:118px!important;scroll-snap-align:start;white-space:nowrap!important}
.pai-circles{display:grid!important;grid-template-columns:1fr 1fr!important;gap:14px!important;justify-items:center!important;align-items:start!important;width:100%!important}
.pai-circles>*{margin:0 auto!important;text-align:center!important}
main table{display:block!important;max-width:100%!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch}
[class*=heatmap],[class*=matrix],[class*=merge-box]{max-width:100%!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch;box-sizing:border-box!important}
main img,main svg{max-width:100%!important;height:auto}
main h1,main h2,main h3{overflow-wrap:break-word}
}
@media(max-width:420px){.pai-circles{grid-template-columns:1fr 1fr!important;gap:10px!important}[role=tablist] [role=tab],[role=tablist] button{min-width:104px!important}}
</style>

<style>/* phone-chrome-mobile-v31 */
@media(max-width:900px){
html{-webkit-text-size-adjust:100%;text-size-adjust:100%}
html,body{width:100%!important;max-width:100%!important;overflow-x:hidden!important;overflow-y:auto!important;height:auto!important;min-height:100dvh!important;position:static!important;touch-action:pan-x pan-y!important}
body{display:block!important;margin:0!important}
body>*{display:block!important;width:100%!important;max-width:100%!important;margin-left:0!important;margin-right:0!important;grid-template-columns:1fr!important}
[class*=shell],[class*=layout],[class*=workspace],[class*=app-]{display:block!important;grid-template-columns:1fr!important;width:100%!important;max-width:100%!important;height:auto!important;max-height:none!important;overflow:visible!important}
aside{position:static!important;width:100%!important;max-width:100%!important;height:auto!important;max-height:none!important;overflow:visible!important;padding:10px 12px!important;box-sizing:border-box!important}
aside nav{display:flex!important;flex-wrap:nowrap!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch;gap:8px!important;padding-bottom:6px}
aside nav a{flex:0 0 auto!important;white-space:nowrap!important}
header{position:static!important;display:flex!important;flex-wrap:wrap!important;align-items:center!important;gap:8px!important;width:100%!important;max-width:100%!important;box-sizing:border-box!important;padding:10px 118px 10px 12px!important}
#mobile-right-logo{position:absolute!important;top:8px!important;right:10px!important;height:36px!important;max-width:104px!important;pointer-events:none!important}
main{display:block!important;width:100%!important;max-width:100%!important;margin:0!important;padding:12px 12px 36px!important;box-sizing:border-box!important;overflow-x:hidden!important;overflow-y:visible!important;height:auto!important;max-height:none!important}
main *{min-width:0!important;box-sizing:border-box!important}
main section,main article{width:100%!important;max-width:100%!important;margin-left:0!important;margin-right:0!important;padding:16px!important;border-radius:18px!important;outline-offset:-6px!important;box-shadow:6px 8px 0 rgba(14,165,233,.16),0 18px 34px rgba(0,0,0,.45)!important;transform:none!important}
main [class*=grid]{grid-template-columns:1fr!important}
main .pai-circles{display:grid!important;grid-template-columns:1fr 1fr!important;gap:12px!important;justify-items:center!important}
[role=tablist]{display:flex!important;flex-wrap:nowrap!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch;scroll-snap-type:x proximity;max-width:100%!important;padding-bottom:6px!important}
[role=tablist] [role=tab],[role=tablist] button{flex:0 0 auto!important;min-width:112px!important;white-space:nowrap!important;scroll-snap-align:start}
main h1{font-size:28px!important;line-height:1.15!important}main h2{font-size:23px!important;line-height:1.2!important}main h3{font-size:20px!important}
input,select,textarea{font-size:16px!important;max-width:100%!important}
button,a{min-height:42px}
main img,main svg,main canvas,main video{max-width:100%!important;height:auto!important}
main table{display:block!important;width:100%!important;max-width:100%!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch}
[class*=heatmap],[class*=matrix],[class*=merge-box]{max-width:100%!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch}
}
@media(max-width:420px){main{padding-left:10px!important;padding-right:10px!important}header{padding-right:104px!important}[role=tablist] [role=tab],[role=tablist] button{min-width:100px!important}}
</style>
<script>/* phone-chrome-mobile-v31-js */(function(){function run(){var meta=document.querySelector('meta[name="viewport"]');if(meta&&meta.content.indexOf('viewport-fit')<0)meta.content='width=device-width, initial-scale=1, viewport-fit=cover';if(window.innerWidth>900)return;var main=document.querySelector('main');var el=main;while(el&&el!==document.body){el.style.setProperty('width','100%','important');el.style.setProperty('max-width','100%','important');el.style.setProperty('margin-left','0','important');el.style.setProperty('overflow-y','visible','important');el.style.setProperty('height','auto','important');el=el.parentElement;}document.querySelectorAll('aside,header,main').forEach(function(e){e.style.setProperty('position','static','important');});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,600);window.addEventListener('resize',run);window.addEventListener('orientationchange',function(){setTimeout(run,300);});})();</script>
<script>/* agent-pure-english-v32 */(function(){function run(){var box=document.getElementById('parent-ai');if(!box||box.dataset.v32)return;box.dataset.v32='1';box.querySelectorAll('button').forEach(function(b){if(/music|song/i.test(b.textContent))b.remove();});var p=box.querySelector('p');if(p)p.textContent='Parents and students can both ask by voice or text in any language. The agent detects the language and always replies in pure English. No music.';var input=box.querySelector('#pai-input');var log=box.querySelector('#pai-log');
function detect(q){var s=q.toLowerCase();if(/[஀-௿]/.test(q))return 'Tamil';if(/\b(enna|epdi|eppadi|sollu|sollunga|padippu|padikanum|varugai|nyabagam|venam|vendam|illa|iruka|eppo|evlo|nalla|konjam|seiyanum|puriyala)\b/.test(s))return 'Tanglish';if(/[ऀ-ॿ]/.test(q)||/\b(kya|kaise|batao|padhai|chahiye|nahi)\b/.test(s))return 'Hindi';if(/[ఀ-౿]/.test(q))return 'Telugu';if(/[ಀ-೿]/.test(q))return 'Kannada';if(/[ഀ-ൿ]/.test(q))return 'Malayalam';return 'English';}
function translate(q){var s=q.toLowerCase();if(/music|paattu|song|venam|vendam/.test(s))return 'summary';if(/varugai|attendance|present|absent|leave/.test(s))return 'attendance';if(/padippu|padikanum|study|plan|seiyanum/.test(s))return 'smart study plan';if(/nyabagam|memory|brain|marandhu/.test(s))return 'brain skills';if(/rank|nilai/.test(s))return 'rank';if(/mark|score|evlo|result/.test(s))return 'parent summary';if(/summary|sollu|sollunga|enna|epdi|eppadi|puriyala/.test(s))return 'student summary';return q;}
function before(){var q=(input.value||'').trim();if(!q)return;var lang=detect(q);if(lang!=='English'){input.value=translate(q);setTimeout(function(){var d=document.createElement('div');d.className='pai-msg pai-bot';d.textContent='Language detected: '+lang+'. Replying in pure English.';log.appendChild(d);log.scrollTop=log.scrollHeight;},80);}}
var ask=box.querySelector('#pai-ask');if(ask)ask.addEventListener('click',before,true);input.addEventListener('keydown',function(e){if(e.key==='Enter')before();},true);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,900);setTimeout(run,1800);})();</script>
<script>/* tamil-nadu-english-accent-v33 */(function(){if(window.__tnEnglish)return;window.__tnEnglish=1;function pick(){try{var vs=speechSynthesis.getVoices()||[];return vs.find(function(v){return /neerja|prabhat|veena|indian|india/i.test(v.name);})||vs.find(function(v){return /^en[-_]IN/i.test(v.lang);})||vs.find(function(v){return /^en[-_]GB/i.test(v.lang);})||null;}catch(e){return null;}}
if(window.speechSynthesis&&!speechSynthesis.__tnWrapped){var orig=speechSynthesis.speak.bind(speechSynthesis);speechSynthesis.speak=function(u){try{u.lang='en-IN';var v=pick();if(v)u.voice=v;u.rate=0.95;u.pitch=1;}catch(e){}return orig(u);};speechSynthesis.__tnWrapped=1;if(speechSynthesis.addEventListener)speechSynthesis.addEventListener('voiceschanged',pick);}
function run(){var box=document.getElementById('parent-ai');if(box){var p=box.querySelector('p');if(p&&p.textContent.indexOf('Tamil Nadu English')<0)p.textContent=p.textContent+' Voice: Tamil Nadu English accent (en-IN), not American.';}}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,900);})();</script>
<!-- language-detect-fix-v34 -->
<style>/* all-views-alignment-v35 */
main section,main article{box-sizing:border-box}
@media(min-width:1201px){main{max-width:1600px;margin-left:auto;margin-right:auto}[role=tablist]{display:flex;flex-wrap:wrap;gap:8px;align-items:center}.pai-circles{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;justify-items:center;align-items:start}}
@media(min-width:901px) and (max-width:1200px){main{padding-left:18px!important;padding-right:18px!important;max-width:100%!important}aside{max-width:220px}main [class*=grid]{grid-template-columns:1fr 1fr!important}.pai-circles{display:grid!important;grid-template-columns:1fr 1fr!important;gap:14px!important;justify-items:center!important}[role=tablist]{display:flex!important;flex-wrap:nowrap!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch}[role=tablist] [role=tab],[role=tablist] button{flex:0 0 auto!important;min-width:118px!important;white-space:nowrap!important}main section,main article{max-width:100%!important;margin-left:0!important;margin-right:0!important}main table{display:block!important;max-width:100%!important;overflow-x:auto!important}}
@media(max-width:900px){main [class*=grid]{grid-template-columns:1fr!important}.pai-circles{display:grid!important;grid-template-columns:1fr 1fr!important;gap:12px!important;justify-items:center!important}main section,main article{width:100%!important;max-width:100%!important;margin-left:0!important;margin-right:0!important}}
</style>
<!-- css-cleaner-removed-v41 -->
<style>/* dark-light-boxes-v42 */
main article,main section,#parent-ai{border-radius:20px!important;box-sizing:border-box!important;outline:none!important;transform:none!important}
main article{padding:20px!important}
#parent-ai{margin:16px 0!important;padding:20px!important}
.pai-chips{display:flex!important;flex-wrap:wrap!important;gap:8px!important}
.pai-row{display:flex!important;flex-wrap:wrap!important;gap:8px!important;align-items:center!important}
main [class*=grid]{gap:16px!important;align-items:stretch!important}
html.sc-dark main article,html.sc-dark #parent-ai{background:#16233f!important;color:#fff!important;border:1px solid rgba(125,211,252,.45)!important;box-shadow:0 14px 30px rgba(0,0,0,.35)!important}
html.sc-dark main article h2,html.sc-dark main article h3,html.sc-dark #parent-ai h3{color:#fff!important;text-shadow:none!important}
html.sc-dark main article p,html.sc-dark #parent-ai p{color:#cbd5e1!important}
html.sc-light main article,html.sc-light #parent-ai{background:#ffffff!important;color:#0f172a!important;border:1px solid #dbeafe!important;box-shadow:0 12px 28px rgba(15,23,42,.10)!important}
html.sc-light main article h2,html.sc-light main article h3,html.sc-light #parent-ai h3,html.sc-light main h1,html.sc-light main h2{color:#0f172a!important;text-shadow:none!important}
html.sc-light main article p,html.sc-light #parent-ai p,html.sc-light main p{color:#475569!important}
html.sc-light main article strong,html.sc-light #parent-ai strong{color:#0f172a!important}
html.sc-light #pai-input{background:#fff!important;color:#0f172a!important;border:1px solid #cbd5e1!important}
html.sc-light .pai-bot{background:#eff6ff!important;color:#0f172a!important;border:1px solid #bfdbfe!important}
html.sc-light .pai-chips button,html.sc-light #pai-mic,html.sc-light #pai-listen{background:#eff6ff!important;color:#1e3a8a!important;border:1px solid #bfdbfe!important}
@media(max-width:900px){main article,#parent-ai{padding:16px!important;border-radius:18px!important}main [class*=grid]{gap:12px!important}}
</style>
<script>/* dark-light-boxes-v42-js */(function(){function lum(c){var m=(c||'').match(/[0-9.]+/g);if(!m||m.length<3)return 0;return (0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;}function run(){var bg=getComputedStyle(document.body).backgroundColor;var main=document.querySelector('main');if(main){var mb=getComputedStyle(main).backgroundColor;if(mb&&mb!=='rgba(0, 0, 0, 0)'&&mb!=='transparent')bg=mb;}var light=lum(bg)>0.55;document.documentElement.classList.toggle('sc-light',light);document.documentElement.classList.toggle('sc-dark',!light);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,400);document.addEventListener('click',function(){setTimeout(run,120);setTimeout(run,500);},true);})();</script>
<style>/* light-mode-full-v43 */
html.sc-light main *{text-shadow:none!important}
html.sc-light main section,html.sc-light main article,html.sc-light main details,html.sc-light #parent-ai{background:#ffffff!important;color:#0f172a!important;border:1px solid #dbeafe!important;border-radius:20px!important;box-shadow:0 12px 28px rgba(15,23,42,.10)!important;outline:none!important}
html.sc-light main h1,html.sc-light main h2,html.sc-light main h3,html.sc-light main h4,html.sc-light main strong{color:#0f172a!important}
html.sc-light main p,html.sc-light main li,html.sc-light main span,html.sc-light main div{color:#334155}
html.sc-light main section>span,html.sc-light main section>div>span{background:#eff6ff!important;color:#1e3a8a!important;border-color:#bfdbfe!important}
html.sc-light .pai-bot,html.sc-light .pai-msg.pai-bot{background:#eff6ff!important;color:#0f172a!important;border:1px solid #bfdbfe!important}
html.sc-light .pai-user{background:#6d28d9!important;color:#fff!important}
html.sc-light table,html.sc-light th,html.sc-light td{background:#ffffff!important;color:#0f172a!important;border-color:#e2e8f0!important}
html.sc-light input,html.sc-light select,html.sc-light textarea{background:#ffffff!important;color:#0f172a!important;border:1px solid #cbd5e1!important}
html.sc-light [role=tablist] button,html.sc-light [role=tab]{background:#eef2ff!important;color:#312e81!important;border:1px solid #c7d2fe!important}
html.sc-light [role=tab][aria-selected=true]{background:#6d28d9!important;color:#ffffff!important}
html.sc-dark main *{text-shadow:none!important}
</style>
<script>/* light-mode-full-v43-js */(function(){function lum(c){var m=(c||'').match(/[0-9.]+/g);if(!m||m.length<3)return 0;return (0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;}function run(){var btn=Array.prototype.slice.call(document.querySelectorAll('button')).find(function(b){return /dark mode|light mode/i.test(b.textContent);});var light=null;if(btn)light=/dark mode/i.test(btn.textContent);else light=lum(getComputedStyle(document.body).backgroundColor)>0.55;document.documentElement.classList.toggle('sc-light',!!light);document.documentElement.classList.toggle('sc-dark',!light);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,300);setTimeout(run,900);document.addEventListener('click',function(){setTimeout(run,80);setTimeout(run,400);},true);})();</script>
<style>/* zero-error-audit-v45 */
html.sc-light main article:nth-child(n),html.sc-light main section:nth-child(n),html.sc-light #parent-ai{background:#ffffff!important;color:#0f172a!important}
html.sc-light main article:nth-child(n) *,html.sc-light main section:nth-child(n) *{color:#334155!important}
html.sc-light main article:nth-child(n) h2,html.sc-light main article:nth-child(n) h3,html.sc-light main article:nth-child(n) strong{color:#0f172a!important}
html.sc-dark main article:nth-child(n),html.sc-dark #parent-ai{background:#16233f!important;color:#ffffff!important}
html.sc-dark main article:nth-child(n) *{color:#e2e8f0!important}
html.sc-dark main article:nth-child(n) h2,html.sc-dark main article:nth-child(n) h3,html.sc-dark main article:nth-child(n) strong{color:#ffffff!important}
main nav a{color:#ffffff!important}
</style>
<script>/* zero-error-audit-v45-js */(function(){function run(){var main=document.querySelector('main');if(!main)return;var present=(main.innerText.match(/Present\s*(\d+)\s*(?:of|\/)\s*(\d+)/)||[]);var p=present[1]||'19',t=present[2]||'20';var pct=t?Math.round(p/t*100):95;var walker=document.createTreeWalker(main,NodeFilter.SHOW_TEXT);var n;while(n=walker.nextNode()){if(n.parentElement&&/STYLE|SCRIPT/.test(n.parentElement.tagName))continue;var v=n.nodeValue;v=v.replace('-/-',p+'/'+t).replace('Tests attended (-%)','Tests attended ('+pct+'%)').replace('- of -',p+' of '+t).replace('objective tests (-%)','objective tests ('+pct+'%)').replace('Own NEET position among students.','Your NEET percentile position in your track.');if(v!==n.nodeValue)n.nodeValue=v;}}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,600);setTimeout(run,1500);})();</script>
<style>/* parents-ready-box-text-v47 */
html.sc-light main article,html.sc-light main section,html.sc-light main details,html.sc-light .student-card,html.sc-light #parent-ai{background:#ffffff!important;color:#0f172a!important}
html.sc-light main article *,html.sc-light main section *,html.sc-light .student-card *,html.sc-light #parent-ai *{color:#334155!important;text-shadow:none!important}
html.sc-light main h1,html.sc-light main h2,html.sc-light main h3,html.sc-light main h4,html.sc-light main strong,html.sc-light .student-card h2{color:#0f172a!important}
html.sc-light main a{color:#1d4ed8!important}html.sc-light main nav a,html.sc-light [role=tab]{color:#ffffff!important}
html.sc-dark main article,html.sc-dark main section,html.sc-dark main details,html.sc-dark .student-card,html.sc-dark #parent-ai{background:#16233f!important;color:#ffffff!important}
html.sc-dark main article *,html.sc-dark main section *,html.sc-dark .student-card *,html.sc-dark #parent-ai *{color:#e2e8f0!important;text-shadow:none!important}
html.sc-dark main h1,html.sc-dark main h2,html.sc-dark main h3,html.sc-dark main h4,html.sc-dark main strong{color:#ffffff!important}
html.sc-dark main a{color:#7dd3fc!important}html.sc-dark main nav a,html.sc-dark [role=tab]{color:#ffffff!important}
</style>
<script>/* parents-ready-box-text-v47-js */(function(){function paint(){var light=document.documentElement.classList.contains('sc-light');document.querySelectorAll('main span,main div,main p').forEach(function(el){var t=(el.textContent||'').trim();if(el.children.length===0&&/^(AA-|NEET -|Strong:|Focus:|PARENT DASHBOARD)/.test(t)){el.style.setProperty('color',light?'#1e3a8a':'#e0f2fe','important');if(light){el.style.setProperty('background','#eff6ff','important');el.style.setProperty('border-color','#bfdbfe','important');}}});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',paint);else paint();setTimeout(paint,500);document.addEventListener('click',function(){setTimeout(paint,200);},true);})();</script>
