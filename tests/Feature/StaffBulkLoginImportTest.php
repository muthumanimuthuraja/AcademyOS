<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MockFacultyDemo;
use App\Services\MockPdfExcelWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Bulk staff logins from Excel — fake staff/passwords only. */
class StaffBulkLoginImportTest extends TestCase
{
    use RefreshDatabase;

    private function setupAll(): array
    {
        $tenant = Tenant::create(['name' => 'Simplify', 'slug' => 'simplify', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Simplify Institute']);
        DB::table('academic_batches')->insert(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'A - JEE(2026-27)']);
        $admin = User::factory()->create(['email' => 'admin@simplify.test',
            'password' => Hash::make('owner-secret-1')]);
        DB::table('tenant_memberships')->insert(['tenant_id' => $tenant->id, 'user_id' => $admin->id,
            'role' => 'owner', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $student = User::factory()->create(['email' => 'student@simplify.test']);
        DB::table('tenant_memberships')->insert(['tenant_id' => $tenant->id, 'user_id' => $student->id,
            'role' => 'student', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        Artisan::call('mock:seed-faculty-accounts', ['tenant' => 'simplify', '--count' => 1]);
        $faculty = User::where('username', 'faculty1')->firstOrFail();

        $staff = [];
        foreach ([
            ['EMP900', 'Fake Proofreader', 'Physics', ['is_proofreader' => true, 'is_schedule_creator' => true]],
            ['EMP901', 'Fake Clerk', 'Administration', []],
            ['EMP902', 'Fake Linked Teacher', 'Chemistry', []],
            ['EMP903', 'Fake Blank Row', 'Biology', []],
            ['EMP905', 'Fake Short Password', 'Physics', []],
            ['SES014', 'Fake Administrator', 'Administration', ['is_administrator' => true, 'user_id' => $admin->id]], // legacy-linked to site owner
        ] as [$empId, $name, $department, $extra]) {
            $id = DB::table('staff_members')->insertGetId(array_merge([
                'tenant_id' => $tenant->id, 'emp_id' => $empId, 'name' => $name,
                'designation' => 'Teacher', 'department' => $department, 'status' => 'active',
                'is_proofreader' => false, 'created_at' => now(), 'updated_at' => now(),
            ], $extra));
            $staff[$empId] = DB::table('staff_members')->find($id);
        }
        // EMP902 already has a linked login with an old password.
        $linked = User::factory()->create(['email' => 'emp902@simplify.invalid',
            'username' => 'emp902', 'is_demo' => true, 'emp_id' => 'EMP902',
            'password' => Hash::make('old-password-1')]);
        DB::table('tenant_memberships')->insert(['tenant_id' => $tenant->id, 'user_id' => $linked->id,
            'role' => 'faculty_demo', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('staff_members')->where('id', $staff['EMP902']->id)->update(['user_id' => $linked->id]);
        return [$tenant, $admin, $student, $faculty, $staff, $linked];
    }

    private function upload(Tenant $tenant, User $actor, string $name, string $content)
    {
        return $this->actingAs($actor)->post("/t/{$tenant->slug}/staff/logins-upload",
            ['file' => UploadedFile::fake()->createWithContent($name, $content)]);
    }

    public function test_bulk_create_update_blank_owner_errors_and_audit(): void
    {
        [$tenant, $admin, , , $staff, $linked] = $this->setupAll();
        $ownerHash = $admin->password;

        // Excel upload: create proofreader + clerk + separate SES014 login
        // (legacy-linked to site owner), update linked, blank skip,
        // unknown + short-password + duplicate errors.
        $xlsx = (new MockPdfExcelWriter())->bytesFromRows(
            ['Emp ID', 'Login ID', 'Name', 'Password'],
            [['EMP900', 'emp900', 'Fake Proofreader', 'proof-pass-1'],
             ['EMP901', 'emp901', 'Fake Clerk', 'clerk-pass-1'],
             ['EMP902', 'emp902', 'Fake Linked Teacher', 'linked-pass-2'],
             ['EMP903', 'emp903', 'Fake Blank Row', ''],
             ['SES014', 'ses014', 'Fake Administrator', 'ses014-pass-9'],
             ['EMP999', 'emp999', 'Ghost', 'ghost-pass-1'],
             ['EMP905', 'emp905', 'Fake Short Password', 'x'],
             ['EMP901', 'emp901', 'Fake Clerk', 'clerk-pass-2']],
            'Staff Logins');
        $this->upload($tenant, $admin, 'staff-logins.xlsx', $xlsx)
            ->assertRedirect()->assertSessionHas('status',
                fn ($s) => str_contains($s, '4 login(s)') && str_contains($s, '1 skipped')
                    && str_contains($s, '3 error(s)'));
        $preview = session('staff_login_import_preview');
        $this->assertSame(['create', 'create', 'update', 'create'],
            array_column($preview['rows'], 'action'));
        $this->assertStringContainsString('blank password', implode(' ', $preview['skipped']));
        $this->assertStringContainsString("unknown Emp ID 'EMP999'", implode(' ', $preview['errors']));
        $this->assertStringContainsString('at least 6', implode(' ', $preview['errors']));
        $this->assertStringContainsString('duplicate', implode(' ', $preview['errors']));

        // Preview page never shows password values.
        $this->actingAs($admin)->get("/t/{$tenant->slug}/staff")->assertOk()
            ->assertSee('Bulk staff logins')->assertSee('create new login')
            ->assertDontSee('proof-pass-1')->assertDontSee('clerk-pass-1')
            ->assertDontSee('linked-pass-2')->assertDontSee('ses014-pass-9');

        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/logins-upload/confirm")
            ->assertRedirect()->assertSessionHas('status',
                fn ($s) => str_contains($s, '3 created') && str_contains($s, '1 password(s) updated'));

        $proof = User::where('username', 'emp900')->firstOrFail();
        $clerk = User::where('username', 'emp901')->firstOrFail();
        $this->assertTrue(Hash::check('proof-pass-1', $proof->password));
        $this->assertTrue(Hash::check('clerk-pass-1', $clerk->password));
        $this->assertTrue(Hash::check('linked-pass-2', $linked->fresh()->password));
        $this->assertSame($proof->id, (int) DB::table('staff_members')->find($staff['EMP900']->id)->user_id);
        $this->assertSame($clerk->id, (int) DB::table('staff_members')->find($staff['EMP901']->id)->user_id);
        $this->assertNull(DB::table('staff_members')->find($staff['EMP903']->id)->user_id);
        $this->assertNull(User::where('username', 'emp903')->first());
        $this->assertNull(User::where('username', 'emp999')->first());
        // SES014: separate ses014 staff login, site-owner password untouched,
        // Administrator role preserved, full staff powers via staff flag.
        $ses014 = User::where('username', 'ses014')->firstOrFail();
        $this->assertNotSame($admin->id, $ses014->id);
        $this->assertTrue(Hash::check('ses014-pass-9', $ses014->password));
        $this->assertSame($ses014->id, (int) DB::table('staff_members')->find($staff['SES014']->id)->user_id);
        $this->assertSame(1, (int) DB::table('staff_members')->find($staff['SES014']->id)->is_administrator);
        $this->actingAs($ses014)->get("/t/{$tenant->slug}/staff")->assertOk();
        $this->actingAs($ses014)->get("/t/{$tenant->slug}/my-staff")->assertOk();
        // Roles preserved.
        $this->assertSame($ownerHash, $admin->fresh()->password);
        $row = DB::table('staff_members')->find($staff['EMP900']->id);
        $this->assertSame(1, (int) $row->is_proofreader);
        $this->assertSame(1, (int) $row->is_schedule_creator);
        // Self-service for all linked; faculty scope proofreader-only.
        $this->assertTrue(MockFacultyDemo::canProofread($proof));
        $this->assertFalse(MockFacultyDemo::canProofread($clerk));
        $this->actingAs($clerk)->get("/t/{$tenant->slug}/my-staff")->assertOk();
        $this->actingAs($clerk)->get("/t/{$tenant->slug}/jee-mocks/questions")->assertForbidden();
        $this->actingAs($proof)->get("/t/{$tenant->slug}/my-staff")->assertOk();

        // Audit exists and never contains a password value.
        $audit = DB::table('audit_logs')->where('action', 'like', 'staff_login.%')->get();
        $this->assertGreaterThanOrEqual(4, $audit->count());
        foreach ($audit as $entry) {
            foreach (['proof-pass-1', 'clerk-pass-1', 'linked-pass-2', 'ses014-pass-9'] as $secret) {
                $this->assertStringNotContainsString($secret, (string) $entry->metadata);
            }
        }

        // Re-upload: filled password updates, blank leaves the other unchanged.
        $clerkHash = $clerk->fresh()->password;
        $csv = "Emp ID,Password\nEMP900,proof-pass-2\nEMP901,\n";
        $this->upload($tenant, $admin, 'logins.csv', $csv)->assertRedirect();
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/logins-upload/confirm")
            ->assertSessionHas('status', fn ($s) => str_contains($s, '0 created')
                && str_contains($s, '1 password(s) updated'));
        $this->assertTrue(Hash::check('proof-pass-2', $proof->fresh()->password));
        $this->assertSame($clerkHash, $clerk->fresh()->password);
    }

    public function test_login_id_only_template_download_and_403s(): void
    {
        [$tenant, $admin, $student, $faculty, $staff] = $this->setupAll();
        DB::table('staff_members')->insert([
            'tenant_id' => $tenant->id, 'emp_id' => 'EMP904', 'name' => 'Fake Login Only',
            'department' => 'Mathematics', 'status' => 'active',
            'created_at' => now(), 'updated_at' => now()]);

        // Login ID column alone (no Emp ID) creates username = emp lowercase.
        $this->upload($tenant, $admin, 'logins.csv',
            "Login ID,Name,Password\nemp904,Fake Login Only,login-pass-1\n")->assertRedirect();
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/logins-upload/confirm")
            ->assertSessionHas('status', fn ($s) => str_contains($s, '1 created'));
        $user = User::where('username', 'emp904')->firstOrFail();
        $this->assertTrue(Hash::check('login-pass-1', $user->password));

        // Template generated from current staff with username=password=Emp ID
        // lowercase prefilled; uploading + confirming applies that design to
        // all staff, SES014 separate, site-owner password untouched.
        $download = $this->actingAs($admin)->get("/t/{$tenant->slug}/staff/logins.xlsx");
        $download->assertOk();
        $this->assertStringContainsString('staff-login-passwords.xlsx',
            $download->headers->get('Content-Disposition'));
        $ownerHash = $admin->fresh()->password;
        $this->upload($tenant, $admin, 'staff-login-passwords.xlsx', $download->getContent())
            ->assertRedirect()->assertSessionHas('status',
                fn ($s) => str_contains($s, '7 login(s)') && str_contains($s, '0 skipped'));
        $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/logins-upload/confirm")
            ->assertSessionHas('status', fn ($s) => str_contains($s, '5 created')
                && str_contains($s, '2 password(s) updated'));
        foreach (['emp900','emp901','emp902','emp903','emp904','emp905','ses014'] as $username) {
            $staffUser = User::where('username', $username)->firstOrFail();
            $this->assertTrue(Hash::check($username, $staffUser->password), $username);
            $this->assertNotSame($admin->id, $staffUser->id);
        }
        $this->assertSame($ownerHash, $admin->fresh()->password);
        $this->assertSame(User::where('username','ses014')->value('id'),
            (int) DB::table('staff_members')->where('emp_id','SES014')->value('user_id'));

        // Student + unlinked faculty cannot use bulk logins.
        foreach ([$student, $faculty] as $actor) {
            $this->actingAs($actor)->get("/t/{$tenant->slug}/staff/logins.xlsx")->assertForbidden();
            $this->upload($tenant, $actor, 'logins.csv', "Emp ID,Password\nEMP901,nope-pass-1\n")
                ->assertForbidden();
            $this->actingAs($actor)->post("/t/{$tenant->slug}/staff/logins-upload/confirm")
                ->assertForbidden();
        }
        $this->assertTrue(Hash::check('emp901', User::where('username','emp901')->firstOrFail()->password)); // forbidden upload changed nothing

        // Staff Administrator (all powers) can download the template.
        $administrator = User::where('username', 'emp901')->firstOrFail();
        DB::table('staff_members')->where('id', $staff['EMP901']->id)
            ->update(['is_administrator' => true]);
        $this->actingAs($administrator)->get("/t/{$tenant->slug}/staff/logins.xlsx")->assertOk();
        $this->actingAs($administrator)->get("/t/{$tenant->slug}/staff")->assertOk()
            ->assertSee('Bulk staff logins');
    }
}
