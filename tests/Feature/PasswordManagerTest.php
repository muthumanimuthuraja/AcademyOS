<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Password Manager (2026-12-13): one admin page for all logins. */
class PasswordManagerTest extends TestCase
{
    use RefreshDatabase;

    private function setupAll(): array
    {
        $tenant = Tenant::create(['name' => 'Simplify', 'slug' => 'simplify', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Simplify Institute']);
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'A - JEE(2026-27)']);
        $admin = User::factory()->create(['name' => 'Muthu Admin',
            'email' => 'admin@simplify.test', 'password' => Hash::make('adminpass1')]);
        DB::table('tenant_memberships')->insert(['tenant_id' => $tenant->id,
            'user_id' => $admin->id, 'role' => 'owner', 'active' => true,
            'created_at' => now(), 'updated_at' => now()]);
        $student = User::factory()->create(['name' => 'Asha Student',
            'email' => 'asha@simplify.test', 'password' => Hash::make('oldpass1')]);
        $record = DB::table('student_records')->insertGetId(['academic_batch_id' => $batch,
            'roll' => '12101', 'name' => 'Asha Student']);
        DB::table('student_account_links')->insert(['tenant_id' => $tenant->id,
            'student_record_id' => $record, 'user_id' => $student->id,
            'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        Artisan::call('mock:create-faculty-demo', ['tenant' => 'simplify']);
        Artisan::call('mock:seed-faculty-accounts', ['tenant' => 'simplify', '--count' => 3]);
        $faculty = User::where('username', 'faculty1')->firstOrFail();
        DB::table('users')->where('id', $faculty->id)->update(
            ['school' => 'Green School', 'emp_id' => 'EMP1', 'faculty_subject' => 'Physics']);
        return [$tenant, $admin, $student, $faculty, $batch];
    }

    private function url(Tenant $tenant, string $suffix = ''): string
    {
        return "/t/{$tenant->slug}/password-manager$suffix";
    }

    public function test_admin_access_filters_and_others_denied(): void
    {
        [$tenant, $admin, $student, $faculty] = $this->setupAll();
        $this->actingAs($admin)->get($this->url($tenant))->assertOk()
            ->assertSee('Password Manager')->assertSee('cannot be shown')
            ->assertSee('Asha Student')->assertSee('faculty1')
            ->assertSee('studentadminsimplify')->assertSee('Muthu Admin');
        // Filters: type, batch, school, search.
        $this->actingAs($admin)->get($this->url($tenant, '?type=student'))
            ->assertOk()->assertSee('Asha Student')->assertDontSee('faculty1@');
        $this->actingAs($admin)->get($this->url($tenant, '?type=faculty&q=faculty1'))
            ->assertOk()->assertSee('Green School')->assertDontSee('Asha Student');
        $this->actingAs($admin)->get($this->url($tenant, '?batch='.urlencode('A - JEE(2026-27)')))
            ->assertOk()->assertSee('12101');
        $this->actingAs($admin)->get($this->url($tenant, '?school=Green'))
            ->assertOk()->assertSee('faculty1')->assertDontSee('Asha Student');
        $this->actingAs($admin)->get($this->url($tenant, '?q=EMP1'))
            ->assertOk()->assertSee('faculty1');
        // Faculty/demo/student denied.
        $demo = User::where('username', 'studentadminsimplify')->firstOrFail();
        $this->actingAs($demo)->get($this->url($tenant))->assertForbidden();
        $this->actingAs($faculty)->get($this->url($tenant))->assertForbidden();
        $this->actingAs($student)->get($this->url($tenant))->assertForbidden();
        $this->actingAs($faculty)->post($this->url($tenant, "/{$student->id}/reset"),
            ['password' => 'hacked123'])->assertForbidden();
        $this->assertTrue(Hash::check('oldpass1', $student->fresh()->password));
    }

    public function test_reset_generate_roll_bulk_toggle_and_audit(): void
    {
        [$tenant, $admin, $student, $faculty] = $this->setupAll();
        // Single reset typed by admin; shown once in flash.
        $this->actingAs($admin)->post($this->url($tenant, "/{$student->id}/reset"),
            ['password' => 'newpass99'])->assertRedirect()
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'newpass99')
                && str_contains($s, 'shown once'));
        $this->assertTrue(Hash::check('newpass99', $student->fresh()->password));
        // Student can login with the new password (class + roll).
        $batchId = DB::table('academic_batches')->value('id');
        $this->post('/logout');
        $this->post('/login', ['account_type' => 'student', 'class_id' => $batchId,
            'roll' => '12101', 'password' => 'newpass99'])->assertRedirect();
        $this->assertAuthenticatedAs($student);
        $this->assertNotNull($student->fresh()->last_login_at);
        $this->post('/logout');

        // Generate for faculty: readable, shown once, works.
        $response = $this->actingAs($admin)
            ->post($this->url($tenant, "/{$faculty->id}/reset"), ['generate' => 1]);
        $status = session('status');
        $this->assertMatchesRegularExpression('/Simplify-\d{4}-\w+/', $status);
        preg_match('/Simplify-\d{4}-\w+/', $status, $m);
        $this->assertTrue(Hash::check($m[0], $faculty->fresh()->password));

        // Set student password = roll.
        $this->actingAs($admin)->post($this->url($tenant, "/{$student->id}/set-roll"))
            ->assertRedirect();
        $this->assertTrue(Hash::check('12101', $student->fresh()->password));

        // Bulk reset students to roll + bulk generate faculty.
        $faculty2 = User::where('username', 'faculty2')->firstOrFail();
        $this->actingAs($admin)->post($this->url($tenant, '/bulk'),
            ['action' => 'reset_to_roll', 'user_ids' => [$student->id, $faculty->id]])
            ->assertRedirect()->assertSessionHas('status',
                fn ($s) => str_contains($s, '1 account(s) updated')
                    && str_contains($s, 'skipped'));
        $this->actingAs($admin)->post($this->url($tenant, '/bulk'),
            ['action' => 'generate', 'user_ids' => [$faculty->id, $faculty2->id]])
            ->assertRedirect()->assertSessionHas('password_manager_generated',
                fn ($g) => count($g) === 2 && !empty($g[0]['password']));
        $generated = session('password_manager_generated');
        $this->assertTrue(Hash::check($generated[0]['password'],
            User::find($faculty->id)->password));

        // Deactivate blocks student login; activate restores.
        $this->actingAs($admin)->post($this->url($tenant, "/{$student->id}/toggle"),
            ['active' => 0])->assertRedirect();
        $this->post('/logout');
        $this->post('/login', ['account_type' => 'student', 'class_id' => $batchId,
            'roll' => '12101', 'password' => '12101'])->assertSessionHasErrors();
        $this->assertGuest();
        $this->actingAs($admin)->post($this->url($tenant, "/{$student->id}/toggle"),
            ['active' => 1])->assertRedirect();
        $this->post('/logout');
        $this->post('/login', ['account_type' => 'student', 'class_id' => $batchId,
            'roll' => '12101', 'password' => '12101'])->assertRedirect();
        $this->post('/logout');

        // Audit: rows exist, never contain password values.
        $audit = DB::table('audit_logs')->where('action', 'like', 'password_manager.%')->get();
        $this->assertGreaterThanOrEqual(6, $audit->count());
        $blob = $audit->pluck('metadata')->implode(' ');
        foreach (['newpass99', $m[0], $generated[0]['password']] as $secret) {
            $this->assertStringNotContainsString($secret, $blob);
        }
        $this->actingAs($admin)->get($this->url($tenant))->assertOk()
            ->assertSee('Recent password activity');
    }

