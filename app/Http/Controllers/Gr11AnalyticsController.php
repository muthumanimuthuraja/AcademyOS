<?php
namespace App\Http\Controllers;
use App\Models\Tenant; use App\Services\Gr11Analytics; use Illuminate\Http\Request;
class Gr11AnalyticsController {
 public function index(Request $r,Tenant $tenant,Gr11Analytics $a){
  abort_unless(in_array($r->attributes->get('tenantMembership')->role,['owner','org_admin','branch_admin','faculty','teacher'],true),403);
  $roll=$r->query('roll'); $gr11=$roll?$a->forRoll(strtoupper($roll)):null;
  return view('exams.gr11-analytics',['tenant'=>$tenant,'class'=>$a->classStats()+['extra'=>$a->classExtra()],'gr11'=>$gr11,'students'=>$a->students()]);
 }
}
