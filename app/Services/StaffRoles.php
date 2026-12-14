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
    /** SES014 is the site owner himself: link, never duplicate login. */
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
                // SES014 = site owner himself: link to the existing tenant
                // owner user; never create a duplicate login/password.
                $siteOwnerStaff = $byEmp[self::SITE_OWNER_EMP_ID] ?? null;
                if ($siteOwnerStaff && !$siteOwnerStaff->user_id) {
                    $ownerUserId = DB::table('tenant_memberships')
                        ->where('tenant_id',$tenantId)->where('role','owner')
                        ->where('active',true)->orderBy('id')->value('user_id');
                    $alreadyLinked = $ownerUserId && DB::table('staff_members')
                        ->where('tenant_id',$tenantId)->where('user_id',$ownerUserId)
                        ->where('id','!=',$siteOwnerStaff->id)->exists();
                    if ($ownerUserId && !$alreadyLinked) {
                        DB::table('staff_members')->where('id',$siteOwnerStaff->id)
                            ->update(['user_id' => $ownerUserId, 'is_administrator' => true,
                                'updated_at' => now()]);
                    }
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
     * Create/link a staff login (username = emp_id lowercase). Existing
     * logins/passwords are never overwritten.
     * @return array{state:string,username:?string,password:?string}
     *         state: created|linked|existing|taken
     */
    public static function createLogin(int $tenantId, object $staff): array
    {
        if ($staff->user_id) {
            return ['state' => 'existing',
                'username' => DB::table('users')->where('id',$staff->user_id)->value('username'),
                'password' => null];
        }
        $username = strtolower(trim($staff->emp_id));
        $existing = DB::table('users')->where('username',$username)->first();
        if ($existing) {
            if (!empty($existing->is_demo) && ($existing->emp_id ?? null) === $staff->emp_id) {
                DB::table('staff_members')->where('id',$staff->id)->update([
                    'user_id' => $existing->id, 'updated_at' => now()]);
                return ['state' => 'linked', 'username' => $username, 'password' => null];
            }
            return ['state' => 'taken', 'username' => $username, 'password' => null];
        }
        $password = PasswordManager::generatePassword();
        $subject = in_array($staff->department, MockFacultyDemo::SUBJECTS, true)
            ? $staff->department : null;
        $identity = MockFacultyDemo::reviewerIdentity($username, $password, $staff->name, $subject);
        $identity['emp_id'] = $staff->emp_id;
        $report = (new MockFacultyDemo())->run($tenantId, false, $identity, preserveExisting: true);
        DB::table('staff_members')->where('id',$staff->id)->update([
            'user_id' => $report['user_id'], 'updated_at' => now()]);
        return ['state' => 'created', 'username' => $username, 'password' => $password];
    }
}
