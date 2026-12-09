<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/**
 * One-off A-roster correction (idempotent):
 * - remove NEET A-batch roll 12109 "Niranjan M" (JEE 12109 kept), incl.
 *   NEET mock candidate lists and its linked login;
 * - add SIMPLIFY - 1..10 after originals: JEE 12169-12178, NEET 12233-12242,
 *   as candidates of GT-09 and GT-10 mocks of their track.
 * New login password = roll number, must_change_password=true (existing
 * roster import creates random temporary passwords with must-change; these
 * spare seats need a known default, so roll-based temporary is used).
 * Question data untouched.
 */
class MockRosterFix {
    public const EXTRA=['jee'=>['batch'=>'A - JEE(2026-27)','first_roll'=>12169],
                        'neet'=>['batch'=>'A - NEET(2026-27)','first_roll'=>12233]];
    public function run(int $tenantId,bool $dryRun=false): array {
        $report=['removed_neet_12109'=>0,'removed_from_mocks'=>0,'added'=>['jee'=>0,'neet'=>0],
            'existing'=>['jee'=>0,'neet'=>0],'candidates_added'=>['jee'=>0,'neet'=>0],'mocks'=>['jee'=>[],'neet'=>[]]];
        $work=function() use($tenantId,$dryRun,&$report){
            // --- remove wrong NEET 12109 ---
            $neetBatch=$this->batchId($tenantId,self::EXTRA['neet']['batch']);
            if($neetBatch){
                $wrong=DB::table('student_records')->where('academic_batch_id',$neetBatch)
                    ->where('roll','12109')->whereRaw('LOWER(name) LIKE ?', ['niranjan%'])->first();
                if($wrong){
                    $report['removed_neet_12109']=1;
                    foreach(DB::table('neet_mocks')->where('tenant_id',$tenantId)->get(['id','candidates']) as $m){
                        $c=array_map('intval',json_decode($m->candidates,true)?:[]);
                        if(in_array((int)$wrong->id,$c,true)){
                            $report['removed_from_mocks']++;
                            if(!$dryRun) DB::table('neet_mocks')->where('id',$m->id)->update([
                                'candidates'=>json_encode(array_values(array_diff($c,[(int)$wrong->id]))),'updated_at'=>now()]);
                        }
                    }
                    if(!$dryRun){
                        $link=DB::table('student_account_links')->where('tenant_id',$tenantId)
                            ->where('student_record_id',$wrong->id)->first();
                        if(Schema::hasTable('admission_applications'))
                            DB::table('admission_applications')->where('student_record_id',$wrong->id)
                                ->update(['student_record_id'=>null]);
                        DB::table('student_records')->where('id',$wrong->id)->delete(); // cascades link/attempts
                        if($link) User::where('id',$link->user_id)->delete(); // cascades profile
                    }
                }
            }
            // --- add SIMPLIFY 1..10 ---
            foreach(self::EXTRA as $track=>$cfg){
                $batchId=$this->batchId($tenantId,$cfg['batch']);
                if(!$batchId) continue;
                $ids=[];
                for($i=1;$i<=10;$i++){
                    $roll=(string)($cfg['first_roll']+$i-1); $name='SIMPLIFY - '.$i;
                    $existing=DB::table('student_records')->where('academic_batch_id',$batchId)->where('roll',$roll)->first();
                    if($existing){ $report['existing'][$track]++; $ids[]=(int)$existing->id; continue; }
                    $report['added'][$track]++;
                    if($dryRun) continue;
                    $id=DB::table('student_records')->insertGetId([
                        'academic_batch_id'=>$batchId,'roll'=>$roll,'name'=>$name]);
                    $ids[]=$id;
                    if(!DB::table('student_account_links')->where('tenant_id',$tenantId)->where('student_record_id',$id)->exists()){
                        $user=User::create(['name'=>$name,
                            'email'=>'student-'.$id.'@accounts.simplify.invalid',
                            'password'=>$roll,'must_change_password'=>true]);
                        DB::table('student_account_links')->insert(['tenant_id'=>$tenantId,
                            'student_record_id'=>$id,'user_id'=>$user->id,'verified_at'=>now(),
                            'created_at'=>now(),'updated_at'=>now()]);
                    }
                }
                // candidates of GT-09 / GT-10 mocks of this track
                $mocks=DB::table($track.'_mocks')->where('tenant_id',$tenantId)
                    ->where(fn($q)=>$q->where('title','like','%GT 09%')->orWhere('title','like','%GT 10%')
                        ->orWhere('title','like','%GT-09%')->orWhere('title','like','%GT-10%'))
                    ->get(['id','title','candidates']);
                foreach($mocks as $m){
                    $report['mocks'][$track][]=$m->title;
                    $c=array_map('intval',json_decode($m->candidates,true)?:[]);
                    $new=array_values(array_diff($ids,$c));
                    // In dry-run new ids are unknown; count seats not yet present by roll check above.
                    $report['candidates_added'][$track]+=$dryRun
                        ? $report['added'][$track] : count($new);
                    if(!$dryRun && $new) DB::table($track.'_mocks')->where('id',$m->id)->update([
                        'candidates'=>json_encode(array_values(array_merge($c,$new))),'updated_at'=>now()]);
                }
            }
        };
        $dryRun ? $work() : DB::transaction($work);
        return $report;
    }
    private function batchId(int $tenantId,string $name): ?int {
        $id=DB::table('academic_batches as b')->join('branches as br','br.id','=','b.branch_id')
            ->where('br.tenant_id',$tenantId)->where('b.name',$name)->value('b.id');
        return $id?(int)$id:null;
    }
}
