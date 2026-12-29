<?php
namespace App\Services;
/**
 * Grade 11 analytics — derived ONLY from the 8 Excel files
 * (JEE OT, NEET OT, UT1-4, Quarterly, Half-Yearly) matched by AA roll.
 * No health/readiness/prediction/stage/badge composite is invented.
 * Bands (90/75/60/40) and target tiers are the user-specified
 * classification from the master prompt, labelled as such in views.
 * Absent/incomplete rows are excluded from every average.
 * Subjective % is the Excel % column (average of subject %).
 */
class Gr11Analytics {
 private ?array $data=null; private ?array $classCache=null;
 public function data(): array { if($this->data===null){$p=__DIR__.'/../../resources/analytics/gr11-aa.json';$this->data=file_exists($p)?(json_decode(file_get_contents($p),true)?:[]):[];} return $this->data; }
 public function students(): array { return $this->data()['students']??[]; }
 public function forRoll(?string $roll): ?array { foreach($this->students() as $s) if(($s['roll']??null)===$roll) return $this->student($s); return null; }
 private function stats(array $v): array { $v=array_values(array_filter($v,fn($x)=>$x!==null)); if(!$v)return['n'=>0];
  sort($v);$n=count($v);$mean=array_sum($v)/$n;$var=array_sum(array_map(fn($x)=>($x-$mean)**2,$v))/$n;
  $median=$n%2?$v[intdiv($n,2)]:($v[$n/2-1]+$v[$n/2])/2;
  return ['n'=>$n,'mean'=>round($mean,1),'median'=>round($median,1),'min'=>round(min($v),1),'max'=>round(max($v),1),'sd'=>round(sqrt($var),1),'pass'=>round(count(array_filter($v,fn($x)=>$x>=40))*100/$n,1)]; }
 public function band(?float $p): string { return $p===null?'—':($p>=90?'Distinction':($p>=75?'First Class':($p>=60?'Second Class':($p>=40?'Pass / Borderline':'Remedial / At-Risk')))); }
 private function examRow(array $s,string $label): ?array { foreach($s['subjective']??[] as $e) if($e['label']===$label) return $e; return null; }
 private function completePct(array $s,string $label): ?float { $e=$this->examRow($s,$label); return ($e&&$e['complete'])?$e['percent']:null; }

 public function student(array $s): array {
  $obj=array_values(array_filter($s['objective']??[],fn($o)=>!$o['absent']));
  $sub=array_values(array_filter($s['subjective']??[],fn($e)=>$e['complete']));
  $op=array_column($obj,'percent'); $sp=array_column($sub,'percent');
  $subjAvg=[]; foreach($obj as $o) foreach($o['subjects'] as $k=>$v) if($v!==null) $subjAvg[$k][]=$v*100/$o['subject_max'][$k];
  $subjAvg=array_map(fn($v)=>round(array_sum($v)/count($v),1),$subjAvg);
  $weak=$subjAvg?array_search(min($subjAvg),$subjAvg):null; $strong=$subjAvg?array_search(max($subjAvg),$subjAvg):null;
  $first=array_slice($op,0,4);$last=array_slice($op,-4);
  $board=$this->completePct($s,'Quarterly Exam'); // Quarterly only, never "latest complete"
  $ot=$op?array_sum($op)/count($op):null;
  $ut1=$this->completePct($s,'Unit Test 1');
  $growth=($ut1!==null&&$board!==null)?round($board-$ut1,1):null;
  $targets=$s['track']==='NEET'?[500,600,650]:[150,200,250]; $latest=$obj?end($obj):null;
  $absent=count($s['objective']??[])-count($obj);
  $facts=[];
  if($weak)$facts[]="Weakest objective subject by average: $weak ({$subjAvg[$weak]}%).";
  if($strong)$facts[]="Strongest objective subject by average: $strong ({$subjAvg[$strong]}%).";
  $facts[]='Present '.count($obj)." of 20 OT/CT tests; absent $absent (absent excluded from averages).";
  $base=$s+['obj_present'=>count($obj),'obj_absent'=>$absent,
   'obj_stats'=>$this->stats($op),'subj_stats'=>$this->stats($sp),'subject_avg'=>$subjAvg,'weak'=>$weak,'strong'=>$strong,
   'improvement'=>($first&&$last)?round(array_sum($last)/count($last)-array_sum($first)/count($first),1):null,
   'board_percent'=>$board!==null?round($board,1):null,'board_label'=>'Quarterly Exam',
   'ot_percent'=>$ot!==null?round($ot,1):null,
   'board_vs_ot'=>($board!==null&&$ot!==null)?round($board-$ot,1):null,
   'growth_ut1_quarterly'=>$growth,
   'trend'=>$growth===null?'UT1/Quarterly incomplete':('UT1 to Quarterly '.($growth>=0?'+':'').$growth.'%'),
   'band'=>$this->band($board),
   'targets'=>array_map(fn($t)=>['target'=>$t,'need'=>$latest?max(0,$t-$latest['total']):null],$targets),
   'below_zero_subjects'=>collect($obj)->sum(fn($o)=>collect($o['subjects'])->filter(fn($v)=>$v!==null&&$v<0)->count()),
   'recommendations'=>$facts,'source_note'=>'Source: 8 Grade 11 Excel files only, matched by AA roll. Website/live exam marks are separate and not mixed here.'];
  $merged=$base+$this->enrich($s,$base); $merged+=$this->enrich2($s,$merged)+$this->enrich3($s,$merged)+$this->enrich4($s,$merged);
  return $merged+$this->summary($s,$merged);
 }

