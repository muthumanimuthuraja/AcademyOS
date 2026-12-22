<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\MockExportStudents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MockExportStudentsTest extends TestCase
{
    use RefreshDatabase;
    public function test_exports_batch_roll_name_sorted(): void
    {
        $tenant = Tenant::create(['name' => 'S', 'slug' => 's-'.uniqid(), 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        foreach (['Simplify JEE' => [['13002', 'B'], ['13001', 'A']],
                  '6F (2026-2027)' => [['6001', 'C']]] as $batchName => $students) {
            $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
                'academic_year' => '2026-2027', 'name' => $batchName]);
            foreach ($students as [$roll, $name]) DB::table('student_records')->insert([
                'academic_batch_id' => $batch, 'roll' => $roll, 'name' => $name]);
        }
        $rows = app(MockExportStudents::class)->rows($tenant->id);
        $this->assertSame([
            ['batch' => '6F (2026-2027)', 'roll' => '6001', 'name' => 'C'],
            ['batch' => 'Simplify JEE', 'roll' => '13001', 'name' => 'A'],
            ['batch' => 'Simplify JEE', 'roll' => '13002', 'name' => 'B'],
        ], $rows);
    }
}
