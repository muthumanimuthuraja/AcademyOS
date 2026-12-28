<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\MockFpot1RestrictAa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MockFpot1RestrictAaTest extends TestCase
{
    use RefreshDatabase;
    public function test_only_aa_plus_faculty_bb_removed_attempts_preserved(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-'.uniqid(), 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $mk = function ($batch, $roll) use ($branch) {
            $b = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
                'academic_year' => '2026-2027', 'name' => $batch]);
            return DB::table('student_records')->insertGetId(['academic_batch_id' => $b,
                'roll' => $roll, 'name' => $roll]);
        };
        $aa1 = $mk('11-JEE-(2026-2027)', 'AA-11101');
        $aa2 = $mk('11-NEET-2026-2027', 'AA-11201');
        $bb = $mk('MVM-2 GR.11 JEE (2026 - 27)', 'BB-11101');
        $mock = DB::table('jee_mocks')->insertGetId(['tenant_id' => $tenant->id,
            'title' => 'JEE FP OT 1', 'grade' => 11, 'seed' => 's', 'questions' => '[]',
            'candidates' => json_encode([$aa1, $aa2, $bb]), 'settings' => '{}',
            'created_at' => now(), 'updated_at' => now()]);
        DB::table('jee_attempts')->insert(['jee_mock_id' => $mock,
            'student_record_id' => $aa1, 'paper_set' => 'A',
            'started_at' => time(), 'submitted_at' => time(), 'score' => 10, 'state' => '{}']);
        $dry = app(MockFpot1RestrictAa::class)->run($tenant->id, true);
        $this->assertSame(1, $dry['removed']);
        $this->assertCount(3, json_decode(DB::table('jee_mocks')->find($mock)->candidates, true));
        $r = app(MockFpot1RestrictAa::class)->run($tenant->id);
        $cands = json_decode(DB::table('jee_mocks')->find($mock)->candidates, true);
        $this->assertSame(2, $r['aa']); $this->assertSame(1, $r['removed']);
        $this->assertContains($aa1, $cands); $this->assertContains($aa2, $cands);
        $this->assertNotContains($bb, $cands);
        $this->assertSame(1, DB::table('jee_attempts')->where('jee_mock_id', $mock)->count());
        $this->assertSame(['11-JEE-(2026-2027)','11-NEET-2026-2027'],array_keys(json_decode(DB::table('jee_mocks')->find($mock)->settings,true)['entry_batch_rules']));
        $this->assertSame(0, app(MockFpot1RestrictAa::class)->run($tenant->id)['removed']);
    }
}
