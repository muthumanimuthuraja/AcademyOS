<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StudentRosterImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_roster_import_and_retry_work_with_student_records_schema_without_timestamps(): void
    {
        $tenant = Tenant::create(['slug' => 'roster-import', 'name' => 'Roster Import', 'type' => 'academy']);
        $owner = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $owner->id, 'role' => 'owner']);
        $branch = $tenant->branches()->create(['code' => 'HQ', 'name' => 'Main campus']);
        $url = '/t/roster-import/records/import';
        $csv = "CLASS,ROLLNO,NAME,PHONE,EMAIL\n"
            ."Grade 11,001,Test Student,9876500001,student1@example.test\n"
            ."Grade 11,002,Second Student,,\n";
        $upload = fn () => UploadedFile::fake()->createWithContent('roster.csv', $csv);
        $this->actingAs($owner);

        $this->assertFalse(Schema::hasColumn('student_records', 'created_at'));
        $this->assertFalse(Schema::hasColumn('student_records', 'updated_at'));

        foreach ([1, 2] as $attempt) {
            $this->post($url, [
                'branch_id' => $branch->id,
                'academic_year' => '2026-2027',
                'file' => $upload(),
                'confirm' => '1',
            ])->assertRedirect('/t/roster-import/records');
        }

        $this->assertDatabaseCount('academic_batches', 1);
        $this->assertDatabaseHas('academic_batches', [
            'branch_id' => $branch->id,
            'name' => 'Grade 11',
            'academic_year' => '2026-2027',
        ]);
        $this->assertDatabaseCount('student_records', 2);
        $this->assertDatabaseHas('student_records', [
            'roll' => '001',
            'name' => 'Test Student',
            'phone' => '9876500001',
            'email' => 'student1@example.test',
        ]);
        $this->assertDatabaseCount('student_credential_exports', 1);
        $export = DB::table('student_credential_exports')->sole();
        $download = $this->get(route('tenant.records.import.credentials', [$tenant, $export->id]))->assertOk();
        $rows = array_map(fn ($row) => str_getcsv($row, ',', '"', ''), explode("\n", trim($download->getContent())));
        $this->assertSame(['Class', 'Roll number', 'Temporary password'], $rows[0]);
        $this->assertSame(['001', '002'], [$rows[1][1], $rows[2][1]]);
        $this->assertNotSame($rows[1][2], $rows[2][2]);
        $this->assertGreaterThanOrEqual(12, strlen($rows[1][2]));
        $this->assertDatabaseCount('student_account_links', 2);
        $this->assertDatabaseCount('users', 3);
        $this->assertTrue(DB::table('users')->where('email', 'like', 'student-%@accounts.simplify.invalid')->where('must_change_password', true)->exists());
    }
}
