<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
/**
 * Simplify JEE batch + mock (idempotent, JEE only).
 * - Batch "Simplify JEE", 30 students rolls 13001-13030, password=roll (hashed),
 *   must_change_password=false (same convention as SIMPLIFY spare seats).
 *   Names may duplicate A-batch students; separate batch/records, never merged.
 * - New mock "JEE GT-10 — Simplify JEE": questions copied verbatim from the
 *   latest JEE GT-10 mock (75), same seed so Set A/B/C permutations match GT-10,
 *   candidates = only the 30 Simplify JEE students, order=abc_roll,
 *   exam on 2026-12-12, entry from 08:00 IST (no end time), result_mode=later +
 *   result_publish_mode=same_day_16 (students 16:00 IST on submit day,
 *   admin/faculty immediate via preview/Total Results).
 * - "Class 12 JEE practice" mock: deleted if no attempts; if it has attempts
 *   it is hidden instead by clearing its candidate list (attempts kept).
 * GT-09/GT-10 mocks, bank questions and all attempts are never touched.
 */
class MockSimplifyJee
{
    public const BATCH = 'Simplify JEE';
    public const MOCK_TITLE = 'JEE GT-10 — Simplify JEE';
    public const PRACTICE_TITLE = 'Class 12 JEE practice';
    public const ROSTER = [
        ['13001','DHARSAN B'],['13002','HARISH J'],['13003','NAGUL S'],['13004','NIRANJAN R M'],
        ['13005','BHAVITHRA S'],['13006','YASWANTH S'],['13007','SELVADHARANI M'],['13008','PRANAV B'],
        ['13009','SHRI SAI S'],['13010','DHANYA SHREE M'],['13011','DHARANI BALAN R'],['13012','DHOSIN VISVAHARI S'],
        ['13013','KIRUTHIKESH BOOBALAN G'],['13014','SANTHOSH PANDI S M'],['13015','SUDHARSANAM K'],
        ['13016','UDHAYCCHARAN'],['13017','NANDHINI K'],['13018','SAI LAKSHMI CHANDHIRA T'],['13019','V VRITIKA'],
        ['13020','ABIVARSHINI A'],['13021','SIMPLIFY-2'],['13022','SIMPLIFY-3'],['13023','SIMPLIFY-4'],
        ['13024','SIMPLIFY-5'],['13025','SIMPLIFY-6'],['13026','SIMPLIFY-7'],['13027','SIMPLIFY-8'],
        ['13028','SIMPLIFY-9'],['13029','SIMPLIFY-10'],['13030','SIMPLIFY-11'],
    ];

