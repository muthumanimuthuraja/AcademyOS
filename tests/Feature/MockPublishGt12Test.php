<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\MockExamSettings;
use App\Services\MockQuestionValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
/** GT-12 (2026-12-15): JEE Simplify JEE only 16.12.2026 08:00 entry,
 *  results 16:00; NEET entry closed; all other gates closed. */
class MockPublishGt12Test extends TestCase
{
    use RefreshDatabase;
    public function test_publish_gt12_gates_candidates_and_idempotent(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 09:00', 'Asia/Kolkata'));
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-gt12', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $mk = function ($batch, $roll, $name) use ($branch) {
            $b = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
                'academic_year' => '2026-2027', 'name' => $batch]);
            return DB::table('student_records')->insertGetId(['academic_batch_id' => $b,
                'roll' => $roll, 'name' => $name]);
        };
        $aJee = $mk('A - JEE(2026-27)', '12101', 'Asha');
        $simplify = $mk('Simplify JEE', '13001', 'Bala');
        $aNeet = $mk('A - NEET(2026-27)', '12201', 'Chitra');
        $otherId = DB::table('jee_mocks')->insertGetId(['tenant_id' => $tenant->id,
            'title' => 'JEE GT 11', 'grade' => 12, 'seed' => 'x',
            'settings' => json_encode(['entry_closed' => false]),
            'questions' => '[]', 'candidates' => '[]',
            'created_at' => now(), 'updated_at' => now()]);

        $this->assertSame(0, Artisan::call('mock:publish-gt12', ['tenant' => 'school-gt12', '--dry-run' => true]));
        $this->assertSame(1, DB::table('jee_mocks')->count());

        $this->assertSame(0, Artisan::call('mock:publish-gt12', ['tenant' => 'school-gt12']));
        $settings = app(MockExamSettings::class);
        $validator = app(MockQuestionValidator::class);
        $jee = DB::table('jee_mocks')->where('title', 'JEE GT 12')->first();
        $neet = DB::table('neet_mocks')->where('title', 'NEET GT 12')->first();
        $this->assertNotNull($jee); $this->assertNotNull($neet);
        $this->assertCount(75, json_decode($jee->questions, true));
        $this->assertCount(180, json_decode($neet->questions, true));
        $this->assertSame([$aJee, $simplify], json_decode($jee->candidates, true));
        $this->assertSame([$aNeet], json_decode($neet->candidates, true));
        // Simplify upcoming with countdown target, A-JEE closed, NEET closed.
        $this->assertSame('upcoming', $settings->entryStateForRecord($jee, $simplify)['state']);
        $this->assertNotNull($settings->entryStateForRecord($jee, $simplify)['target']);
        $this->assertSame('closed', $settings->entryStateForRecord($jee, $aJee)['state']);
        $this->assertTrue($settings->entryClosed($neet));
        $this->assertFalse($settings->resultVisible($jee));
        // Exam Wed 16.12.2026: Simplify entry 08:00 IST, results 16:00 IST.
        $jeeSettings = $settings->get($jee); $neetSettings = $settings->get($neet);
        $this->assertSame('2026-12-16', $jeeSettings['exam_date']);
        $this->assertSame('2026-12-16', $neetSettings['exam_date']);
        $this->assertSame('2026-12-16T02:30:00+00:00',
            $jeeSettings['entry_batch_rules']['Simplify JEE']['opens_at']);
        $this->assertSame('2026-12-16T10:30:00+00:00', $jeeSettings['result_publish_at']);
        $this->assertSame('2026-12-16T10:30:00+00:00', $neetSettings['result_publish_at']);
        // GT11 entry open home self-test, candidates A+Simplify.
        $other = DB::table('jee_mocks')->find($otherId);
        $this->assertFalse($settings->entryClosed($other));
        $this->assertTrue($settings->entryOpen($other));
        $this->assertSame([$aJee, $simplify], json_decode($other->candidates, true));
        foreach (['jee' => $jee, 'neet' => $neet] as $track => $mock) {
            foreach (json_decode($mock->questions, true) as $row) {
                $this->assertSame([], $validator->errors($row, $track),
                    "$track Q{$row['source_number']} validator clean");
            }
        }
        // Idempotent.
        $this->assertSame(0, Artisan::call('mock:publish-gt12', ['tenant' => 'school-gt12']));
        $this->assertSame($jee->id, DB::table('jee_mocks')->where('title', 'JEE GT 12')->value('id'));
        $this->assertSame(2, DB::table('jee_mocks')->count());
        $this->assertSame(1, DB::table('neet_mocks')->count());
        Carbon::setTestNow();
    }
    public function test_gt12_asset_route_serves_bundled_media(): void
    {
        $file = collect(glob(resource_path('question-banks/gt12/media/jee/*')))->first();
        $this->assertNotNull($file);
        $this->get('/mock-assets/gt12/jee/'.basename($file))->assertOk();
        $this->get('/mock-assets/gt12/jee/no-such-file.png')->assertNotFound();
    }
}
