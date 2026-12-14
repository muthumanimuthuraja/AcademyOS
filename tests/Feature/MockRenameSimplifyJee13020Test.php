<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MockRenameSimplifyJee13020;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MockRenameSimplifyJee13020Test extends TestCase
{
    use RefreshDatabase;
    private function setupStudent(): array
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-r', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'Simplify JEE']);
        $otherBatch = DB::table('academic_batches')->insertGetId([
            'branch_id' => $branch->id, 'academic_year' => '2026-2027', 'name' => 'A - JEE(2026-27)']);
        $record = DB::table('student_records')->insertGetId([
            'academic_batch_id' => $batch, 'roll' => '13020', 'name' => 'SIMPLIFY-1']);
        // Same roll in another batch must never be touched.
        $other = DB::table('student_records')->insertGetId([
            'academic_batch_id' => $otherBatch, 'roll' => '13020', 'name' => 'OTHER']);
        $user = User::factory()->create(['name' => 'SIMPLIFY-1']);
        DB::table('student_account_links')->insert([
            'tenant_id' => $tenant->id, 'student_record_id' => $record, 'user_id' => $user->id,
            'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        return [$tenant, $record, $other, $user];
    }
    public function test_renames_record_and_user_idempotently(): void
    {
        [$tenant, $record, $other, $user] = $this->setupStudent();
        $dry = app(MockRenameSimplifyJee13020::class)->run($tenant->id, true);
        $this->assertTrue($dry['record_changed']);
        $this->assertSame('SIMPLIFY-1', DB::table('student_records')->find($record)->name);
        $r = app(MockRenameSimplifyJee13020::class)->run($tenant->id);
        $this->assertSame('SIMPLIFY-1', $r['old_name']);
        $this->assertSame('ABIVARSHINI A', $r['new_name']);
        $this->assertTrue($r['record_changed']);
        $this->assertTrue($r['user_changed']);
        $this->assertSame('ABIVARSHINI A', DB::table('student_records')->find($record)->name);
        $this->assertSame('13020', DB::table('student_records')->find($record)->roll);
        $this->assertSame('ABIVARSHINI A', DB::table('users')->find($user->id)->name);
        $this->assertSame('OTHER', DB::table('student_records')->find($other)->name);
        $again = app(MockRenameSimplifyJee13020::class)->run($tenant->id);
        $this->assertFalse($again['record_changed']);
        $this->assertFalse($again['user_changed']);
        $this->assertSame('ABIVARSHINI A', $again['old_name']);
    }
    public function test_artisan_command(): void
    {
        [$tenant, $record] = $this->setupStudent();
        $this->artisan('mock:rename-simplify-jee-13020', ['tenant' => $tenant->slug])
            ->expectsOutputToContain('ABIVARSHINI A')->assertExitCode(0);
        $this->assertSame('ABIVARSHINI A', DB::table('student_records')->find($record)->name);
    }
    public function test_missing_record_errors(): void
    {
        $tenant = Tenant::create(['name' => 'Empty', 'slug' => 'empty-r', 'type' => 'academy']);
        $this->expectException(\RuntimeException::class);
        app(MockRenameSimplifyJee13020::class)->run($tenant->id);
    }
}
