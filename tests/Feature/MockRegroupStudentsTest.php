<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\MockRegroupStudents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MockRegroupStudentsTest extends TestCase
{
    use RefreshDatabase;

    private int $tenant;
    private array $batchIds = [];
    private array $ids = []; // "batch|roll" => record id

    private function seedAll(): void
    {
        $this->tenant = DB::table('tenants')->insertGetId([
            'name' => 'Simplify', 'slug' => 'simplify', 'type' => 'academy',
            'status' => 'active']);
        $branch = DB::table('branches')->insertGetId([
            'tenant_id' => $this->tenant, 'code' => 'MAIN',
            'name' => 'Main', 'active' => true]);
        $mkBatch = function (string $name) use ($branch) {
            return $this->batchIds[$name] = DB::table('academic_batches')
                ->insertGetId(['branch_id' => $branch, 'name' => $name,
                    'academic_year' => '2026-2027']);
        };
        $add = function (string $batch, string $roll, string $name) {
            $id = DB::table('student_records')->insertGetId([
                'academic_batch_id' => $this->batchIds[$batch],
                'roll' => $roll, 'name' => $name]);
            return $this->ids["$batch|$roll"] = $id;
        };
        $rollsFor = function (string $batch, int $count): array {
            if ($batch === 'MVM-2-NEET (2026-2027)')
                return array_merge(['12105'], array_map(
                    fn ($i) => (string) (12200 + $i), range(1, 8)));
            $start = match (true) {
                str_contains($batch, '11') && str_contains($batch, 'NEET') => 11201,
                str_contains($batch, '11') => 11101,
                str_contains($batch, 'NEET') => 12201,
                str_contains($batch, 'JEE') => 12101,
                str_starts_with($batch, '10') => 1001,
                default => ((int) preg_replace('/\D/', '', $batch)[0]) * 1000 + 1,
            };
            return array_map(fn ($i) => (string) ($start + $i), range(0, $count - 1));
        };
        foreach (MockRegroupStudents::EXPECTED as $batch => $count) {
            $mkBatch($batch);
            foreach ($rollsFor($batch, $count) as $roll) {
                $name = "Student $batch $roll";
                if ($roll === '12105' && str_contains($batch, 'MVM-2 -JEE')) $name = 'KIRUTHIKA B';
                if ($roll === '12105' && ($batch === 'A - JEE(2026-27)'
                    || $batch === 'MVM-2-NEET (2026-2027)')) $name = 'THAYALAN S';
                $add($batch, $roll, $name);
            }
        }
        $mkBatch('Simplify JEE');
        foreach (MockRegroupStudents::MERGES as $roll => [$name]) {
            $add('Simplify JEE', (string) $roll, $name);
        }
        foreach (MockRegroupStudents::SPARE_ROLLS as $i => $roll) {
            $add('Simplify JEE', $roll, 'SIMPLIFY-'.(10 + $i));
        }
        $mkBatch('Faculty Demo');
        for ($i = 1; $i <= 50; $i++) $add('Faculty Demo', "FAC-FACULTY$i", "Faculty $i");
        for ($i = 1; $i <= 35; $i++) $add('Faculty Demo', sprintf('FAC-SES%03d', $i), "Staff $i");
        $add('Faculty Demo', 'FACULTY-DEMO', 'Faculty Demo (Student View)');
        $mkBatch('Simplified Batch');
        $add('Simplified Batch', '001', 'Mr Muthumani M');

        // Logins for a few; the rest must be created by regroup.
        foreach (['Simplify JEE|13031', 'CVM-JEE-(2026-2027)|12102',
                  'Faculty Demo|FAC-FACULTY1', 'GR.6-MVM-2 (2026-27)|6001'] as $key) {
            $user = User::factory()->create(['password' => 'old-password']);
            DB::table('student_account_links')->insert([
                'tenant_id' => $this->tenant,
                'student_record_id' => $this->ids[$key],
                'user_id' => $user->id, 'verified_at' => now()]);
        }

        // JEE mock: candidates + GT-02 style gate for the three.
        $three = [$this->ids['Simplify JEE|13031'], $this->ids['Simplify JEE|13032'],
            $this->ids['Simplify JEE|13033']];
        $this->jeeMock = DB::table('jee_mocks')->insertGetId([
            'tenant_id' => $this->tenant, 'title' => 'JEE GT 02', 'grade' => 12,
            'questions' => '[]', 'seed' => 'x',
            'candidates' => json_encode(array_merge($three, [
                $this->ids['A - JEE(2026-27)|12101'],
                $this->ids['Faculty Demo|FAC-FACULTY1'],
                $this->ids['Simplify JEE|13029']])),
            'settings' => json_encode([
                'entry_closed' => false,
                'entry_batch_rules' => ['Simplify JEE' => ['opens_at' => null]],
                'entry_roll_rules' => ['rolls' => ['13031', '13032', '13033'],
                    'record_ids' => $three, 'batch' => 'Simplify JEE',
                    'opens_at' => null],
                'violation_roll_limits' => ['13031' => 10, '13032' => 10, '13033' => 10],
            ])]);
        // Attempts: 13031 submitted (wins), target in-progress (loses).
        DB::table('jee_attempts')->insert([
            ['jee_mock_id' => $this->jeeMock,
             'student_record_id' => $this->ids['Simplify JEE|13031'],
             'paper_set' => 'A', 'started_at' => 100, 'submitted_at' => 200,
             'score' => 174, 'state' => '{}'],
            ['jee_mock_id' => $this->jeeMock,
             'student_record_id' => $this->ids['CVM-JEE-(2026-2027)|12102'],
             'paper_set' => 'B', 'started_at' => 100, 'submitted_at' => null,
             'score' => null, 'state' => '{}'],
            ['jee_mock_id' => $this->jeeMock,
             'student_record_id' => $this->ids['Simplify JEE|13015'],
             'paper_set' => 'A', 'started_at' => 100, 'submitted_at' => 200,
             'score' => 137, 'state' => '{}'],
        ]);
        $this->primeMock = DB::table('prime_mocks')->insertGetId([
            'tenant_id' => $this->tenant, 'title' => 'PRIME OT-08 Gr.6',
            'grade' => 6, 'questions' => '[]', 'seed' => 'x',
            'candidates' => json_encode([$this->ids['6F (2026-2027)|6001']]),
            'settings' => json_encode(['entry_closed' => true])]);
    }

    private int $jeeMock;
    private int $primeMock;

    public function test_regroup_dry_run_then_apply_then_idempotent(): void
    {
        $this->seedAll();
        $svc = app(MockRegroupStudents::class);

        $dry = $svc->run($this->tenant, true);
        $this->assertSame(558, $dry['records_before']);
        $this->assertSame(468, $dry['records_after']);
        $this->assertSame(175, $dry['prime_students']);
        $this->assertSame(257, $dry['simplify_students']);
        $this->assertSame(36, $dry['staff_faculty_kept']);
        $this->assertSame(432, $dry['rolls_to_prefix']);
        $this->assertSame(32, $dry['merges']); // 31 x 13xxx + Thayalan dup
        $this->assertSame(58, $dry['deletes']); // 7 spares + 50 faculty + 1
        $this->assertSame(2, $dry['attempts_to_transfer']);
        $this->assertSame(1, $dry['attempt_conflicts']);
        $this->assertDatabaseCount('student_records', 558); // dry: untouched

        $r = $svc->run($this->tenant);
        $this->assertSame(90, $r['records_deleted']);
        $this->assertDatabaseCount('student_records', 468);
        // Rolls prefixed, no duplicates, Thayalan A / Kiruthika B.
        $rolls = DB::table('student_records')->pluck('roll');
        $this->assertSame($rolls->count(), $rolls->unique()->count());
        $this->assertTrue($rolls->contains('A-12105'));
        $this->assertTrue($rolls->contains('B-12105'));
        $this->assertTrue($rolls->contains('E-12102'));
        $this->assertTrue($rolls->contains('B-6001'));
        $this->assertFalse($rolls->contains('13031'));
        // Attempts transferred; submitted 174 kept on E-12102 record.
        $attempt = DB::table('jee_attempts')
            ->where('student_record_id', $this->ids['CVM-JEE-(2026-2027)|12102'])->first();
        $this->assertSame(174, (int) $attempt->score);
        $this->assertDatabaseCount('jee_attempts', 2);
        // Candidates mapped/deduped, deleted removed; prime B added.
        $cands = json_decode(DB::table('jee_mocks')->find($this->jeeMock)->candidates, true);
        $this->assertContains($this->ids['CVM-JEE-(2026-2027)|12102'], $cands);
        $this->assertContains($this->ids['CVM-NEET-(2026-2027)|12204'], $cands);
        $this->assertNotContains($this->ids['Simplify JEE|13031'], $cands);
        $this->assertNotContains($this->ids['Faculty Demo|FAC-FACULTY1'], $cands);
        $primeCands = json_decode(DB::table('prime_mocks')->find($this->primeMock)->candidates, true);
        $this->assertContains($this->ids['GR.6-MVM-2 (2026-27)|6001'], $primeCands);
        $this->assertCount(33 + 18, $primeCands);
        // Gate: only the three E- rolls, CVM batches, violation 10.
        $s = json_decode(DB::table('jee_mocks')->find($this->jeeMock)->settings, true);
        $this->assertSame(['E-12102', 'E-12109', 'E-12204'], $s['entry_roll_rules']['rolls']);
        $this->assertSame(['CVM-JEE-(2026-2027)', 'CVM-NEET-(2026-2027)'],
            array_keys($s['entry_batch_rules']));
        $this->assertSame(10, $s['violation_roll_limits']['E-12102']);
        // Password = new roll; login created where missing.
        $link = DB::table('student_account_links')
            ->where('student_record_id', $this->ids['CVM-NEET-(2026-2027)|12204'])->first();
        $this->assertNotNull($link);
        $this->assertTrue(Hash::check('E-12204',
            DB::table('users')->find($link->user_id)->password));

        // Login heads: Simplify JEE + E- roll; Prime Foundation + B- roll.
        $this->post('/login', ['account_type' => 'student',
            'class_id' => (string) $this->batchIds['Simplify JEE'],
            'roll' => 'E-12204', 'password' => 'E-12204'])->assertRedirect('/neet');
        $this->post('/logout');
        $this->post('/login', ['account_type' => 'student', 'class_id' => 'prime',
            'roll' => 'B-6001', 'password' => 'B-6001'])->assertRedirect('/prime');
        $this->post('/logout');
        $this->post('/login', ['account_type' => 'student', 'class_id' => 'prime',
            'roll' => 'A-6001', 'password' => 'A-6001'])->assertRedirect('/prime');
        $this->post('/logout');

        // Idempotent second run.
        $again = $svc->run($this->tenant);
        $this->assertSame(0, $again['merges']);
        $this->assertSame(0, $again['deletes']);
        $this->assertSame(0, $again['records_deleted']);
        $this->assertDatabaseCount('student_records', 468);
    }

    public function test_regroup_refuses_unexpected_record(): void
    {
        $this->seedAll();
        DB::table('student_records')->insert([
            'academic_batch_id' => $this->batchIds['A - JEE(2026-27)'],
            'roll' => '12999', 'name' => 'Extra Student']);
        $this->expectException(\RuntimeException::class);
        app(MockRegroupStudents::class)->run($this->tenant, true);
    }
}
