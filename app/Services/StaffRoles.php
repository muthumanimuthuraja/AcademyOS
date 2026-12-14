<?php
namespace App\Services;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Staff role powers: Owner + Administrator + site admin/owner have all
 * staff powers; Schedule Creators edit the schedule; HODs see their
 * department and give first-level leave approval before the Owner.
 */
class StaffRoles
{
    public const CREATOR_EMP_IDS = ['SES001','SES002','SES003','SES008'];
    public const OWNER_EMP_ID = 'SES008';
    /** Initial HOD assignment (logical, by staff order/department) — editable by admin. */
    public const HOD_ASSIGNMENTS = [
        'Mathematics' => 'SES001', 'Physics' => 'SES005', 'Chemistry' => 'SES009',
        'Biology' => 'SES011', 'Administration' => 'SES013',
    ];
    public const ADMINISTRATOR_EMP_IDS = ['SES013', 'SES014'];
    /** SES014 gets a SEPARATE staff login (ses014), distinct from site owner/admin. */
    public const SITE_OWNER_EMP_ID = 'SES014';

    /** @return array{staff:?object,site_admin:bool,full:bool,hod:bool} */
    public static function actor(Request $request, int $tenantId): array
    {
        $role = $request->attributes->get('tenantMembership')->role ?? null;
        $siteAdmin = in_array($role, ['owner','org_admin'], true);
        $staff = Schema::hasTable('staff_members')
            ? DB::table('staff_members')->where('tenant_id',$tenantId)
                ->where('user_id',$request->user()->id)->where('status','active')->first()
            : null;
        return ['staff' => $staff, 'site_admin' => $siteAdmin,
            'full' => $siteAdmin || (bool) ($staff->is_owner ?? false)
                || (bool) ($staff->is_administrator ?? false),
            'hod' => (bool) ($staff->is_hod ?? false)];
    }

    public static function hodDepartment(?object $staff): ?string
    {
        if (!$staff || empty($staff->is_hod)) return null;
        return $staff->hod_department ?: $staff->department;
    }

    /** Department HOD for an applicant; null when none or applicant is HOD. */
    public static function hodFor(object $applicant): ?object
    {
        if (empty($applicant->department)) return null;
        return DB::table('staff_members')->where('tenant_id',$applicant->tenant_id)
            ->where('status','active')->where('is_hod',true)
            ->where('id','!=',$applicant->id)
            ->where(fn ($q) => $q->where('hod_department',$applicant->department)
                ->orWhere(fn ($w) => $w->whereNull('hod_department')
                    ->where('department',$applicant->department)))
            ->orderBy('emp_id')->first();
    }

    /** @return array{0:string,1:?int} initial status + HOD staff id */
    public static function initialLeaveStage(object $applicant): array
    {
        $hod = self::hodFor($applicant);
        return $hod ? ['pending_hod', (int) $hod->id] : ['pending_owner', null];
    }

