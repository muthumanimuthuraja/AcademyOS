<?php
namespace App\Services;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/**
 * Super Admin command panel data (Muthu 2026-12-19): ONE panel for the
 * owner/org_admin to see and reach everything. READ-ONLY aggregation —
 * this service never writes. Entry toggles stay in the Emergency Panel
 * (exact logic + audit); here we only link to it, so batch/roll rules
 * (GT-02 seven rolls, GT-13 lock) can never be cleared from this page.
 * Student login/routes/attempts are untouched.
 */
class SuperAdminPanel {
 public function data(int $tenantId): array {
  $settings = app(MockExamSettings::class);
  $demo = MockFacultyDemo::demoRecordIds($tenantId);
  $today = now('Asia/Kolkata')->toDateString();
  $exams = []; $counts = ['open'=>0,'upcoming'=>0,'locked'=>0];
  $next = []; $pendingResults = []; $posted = 0;
  foreach (['jee','neet'] as $track) {
   foreach (DB::table($track.'_mocks')->where('tenant_id',$tenantId)->orderBy('id')->get() as $m) {
    $s = $settings->get($m);
    $state = $settings->entryState($m)['state'];
    $future = !empty($s['exam_date']) && $s['exam_date'] > $today;
    // A future exam is "upcoming" even while entry_closed (GT-13 locked
    // until its gate); the badge still shows the lock.
    $bucket = $future || $state === 'upcoming' ? 'upcoming'
      : ($state === 'open' ? 'open' : 'locked');
    $counts[$bucket]++;
    $attempts = DB::table($track.'_attempts')->where($track.'_mock_id',$m->id)
      ->when($demo, fn($q)=>$q->whereNotIn('student_record_id',$demo));
    $att = (clone $attempts)->count();
    $sub = (clone $attempts)->whereNotNull('submitted_at')->count();
    $resultVisible = $settings->resultVisible($m);
    if ($resultVisible) $posted++;
    $row = [
      'track'=>$track,'id'=>(int)$m->id,'title'=>$m->title,
      'gt'=>MockCloseAllGt::gtNumber((string)$m->title),
      'bucket'=>$bucket,'entry_closed'=>!empty($s['entry_closed']),
      'exam_date'=>$s['exam_date'] ?? null,'start_time'=>$s['start_time'] ?? null,
      'end_time'=>$s['end_time'] ?? null,
      'exam_label'=>!empty($s['exam_date'])
        ? Carbon::parse($s['exam_date'])->format('D d M Y')
          .(!empty($s['start_time']) ? ' · '.Carbon::createFromFormat('H:i',substr($s['start_time'],0,5))->format('h:i A') : '')
        : null,
      'result_mode'=>$settings->activeResultMode($s),
      'result_posted'=>$resultVisible,
      'result_publish_at'=>!empty($s['result_publish_at'])
        ? Carbon::parse($s['result_publish_at'])->setTimezone('Asia/Kolkata')->format('D d M Y, h:i A') : null,
      'candidates'=>count(json_decode($m->candidates ?? '[]',true) ?: []),
      'questions'=>count(json_decode($m->questions ?? '[]',true) ?: []),
      'attempts'=>$att,'submitted'=>$sub,
      'batch_rules'=>is_array($s['entry_batch_rules'] ?? null) ? array_keys($s['entry_batch_rules']) : null,
      'roll_rules'=>is_array($s['entry_roll_rules'] ?? null) ? $s['entry_roll_rules'] : null,
      'invalid'=>count($settings->invalidQuestions($m)),
    ];
    $exams[$track][] = $row;
    if ($future) $next[] = $row;
    if (!$resultVisible && ($sub > 0 || !empty($s['result_publish_at']))) $pendingResults[] = $row;
   }
   // GT ascending, practice/other last.
   usort($exams[$track], fn($a,$b)=>($a['gt'] ?? 999)<=>($b['gt'] ?? 999) ?: $a['id']<=>$b['id']);
  }
  usort($next, fn($a,$b)=>[$a['exam_date'],$a['start_time'] ?? '']<=>[$b['exam_date'],$b['start_time'] ?? '']);

  $batches = DB::table('academic_batches as b')
    ->join('branches as br','br.id','=','b.branch_id')
    ->leftJoin('student_records as sr','sr.academic_batch_id','=','b.id')
    ->where('br.tenant_id',$tenantId)->groupBy('b.id','b.name')
    ->orderBy('b.name')->get(['b.id','b.name',DB::raw('COUNT(sr.id) as students')])
    ->map(fn($b)=>['id'=>(int)$b->id,'name'=>$b->name,'students'=>(int)$b->students])->all();

  $reviewers = MockFacultyDemo::reviewers($tenantId);
  $proofProgress = app(MockProofread::class)->adminProgress($tenantId);
  $staff = ['total'=>0,'active'=>0,'proofreaders'=>[],'pending_leave'=>0];
  if (Schema::hasTable('staff_members')) {
   $staff['total'] = DB::table('staff_members')->where('tenant_id',$tenantId)->count();
   $staff['active'] = DB::table('staff_members')->where('tenant_id',$tenantId)->where('status','active')->count();
   $staff['proofreaders'] = DB::table('staff_members')->where('tenant_id',$tenantId)
     ->where('is_proofreader',true)->where('status','active')->orderBy('name')
     ->get(['name','emp_id','department'])
     ->map(fn($r)=>['name'=>$r->name,'emp_id'=>$r->emp_id,'department'=>$r->department])->all();
  }
  if (Schema::hasTable('staff_leave_requests'))
   $staff['pending_leave'] = DB::table('staff_leave_requests')->where('tenant_id',$tenantId)
     ->whereIn('status',['pending','pending_hod','pending_owner'])->count();

  return [
   'exams'=>$exams,'counts'=>$counts,'next'=>array_slice($next,0,5),
   'pending_results'=>$pendingResults,'results_posted'=>$posted,
   'today'=>app(MockEmergencyPanel::class)->counts($tenantId),
   'batches'=>$batches,'students'=>array_sum(array_column($batches,'students')),
   'faculty'=>[
     'total'=>count($reviewers),
     'active'=>count(array_filter($reviewers,fn($r)=>!empty($r['active']))),
     'proofread_done'=>array_sum(array_column($proofProgress,'done')),
     'proofread_faculty'=>count(array_unique(array_column($proofProgress,'username'))),
     'proofread_exams'=>count(array_unique(array_map(fn($r)=>$r['track'].':'.$r['mock_id'],$proofProgress))),
     'open_errors'=>Schema::hasTable('mock_question_error_reports')
       ? DB::table('mock_question_error_reports')->where('tenant_id',$tenantId)->where('status','open')->count() : 0,
   ],
   'staff'=>$staff,
   'audit'=>app(MockEmergencyPanel::class)->recentAudit($tenantId,15),
  ];
 }
}