 public function enrich(array $s,array $base): array {
  $all=$this->students(); $obj=array_values(array_filter($s['objective'],fn($o)=>!$o['absent']));
  $sub=array_values(array_filter($s['subjective'],fn($e)=>$e['complete']));
  // Percentile within own track cohort (JEE 46 / NEET 35), board within all 81.
  $ots=[];$boards=[];foreach($all as $x){$l=$this->studentLite($x);if($x['track']===$s['track']&&$l['ot']!==null)$ots[]=$l['ot'];if($l['board']!==null)$boards[]=$l['board'];}
  $pctile=function($v,$arr){return $v===null?null:round(count(array_filter($arr,fn($x)=>$x<$v))*100/max(1,count($arr)),1);};
  $ranks=array_values(array_filter(array_column($obj,'rank'),fn($x)=>$x!==null));
  $ct=array_filter($obj,fn($o)=>str_starts_with($o['label'],'CT'));$ot=array_filter($obj,fn($o)=>str_starts_with($o['label'],'OT'));
  $avg=fn($a)=>$a?round(array_sum(array_column($a,'percent'))/count($a),1):null;
  $deltas=[];$prev=null;foreach($s['subjective'] as $e){if($e['complete']){if($prev)$deltas[]=['from'=>$prev['label'],'to'=>$e['label'],'delta'=>round($e['percent']-$prev['percent'],1)];$prev=$e;}}
  $boardSubj=[];foreach($sub as $e)foreach($e['subjects'] as $k=>$v)$boardSubj[$k][]=$v['percent'];
  $boardSubj=array_map(fn($v)=>round(array_sum($v)/count($v),1),$boardSubj);
  $belowZeroSum=0;foreach($obj as $o)foreach($o['subjects'] as $v)if($v!==null&&$v<0)$belowZeroSum+=$v;
  $best=$obj?collect($obj)->sortByDesc('percent')->first():null;$worst=$obj?collect($obj)->sortBy('percent')->first():null;
  $utPcts=[];foreach(['Unit Test 1','Unit Test 2','Unit Test 3','Unit Test 4'] as $lab){$p=$this->completePct($s,$lab);if($p!==null)$utPcts[]=$p;}
  $utAvg=$utPcts?round(array_sum($utPcts)/count($utPcts),1):null;$q=$base['board_percent'];
  $trackMean=$ots?round(array_sum($ots)/count($ots),1):null;
  return ['percentile_ot'=>$pctile($base['ot_percent'],$ots),'percentile_board'=>$pctile($base['board_percent'],$boards),
   'track_n'=>count($ots),'class_obj_mean'=>$trackMean,'class_board_mean'=>$boards?round(array_sum($boards)/count($boards),1):null,
   'best_rank'=>$ranks?min($ranks):null,'latest_rank'=>$ranks?end($ranks):null,
   'ct_avg'=>$avg($ct),'ot_avg'=>$avg($ot),'ct_vs_ot'=>($avg($ct)!==null&&$avg($ot)!==null)?round($avg($ct)-$avg($ot),1):null,
   'board_subject_avg'=>$boardSubj,'deltas'=>$deltas,'formative_avg'=>$utAvg,'ut_complete_count'=>count($utPcts),
   'summative_shift'=>($utAvg!==null&&$q!==null)?round($q-$utAvg,1):null,
   'below_zero_marks_sum'=>$belowZeroSum,
   'best_test'=>$best?['label'=>$best['label'],'percent'=>$best['percent'],'total'=>$best['total']]:null,
   'worst_test'=>$worst?['label'=>$worst['label'],'percent'=>$worst['percent'],'total'=>$worst['total']]:null,
   'absent_exams'=>array_values(array_map(fn($o)=>$o['label'],array_filter($s['objective'],fn($o)=>$o['absent']))),
   'gap_to_class_ot'=>($base['ot_percent']!==null&&$trackMean!==null)?round($base['ot_percent']-$trackMean,1):null,
   'gap_to_topper_ot'=>$ots?round(max($ots)-($base['ot_percent']??0),1):null];
 }

