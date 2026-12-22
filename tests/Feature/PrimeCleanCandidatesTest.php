<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\PrimeCleanCandidates;
use App\Services\PrimeMockPaper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class PrimeCleanCandidatesTest extends TestCase
{
    use RefreshDatabase;
    public function test_keeps_only_grade_batch_students_idempotent(): void
    {
        $tenant = Tenant::create(['name' => 'S', 'slug' => 's-'.uniqid(), 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $facultyBatch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'Faculty Demo']);
        $faculty = DB::table('student_records')->insertGetId(['academic_batch_id' => $facultyBatch,
            'roll' => 'FAC-1', 'name' => 'Faculty']);
        foreach (PrimeMockPaper::BATCHES as $grade => $batchName) {
            $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
                'academic_year' => '2026-2027', 'name' => $batchName]);
            $ids = [];
            foreach ([1, 2] as $n) $ids[] = DB::table('student_records')->insertGetId([
                'academic_batch_id' => $batch,
                'roll' => $grade === 10 ? '100'.$n : $grade.'00'.$n, 'name' => 'S'.$grade.$n]);
            // Wrong-roll record inside batch must also go.
            $wrong = DB::table('student_records')->insertGetId(['academic_batch_id' => $batch,
                'roll' => '9999', 'name' => 'Wrong']);
            DB::table('prime_mocks')->insert(['tenant_id' => $tenant->id,
                'title' => 'PRIME OT-08 Gr.'.$grade, 'grade' => $grade, 'questions' => '[]',
                'candidates' => json_encode(array_merge($ids, [$faculty, $wrong])),
                'seed' => 'x', 'settings' => '{}', 'created_at' => now(), 'updated_at' => now()]);
        }
        $dry = app(PrimeCleanCandidates::class)->run($tenant->id, true);
        $this->assertSame([4,4,4,4,4], array_column($dry, 'before'));
        $this->assertSame([2,2,2,2,2], array_column($dry, 'after'));
        $this->assertSame(4, count(json_decode(DB::table('prime_mocks')->first()->candidates, true)));
        app(PrimeCleanCandidates::class)->run($tenant->id);
        $again = app(PrimeCleanCandidates::class)->run($tenant->id);
        $this->assertSame([0,0,0,0,0], array_column($again, 'removed'));
        foreach (DB::table('prime_mocks')->get() as $m)
            $this->assertCount(2, json_decode($m->candidates, true));
    }
    public function test_refuses_when_removed_candidate_has_attempt(): void
    {
        $tenant = Tenant::create(['name' => 'S', 'slug' => 's-'.uniqid(), 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        foreach (PrimeMockPaper::BATCHES as $grade => $batchName) {
            $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
                'academic_year' => '2026-2027', 'name' => $batchName]);
            $sid = DB::table('student_records')->insertGetId(['academic_batch_id' => $batch,
                'roll' => $grade === 10 ? '1001' : $grade.'001', 'name' => 'S']);
            $mock = DB::table('prime_mocks')->insertGetId(['tenant_id' => $tenant->id,
                'title' => 'PRIME OT-08 Gr.'.$grade, 'grade' => $grade, 'questions' => '[]',
                'candidates' => json_encode([$sid, 999999]), 'seed' => 'x', 'settings' => '{}',
                'created_at' => now(), 'updated_at' => now()]);
            if ($grade === 6) {
                // Attempt by a real record not in batch: use another batch student.
                $other = DB::table('student_records')->insertGetId(['academic_batch_id' => $batch,
                    'roll' => '8888', 'name' => 'Other']);
                DB::table('prime_mocks')->where('id', $mock)
                    ->update(['candidates' => json_encode([$sid, $other])]);
                DB::table('prime_attempts')->insert(['prime_mock_id' => $mock,
                    'student_record_id' => $other, 'paper_set' => 'A',
                    'started_at' => time(), 'state' => '{}']);
            }
        }
        $this->expectException(\RuntimeException::class);
        app(PrimeCleanCandidates::class)->run($tenant->id);
    }
}
