<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\MockAddSimplifyJeeThree;
use App\Services\MockExamEmergencyExtend;
use App\Services\MockExamSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
/** Muthu 2026-12-22: 13031-13033 named + 13034-13038 spare seats,
 *  candidates on JEE GT 01-14; GT-02/03/04 open only for
 *  13031-13033, GT-01/GT-05-14 and results unchanged. */
class MockAddSimplifyJeeThreeTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_named_five_spares_added_candidates_gt01_to_gt14(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-'.uniqid(), 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'Simplify JEE']);
        $existing = DB::table('student_records')->insertGetId(['academic_batch_id' => $batch,
            'roll' => '13001', 'name' => 'DHARSAN B']);
        $mockIds = [];
        foreach (range(1, 14) as $n) {
            $mockIds[$n] = DB::table('jee_mocks')->insertGetId([
                'tenant_id' => $tenant->id, 'title' => sprintf('JEE GT %02d', $n),
                'grade' => 12, 'seed' => 'seed', 'questions' => '[]',
                'candidates' => json_encode([$existing]),
                'settings' => json_encode(match ($n) {
                    // GT-02 postponed seven: past date band + seven roll rules.
                    2 => ['entry_closed' => true, 'exam_date' => '2026-12-20',
                        'start_time' => '08:00', 'end_time' => null,
                        'entry_batch_rules' => ['Simplify JEE' => ['opens_at' => '2026-12-20T02:30:00+00:00']],
                        'entry_roll_rules' => ['rolls' => ['13022','13023','13024','13025','13026','13027','13028'],
                            'record_ids' => [], 'batch' => 'Simplify JEE',
                            'opens_at' => '2026-12-20T02:30:00+00:00'],
                        'result_mode' => 'immediate', 'result_posted' => true,
                        'result_publish_at' => null],
                    3, 4 => ['entry_closed' => true, 'result_mode' => 'later',
                        'result_posted' => false, 'result_publish_at' => null],
                    default => ['entry_closed' => $n !== 1],
                }),
                'created_at' => now(), 'updated_at' => now()]);
        }

        $seven = DB::table('student_records')->insertGetId(['academic_batch_id' => $batch,
            'roll' => '13022', 'name' => 'VIJAYA VAHINI S']);
        $settingsBefore = DB::table('jee_mocks')->orderBy('id')->pluck('settings', 'id')->all();

        // Dry run writes nothing but reports gate changes.
        $dryGate = app(MockAddSimplifyJeeThree::class)->run($tenant->id, true);
        $this->assertSame(['JEE GT 01', 'JEE GT 02', 'JEE GT 03', 'JEE GT 04'],
            array_column($dryGate['gates'], 'title'));
        $this->assertSame([true, true, true, true], array_column($dryGate['gates'], 'changed'));
        $this->assertSame(['13022','13023','13024','13025','13026','13027','13028'],
            $dryGate['gates'][1]['before']['roll_rules_rolls']);
        $this->assertSame(['13031', '13032', '13033'],
            $dryGate['gates'][1]['after']['roll_rules_rolls']);
        $this->assertFalse($dryGate['gates'][1]['after']['entry_closed']);
        $this->assertNull($dryGate['gates'][1]['after']['exam_date']);
        // GT-01 dry gate: entry unchanged, only violation map added.
        $this->assertFalse($dryGate['gates'][0]['before']['entry_closed']);
        $this->assertFalse($dryGate['gates'][0]['after']['entry_closed']);
        $this->assertNull($dryGate['gates'][0]['before']['violation_roll_limits']);
        $this->assertSame([13031 => 10, 13032 => 10, 13033 => 10],
            $dryGate['gates'][0]['after']['violation_roll_limits']);
        $this->assertSame($settingsBefore,
            DB::table('jee_mocks')->orderBy('id')->pluck('settings', 'id')->all());
        $dry = app(MockAddSimplifyJeeThree::class)->run($tenant->id, true);
        $this->assertSame(8, $dry['papers'][3]['candidates_added']);
        $this->assertSame(0, DB::table('student_records')->where('roll', '13031')->count());

        $r = app(MockAddSimplifyJeeThree::class)->run($tenant->id);
        $this->assertSame(['added', 'added', 'added'],
            array_column(array_slice($r['students'], 0, 3), 'action'));
        $names = DB::table('student_records')->where('academic_batch_id', $batch)
            ->whereIn('roll', array_keys(MockAddSimplifyJeeThree::STUDENTS))
            ->orderBy('roll')->pluck('name', 'roll')->all();
        $this->assertSame(array_values(MockAddSimplifyJeeThree::STUDENTS),
            array_values($names));
        // Login password = roll for a named student and a spare seat.
        foreach (['13031', '13038'] as $roll) {
            $rec = DB::table('student_records')->where('roll', $roll)->first();
            $link = DB::table('student_account_links')
                ->where('student_record_id', $rec->id)->first();
            $user = DB::table('users')->where('id', $link->user_id)->first();
            $this->assertTrue(Hash::check($roll, $user->password));
            $this->assertFalse((bool) $user->must_change_password);
        }
        // All 8 candidates on every GT 01-14; entry settings untouched.
        $newIds = DB::table('student_records')->where('academic_batch_id', $batch)
            ->whereIn('roll', array_keys(MockAddSimplifyJeeThree::STUDENTS))
            ->pluck('id')->map(fn ($i) => (int) $i)->all();
        foreach ($mockIds as $n => $mockId) {
            $mock = DB::table('jee_mocks')->find($mockId);
            $cands = array_map('intval', json_decode($mock->candidates, true));
            $this->assertSame([], array_values(array_diff($newIds, $cands)), "GT $n candidates");
            $this->assertCount(9, $cands);
            $this->assertSame($n >= 5, json_decode($mock->settings, true)['entry_closed'],
                "GT $n entry_closed");
        }
        // Gates: GT-02/03/04 open only for 13031-13033; seven + others closed.
        $svc = app(MockExamSettings::class);
        $namedIds = DB::table('student_records')->where('academic_batch_id', $batch)
            ->whereIn('roll', ['13031', '13032', '13033'])->orderBy('roll')->pluck('id')
            ->map(fn ($i) => (int) $i)->all();
        foreach ([2, 3, 4] as $n) {
            $mock = DB::table('jee_mocks')->find($mockIds[$n]);
            $s = $svc->get($mock);
            $this->assertFalse($s['entry_closed']);
            $this->assertNull($s['exam_date']);
            $this->assertSame(['13031', '13032', '13033'], $s['entry_roll_rules']['rolls']);
            $this->assertSame($namedIds, $s['entry_roll_rules']['record_ids']);
            $this->assertSame(['Simplify JEE' => ['opens_at' => null]], $s['entry_batch_rules']);
            foreach ($namedIds as $id)
                $this->assertSame('open', $svc->entryStateForRecord($mock, $id)['state'], "GT $n named");
            $this->assertSame('closed', $svc->entryStateForRecord($mock, $seven)['state'], "GT $n seven");
            $this->assertSame('closed', $svc->entryStateForRecord($mock, $existing)['state'], "GT $n other");
        }
        // Results unchanged: GT-02 immediate/posted, GT-03/04 later/unposted.
        $gt02 = $svc->get(DB::table('jee_mocks')->find($mockIds[2]));
        $this->assertSame('immediate', $gt02['result_mode']);
        $this->assertTrue($gt02['result_posted']);
        foreach ([3, 4] as $n) {
            $s = $svc->get(DB::table('jee_mocks')->find($mockIds[$n]));
            $this->assertSame('later', $s['result_mode']);
            $this->assertFalse($s['result_posted']);
        }
        // Violation limit 10 total for the three on GT-01..04 only.
        foreach ([1, 2, 3, 4] as $n) {
            $mock = DB::table('jee_mocks')->find($mockIds[$n]);
            $this->assertSame([13031 => 10, 13032 => 10, 13033 => 10],
                $svc->get($mock)['violation_roll_limits'], "GT $n violation map");
            foreach (['13031', '13032', '13033'] as $roll)
                $this->assertSame(10, MockExamEmergencyExtend::violationLimitFor([], $mock, $roll));
            $this->assertSame(3, MockExamEmergencyExtend::violationLimitFor([], $mock, '13001'));
            $this->assertSame(3, MockExamEmergencyExtend::violationLimitFor([], $mock, '13034'));
        }
        foreach ([5, 14] as $n) {
            $mock = DB::table('jee_mocks')->find($mockIds[$n]);
            $this->assertArrayNotHasKey('violation_roll_limits', $svc->get($mock));
            $this->assertSame(3, MockExamEmergencyExtend::violationLimitFor([], $mock, '13031'));
        }
        // Emergency relief above 10 still wins; expired relief falls back to 10.
        $gt04 = DB::table('jee_mocks')->find($mockIds[4]);
        $this->assertSame(999999, MockExamEmergencyExtend::violationLimitFor(
            ['violation_limit' => 999999, 'violation_limit_until' => now()->timestamp + 3600], $gt04, '13031'));
        $this->assertSame(10, MockExamEmergencyExtend::violationLimitFor(
            ['violation_limit' => 999999, 'violation_limit_until' => now()->timestamp - 10], $gt04, '13031'));
        // GT-01: only violation key merged, other raw keys identical.
        $gt01Before = json_decode($settingsBefore[$mockIds[1]], true);
        $gt01After = json_decode(DB::table('jee_mocks')->find($mockIds[1])->settings, true);
        unset($gt01After['violation_roll_limits']);
        $this->assertSame($gt01Before, $gt01After, 'GT 01 entry untouched');
        // GT-05..14 settings byte-identical to before.
        foreach ([5, 14] as $n)
            $this->assertSame($settingsBefore[$mockIds[$n]],
                DB::table('jee_mocks')->find($mockIds[$n])->settings, "GT $n untouched");

        // Idempotent second run.
        $r2 = app(MockAddSimplifyJeeThree::class)->run($tenant->id);
        $this->assertSame(['existing'], array_unique(array_column($r2['students'], 'action')));
        $this->assertSame([0], array_unique(array_column($r2['papers'], 'candidates_added')));
        $this->assertSame([false, false, false, false], array_column($r2['gates'], 'changed'));
        $this->assertSame(10, DB::table('student_records')
            ->where('academic_batch_id', $batch)->count());

        // Auto-submit: 13031 survives 9 violations on GT-04, submits at 10;
        // a normal student still auto-submits at 3.
        $attempts = app(\App\Services\JeeMockAttempts::class);
        $gt04mock = DB::table('jee_mocks')->find($mockIds[4]);
        foreach ([[$namedIds[0], 10], [$existing, 3]] as [$recId, $limit]) {
            DB::table('jee_attempts')->insert(['jee_mock_id' => $mockIds[4],
                'student_record_id' => $recId, 'paper_set' => 'O',
                'started_at' => now()->timestamp - 1000, 'submitted_at' => null,
                'score' => 0, 'state' => '{}']);
            for ($i = 1; $i <= $limit; $i++) {
                $this->travel(3)->seconds();
                $a = $attempts->update($gt04mock, $recId, ['violation' => 'tab_hidden']);
                if ($i < $limit) $this->assertNull($a->submitted_at, "violation $i/$limit");
                else $this->assertNotNull($a->submitted_at, "violation $i/$limit auto-submit");
            }
            $st = json_decode($a->state, true);
            $this->assertSame($limit, $st['violation_count']);
            $this->assertSame('cbt_lock_violations', $st['auto_submitted_reason']);
        }
    }

    public function test_refuses_to_rename_existing_real_name(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-'.uniqid(), 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'Simplify JEE']);
        DB::table('student_records')->insert(['academic_batch_id' => $batch,
            'roll' => '13031', 'name' => 'SOMEONE ELSE']);
        foreach (range(1, 14) as $n) {
            DB::table('jee_mocks')->insert(['tenant_id' => $tenant->id,
                'title' => sprintf('JEE GT %02d', $n), 'grade' => 12, 'seed' => 'seed',
                'questions' => '[]', 'candidates' => '[]', 'settings' => '{}',
                'created_at' => now(), 'updated_at' => now()]);
        }
        $this->expectException(\RuntimeException::class);
        app(MockAddSimplifyJeeThree::class)->run($tenant->id);
    }
}