 public function enrich2(array $s,array $base): array {
  $obj=array_values(array_filter($s['objective'],fn($o)=>!$o['absent']));
  $rolling=[]; for($i=0;$i<count($obj);$i++){ $w=array_slice($obj,max(0,$i-2),min(3,$i+1)); $rolling[]=['label'=>$obj[$i]['label'],'avg'=>round(array_sum(array_column($w,'percent'))/count($w),1)]; }
  $heat=[]; foreach($s['objective'] as $o) foreach($o['subjects'] as $k=>$v) $heat[$k][]=['label'=>$o['label'],'percent'=>$v===null?null:round($v*100/$o['subject_max'][$k],1)];
  $boardHeat=[]; foreach($s['subjective'] as $e) foreach($e['subjects']??[] as $k=>$v) $boardHeat[$k][]=['label'=>$e['label'],'percent'=>$e['complete']?$v['percent']:null];
  // Subject share of total marks actually scored (negative subject scores kept as-is).
  $share=[];$tot=0; foreach($obj as $o) foreach($o['subjects'] as $k=>$v) if($v!==null){$share[$k]=($share[$k]??0)+$v;$tot+=$v;}
  foreach($share as $k=>$v)$share[$k]=$tot?round($v*100/$tot,1):0;
  $streak=0;$bestStreak=0; foreach($obj as $o){$streak=$o['percent']>=($base['ot_percent']??0)?$streak+1:0;$bestStreak=max($bestStreak,$streak);}
  $gap=[]; foreach($base['subject_avg'] as $k=>$v)$gap[$k]=round(75-$v,1);
  return ['rolling3'=>$rolling,'heatmap'=>$heat,'board_heatmap'=>$boardHeat,'subject_contribution'=>$share,'best_streak_above_avg'=>$bestStreak,
   'gap_to_75'=>$gap,'rank_journey'=>array_map(fn($o)=>['label'=>$o['label'],'rank'=>$o['rank']],$obj),
   'parent_summary'=>($base['strong']??'—').' strongest · '.($base['weak']??'—').' weakest · Present '.$base['obj_present'].'/20 OT-CT · Quarterly '.($base['board_percent']??'—').'% · Objective average '.($base['ot_percent']??'—').'%.'];
 }

 public function metricsCatalog(): array { return [
  'Objective average % (present tests only)','Quarterly % + user-set band','Track class objective average','First-4 to last-4 change',
  'OT/CT trend chart with every test total','Objective subject averages','Strongest / weakest objective subject','Subjective journey UT1-Quarterly',
  'Objective SD','Subjective SD','Below-zero subject score count + sum','User-set target tier gaps from latest total','Percentile within track',
  'Board percentile within AA','Best rank','Latest rank','OT average','CT average','CT minus OT','Board subject averages',
  'Exam-to-exam deltas (complete exams)','UT1-4 average (complete UTs)','Quarterly minus UT average','Best test','Worst test',
  'Absent test labels','Gap to track average','Gap to track topper average','Rolling 3-test average','Objective subject heatmap',
  'Board subject heatmap','Subject share of scored marks','Longest run at/above own average','Gap to 75% per subject','Rank journey',
  'Tests present / absent','Latest vs previous test','Last-3 vs previous-3','Strong-weak subject gap','Rank change first to latest',
  'Board minus Objective %','Subjects below 40 / below 60 (average)','Tests above 60 / above 75 / below 40','Average / highest / lowest total',
  'Score range','Median test %','Subject trend first-half vs second-half','Board subject trend UT to Quarterly','Biggest jump / drop',
  'Recovery after worst test','Class mean/median/pass% per subjective exam','Performance bands (Quarterly)','Subject class averages',
  'OT distribution buckets','Quarterly vs Objective correlation','JEE vs NEET averages','BM/CS group averages','Band migration UT1 to Quarterly',
  'Top 10 by objective average','Most improved (first-4 to last-4)','Most consistent (lowest SD)','Support list (Quarterly <40 or 2+ board subjects <40)',
  'Quarterly vs Objective scatter','Full Excel detail tables (every test/subject/mark/rank/absent)']; }

