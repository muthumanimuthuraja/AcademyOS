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
