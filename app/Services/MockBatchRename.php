<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/** Rename 12JEE(2026-27)->A - JEE(2026-27), 12NEET(2026-27)->A - NEET(2026-27).
 * Idempotent; deletes nothing. Student records link by academic_batch_id, so
 * renaming the batch renames their batch; candidates JSON holds student ids
 * (no batch labels) — any string labels found are updated too. */
class MockBatchRename {
    public const MAP=['12JEE(2026-27)'=>'A - JEE(2026-27)','12NEET(2026-27)'=>'A - NEET(2026-27)'];
    public function run(int $tenantId,bool $dryRun=false): array {
        $report=[];
        foreach(self::MAP as $old=>$new){
            $batches=DB::table('academic_batches as b')->join('branches as br','br.id','=','b.branch_id')
                ->where('br.tenant_id',$tenantId)->where('b.name',$old)->get(['b.id','b.branch_id','b.academic_year']);
            $students=DB::table('student_records')->whereIn('academic_batch_id',$batches->pluck('id'))->count();
            $conflicts=0;
            foreach($batches as $b){
                $exists=DB::table('academic_batches')->where('branch_id',$b->branch_id)
                    ->where('academic_year',$b->academic_year)->where('name',$new)->where('id','!=',$b->id)->exists();
                if($exists){$conflicts++;continue;}
                if(!$dryRun) DB::table('academic_batches')->where('id',$b->id)->update(['name'=>$new]);
            }
            // Any denormalised batch-label columns, if present in this schema.
            $labelUpdates=0;
            foreach(['student_records','student_profiles'] as $t){
                if(Schema::hasTable($t)){
                    foreach(['batch','batch_name','class_name'] as $col){
                        if(Schema::hasColumn($t,$col)){
                            $q=DB::table($t)->where($col,$old);
                            $labelUpdates+=$dryRun?$q->count():$q->update([$col=>$new]);
                        }
                    }
                }
            }
            $report[$old]=['new'=>$new,'batches'=>$batches->count(),'students'=>$students,
                'conflicts_skipped'=>$conflicts,'label_updates'=>$labelUpdates];
        }
        return $report;
    }
}
