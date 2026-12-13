<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\MockExamSettings;
use App\Services\MockQuestionValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
/** GT-11 (2026-12-13): publish bundled exact papers for A-JEE/A-NEET only,
 *  entry CLOSED by default, result Immediate, validator-clean. */
class MockPublishGt11Test extends TestCase
{
    use RefreshDatabase;
    public function test_publish_gt11_counts_candidates_entry_closed_and_idempotent(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-gt11', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $jeeBatch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'A - JEE(2026-27)']);
        $neetBatch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'A - NEET(2026-27)']);
        $otherBatch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'Class 11 JEE']);
        $jeeRecord = DB::table('student_records')->insertGetId(['academic_batch_id' => $jeeBatch, 'roll' => '12101', 'name' => 'Asha']);
        $neetRecord = DB::table('student_records')->insertGetId(['academic_batch_id' => $neetBatch, 'roll' => '12201', 'name' => 'Asha']);
        DB::table('student_records')->insert(['academic_batch_id' => $otherBatch, 'roll' => '11101', 'name' => 'Other']);

        // Dry run publishes nothing.
        $this->assertSame(0, Artisan::call('mock:publish-gt11', ['tenant' => 'school-gt11', '--dry-run' => true]));
        $this->assertSame(0, DB::table('jee_mocks')->count());
        $this->assertSame(0, DB::table('neet_mocks')->count());

        $this->assertSame(0, Artisan::call('mock:publish-gt11', ['tenant' => 'school-gt11']));
        $settings = app(MockExamSettings::class);
        $validator = app(MockQuestionValidator::class);
        $expected = ['jee' => ['JEE GT 11', 75, $jeeRecord], 'neet' => ['NEET GT 11', 180, $neetRecord]];
        $mockIds = [];
        foreach ($expected as $track => [$title, $count, $record]) {
            $mock = DB::table($track.'_mocks')->where('tenant_id', $tenant->id)->where('title', $title)->first();
            $this->assertNotNull($mock, "$title published");
            $mockIds[$track] = $mock->id;
            $questions = json_decode($mock->questions, true);
            $this->assertCount($count, $questions, "$title question count");
            $this->assertSame([$record], json_decode($mock->candidates, true), "$title A-batch candidates only");
            $this->assertTrue($settings->entryClosed($mock), "$title entry closed");
            $this->assertFalse($settings->entryOpen($mock), "$title entry not open");
            $this->assertTrue($settings->resultVisibleFor($mock, now()->timestamp), "$title result immediate");
            foreach ($questions as $row) {
                $this->assertSame([], $validator->errors($row, $track),
                    "$title Q{$row['source_number']} validator clean");
            }
        }
        // Distribution: JEE 20 MCQ + 5 numerical per subject; NEET 45/45/90.
        $jee = json_decode(DB::table('jee_mocks')->find($mockIds['jee'])->questions, true);
        foreach (['Physics', 'Chemistry', 'Mathematics'] as $subject) {
            $rows = array_filter($jee, fn ($r) => $r['subject'] === $subject);
            $this->assertCount(20, array_filter($rows, fn ($r) => $r['kind'] === 'mcq'), "$subject MCQ");
            $this->assertCount(5, array_filter($rows, fn ($r) => $r['kind'] === 'numerical'), "$subject numerical");
        }
        $neet = json_decode(DB::table('neet_mocks')->find($mockIds['neet'])->questions, true);
        foreach (['Physics' => 45, 'Chemistry' => 45, 'Biology' => 90] as $subject => $count) {
            $this->assertCount($count, array_filter($neet, fn ($r) => $r['subject'] === $subject), "$subject count");
        }
        // Idempotent re-run: same mock ids, still entry closed.
        $this->assertSame(0, Artisan::call('mock:publish-gt11', ['tenant' => 'school-gt11']));
        foreach ($expected as $track => [$title]) {
            $mock = DB::table($track.'_mocks')->where('title', $title)->first();
            $this->assertSame($mockIds[$track], $mock->id, "$title idempotent");
            $this->assertTrue($settings->entryClosed($mock), "$title still entry closed");
        }
        $this->assertSame(1, DB::table('jee_mocks')->count());
        $this->assertSame(1, DB::table('neet_mocks')->count());
    }
    public function test_gt11_asset_route_serves_bundled_media(): void
    {
        $file = collect(glob(resource_path('question-banks/gt11/media/jee/*.png')))->first();
        $this->assertNotNull($file, 'bundled GT-11 JEE media exists');
        $this->get('/mock-assets/gt11/jee/'.basename($file))->assertOk();
        $this->get('/mock-assets/gt11/jee/no-such-file.png')->assertNotFound();
    }
}
