<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\MockGt05RestrictCandidates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MockGt05RestrictCandidatesTest extends TestCase
{
    use RefreshDatabase;
    public function test_only_three_e_students_plus_faculty_attempts_preserved(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-'.uniqid(), 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'E - JEE(2026-27)']);
        $ids = [];
        foreach (array_merge(MockGt05RestrictCandidates::ROLLS, ['A-12101']) as $roll)
            $ids[$roll] = DB::table('student_records')->insertGetId(
                ['academic_batch_id' => $batch, 'roll' => $roll, 'name' => $roll]);
        $mock = DB::table('jee_mocks')->insertGetId(['tenant_id' => $tenant->id,
            'title' => 'JEE GT 05', 'grade' => 12, 'seed' => 's', 'questions' => '[]',
            'candidates' => json_encode(array_values($ids)), 'settings' => '{}',
            'created_at' => now(), 'updated_at' => now()]);
        DB::table('jee_attempts')->insert(['jee_mock_id' => $mock,
            'student_record_id' => $ids['E-12102'], 'paper_set' => 'A',
            'started_at' => time(), 'submitted_at' => time(), 'score' => 10, 'state' => '{}']);
        $r = app(MockGt05RestrictCandidates::class)->run($tenant->id);
        $cands = json_decode(DB::table('jee_mocks')->find($mock)->candidates, true);
        $this->assertSame(3, $r['after']); $this->assertSame(1, $r['removed']);
        $this->assertNotContains($ids['A-12101'], $cands);
        $this->assertSame(1, DB::table('jee_attempts')->where('jee_mock_id', $mock)->count());
        $this->assertSame(0, app(MockGt05RestrictCandidates::class)->run($tenant->id)['removed']);
    }
}