 public function enrich3(array $s,array $base): array {
  $obj=array_values(array_filter($s['objective'],fn($o)=>!$o['absent']));
  $sub=array_values(array_filter($s['subjective'],fn($e)=>$e['complete']));
  $op=array_column($obj,'percent'); $n=count($obj); $avg=$base['ot_percent']??0; $board=$base['board_percent'];
  $latest=$obj?end($obj):null; $prev=$n>=2?$obj[$n-2]:null;
  $last3=array_slice($op,-3); $prev3=array_slice($op,-6,3);
  $mean=fn($a)=>$a?round(array_sum($a)/count($a),1):null;
  $ranks=array_values(array_filter(array_column($obj,'rank'),fn($x)=>$x!==null));
  $trackN=$base['track_n']??($s['track']==='NEET'?35:46);
  $subj=$base['subject_avg']; $gapSW=$subj?round(max($subj)-min($subj),1):null;
  $boardSubj=[]; foreach($sub as $e) foreach($e['subjects'] as $k=>$v) $boardSubj[$k][]=$v['percent'];
  $boardSubj=array_map(fn($v)=>round(array_sum($v)/count($v),1),$boardSubj);
  $bWeak=$boardSubj?array_search(min($boardSubj),$boardSubj):'—'; $bStrong=$boardSubj?array_search(max($boardSubj),$boardSubj):'—';
  $jumps=[]; for($i=1;$i<$n;$i++) $jumps[]=['label'=>$obj[$i]['label'],'d'=>round($op[$i]-$op[$i-1],1)];
  $bigJump=$jumps?collect($jumps)->sortByDesc('d')->first():null; $bigDrop=$jumps?collect($jumps)->sortBy('d')->first():null;
  $worstIdx=$op?array_search(min($op),$op):null;
  $recovery=($worstIdx!==null&&$worstIdx<$n-1)?round($op[$worstIdx+1]-$op[$worstIdx],1):null;
  $curStreak=0; for($i=$n-1;$i>=0;$i--){ if($op[$i]>=$avg)$curStreak++; else break; }
  $subjTrend=[]; foreach($subj as $k=>$_){ $vals=[]; foreach($obj as $o) if(($o['subjects'][$k]??null)!==null)$vals[]=$o['subjects'][$k]*100/$o['subject_max'][$k];
    $h=max(1,intdiv(count($vals),2)); $subjTrend[$k]=round($mean(array_slice($vals,-$h))-$mean(array_slice($vals,0,$h)),1); }
  $boardTrend=[]; foreach($boardSubj as $k=>$_){ $vals=[]; foreach($sub as $e) if(isset($e['subjects'][$k]))$vals[]=$e['subjects'][$k]['percent'];
    $boardTrend[$k]=count($vals)>=2?round(end($vals)-$vals[0],1):null; }
  $maxTotal=$obj?max(array_column($obj,'max')):($s['track']==='NEET'?720:300);
  $gapPct=fn($pct)=>$latest?max(0,round($pct/100*$maxTotal-$latest['total'])):null;
  $cards=[
   ['Strongest / weakest subject',($base['strong']??'—').' strong · '.($base['weak']??'—').' weakest','From the objective subject average.',209],
   ['Quarterly band',$base['band'].' · '.($board??'—').'%','Band: 90+ Distinction, 75+ First, 60+ Second, 40+ Pass.',155],
   ['Tests present',round($base['obj_present']/20*100).'% ('.$base['obj_present'].'/20)','Absences are not counted in the average.',155],
   ['Latest test',($latest['label']??'—').' '.($latest['total']??'—').'/'.$maxTotal.' ('.($latest['percent']??'—').'%)','Difference from own average: '.($latest?round($latest['percent']-$avg,1):'—').'% difference.',209],
   ['Latest vs previous',($latest&&$prev)?round($latest['percent']-$prev['percent'],1).'%':'—','Plus is improvement, minus is a drop.',29],
   ['Last 3 vs previous 3',($last3&&$prev3)?round($mean($last3)-$mean($prev3),1).'%':'—','Recent 3 test average change.',209],
   ['Strong–weak gap',($gapSW??'—').'%','Difference between subject averages.',29],
   ['Latest gap to 60% of max',($gapPct(60)??'—').' marks','Calculated from the latest total.',155],
   ['Latest gap to 75% of max',($gapPct(75)??'—').' marks','Calculated from the latest total.',155],
   ['Latest gap to 90% of max',($gapPct(90)??'—').' marks','Calculated from the latest total.',209],
   ['Latest rank',($ranks?end($ranks):'—').' / '.$trackN.' '.$s['track'],'Rank from the Excel file.',209],
   ['Rank change',count($ranks)>=2?($ranks[0]-end($ranks)).' places':'—','Plus means the rank improved.',155],
   ['Objective SD',($base['obj_stats']['sd']??'—').'%','Lower means the scores are close together.',29],
   ['Quarterly vs Objective','Quarterly '.($board??'—').'% · Objective '.$avg.'%','Difference '.($base['board_vs_ot']??'—').'%.',155],
   ['Quarterly vs UT average',($base['summative_shift']??'—').'%','UT average '.($base['formative_avg']??'—').'% ('.($base['ut_complete_count']??0).' complete UT).',155],
   ['Board weakest subject',$bWeak.' '.($boardSubj[$bWeak]??'—').'%','Lowest subjective subject average.',29],
   ['Board strongest subject',$bStrong.' '.($boardSubj[$bStrong]??'—').'%','Highest subjective subject average.',155],
   ['Objective subjects below 40',count(array_filter($subj,fn($v)=>$v<40)).' subjects','Subject average 40% below.',29],
   ['Objective subjects below 60',count(array_filter($subj,fn($v)=>$v<60)).' subjects','Subject average 60% below.',29],
   ['Tests above 60%',count(array_filter($op,fn($v)=>$v>=60)).' / '.$n,'Count among present tests.',155],
   ['Tests above 75%',count(array_filter($op,fn($v)=>$v>=75)).' / '.$n,'Count among present tests.',155],
   ['Tests below 40%',count(array_filter($op,fn($v)=>$v<40)).' / '.$n,'Count among present tests.',29],
   ['First-4 to last-4 change',($base['improvement']??'—').'%','Plus means the recent tests average is higher.',209],
   ['Below-zero subject scores',($base['below_zero_subjects']??0).' times · sum '.($base['below_zero_marks_sum']??0),'Count of subject scores below zero in Excel. Wrong-answer count is not in Excel.',29],
   ['Nearest user-set target',($base['targets'][0]['target']??'—').'+ needs '.($base['targets'][0]['need']??'—').' marks','From the latest total. Target tier set by you.',155],
   ['Weakest objective subject',$base['weak']??'—','Lowest subject by average.',29],
   ['Absent tests',($base['absent_exams']?implode(', ',$base['absent_exams']):'None'),'AB / blank in Excel.',29],
   ['Weakest board subject',$bWeak,'Subjective average is lowest.',209],
   ['Data present',$base['obj_present'].'/20 objective · '.count($sub).'/5 subjective complete','Half-Yearly incomplete, not counted.',209],
   ['Growth UT1 to Quarterly',($base['growth_ut1_quarterly']===null?'—':(($base['growth_ut1_quarterly']>=0?'+':'').$base['growth_ut1_quarterly'].'%')),'Only when both are complete.',155],
   ['Average total',($obj?round(array_sum(array_column($obj,'total'))/$n):'—').' / '.$maxTotal,'Present tests average total.',209],
   ['Highest total',($obj?max(array_column($obj,'total')):'—').' marks','Best total in Excel.',155],
   ['Lowest total',($obj?min(array_column($obj,'total')):'—').' marks','Lowest total in Excel.',29],
   ['Score range',($op?round(max($op)-min($op),1):'—').'%','Highest % minus lowest %.',209],
   ['Median test',($base['obj_stats']['median']??'—').'%','Middle score.',209],
   ['Subject trend',collect($subjTrend)->map(fn($v,$k)=>"$k ".($v>=0?'+':'').$v.'%')->implode(' · '),'Second-half average minus first-half.',155],
   ['Board subject trend',collect($boardTrend)->map(fn($v,$k)=>"$k ".($v===null?'—':(($v>=0?'+':'').$v.'%')))->implode(' · '),'From the first complete exam to Quarterly.',155],
   ['CT vs OT','CT '.($base['ct_avg']??'—').'% · OT '.($base['ot_avg']??'—').'%','Difference '.($base['ct_vs_ot']??'—').'%.',209],
   ['Board minus Objective',($base['board_vs_ot']??'—').'%','Quarterly % minus objective average %.',209],
   ['Subjective combined average',($spAvg=$sub?round(array_sum(array_column($sub,'percent'))/count($sub),1):null)===null?'—':$spAvg.'%','Complete UT + Quarterly average. Half-Yearly not included.',155],
   ['Percentile within track',round($base['percentile_ot']??0).'/100','Own '.$s['track'].' among students position.',209],
   ['Track average comparison','Above track average by '.($base['gap_to_class_ot']??'—').'%','Plus means above the track average.',209],
   ['Topper average gap','Behind topper average by '.($base['gap_to_topper_ot']??'—').'%','Objective average difference.',29],
   ['Subjective median',($base['subj_stats']['median']??'—').'%','Complete subjective exams median.',209],
   ['Current run above own average',$curStreak.' tests','Continuous count from the latest test.',155],
   ['Biggest jump',($bigJump['label']??'—').' +'.($bigJump['d']??'—').'%','Change from one test to the next.',155],
   ['Biggest drop',($bigDrop['label']??'—').' '.($bigDrop['d']??'—').'%','Change from one test to the next.',29],
   ['Recovery after worst test',($recovery===null?'—':'+'.$recovery.'%'),'Change in the test after the worst test.',155],
   ['Subject average range',($gapSW??'—').'%','Strongest minus weakest subject average.',209],
   ['Weakest subject average',($subj?min($subj):'—').'%','Lowest objective subject average.',29],
   ['Best rank','Best #'.($ranks?min($ranks):'—').' · Latest #'.($ranks?end($ranks):'—'),'Excel rank columns.',29],
   ['Objective average',$avg.'%','Present OT/CT average.',155],
  ];
  $subjTitles=['Quarterly band','Quarterly vs Objective','Quarterly vs UT average','Board weakest subject','Board strongest subject','Board subject trend','Board minus Objective','Subjective combined average','Subjective median','Weakest board subject','Growth UT1 to Quarterly'];
  $objCards=array_values(array_filter($cards,fn($c)=>!in_array($c[0],$subjTitles)));
  $subjCards=array_values(array_filter($cards,fn($c)=>in_array($c[0],$subjTitles)));
  $sp=array_column($sub,'percent');
  $subjCombined=['avg'=>$sp?round($mean($sp),1):null,'growth'=>$base['growth_ut1_quarterly'],
   'best'=>$sub?collect($sub)->sortByDesc('percent')->first():null,'worst'=>$sub?collect($sub)->sortBy('percent')->first():null,
   'exams'=>count($sub),'trend'=>$base['trend']];
  return ['parent_easy'=>$cards,'objective_cards'=>$objCards,'subjective_cards'=>$subjCards,'subjective_combined'=>$subjCombined,
   'parent_easy_count'=>count($cards),'metrics_catalog'=>$this->metricsCatalog(),'metrics_total'=>count($this->metricsCatalog()),
   'subject_trend'=>$subjTrend,'board_subject_trend'=>$boardTrend];
 }