    public function test_excel_export_import_preview_confirm_and_rejects(): void
    {
        [$tenant, $admin, $student, $faculty] = $this->setupAll();
        // Export: xlsx, password column blank.
        $download = $this->actingAs($admin)->get($this->url($tenant, '.xlsx'));
        $download->assertOk();
        $this->assertStringContainsString('password-manager.xlsx',
            $download->headers->get('Content-Disposition'));

        // Import CSV: faculty by username, student by roll, unknown rejected,
        // blank password skipped, short password rejected.
        $csv = "Login ID,Password,Name\n"
            ."faculty1,facultynew1,Faculty 1\n"
            ."12101,studentnew1,Asha Student\n"
            ."nobody99,whatever1,Ghost\n"
            ."faculty2,,Faculty 2\n"
            ."faculty3,short,Faculty 3\n";
        $file = UploadedFile::fake()->createWithContent('passwords.csv', $csv);
        $this->actingAs($admin)->post("/t/{$tenant->slug}/password-manager-upload",
            ['file' => $file])->assertRedirect()
            ->assertSessionHas('status', fn ($s) => str_contains($s, '2 password(s)'));
        $preview = session('password_import_preview');
        $this->assertCount(2, $preview['rows']);
        $this->assertCount(2, $preview['errors']);
        // Preview page must not echo password values.
        $this->actingAs($admin)->get($this->url($tenant))->assertOk()
            ->assertSee('Import preview')->assertDontSee('facultynew1')
            ->assertDontSee('studentnew1');
        // Confirm applies.
        $this->actingAs($admin)->post("/t/{$tenant->slug}/password-manager-upload/confirm")
            ->assertRedirect()->assertSessionHas('status',
                fn ($s) => str_contains($s, '2 password(s) set'));
        $this->assertTrue(Hash::check('facultynew1', $faculty->fresh()->password));
        $this->assertTrue(Hash::check('studentnew1', $student->fresh()->password));
        $this->assertTrue(DB::table('audit_logs')
            ->where('action', 'password_manager.import')->exists());
    }

