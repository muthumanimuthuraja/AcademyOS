<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\MockExamSettings;
use App\Services\MockGt02SevenStudents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
/** GT-02 only for rolls 13022-13028 Sun 2026-12-20 08:00, results
 *  immediate; other Simplify JEE students stay closed. */
class MockGt02SevenStudentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seven_students_renamed_and_gt02_roll_restricted(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-'.uniqid(), 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'Simplify JEE']);
        $ids = [];
        foreach (array_merge(array_keys(MockGt02SevenStudents::STUDENTS), ['13001']) as $i => $roll) {
            $ids[$roll] = DB::table('student_records')->insertGetId(['academic_batch_id' => $batch,
                'roll' => $roll, 'name' => 'SIMPLIFY-'.($i + 3)]);
        }
        $mk = fn (string $title, array $cands, array $settings) => DB::table('jee_mocks')->insertGetId([
            'tenant_id' => $tenant->id, 'title' => $title, 'grade' => 12, 'seed' => 'seed',
            'questions' => '[]', 'candidates' => json_encode($cands),
            'settings' => json_encode($settings), 'created_at' => now(), 'updated_at' => now()]);
        $gt02 = $mk('JEE GT 02', [$ids['13001']], ['entry_closed' => true]);
        $gt13 = $mk('JEE GT 13', [], ['entry_closed' => true, 'exam_date' => '2026-12-21',
            'start_time' => '13:00', 'result_mode' => 'later']);

        $r = app(MockGt02SevenStudents::class)->run($tenant->id);
        $this->assertSame('VIJAYA VAHINI S',
            DB::table('student_records')->where('id', $ids['13022'])->value('name'));
        $this->assertSame('YOGESHWARAN S',
            DB::table('student_records')->where('id', $ids['13028'])->value('name'));
        $this->assertCount(7, $r['gt13']['added']);
        $mock = DB::table('jee_mocks')->find($gt02);
        $s = app(MockExamSettings::class)->get($mock);
        $this->assertSame('immediate', $s['result_mode']);
        $this->assertNull($s['result_publish_at']);
        $this->assertSame(array_keys(MockGt02SevenStudents::STUDENTS), $s['entry_roll_rules']['rolls']);
        // GT-13 schedule untouched.
        $s13 = app(MockExamSettings::class)->get(DB::table('jee_mocks')->find($gt13));
        $this->assertSame('2026-12-21', $s13['exam_date']);
        $this->assertTrue($s13['entry_closed']);

        $svc = app(MockExamSettings::class);
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00', 'Asia/Kolkata'));
        $this->assertSame('upcoming', $svc->entryStateForRecord($mock, $ids['13022'])['state']);
        $this->assertSame('closed', $svc->entryStateForRecord($mock, $ids['13001'])['state']);
        Carbon::setTestNow(Carbon::parse('2026-12-20 08:05', 'Asia/Kolkata'));
        $this->assertSame('open', $svc->entryStateForRecord($mock, $ids['13028'])['state']);
        $this->assertSame('closed', $svc->entryStateForRecord($mock, $ids['13001'])['state']);
        Carbon::setTestNow();
        // Idempotent second run.
        $r2 = app(MockGt02SevenStudents::class)->run($tenant->id);
        $this->assertSame([], $r2['gt02']['added']);
        $this->assertFalse($r2['students'][0]['record_changed']);
    }
}
