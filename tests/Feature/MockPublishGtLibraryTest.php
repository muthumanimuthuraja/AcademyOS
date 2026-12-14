<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\MockExamSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
/** GT01-08 library (2026-12-15): home self-test entry open, immediate. */
class MockPublishGtLibraryTest extends TestCase
{
    use RefreshDatabase;
    public function test_publish_library_papers_entry_open_immediate(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-lib', 'type' => 'academy']);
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
        $this->assertSame(0, Artisan::call('mock:publish-gt-library',
            ['tenant' => 'school-lib', '--papers' => 'jee-gt01,neet-gt08', '--dry-run' => true]));
        $this->assertSame(0, DB::table('jee_mocks')->count());
        $this->assertSame(0, Artisan::call('mock:publish-gt-library',
            ['tenant' => 'school-lib', '--papers' => 'jee-gt01,neet-gt08']));
        $settings = app(MockExamSettings::class);
        $jee = DB::table('jee_mocks')->where('title', 'JEE GT 01')->first();
        $neet = DB::table('neet_mocks')->where('title', 'NEET GT 08')->first();
        $this->assertNotNull($jee); $this->assertNotNull($neet);
        $this->assertCount(75, json_decode($jee->questions, true));
        $this->assertCount(180, json_decode($neet->questions, true));
        $this->assertSame([$aJee, $simplify], json_decode($jee->candidates, true));
        $this->assertSame([$aNeet], json_decode($neet->candidates, true));
        $this->assertTrue($settings->entryOpen($jee));
        $this->assertTrue($settings->entryOpen($neet));
        $this->assertTrue($settings->resultVisible($jee));
        // Idempotent re-run keeps one mock each.
        $this->assertSame(0, Artisan::call('mock:publish-gt-library',
            ['tenant' => 'school-lib', '--papers' => 'jee-gt01,neet-gt08']));
        $this->assertSame(1, DB::table('jee_mocks')->count());
        $this->assertSame(1, DB::table('neet_mocks')->count());
    }
    public function test_all_library_bundles_publishable(): void
    {
        $pub = app(\App\Services\MockGtPaperPublisher::class);
        foreach (range(1, 8) as $n) {
            $this->assertCount(75, $pub->rows('jee', 'gt0'.$n));
            $this->assertCount(180, $pub->rows('neet', 'gt0'.$n));
        }
    }
}