 /** Visual charts/matrix data — Excel only. Accuracy/chapter/difficulty/prediction
  *  columns do not exist in the Excel files, so they are NOT produced (hidden). */
 public function enrich4(array $s,array $base): array {
  $obj=array_values(array_filter($s['objective'],fn($o)=>!$o['absent']));
  $op=array_column($obj,'percent');
  // Class (same-track) objective subject averages, raw from Excel rows.
  $cls=[]; foreach($this->students() as $x){ if($x['track']!==$s['track']) continue;
   foreach($x['objective'] as $o){ if($o['absent']) continue;
    foreach($o['subjects'] as $k=>$v) if($v!==null) $cls[$k][]=$v*100/$o['subject_max'][$k]; } }
  $cls=array_map(fn($v)=>round(array_sum($v)/count($v),1),$cls);
  $boardMap=['Mathematics'=>'Maths','Physics'=>'Physics','Chemistry'=>'Chemistry','Biology'=>'Biology'];
  $matrix=[];
  foreach($base['subject_avg'] as $k=>$v){ $vals=[];
   foreach($obj as $o) if(($o['subjects'][$k]??null)!==null) $vals[]=$o['subjects'][$k]*100/$o['subject_max'][$k];
   $matrix[]=['subject'=>$k,'avg'=>$v,'class_avg'=>$cls[$k]??null,
    'gap'=>isset($cls[$k])?round($v-$cls[$k],1):null,
    'trend'=>$base['subject_trend'][$k]??null,
    'best'=>$vals?round(max($vals),1):null,'worst'=>$vals?round(min($vals),1):null,
    'board_avg'=>$base['board_subject_avg'][$boardMap[$k]??$k]??null]; }
  // Radar geometry (objective subjects: own vs class), centre 110,110 r=88.
  $radar=function(array $vals){ $pts=[];$n=count($vals);
   foreach(array_values($vals) as $i=>$v){ $a=-M_PI/2+$i*2*M_PI/max(1,$n); $r=88*max(0,min(100,$v))/100;
    $pts[]=round(110+$r*cos($a),1).','.round(110+$r*sin($a),1); } return implode(' ',$pts); };
  $ownVals=array_values($base['subject_avg']);
  $clsVals=[]; foreach(array_keys($base['subject_avg']) as $k) $clsVals[]=$cls[$k]??0;
  // Track distribution of objective averages + own bucket.
  $buckets=['<20'=>0,'20–40'=>0,'40–60'=>0,'60–80'=>0,'80+'=>0]; $scatter=[];
  foreach($this->students() as $x){ $l=$this->studentLite($x);
   if($l['board']!==null&&$l['ot']!==null) $scatter[]=['board'=>round($l['board'],1),'ot'=>round($l['ot'],1),'own'=>$x['roll']===$s['roll']];
   if($x['track']!==$s['track']||$l['ot']===null) continue; $v=$l['ot'];
   $buckets[$v<20?'<20':($v<40?'20–40':($v<60?'40–60':($v<80?'60–80':'80+')))]++; }
  $own=$base['ot_percent']??0;
  $ownBucket=$own<20?'<20':($own<40?'20–40':($own<60?'40–60':($own<80?'60–80':'80+')));
  return ['visual'=>[
   'class_subject_avg'=>$cls,'subject_matrix'=>$matrix,
   'radar_labels'=>array_keys($base['subject_avg']),
   'radar_own'=>$radar($ownVals),'radar_class'=>$radar($clsVals),
   'radar_grid'=>$radar(array_fill(0,count($ownVals),100)),
   'distribution'=>$buckets,'own_bucket'=>$ownBucket,
   'scatter'=>$scatter,
   'bands'=>['60+'=>count(array_filter($op,fn($v)=>$v>=60)),
             '40–60'=>count(array_filter($op,fn($v)=>$v>=40&&$v<60)),
             '<40'=>count(array_filter($op,fn($v)=>$v<40))],
   'unsupported_note'=>'Accuracy / chapter / difficulty / prediction not in Excel, so it is not shown. All charts use Excel marks only.',
  ]];
 }