    public function run(int $tenantId, bool $dryRun = false): array
    {
        $report = ['batch_id'=>null,'batch_created'=>false,'added'=>0,'existing'=>0,'repaired'=>0,
            'mock_id'=>null,'mock_created'=>false,'mock_questions'=>0,'candidates'=>0,
            'sets'=>['A'=>0,'B'=>0,'C'=>0],'practice'=>['action'=>'not_found','attempts'=>0,'id'=>null]];
        $work = function () use ($tenantId, $dryRun, &$report) {
            // Batch: same branch/year as the A-JEE batch if present, else first active branch.
            $aBatch = DB::table('academic_batches as b')->join('branches as br','br.id','=','b.branch_id')
                ->where('br.tenant_id',$tenantId)->where('b.name','A - JEE(2026-27)')->first(['b.branch_id','b.academic_year']);
            $branchId = $aBatch->branch_id ?? DB::table('branches')->where('tenant_id',$tenantId)->where('active',true)->orderBy('id')->value('id');
            if (!$branchId) throw new \RuntimeException('No active branch for tenant; cannot create Simplify JEE batch.');
            $year = $aBatch->academic_year ?? '2026-2027';
            $batchId = DB::table('academic_batches')->where('branch_id',$branchId)->where('academic_year',$year)->where('name',self::BATCH)->value('id');
            if (!$batchId) {
                $report['batch_created'] = true;
                if (!$dryRun) $batchId = DB::table('academic_batches')->insertGetId(['branch_id'=>$branchId,'academic_year'=>$year,'name'=>self::BATCH]);
            }
            $report['batch_id'] = $batchId ? (int) $batchId : null;
            $ids = [];
            foreach (self::ROSTER as [$roll, $name]) {
                $existing = $batchId ? DB::table('student_records')->where('academic_batch_id',$batchId)->where('roll',$roll)->first() : null;
                if ($existing) {
                    $report['existing']++; $ids[] = (int) $existing->id;
                    if ($existing->name === $name && $this->repairLogin($tenantId,(int)$existing->id,$name,$roll,$dryRun)) $report['repaired']++;
                    continue;
                }
                $report['added']++;
                if ($dryRun) continue;
                $id = DB::table('student_records')->insertGetId(['academic_batch_id'=>$batchId,'roll'=>$roll,'name'=>$name]);
                $ids[] = $id;
                $this->repairLogin($tenantId,$id,$name,$roll,false);
            }
            // Source: latest JEE GT-10 mock (questions copied verbatim, seed reused).
            $source = DB::table('jee_mocks')->where('tenant_id',$tenantId)->where('grade',12)
                ->where(fn($q)=>$q->where('title','like','%GT 10%')->orWhere('title','like','%GT-10%'))
                ->orderByDesc('id')->first(['id','title','questions','seed']);
            if (!$source) throw new \RuntimeException('JEE GT-10 mock not found; Simplify JEE mock not created.');
            $questions = json_decode($source->questions, true, flags: JSON_THROW_ON_ERROR);
            $report['mock_questions'] = count($questions);
            if (count($questions) !== 75) throw new \RuntimeException('JEE GT-10 source has '.count($questions).' questions, expected 75.');
            $settings = ['order'=>'abc_roll','result_mode'=>'later','result_posted'=>false,
                'result_publish_mode'=>'same_day_16','exam_date'=>'2026-12-12','start_time'=>'08:00','end_time'=>null,
                'result_publish_at'=>null,'solutions_path'=>null,'solutions_name'=>null];
            $existingMock = DB::table('jee_mocks')->where('tenant_id',$tenantId)->where('title',self::MOCK_TITLE)->where('grade',12)->orderBy('id')->first();
            if ($existingMock) {
                $report['mock_id'] = (int) $existingMock->id;
                if (!$dryRun) DB::table('jee_mocks')->where('id',$existingMock->id)->update([
                    'questions'=>json_encode($questions, JSON_THROW_ON_ERROR),
                    'candidates'=>json_encode(array_values($ids), JSON_THROW_ON_ERROR),
                    'seed'=>$source->seed,'settings'=>json_encode($settings),'updated_at'=>now()]);
            } else {
                $report['mock_created'] = true;
                if (!$dryRun) $report['mock_id'] = DB::table('jee_mocks')->insertGetId([
                    'tenant_id'=>$tenantId,'title'=>self::MOCK_TITLE,'grade'=>12,'seed'=>$source->seed,
                    'questions'=>json_encode($questions, JSON_THROW_ON_ERROR),
                    'candidates'=>json_encode(array_values($ids), JSON_THROW_ON_ERROR),
                    'settings'=>json_encode($settings),'created_at'=>now(),'updated_at'=>now()]);
            }
            $report['candidates'] = $dryRun ? count(self::ROSTER) : count($ids);
            if ($dryRun) {
                foreach (self::ROSTER as $i => $_) $report['sets']['ABC'[$i % 3]]++;
            } elseif ($report['mock_id']) {
                $mock = (object) ['candidates'=>json_encode(array_values($ids)),'id'=>$report['mock_id']];
                foreach (app(MockExamSettings::class)->abcAssignments($mock) as $a) $report['sets'][$a['set']]++;
            }
            // Practice mock: delete if no attempts, else hide by clearing candidates.
            $practice = DB::table('jee_mocks')->where('tenant_id',$tenantId)->where('title',self::PRACTICE_TITLE)->first(['id']);
            if ($practice) {
                $report['practice']['id'] = (int) $practice->id;
                $attempts = DB::table('jee_attempts')->where('jee_mock_id',$practice->id)->count();
                $report['practice']['attempts'] = $attempts;
                if ($attempts === 0) {
                    $report['practice']['action'] = 'deleted';
                    if (!$dryRun) DB::table('jee_mocks')->where('id',$practice->id)->delete();
                } else {
                    $report['practice']['action'] = 'hidden_candidates_cleared';
                    if (!$dryRun) DB::table('jee_mocks')->where('id',$practice->id)->update(['candidates'=>json_encode([]),'updated_at'=>now()]);
                }
            }
        };
        $dryRun ? $work() : DB::transaction($work, 3);
        return $report;
    }

    private function repairLogin(int $tenantId, int $recordId, string $name, string $roll, bool $dryRun): bool
    {
        $link = DB::table('student_account_links')->where('tenant_id',$tenantId)->where('student_record_id',$recordId)->first();
        $user = $link ? DB::table('users')->where('id',$link->user_id)->first() : null;
        if ($user && !$user->must_change_password && Hash::check($roll,(string)$user->password)) return false;
        if ($dryRun) return true;
        if (!$user) {
            $created = User::create(['name'=>$name,'email'=>'student-'.$recordId.'@accounts.simplify.invalid',
                'password'=>Hash::make($roll),'must_change_password'=>false]);
            if ($link) DB::table('student_account_links')->where('id',$link->id)->update(['user_id'=>$created->id,'updated_at'=>now()]);
            else DB::table('student_account_links')->insert(['tenant_id'=>$tenantId,'student_record_id'=>$recordId,
                'user_id'=>$created->id,'verified_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        } else {
            DB::table('users')->where('id',$user->id)->update(['password'=>Hash::make($roll),'must_change_password'=>false,'updated_at'=>now()]);
        }
        return true;
    }
}