    public function test_in_page_confirmation_markup_no_native_confirm(): void
    {
        [$tenant, $admin] = $this->setupAll();
        $html = $this->actingAs($admin)->get($this->url($tenant))->assertOk()
            ->getContent();
        // In-page modal with explicit Confirm/Cancel, no native dialog.
        $this->assertStringContainsString('id="inline-confirm"', $html);
        $this->assertStringContainsString('role="alertdialog"', $html);
        $this->assertStringContainsString('id="inline-confirm-yes">Confirm<', $html);
        $this->assertStringContainsString('id="inline-confirm-cancel"', $html);
        $this->assertStringNotContainsString('onsubmit="return confirm(', $html);
        $this->assertStringNotContainsString('onclick="return confirm(', $html);
        // Every destructive action opts in with its own message:
        // bulk roll, bulk generate, per-account set, generate,
        // password = roll, activate/deactivate.
        foreach ([
            'Reset selected students password to their roll number?',
            'Generate new passwords for selected accounts?',
            'Set a new password for',
            'Generate a new password for',
            'Set password = roll number 12101 for Asha Student?',
            'Deactivate login for',
        ] as $message) {
            $this->assertStringContainsString('data-inline-confirm="'.$message, $html);
        }
        // Excel import confirm step uses the same in-page confirmation.
        $csv = "Login ID,Password\nfaculty1,facultynew1\n";
        $file = UploadedFile::fake()->createWithContent('passwords.csv', $csv);
        $this->actingAs($admin)->post("/t/{$tenant->slug}/password-manager-upload",
            ['file' => $file])->assertRedirect();
        $html = $this->actingAs($admin)->get($this->url($tenant))->assertOk()
            ->getContent();
        $this->assertStringContainsString(
            'data-inline-confirm="Set these 1 password(s) now?"', $html);
        $this->assertStringNotContainsString('onsubmit="return confirm(', $html);
    }
}
