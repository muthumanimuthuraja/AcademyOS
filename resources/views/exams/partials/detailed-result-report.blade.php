@php
$drSubjects = $result['subjects'] ?? [];
$drReview = $result['review'] ?? [];
$drGrouped = []; foreach (($result['topics'] ?? []) as $t) { $p = ''; foreach ([$t['portion'] ?? '', $t['label'] ?? '', $t['topic'] ?? '', $t['chapter'] ?? ''] as $cand) { $cand = trim(preg_replace('/\s*\(Question\s+\d+\)/i', '', (string)$cand)); if ($cand !== '' && !preg_match('/^Question\s+\d+$/i', $cand)) { $p = $cand; break; } } $k = ($t['subject'] ?? '').'|'.$p; if (!isset($drGrouped[$k])) { $drGrouped[$k] = ['subject' => $t['subject'] ?? '', 'portion' => $p, 'label' => trim(($t['subject'] ?? '').($p !== '' ? ' - '.$p : '')), 'topic' => $p, 'chapter' => $p, 'correct' => 0, 'wrong' => 0, 'omitted' => 0]; } foreach (['correct','wrong','omitted'] as $f) { $drGrouped[$k][$f] += (int)($t[$f] ?? 0); } } $drTopics = collect(array_values($drGrouped))->filter(fn($t) => $t['portion'] !== '')->sortByDesc(fn($t) => (int)$t['wrong'] + (int)$t['omitted'])->values();
$drCorrect = collect($drSubjects)->sum(fn($s) => (int)($s['correct'] ?? 0));
$drWrong = collect($drSubjects)->sum(fn($s) => (int)($s['wrong'] ?? 0));
$drOmitted = collect($drSubjects)->sum(fn($s) => (int)($s['omitted'] ?? 0));
$drAttempted = $drCorrect + $drWrong;
$drAccuracy = $drAttempted > 0 ? round($drCorrect / $drAttempted * 100, 1) : 0;
@endphp
<section class="panel dr-report" aria-label="Detailed result report">
<style>
.dr-report{margin:18px 0;color:#fff;background:linear-gradient(135deg,#0b1e4b,#123a7a 55%,#0ea5e9);border:0;box-shadow:none;border-radius:18px;padding:18px}
.dr-report h2,.dr-report h3{color:#fff;text-align:center;margin:6px 0 14px}
.dr-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:16px}
.dr-box{min-height:92px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;border-radius:16px;border:0;box-shadow:none;color:#fff;background:linear-gradient(135deg,#2563eb,#7c3aed)}
.dr-box:nth-child(2){background:linear-gradient(135deg,#db2777,#f97316)}
.dr-box:nth-child(3){background:linear-gradient(135deg,#f59e0b,#ef4444)}
.dr-box:nth-child(4){background:linear-gradient(135deg,#0891b2,#2563eb)}
.dr-box b{font-size:28px;line-height:1}.dr-box span{font-weight:800;margin-top:6px}
.dr-wrap{overflow-x:auto;margin:0 0 16px}.dr-report table{width:100%;border-collapse:collapse;color:#fff}
.dr-report th,.dr-report td{padding:9px 8px;text-align:center;border:0;white-space:nowrap}
.dr-report th:first-child,.dr-report td:first-child{text-align:left;white-space:normal}
.dr-pill{display:inline-block;padding:3px 10px;border-radius:999px;font-weight:900;color:#071633;background:#38bdf8}
.dr-pill.wrong{background:#fb7185}.dr-pill.omitted{background:#fbbf24}
.dr-priority{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:16px}
.dr-priority div{border-radius:14px;padding:12px;text-align:center;color:#fff;background:linear-gradient(135deg,#7c3aed,#db2777);border:0;box-shadow:none}
.topic-heatmap{grid-template-columns:repeat(auto-fill,minmax(min(100%,180px),1fr))!important;gap:14px!important;align-items:start}.topic-card{min-width:0;overflow:hidden;transform:none!important}.topic-card:hover{transform:none!important}.topic-card h3,.topic-card p,.topic-count,.topic-card-heading strong{color:#fff!important;overflow-wrap:anywhere}.topic-card p{color:#e8eefc!important}.topic-questions{display:flex;flex-wrap:wrap;gap:6px;align-items:center}.topic-questions button{min-width:38px;min-height:38px;padding:5px 6px;text-align:center;font-variant-numeric:tabular-nums;color:#fff!important}.dr-report td:first-child{font-variant-numeric:tabular-nums}@media(max-width:640px){.dr-grid{grid-template-columns:repeat(2,1fr);gap:10px}.dr-report{padding:14px}.dr-report th,.dr-report td{padding:7px 5px;font-size:12px}.topic-heatmap{grid-template-columns:repeat(auto-fill,minmax(min(100%,140px),1fr))!important}.topic-questions button{min-width:34px;min-height:34px}}
</style>
<h2>Detailed report</h2>
<div class="dr-grid">
<div class="dr-box"><b>{{ $drCorrect }}</b><span>Correct</span></div>
<div class="dr-box"><b>{{ $drWrong }}</b><span>Wrong</span></div>
<div class="dr-box"><b>{{ $drOmitted }}</b><span>Omitted</span></div>
<div class="dr-box"><b>{{ $drAccuracy }}%</b><span>Accuracy</span></div>
</div>
<h3>Subject accuracy</h3>
<div class="dr-wrap"><table><thead><tr><th>Subject</th><th>Correct</th><th>Wrong</th><th>Omitted</th><th>Accuracy</th></tr></thead><tbody>
@foreach($drSubjects as $drName => $drSubject)
@php $drAtt = (int)($drSubject['correct'] ?? 0) + (int)($drSubject['wrong'] ?? 0); $drAcc = $drSubject['accuracy'] ?? ($drAtt > 0 ? round((int)($drSubject['correct'] ?? 0) / $drAtt * 100, 1) : 0); @endphp
<tr><td>{{ is_string($drName) ? $drName : ($drSubject['subject'] ?? 'Subject') }}</td><td>{{ $drSubject['correct'] ?? 0 }}</td><td>{{ $drSubject['wrong'] ?? 0 }}</td><td>{{ $drSubject['omitted'] ?? 0 }}</td><td>{{ $drAcc }}%</td></tr>
@endforeach
</tbody></table></div>
@if($drTopics->isNotEmpty())
<h3>Revision priority</h3>
<div class="dr-priority">
@foreach($drTopics->take(5) as $drTopic)
<div><strong>{{ $drTopic['label'] ?? $drTopic['chapter'] ?? $drTopic['topic'] ?? 'Portion' }}</strong><br>{{ $drTopic['subject'] ?? '' }} {{ $drTopic['portion'] ?? '' }}<br>Wrong {{ $drTopic['wrong'] ?? 0 }} · Omitted {{ $drTopic['omitted'] ?? 0 }}</div>
@endforeach
</div>
<h3>Portion-wise</h3>
<div class="dr-wrap"><table><thead><tr><th>Portion / chapter</th><th>Subject</th><th>Correct</th><th>Wrong</th><th>Omitted</th><th>Accuracy</th></tr></thead><tbody>
@foreach($drTopics as $drTopic)
@php $drAtt = (int)($drTopic['correct'] ?? 0) + (int)($drTopic['wrong'] ?? 0); $drAcc = $drAtt > 0 ? round((int)($drTopic['correct'] ?? 0) / $drAtt * 100, 1) : 0; @endphp
<tr><td>{{ $drTopic['label'] ?? $drTopic['chapter'] ?? $drTopic['topic'] ?? 'Portion' }}@if(!empty($drTopic['portion'])) ({{ $drTopic['portion'] }})@endif</td><td>{{ $drTopic['subject'] ?? '' }}</td><td>{{ $drTopic['correct'] ?? 0 }}</td><td>{{ $drTopic['wrong'] ?? 0 }}</td><td>{{ $drTopic['omitted'] ?? 0 }}</td><td>{{ $drAcc }}%</td></tr>
@endforeach
</tbody></table></div>
@endif
<h3>Question-wise</h3>
@if(!empty($drReview))
<div class="dr-wrap"><table><thead><tr><th>Q</th><th>Subject</th><th>Portion / chapter</th><th>Result</th></tr></thead><tbody>
@foreach($drReview as $drIndex => $drRow)
@php
$drState = strtolower((string)($drRow['state'] ?? $drRow['status'] ?? $drRow['outcome'] ?? ''));
if (!in_array($drState, ['correct','wrong','omitted'], true)) { $drSel = $drRow['selected'] ?? $drRow['selected_answer'] ?? $drRow['student_answer'] ?? null; $drAns = $drRow['answer'] ?? $drRow['correct_answer'] ?? $drRow['key'] ?? null; $drState = ($drSel === null || $drSel === '') ? 'omitted' : ((string)$drSel === (string)$drAns ? 'correct' : 'wrong'); }
@endphp
<tr><td>{{ $drRow['number'] ?? $drRow['question_no'] ?? ($drIndex + 1) }}</td><td>{{ $drRow['subject'] ?? '' }}</td><td>{{ $drRow['chapter'] ?? $drRow['topic'] ?? $drRow['portion'] ?? '' }}</td><td><span class="dr-pill {{ $drState }}">{{ ucfirst($drState) }}</span></td></tr>
@endforeach
</tbody></table></div>
@else
<p style="text-align:center;color:#fff">Question-wise details are not available for this result.</p>
@endif
</section>