 public function summary(array $s,array $m): array {
  $keep=['Strongest / weakest subject'=>'Common','Quarterly band'=>'School','Tests present'=>'Objective','Latest test'=>'Objective',
   'Last 3 vs previous 3'=>'Objective','Strong–weak gap'=>'Objective','Nearest user-set target'=>'Objective','Latest rank'=>'Objective',
   'Objective SD'=>'Objective','Quarterly vs Objective'=>'School','Board weakest subject'=>'School','Board strongest subject'=>'School',
   'Growth UT1 to Quarterly'=>'School','First-4 to last-4 change'=>'Objective','Below-zero subject scores'=>'Objective',
   'Absent tests'=>'Objective','Percentile within track'=>'Objective','Track average comparison'=>'Objective','Topper average gap'=>'Objective'];
  $needed=[]; foreach($m['parent_easy']??[] as $c) if(isset($keep[$c[0]])) $needed[]=['level'=>$keep[$c[0]],'title'=>$c[0],'value'=>$c[1],'meaning'=>$c[2],'hue'=>$c[3]];
  return ['needed_cards'=>$needed,'needed_count'=>count($needed),
   'one_view'=>['track'=>$s['track'],'quarterly'=>$m['board_percent'],'band'=>$m['band'],'objective_avg'=>$m['ot_percent'],
    'present'=>$m['obj_present'],'absent'=>$m['obj_absent'],'strong'=>$m['strong'],'weak'=>$m['weak'],
    'combined'=>'Quarterly '.($m['board_percent']??'—').'% ('.$m['band'].') · '.$s['track'].' objective average '.($m['ot_percent']??'—').'% · Present '.$m['obj_present'].'/20']];
 }