    public static function notify(int $tenantId, iterable $recipientStaffIds, string $type,
        string $title, ?string $body = null, ?int $actorStaffId = null,
        ?string $sourceType = null, ?int $sourceId = null, ?string $sourceDate = null): void
    {
        if (!Schema::hasTable('staff_notifications')) return;
        foreach (array_unique(array_map('intval', is_array($recipientStaffIds)
                ? $recipientStaffIds : iterator_to_array($recipientStaffIds))) as $recipientId) {
            if (!$recipientId || $recipientId === $actorStaffId) continue;
            DB::table('staff_notifications')->insertOrIgnore([
                'tenant_id' => $tenantId, 'recipient_staff_member_id' => $recipientId,
                'actor_staff_member_id' => $actorStaffId, 'type' => $type,
                'title' => mb_substr($title, 0, 200), 'body' => $body,
                'source_type' => $sourceType, 'source_id' => $sourceId,
                'source_date' => $sourceDate, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /** Owner + Administrator staff ids (all reports go to them). */
    public static function fullPowerStaffIds(int $tenantId): array
    {
        return DB::table('staff_members')->where('tenant_id',$tenantId)
            ->where('status','active')
            ->where(fn ($q) => $q->where('is_owner',true)->orWhere('is_administrator',true))
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public static function isAdministratorDesignation(?string $designation, ?string $department): bool
    {
        return stripos((string) $department, 'administration') !== false
            || preg_match('/\badmin(istrator|istration)?\b/i', (string) $designation) === 1;
    }

    /**
     * Idempotent role setup: 4 Schedule Creators, single Owner,
     * Administrator-designation staff flagged. HODs untouched.
     * @return array{creators:array,owner:?object,administrators:array,missing:array,departments_without_hod:array}
     */
    public static function assignRoles(int $tenantId, bool $dryRun = false): array
    {
        $staff = DB::table('staff_members')->where('tenant_id',$tenantId)->get();
        $byEmp = $staff->keyBy(fn ($s) => strtoupper($s->emp_id));
        $missing = array_values(array_filter(self::CREATOR_EMP_IDS,
            fn ($emp) => !isset($byEmp[$emp])));
        $creators = array_values(array_filter(array_map(
            fn ($emp) => $byEmp[$emp] ?? null, self::CREATOR_EMP_IDS)));
        $owner = $byEmp[self::OWNER_EMP_ID] ?? null;
        $administrators = $staff->filter(fn ($s) => self::isAdministratorDesignation(
            $s->designation, $s->department)
            || in_array(strtoupper($s->emp_id), self::ADMINISTRATOR_EMP_IDS, true))
            ->values()->all();
        $hods = [];
        foreach (self::HOD_ASSIGNMENTS as $department => $empId) {
            if (isset($byEmp[$empId])) $hods[$department] = $byEmp[$empId];
            elseif (!in_array($empId, $missing, true)) $missing[] = $empId;
        }
        foreach (self::ADMINISTRATOR_EMP_IDS as $empId) {
            if (!isset($byEmp[$empId]) && !in_array($empId, $missing, true)) $missing[] = $empId;
        }
        if (!$dryRun) {
            DB::transaction(function () use ($tenantId, $creators, $owner, $administrators, $hods, $byEmp) {
                foreach ($creators as $s) {
                    DB::table('staff_members')->where('id',$s->id)
                        ->update(['is_schedule_creator' => true, 'updated_at' => now()]);
                }
                if ($owner) {
                    DB::table('staff_members')->where('tenant_id',$tenantId)
                        ->where('id','!=',$owner->id)
                        ->update(['is_owner' => false, 'updated_at' => now()]);
                    DB::table('staff_members')->where('id',$owner->id)
                        ->update(['is_owner' => true, 'is_schedule_creator' => true,
                            'updated_at' => now()]);
                }
                foreach ($administrators as $s) {
                    DB::table('staff_members')->where('id',$s->id)
                        ->update(['is_administrator' => true, 'updated_at' => now()]);
                }
                // Initial HOD assignment (editable later in Staff directory):
                // one HOD per department.
                foreach ($hods as $department => $s) {
                    DB::table('staff_members')->where('tenant_id',$tenantId)
                        ->where('id','!=',$s->id)->where('is_hod',true)
                        ->where(fn ($q) => $q->where('hod_department',$department)
                            ->orWhere(fn ($w) => $w->whereNull('hod_department')
                                ->where('department',$department)))
                        ->update(['is_hod' => false, 'hod_department' => null,
                            'updated_at' => now()]);
                    DB::table('staff_members')->where('id',$s->id)
                        ->update(['is_hod' => true, 'hod_department' => $department,
                            'updated_at' => now()]);
                }
                // SES014 gets a separate staff login (ses014), distinct from
                // the site owner/admin login: unlink any legacy link to a
                // tenant owner/org_admin user, keep Administrator role.
                $separateStaff = $byEmp[self::SITE_OWNER_EMP_ID] ?? null;
                if ($separateStaff && $separateStaff->user_id
                    && self::isSiteAdminUser($tenantId, (int) $separateStaff->user_id)) {
                    DB::table('staff_members')->where('id',$separateStaff->id)
                        ->update(['user_id' => null, 'is_administrator' => true,
                            'updated_at' => now()]);
                }
            });
            $refresh = fn ($s) => $s ? DB::table('staff_members')->find($s->id) : null;
            $creators = array_map($refresh, $creators);
            $owner = $refresh($owner);
            $administrators = array_map($refresh, $administrators);
            $hods = array_map($refresh, $hods);
        }
        $departments = DB::table('staff_members')->where('tenant_id',$tenantId)
            ->where('status','active')->whereNotNull('department')->where('department','!=','')
            ->distinct()->orderBy('department')->pluck('department');
        $hodDepartments = DB::table('staff_members')->where('tenant_id',$tenantId)
            ->where('is_hod',true)->get()
            ->map(fn ($s) => $s->hod_department ?: $s->department)->filter()->unique();
        return ['creators' => $creators, 'owner' => $owner, 'hods' => $hods,
            'administrators' => $administrators, 'missing' => $missing,
            'departments_without_hod' => $departments->diff($hodDepartments)->values()->all()];
    }

    /**
     * Daily missing-work-report alerts (in-app, once per recipient/day):
     * Owner/Administrators get the all-staff count, each HOD their
     * department count. Returns missing staff for the date.
     */
    public static function missingReportAlerts(int $tenantId, string $date): array
    {
        if (!Schema::hasTable('staff_work_reports')) return [];
        $submitted = DB::table('staff_work_reports')->where('tenant_id',$tenantId)
            ->where('report_date',$date)->pluck('staff_member_id')->flip();
        $missing = DB::table('staff_members')->where('tenant_id',$tenantId)
            ->where('status','active')->orderBy('emp_id')->get()
            ->filter(fn ($s) => !isset($submitted[$s->id]))->values();
        if ($missing->isNotEmpty()) {
            self::notify($tenantId, self::fullPowerStaffIds($tenantId),
                'missing_work_reports',
                $missing->count().' work report(s) missing for '.$date,
                'Not submitted: '.$missing->pluck('emp_id')->implode(', '),
                null, 'work_report_date', (int) str_replace('-','',$date), $date);
            $hods = DB::table('staff_members')->where('tenant_id',$tenantId)
                ->where('status','active')->where('is_hod',true)->get();
            foreach ($hods as $hod) {
                $department = self::hodDepartment($hod);
                $deptMissing = $missing->where('department', $department);
                if ($deptMissing->isNotEmpty()) {
                    self::notify($tenantId, [$hod->id], 'missing_work_reports_hod',
                        $deptMissing->count().' '.$department.' work report(s) missing for '.$date,
                        'Not submitted: '.$deptMissing->pluck('emp_id')->implode(', '),
                        null, 'work_report_date', (int) str_replace('-','',$date), $date);
                }
            }
        }
        return $missing->all();
    }

    /**
     * Classify a staff-login row without writing anything. Every staff
     * login username is the Emp ID in lowercase. A staff row legacy-linked
     * to the site owner/org_admin user (e.g. SES014) is classified for a
     * SEPARATE staff login instead — the site owner/admin user and its
     * password are never touched.
     * @return array{state:string,username:string,user:?object,relink:bool}
     *         state: create|update|link_update|skipped_owner|taken
     */
    public static function classifyLoginPassword(int $tenantId, object $staff): array
    {
        $username = strtolower(trim($staff->emp_id));
        $linked = $staff->user_id ? DB::table('users')->find($staff->user_id) : null;
        if ($staff->user_id && !$linked) {
            return ['state' => 'taken', 'username' => $username, 'user' => null, 'relink' => false];
        }
        if ($linked && !self::isSiteAdminUser($tenantId, (int) $linked->id)) {
            // Ordinary linked staff login: update it (renamed to Emp ID
            // lowercase on apply if it somehow differs), unless that
            // username is held by a different account.
            if (strcasecmp((string) $linked->username, $username) !== 0) {
                $holder = DB::table('users')->where('username', $username)
                    ->where('id', '!=', $linked->id)->first();
                if ($holder) {
                    return ['state' => self::isSiteAdminUser($tenantId, (int) $holder->id)
                        ? 'skipped_owner' : 'taken',
                        'username' => $username, 'user' => $holder, 'relink' => false];
                }
            }
            return ['state' => 'update', 'username' => $username, 'user' => $linked, 'relink' => false];
        }
        // Unlinked, or legacy-linked to site owner/org_admin: separate login.
        $relink = (bool) $linked;
        $existing = DB::table('users')->where('username', $username)->first();
        if (!$existing) {
            return ['state' => 'create', 'username' => $username, 'user' => null, 'relink' => $relink];
        }
        if (self::isSiteAdminUser($tenantId, (int) $existing->id)) {
            // The Emp-ID username itself belongs to site owner/admin:
            // never change that password, cannot create a separate one.
            return ['state' => 'skipped_owner', 'username' => $username, 'user' => $existing, 'relink' => false];
        }
        $linkedElsewhere = DB::table('staff_members')->where('tenant_id', $tenantId)
            ->where('user_id', $existing->id)->where('id', '!=', $staff->id)->exists();
        if (!$linkedElsewhere && !empty($existing->is_demo)
            && strcasecmp((string) ($existing->emp_id ?? ''), $staff->emp_id) === 0) {
            return ['state' => 'link_update', 'username' => $username, 'user' => $existing, 'relink' => $relink];
        }
        return ['state' => 'taken', 'username' => $username, 'user' => $existing, 'relink' => false];
    }

    private static function isSiteAdminUser(int $tenantId, int $userId): bool
    {
        return DB::table('tenant_memberships')->where('tenant_id', $tenantId)
            ->where('user_id', $userId)->whereIn('role', ['owner', 'org_admin'])->exists();
    }

    /**
     * Bulk Excel login apply: create username = Emp ID lowercase with the
     * supplied password, or update the linked staff login's password.
     * SES014 (and any staff legacy-linked to site owner/org_admin) gets a
     * separate staff login; the site owner/admin user/password is never
     * touched. Staff roles (incl. Administrator/proofreader) are preserved;
     * every linked staff login gets My Staff self-service, while faculty
     * editor/exam scope stays proofreader-only via ResolveTenant +
     * MockFacultyDemo::canProofread. Audit rows never contain passwords.
     * @return array{state:string,username:string}
     */
    public static function applyLoginPassword(int $tenantId, int $actorId,
        object $staff, string $password): array
    {
        $classified = self::classifyLoginPassword($tenantId, $staff);
        $state = $classified['state'];
        $username = $classified['username'];
        if (in_array($state, ['skipped_owner', 'taken'], true)) {
            return ['state' => $state, 'username' => $username];
        }
        if (!empty($classified['relink'])) {
            DB::table('staff_members')->where('id', $staff->id)
                ->update(['user_id' => null, 'updated_at' => now()]);
        }
        $subject = in_array($staff->department, MockFacultyDemo::SUBJECTS, true)
            ? $staff->department : null;
        $account = fn ($user) => ['id' => (int) $user->id,
            'login_id' => $username, 'name' => $staff->name, 'type' => 'faculty'];
        $extra = ['emp_id' => $staff->emp_id, 'staff_member_id' => (int) $staff->id,
            'bulk_staff_login' => true];

        if ($state === 'create') {
            $identity = MockFacultyDemo::reviewerIdentity($username, $password, $staff->name, $subject);
            $identity['emp_id'] = $staff->emp_id;
            $report = (new MockFacultyDemo())->run($tenantId, false, $identity);
            DB::table('staff_members')->where('id', $staff->id)->update([
                'user_id' => $report['user_id'], 'updated_at' => now()]);
            $user = DB::table('users')->find($report['user_id']);
            PasswordManager::audit($tenantId, $actorId, 'staff_login.bulk_create',
                $account($user), $extra);
            return ['state' => 'created', 'username' => $username];
        }

        $user = $classified['user'];
        if ($state === 'link_update') {
            DB::table('staff_members')->where('id', $staff->id)->update([
                'user_id' => $user->id, 'updated_at' => now()]);
        }
        PasswordManager::setPassword($tenantId, $actorId, $account($user), $password,
            $state === 'link_update' ? 'staff_login.bulk_link_update' : 'staff_login.bulk_update');
        // Username is always Emp ID lowercase; ensure My Staff self-service
        // membership/record without touching the password just set.
        DB::table('users')->where('id', $user->id)->update([
            'username' => $username, 'is_demo' => true, 'emp_id' => $staff->emp_id,
            'faculty_subject' => $subject ?: $user->faculty_subject, 'updated_at' => now()]);
        $identity = MockFacultyDemo::reviewerIdentity($username,
            'preserve-existing-1', $staff->name, $subject);
        $identity['emp_id'] = $staff->emp_id;
        (new MockFacultyDemo())->run($tenantId, false, $identity, preserveExisting: true);
        return ['state' => $state === 'link_update' ? 'linked_updated' : 'updated',
            'username' => $username];
    }

    /**
     * Create/link a staff login. By Muthu's explicit design every staff
     * username AND password is the Emp ID in lowercase (e.g. ses014 /
     * ses014), separate from the site owner/admin login. An already-linked
     * ordinary staff login is left unchanged.
     * @return array{state:string,username:?string,password:?string}
     *         state: created|linked|existing|taken
     */
    public static function createLogin(int $tenantId, object $staff, ?int $actorId = null): array
    {
        $username = strtolower(trim($staff->emp_id));
        $classified = self::classifyLoginPassword($tenantId, $staff);
        if ($classified['state'] === 'update'
            && strcasecmp((string) $classified['user']->username, $username) === 0) {
            return ['state' => 'existing', 'username' => $username, 'password' => null];
        }
        if (in_array($classified['state'], ['skipped_owner', 'taken'], true)) {
            return ['state' => 'taken', 'username' => $username, 'password' => null];
        }
        // Password = username = Emp ID lowercase (explicit design).
        $actorId ??= (int) ($classified['user']->id
            ?? DB::table('tenant_memberships')->where('tenant_id', $tenantId)
                ->where('role', 'owner')->where('active', true)->orderBy('id')->value('user_id')
            ?? 0);
        $result = self::applyLoginPassword($tenantId, $actorId, $staff, $username);
        return ['state' => $result['state'] === 'created' ? 'created' : 'linked',
            'username' => $username, 'password' => $username];
    }
}
