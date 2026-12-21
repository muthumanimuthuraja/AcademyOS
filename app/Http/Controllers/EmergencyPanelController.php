<?php
namespace App\Http\Controllers;
use App\Models\Tenant;
use App\Services\MockEmergencyPanel;
use Illuminate\Http\Request;
/** Admin Emergency Panel (owner/org_admin only, faculty 403). */
class EmergencyPanelController {
 private function authorizeAdmin(Request $request): void {
  abort_unless(in_array($request->attributes->get('tenantMembership')?->role,
   ['owner','org_admin'],true),403);
 }
 public function index(Request $request,Tenant $tenant,MockEmergencyPanel $panel) {
  $this->authorizeAdmin($request);
  $openTrack=in_array($request->query('track'),['jee','neet','prime'],true)
   ? $request->query('track') : null;
  return response()->view('mock-tests.emergency-panel',[
   'tenant'=>$tenant,'counts'=>$panel->counts($tenant->id),
   'trackExams'=>$panel->trackExams($tenant->id),'openTrack'=>$openTrack,
   'audit'=>$panel->recentAudit($tenant->id),
  ])->header('Cache-Control','private, no-store');
 }
 public function action(Request $request,Tenant $tenant,MockEmergencyPanel $panel) {
  $this->authorizeAdmin($request);
  $data=$request->validate([
   'action'=>'required|string|in:extend,violations,reopen_submitted,reopen_roll,pause,resume,entry,gt_entry,exam_entry,exam_entry_all,exam_batches',
   'minutes'=>'nullable|integer|in:5,10,15',
   'limit'=>'nullable|integer|in:6,10,999999',
   'roll'=>'nullable|string|max:32',
   'track'=>'nullable|string|in:jee,neet,prime',
   'mock_id'=>'nullable|integer',
   'open'=>'nullable|boolean',
   'batch'=>'nullable|string|max:128',
   'batches'=>'nullable|array|max:50',
   'batches.*'=>'string|max:128',
  ]);
  // Stay inside the JEE/NEET list the admin was working in.
  $back=redirect()->route('tenant.emergency.index',
   array_filter(['tenant'=>$tenant,'track'=>$data['track']??null]));
  try {
   $uid=$request->user()?->id;
   $result=match($data['action']){
    'extend'=>$panel->extend($tenant->id,(int)$data['minutes'],$uid),
    'violations'=>$panel->violationLimit($tenant->id,(int)$data['limit'],$uid),
    'reopen_submitted'=>$panel->reopenSubmitted($tenant->id,$uid),
    'reopen_roll'=>$panel->reopenRoll($tenant->id,trim((string)$data['roll']),$uid),
    'pause'=>$panel->pause($tenant->id,$uid),
    'resume'=>$panel->resume($tenant->id,$uid),
    'entry'=>$panel->entry($tenant->id,$data['track'],(int)$data['mock_id'],
      (bool)$data['open'],($data['batch']??null)?:null,$uid),
    'gt_entry','exam_entry'=>$panel->examEntry($tenant->id,$data['track'],
      (int)$data['mock_id'],(bool)($data['open']??false),$uid),
    'exam_entry_all'=>$panel->examEntryAll($tenant->id,$data['track'],
      (bool)($data['open']??false),$uid),
    'exam_batches'=>$panel->examBatches($tenant->id,$data['track'],
      (int)$data['mock_id'],$data['batches']??[],(bool)($data['open']??false),$uid),
   };
  } catch (\Throwable $e) {
   return $back->with('emergency_error',$e->getMessage());
  }
  return $back->with('emergency_result',
   strtoupper(str_replace('_',' ',$data['action'])).' done: '.json_encode($result));
 }
}