 public function classStats(): array { if($this->classCache) return $this->classCache;
  $all=$this->students();$op=[];$bp=[];$bands=[];$examStats=[];$subjAvg=[];
  foreach($all as $s){$st=$this->studentLite($s);if($st['ot']!==null)$op[]=$st['ot'];if($st['board']!==null){$bp[]=$st['board'];$bands[$this->band($st['board'])]=($bands[$this->band($st['board'])]??0)+1;}}
  foreach(['Unit Test 1','Unit Test 2','Unit Test 3','Unit Test 4','Quarterly Exam','Half-Yearly / Annual'] as $lab){
   $v=[];$abs=0;foreach($all as $s)foreach($s['subjective'] as $e)if($e['label']===$lab){if($e['complete']&&$e['percent']!==null)$v[]=$e['percent'];else $abs++;}
   $examStats[$lab]=$this->stats($v)+['absent_incomplete'=>$abs];}
  foreach($all as $s)foreach($s['subjective'] as $e)if($e['complete'])foreach($e['subjects'] as $k=>$v)$subjAvg[$k][]=$v['percent'];
  $subjAvg=array_map(fn($v)=>round(array_sum($v)/count($v),1),$subjAvg);arsort($subjAvg);
  $ranked=collect($all)->map(fn($s)=>$this->student($s))->sortByDesc('ot_percent')->values();
  return $this->classCache=['students'=>count($all),'objective'=>$this->stats($op),'board'=>$this->stats($bp),'bands'=>$bands,
   'exams'=>$examStats,'subject_class_avg'=>$subjAvg,'top10'=>$ranked->take(10)->all(),
   'remedial'=>$ranked->filter(function($s){$low=count(array_filter($s['board_subject_avg']??[],fn($v)=>$v<40));return ($s['board_percent']!==null&&$s['board_percent']<40)||$low>=2;})->values()->all(),
   'half_note'=>'Half-Yearly marks incomplete in Excel (Biology only for 40, blank for 41) — excluded until entered. Quarterly is shown as Quarterly, not as a proxy.'];
 }

