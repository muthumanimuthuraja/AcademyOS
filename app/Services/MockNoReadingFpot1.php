<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use RuntimeException;
/** Temporary 2026-12-28: 11th JEE+NEET FP OT 1 no reading, direct 3h. */
class MockNoReadingFpot1 {
 public function run(int $tenantId,bool $dry=false): array {
  $out=[];
  foreach([['jee','JEE FP OT 1'],['neet','NEET FP OT 1']] as [$track,$title]){
   $mock=DB::table($track.'_mocks')->where('tenant_id',$tenantId)->where('title',$title)->where('grade',11)->orderBy('id')->first();
   if(!$mock) throw new RuntimeException("$title not found");
   $s=app(MockExamSettings::class)->get($mock); $before=$s['reading_minutes']??null;
   if(!$dry) app(MockExamSettings::class)->update($track,$tenantId,(int)$mock->id,['reading_minutes'=>0,'writing_minutes'=>180]);
   $out[]=['track'=>$track,'title'=>$title,'id'=>(int)$mock->id,'before'=>$before,'after'=>0,'candidates'=>count(json_decode($mock->candidates??'[]',true)?:[])];
  } return $out;
 }
}
