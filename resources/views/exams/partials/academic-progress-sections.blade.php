@include('exams.partials.gr11-analytics')
<section class="panel"><h2>My Attendance</h2>
{{-- attendance-month-chart-v15 Nov Dec month names --}}
@php
  $attFile = storage_path('app/attendance/attendance-v2.json');
  $attRec = null; $attMonths = [];
  if (file_exists($attFile)) {
    $attData = json_decode(file_get_contents($attFile), true);
    $attRows = $attData['students'] ?? $attData['records'] ?? $attData['data'] ?? $attData;
    $rollCandidates = array_filter([data_get($gr11 ?? [], 'student.roll'), data_get($gr11 ?? [], 'roll'), optional(auth()->user())->roll_number, optional(optional(auth()->user())->studentRecord)->roll_number]);
    $nameCandidates = array_filter([data_get($gr11 ?? [], 'student.name'), optional(auth()->user())->name, optional(optional(auth()->user())->studentRecord)->name]); foreach ((array) $attRows as $r) { if (!is_array($r)) continue; $rr = $r['roll'] ?? $r['roll_number'] ?? $r['aa_roll'] ?? null; if (($rr && in_array((string) $rr, array_map('strval', $rollCandidates), true)) || (!empty($r['name']) && in_array(preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $r['name'])), array_map(fn($n) => preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $n)), $nameCandidates), true))) { $attRec = $r; break; } }
  }
  /*att-loop-v79*/ foreach (($attData['students'] ?? []) as $r) { $rc=strtoupper(trim((string)($r['roll'] ?? ''))); $nc=preg_replace('/[^A-Z0-9]/','',strtoupper((string)($r['name'] ?? ''))); if (($rc!=='' && in_array($rc,$rollCandidates ?? [],true)) || ($nc!=='' && in_array($nc,$nameCandidates ?? [],true))) { $attRec=$r; break; } } if ($attRec) {
    } $dF=resource_path('data/attendance-v2-december-correct.csv'); if(!is_file($dF)){$dF=storage_path('app/attendance/attendance-v2-december-correct.csv');}
  if(is_file($dF)):
  $dA=strtoupper(trim((string)($attRec['admn_no']??'')));
  $dN=array_map(fn($n)=>preg_replace('/[^A-Z0-9]/','',strtoupper((string)$n)),$nameCandidates??[]);
  $dN[]=preg_replace('/[^A-Z0-9]/','',strtoupper((string)($attRec['name']??'')));
  $dBest=0;$dRow=null;foreach(array_map('str_getcsv',file($dF)) as $i=>$row):
  if($i<1||count($row)<7)continue;
    $cA=strtoupper(trim($row[2]));
    $cN=preg_replace('/[^A-Z0-9]/','',strtoupper($row[3]));
    $sc=($dA!==''&&$cA===$dA?2:0)+((in_array($cN,$dN,true)||in_array(preg_replace('/S$/','',$cN),$dN,true))?3:0);if($sc>$dBest){$dBest=$sc;$dRow=$row;}endforeach;if($dRow):$row=$dRow;
    $attRec=$attRec??['months'=>[]];
    $attRec['section']=trim($row[0]);
    $attRec['months']['2026-12']=['present'=>(float)$row[6],'total'=>(float)$row[5],'percent'=>(float)$row[5]>0?round((float)$row[6]/(float)$row[5]*100,1):null];
    unset($attRec['months']['dec']);endif;endif;
  $monthsRaw = $attRec['months'] ?? [];
    foreach ((array) $monthsRaw as $mKey => $mv) {
      if (!is_array($mv)) $mv = ['percent' => $mv];
      $label = $mv['month'] ?? $mv['name'] ?? $mKey;
      $labelMap = ['nov'=>'November','november'=>'November','2026-11'=>'November','11'=>'November','dec'=>'December','december'=>'December','2026-12'=>'December','12'=>'December'];
      $mName = $labelMap[strtolower((string) $label)] ?? (preg_match('/^\d{4}-(\d{2})$/', (string) $label, $mm) ? date('F', mktime(0,0,0,(int)$mm[1],1)) : (string) $label);
      $present = $mv['present'] ?? $mv['present_days'] ?? $mv['days_present'] ?? null;
      $total = $mv['total'] ?? $mv['working_days'] ?? $mv['total_days'] ?? $mv['days'] ?? null;
      $pct = $mv['percent'] ?? $mv['percentage'] ?? $mv['pct'] ?? (($present !== null && $total) ? round($present / $total * 100, 1) : null);
      $attMonths[] = ['name'=>$mName,'present'=>$present,'total'=>$total,'percent'=>$pct];
    }
  }
@endphp
@if(!empty($attRec['section']))<p style="color:#fff;text-align:center;font-weight:800">Section: @php echo e($attRec['section']); @endphp</p>p>@endif
    @if($attRec && $attMonths)
<div style="display:flex;gap:28px;align-items:flex-end;margin:18px 0;padding:20px;background:linear-gradient(150deg,rgba(30,48,87,.82),rgba(22,35,63,.90));border:1px solid rgba(125,211,252,.32);border-radius:20px;color:#fff;backdrop-filter:blur(14px)">
  @foreach($attMonths as $m)
  <div style="text-align:center;min-width:110px">
    <div style="font-weight:800;font-size:20px">{{ $m['percent'] !== null ? $m['percent'].'%' : '-' }}</div>
    <div style="height:150px;display:flex;align-items:flex-end;justify-content:center;margin:10px 0"><div style="width:58px;border-radius:14px 14px 6px 6px;background:linear-gradient(180deg,#7dd3fc,#2563eb);height:{{ max(4, min(100, (float)($m['percent'] ?? 0))) }}%"></div></div>
    <div style="font-weight:800">{{ $m['name'] }}</div>
    @if($m['present'] !== null)<div style="color:#bfdbfe;font-size:14px">{{ $m['present'] }}{{ $m['total'] ? ' / '.$m['total'].' days' : ' days present' }}</div>@endif
  </div>
  @endforeach
