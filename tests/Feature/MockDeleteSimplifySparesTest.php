<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\MockDeleteSimplifySpares;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MockDeleteSimplifySparesTest extends TestCase
{
    use RefreshDatabase;

    private int $tenant;
    private int $mock;
    private array $ids = [];

    private function seedSpares(): void
    {
        $this->tenant = DB::table('tenants')->insertGetId([
            'name' => 'Simplify', 'slug' => 'simplify', 'type' => 'academy',
            'status' => 'active']);
        $branch = DB::table('branches')->insertGetId([
            'tenant_id' => $this->tenant, 'code' => 'MAIN',
            'name' => 'Main', 'active' => true]);
        foreach (MockDeleteSimplifySpares::TARGETS as $batch => [$from, $to]) {
            $batchId = DB::table('academic_batches')->insertGetId([
                'branch_id' => $branch, 'name' => $batch,
                'academic_year' => '2026-2027']);
            // One real student who must survive.
            $realRoll = $batch === 'A - JEE(2026-27)' ? 'A-12101' : 'A-12201';
            $this->ids[$realRoll] = DB::table('student_records')->insertGetId([
                'academic_batch_id' => $batchId, 'roll' => $realRoll,
                'name' => 'REAL STUDENT']);
            for ($n = $from; $n <= $to; $n++) {
                $roll = 'A-'.$n;
                $this->ids[$roll] = DB::table('student_records')->insertGetId([
                    'academic_batch_id' => $batchId, 'roll' => $roll,
                    'name' => 'SIMPLIFY - '.($n - $from + 1)]);
                $user = User::factory()->create();
                DB::table('student_account_links')->insert([
                    'tenant_id' => $this->tenant,
                    'student_record_id' => $this->ids[$roll],
                    'user_id' => $user->id, 'verified_at' => now()]);
            }
        }
        $this->mock = DB::table('jee_mocks')->insertGetId([
            'tenant_id' => $this->tenant, 'title' => 'JEE GT 01', 'grade' => 12,
            'questions' => '[]', 'seed' => 'x',
            'candidates' => json_encode(array_values($this->ids)),
            'settings' => json_encode([
                'entry_roll_rules' => ['rolls' => ['A-12169', 'A-12101'],
                    'record_ids' => [$this->ids['A-12169'], $this->ids['A-12101']]],
                'violation_roll_limits' => ['A-12169' => 10],
            ])]);
    }

    public function test_deletes_spares_logins_candidates_idempotent(): void
    {
        $this->seedSpares();
        $svc = app(MockDeleteSimplifySpares::class);
        $dry = $svc->run($this->tenant, true);
        $this->assertSame(20, $dry['spares_found']);
        $this->assertSame(22, $dry['records_before']);
        $this->assertSame(2, $dry['records_after']);
        $this->assertSame(20, DB::table('student_records')
            ->where('name', 'like', 'SIMPLIFY%')->count());

        $r = $svc->run($this->tenant);
        $this->assertSame(20, $r['records_deleted']);
        $this->assertSame(20, $r['users_deleted']);
        $this->assertSame(20, $r['candidates_removed']);
        $this->assertSame(2, DB::table('student_records')->count());
        $this->assertSame(0, DB::table('student_account_links')->count());
        $mock = DB::table('jee_mocks')->find($this->mock);
        $this->assertSame([$this->ids['A-12101'], $this->ids['A-12201']],
            json_decode($mock->candidates, true));
        $s = json_decode($mock->settings, true);
        $this->assertSame(['A-12101'], $s['entry_roll_rules']['rolls']);
        $this->assertSame([], $s['violation_roll_limits']);

        $again = $svc->run($this->tenant);
        $this->assertSame(0, $again['spares_found']);
        $this->assertSame(0, $again['records_deleted']);
    }

    public function test_refuses_when_spare_has_submitted_attempt(): void
    {
        $this->seedSpares();
        DB::table('jee_attempts')->insert([
            'jee_mock_id' => $this->mock,
            'student_record_id' => $this->ids['A-12169'],
            'paper_set' => 'A', 'started_at' => 100, 'submitted_at' => 200,
            'score' => 50, 'state' => '{}']);
        try {
            app(MockDeleteSimplifySpares::class)->run($this->tenant);
            $this->fail('Expected refusal');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('A-12169', $e->getMessage());
        }
        $this->assertSame(22, DB::table('student_records')->count());
    }

    public function test_refuses_when_roll_named_real_student(): void
    {
        $this->seedSpares();
        DB::table('student_records')->where('id', $this->ids['A-12233'])
            ->update(['name' => 'REAL GIRL']);
        $this->expectException(\RuntimeException::class);
        app(MockDeleteSimplifySpares::class)->run($this->tenant, true);
    }

    public function test_deletes_unsubmitted_attempts_with_spares(): void
    {
        $this->seedSpares();
        DB::table('jee_attempts')->insert([
            'jee_mock_id' => $this->mock,
            'student_record_id' => $this->ids['A-12169'],
            'paper_set' => 'A', 'started_at' => 100, 'submitted_at' => null,
            'score' => 0, 'state' => '{}']);
        DB::table('mock_answer_changes')->insert([
            'tenant_id' => $this->tenant, 'track' => 'jee',
            'mock_id' => $this->mock,
            'student_record_id' => $this->ids['A-12169'],
            'question_number' => 1, 'paper_index' => 1,
            'changed_at_ts' => 110, 'seconds_from_start' => 10,
            'phase' => 'writing']);
        $svc = app(MockDeleteSimplifySpares::class);
        $dry = $svc->run($this->tenant, true);
        $this->assertSame(1, $dry['unsubmitted_attempts_to_delete']);
        $this->assertSame(0, $dry['submitted_attempts']);
        $r = $svc->run($this->tenant);
        $this->assertSame(1, $r['unsubmitted_attempts_deleted']);
        $this->assertSame(20, $r['records_deleted']);
        $this->assertSame(0, DB::table('jee_attempts')->count());
        $this->assertSame(0, DB::table('mock_answer_changes')->count());
        $this->assertSame(2, DB::table('student_records')->count());
    }
}