 public function classExtra(): array {
  $all=$this->students();$rows=collect($all)->map(fn($s)=>$this->student($s));
  $buckets=['<20'=>0,'20-40'=>0,'40-60'=>0,'60-80'=>0,'80+'=>0];
  foreach($rows as $r){$v=$r['ot_percent']??0;$buckets[$v<20?'<20':($v<40?'20-40':($v<60?'40-60':($v<80?'60-80':'80+')))]++;}
  $pairs=$rows->filter(fn($r)=>$r['ot_percent']!==null&&$r['board_percent']!==null);
  $mx=$pairs->avg('board_percent');$my=$pairs->avg('ot_percent');$num=0;$dx=0;$dy=0;
  foreach($pairs as $r){$num+=($r['board_percent']-$mx)*($r['ot_percent']-$my);$dx+=($r['board_percent']-$mx)**2;$dy+=($r['ot_percent']-$my)**2;}
  $corr=($dx&&$dy)?round($num/sqrt($dx*$dy),3):null;
  $byTrack=$rows->groupBy('track')->map(fn($g)=>['n'=>$g->count(),'ot'=>round($g->avg('ot_percent'),1),'board'=>round($g->avg('board_percent'),1)])->all();
  $byGroup=$rows->groupBy(fn($r)=>substr($r['group']??'?',0,2))->map(fn($g)=>['n'=>$g->count(),'ot'=>round($g->avg('ot_percent'),1),'board'=>round($g->avg('board_percent'),1)])->all();
  $migration=['up'=>0,'same'=>0,'down'=>0,'pending_half'=>81,'counted'=>0];
  $order=['Remedial / At-Risk'=>0,'Pass / Borderline'=>1,'Second Class'=>2,'First Class'=>3,'Distinction'=>4];
  foreach($all as $s){$a=$this->completePct($s,'Unit Test 1');$b=$this->completePct($s,'Quarterly Exam');
   if($a!==null&&$b!==null){$migration['counted']++;$x=$order[$this->band($a)];$y=$order[$this->band($b)];$migration[$y>$x?'up':($y<$x?'down':'same')]++;}}
  return ['levels'=>$this->levelSummary($rows),'ot_buckets'=>$buckets,'board_ot_correlation'=>$corr,'by_track'=>$byTrack,'by_group'=>$byGroup,
   'migration_ut1_to_quarterly'=>$migration,
   'scatter'=>$pairs->map(fn($r)=>['roll'=>$r['roll'],'board'=>$r['board_percent'],'ot'=>$r['ot_percent'],'track'=>$r['track']])->values()->all(),
   'most_improved'=>$rows->sortByDesc('improvement')->take(10)->values()->all(),
   'most_consistent'=>$rows->sortBy(fn($r)=>$r['obj_stats']['sd']??999)->take(10)->values()->all(),
   'accuracy_note'=>'Attempted/Correct/Wrong columns not in Excel — accuracy/attempt rate invent not counted.'];
 }
 public function levelSummary($rows): array {
  $out=[];
  foreach(['JEE','NEET'] as $tr){ $g=$rows->filter(fn($r)=>($r['track']??null)===$tr);
   $out[$tr]=['n'=>$g->count(),'ot_avg'=>$g->count()?round($g->avg('ot_percent'),1):null,
    'board_avg'=>$g->count()?round($g->avg('board_percent'),1):null,
    'bands'=>$g->countBy(fn($r)=>$r['band']??'—')->all()]; }
  $out['School']=['n'=>$rows->count(),'board_avg'=>round($rows->avg('board_percent'),1),
   'bands'=>$rows->countBy(fn($r)=>$r['band']??'—')->all()];
  return $out;
 }
 private function studentLite(array $s): array { $obj=array_filter($s['objective'],fn($o)=>!$o['absent']);
  $ot=$obj?array_sum(array_column($obj,'percent'))/count($obj):null;
  return ['ot'=>$ot,'board'=>$this->completePct($s,'Quarterly Exam')]; }
}