</div>
@endif
@if($att['total'])<p><strong>{{ $att['percent'] }}%</strong> · Present {{ $att['present'] }} · Absent {{ $att['absent'] }} · Total days {{ $att['total'] }}</p>
<div class="g11-track" style="height:14px;border-radius:9px"><div class="g11-fill" style="height:100%;width:{{ $att['percent'] }}%;background:linear-gradient(90deg,hsl(155 85% 46%/.85),hsl(155 72% 26%/.80))"></div></div>
<p>@foreach($att['recent'] as $a)<span title="{{ $a->attendance_date }} {{ $a->status }}">{{ $a->status==='absent'?'🔴':'🟢' }}</span>@endforeach</p>
@else <p>No attendance marked yet. Once your class attendance is entered, it will appear here.</p>@endif </section>

@if(empty($gr11) && collect($slots)->contains(fn($s)=>$s['result']))
<section class="panel"><h2>🎯 Objective Test Portal — OT 1 to OT 16</h2>
<p>Indha website-la ezhudhina exam marks. Mela irukura Grade 11 Excel analytics-oda mix pannala.</p>
@php $done=collect($slots)->filter(fn($s)=>$s['result']); @endphp
@if($done->isNotEmpty())<div class="g11-bars" style="height:150px">
@foreach($slots as $s)@php $r=$s['result']; $h=$r&&$r['max']?max(4,round($r['score']*110/$r['max'])):4; @endphp
<div style="text-align:center;min-width:42px"><small>{{ $r?$r['score']:'' }}</small><div title="{{ $s['label'] }}" style="height:{{ $h }}px;border-radius:6px 6px 0 0;background:{{ $s['type']==='CT'?'linear-gradient(180deg,hsl(29 85% 46%/.78),hsl(29 72% 20%/.72))':($r?'linear-gradient(180deg,hsl(209 85% 46%/.78),hsl(209 72% 20%/.72))':'linear-gradient(180deg,rgba(255,255,255,.20),rgba(255,255,255,.06))') }};border:1px solid rgba(255,255,255,.35);box-shadow:inset 0 1px 0 rgba(255,255,255,.55);backdrop-filter:blur(10px) saturate(170%)"></div><small>{{ $s['label'] }}</small></div>@endforeach</div>@endif
<div style="overflow-x:auto"><table><thead><tr><th>Test</th><th>Exam</th><th>Total</th><th>Subjects</th><th>Rank</th></tr></thead><tbody>
@foreach($slots as $s)<tr><td><strong>{{ $s['label'] }}</strong></td>
@if($s['result'])<td><a href="{{ $s['result']['url'] }}">{{ $s['result']['track'] }} · {{ $s['result']['title'] }}</a></td><td>{{ $s['result']['score'] }}/{{ $s['result']['max'] }}</td><td>{{ $s['result']['subject_label'] }}</td><td>{{ $s['result']['published']?$s['result']['rank']:'After publish' }}</td>
@else<td colspan="4">Not written yet</td>@endif</tr>@endforeach
</tbody></table></div></section>
@endif
@if(empty($gr11) && collect($subjectiveExams)->contains(fn($e)=>!empty($e['rows'])))
<section class="panel"><h2>✍️ Subjective Test Portal</h2>
<p>Physics · Chemistry · Biology / Computer Science · Mathematics · English · Physical Education (optional subjects included).</p>
@foreach($subjectiveExams as $exam)@if($exam['rows'])<h3>{{ $exam['label'] }} @if($exam['percent']!==null)— entered subjects {{ $exam['percent'] }}%@endif </h3>
@if($exam['rows'])<div style="overflow-x:auto"><table><thead><tr><th>Subject</th><th>Marks</th><th>%</th><th>Date</th></tr></thead><tbody>
@foreach($exam['rows'] as $m)<tr><td>{{ $m->subject }}</td><td>{{ $m->marks }}/{{ $m->max_marks }}</td><td>{{ round($m->marks*100/max(1,$m->max_marks),1) }}%</td><td>{{ $m->exam_date }}</td></tr>@endforeach
</tbody></table></div>@endif
@endif
@endforeach</section>
@endif
<section class="panel"><details><summary><strong>Faculty Feedback & Parent Suggestions</strong></summary>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@forelse($feedback as $f)<p><strong>{{ $f->kind==='faculty'?'👩‍🏫 Faculty':'👨‍👩‍👧 Parent' }}</strong>
@if($f->author_name)· {{ $f->author_name }}@endif
@if($f->discipline_score!==null)· Discipline {{ $f->discipline_score }}/100 @endif <br>{{ $f->message }}</p>
@empty<p>No feedback yet.</p>@endforelse
<h3>Parent suggestion</h3>
<form method="post" action="{{ route('student.parent-suggestion') }}">@csrf
<label>Parent name<input name="parent_name" required maxlength="100"></label>
<label>Suggestion<textarea name="message" required maxlength="2000" rows="3"></textarea></label>
<button>Send suggestion</button></form></details></section>
