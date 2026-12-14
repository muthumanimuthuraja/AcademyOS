<?php
namespace App\Services;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
/** GT-11 student marks publish moved to 18:00 IST 2026-12-14
 *  (students still writing after power-cut extensions). Post-later
 *  scheduled publish; admin immediate (admin views bypass student
 *  gate). Entry settings/candidates/attempts untouched. Idempotent. */
class MockGt11Publish1800 {
    public const PUBLISH_AT = '2026-12-14 18:00';
    public function run(int $tenantId, bool $dryRun = false): array {
        $settings = app(MockExamSettings::class);
        $publishAt = Carbon::parse(self::PUBLISH_AT, 'Asia/Kolkata')->utc()->toIso8601String();
        $patch = ['result_mode'=>'later','result_posted'=>false,
            'result_publish_mode'=>null,'result_publish_at'=>$publishAt];
        $report = ['dry_run'=>$dryRun,'publish_at_ist'=>self::PUBLISH_AT.' IST','tracks'=>[]];
        $work = function () use ($tenantId,$dryRun,$settings,$patch,&$report) {
            foreach (['jee','neet'] as $track) {
                $exam = DB::table($track.'_mocks')->where('tenant_id',$tenantId)
                    ->where('title',strtoupper($track).' GT 11')->where('grade',12)
                    ->orderBy('id')->first();
                if (!$exam) throw new RuntimeException(strtoupper($track).' GT 11 mock not found for tenant.');
                $before = $settings->get($exam);
                $report['tracks'][$track] = ['mock_id'=>(int)$exam->id,'title'=>$exam->title,
                    'attempts'=>DB::table($track.'_attempts')->where($track.'_mock_id',$exam->id)->count(),
                    'entry_before'=>array_intersect_key($before,array_flip(['entry_closed','entry_batch_rules','exam_date','start_time','end_time'])),
                    'before'=>array_intersect_key($before,$patch),'after'=>$patch];
                if (!$dryRun) DB::table($track.'_mocks')->where('id',$exam->id)->update([
                    'settings'=>json_encode(array_merge($before,$patch)),'updated_at'=>now()]);
            }
        };
        if ($dryRun) $work(); else DB::transaction($work,3);
        return $report;
    }
}
