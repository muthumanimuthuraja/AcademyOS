<?php
namespace App\Http\Controllers;
use App\Models\Tenant;
use App\Services\JeeWorkbook;
use App\Services\MockFacultyDemo;
use App\Services\MockPdfExcelWriter;
use App\Services\PasswordManager;
use App\Services\StaffRoles;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Staff Management (admin only): directory imported by admin Excel upload
 * (personal data lives only in the live DB, never seeded/committed),
 * proofreader selection linked to the faculty-reviewer system, daily
 * attendance, and leave/permission requests.
 */
class StaffManagementController
{
    public const ATTENDANCE = ['present','absent','late','half_day','leave','permission','weekly_off','holiday'];
    public const LEAVE_TYPES = ['casual','sick','earned','maternity','paternity','loss_of_pay','comp_off','permission'];
    public const EXPORT_COLUMNS = ['Emp. ID','Name','Designation / Role','Department / Subject','Blood Group',
        'Emergency Contact','Address','City / District','Pincode','Source File','Proofreader','Login','Status'];

    public function index(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request, $tenant);
        $filters = $request->only(['q','department','proofreader','status']);
        $today = Carbon::now('Asia/Kolkata')->toDateString();
        $staff = $this->staffQuery($tenant->id)
            ->when(!empty($filters['q']), function ($q) use ($filters) {
                $term = '%'.$filters['q'].'%';
                $q->where(fn ($w) => $w->where('s.name','like',$term)->orWhere('s.emp_id','like',$term)
                    ->orWhere('s.designation','like',$term)->orWhere('s.department','like',$term)
                    ->orWhere('s.city','like',$term));
            })
            ->when(!empty($filters['department']), fn ($q) => $q->where('s.department', $filters['department']))
            ->when(isset($filters['proofreader']) && $filters['proofreader'] !== '',
                fn ($q) => $q->where('s.is_proofreader', $filters['proofreader'] === '1'))
            ->when(!empty($filters['status']), fn ($q) => $q->where('s.status', $filters['status']))
            ->orderBy('s.emp_id')->get();
        $counts = [
            'total' => DB::table('staff_members')->where('tenant_id',$tenant->id)->count(),
            'proofreaders' => DB::table('staff_members')->where('tenant_id',$tenant->id)->where('is_proofreader',true)->count(),
            'present_today' => DB::table('staff_attendance')->where('tenant_id',$tenant->id)->whereNotNull('staff_member_id')
                ->where('attendance_date',$today)->whereIn('status',['present','late','half_day'])->count(),
            'on_leave_today' => DB::table('staff_attendance')->where('tenant_id',$tenant->id)->whereNotNull('staff_member_id')
                ->where('attendance_date',$today)->whereIn('status',['leave','permission'])->count(),
            'pending' => DB::table('staff_leave_requests')->where('tenant_id',$tenant->id)
                ->whereIn('status',['pending','pending_hod','pending_owner'])->count(),
            'pending_hod' => DB::table('staff_leave_requests')->where('tenant_id',$tenant->id)->where('status','pending_hod')->count(),
            'pending_owner' => DB::table('staff_leave_requests')->where('tenant_id',$tenant->id)->whereIn('status',['pending','pending_owner'])->count(),
            'owners' => DB::table('staff_members')->where('tenant_id',$tenant->id)->where('is_owner',true)->count(),
            'administrators' => DB::table('staff_members')->where('tenant_id',$tenant->id)->where('is_administrator',true)->count(),
            'hods' => DB::table('staff_members')->where('tenant_id',$tenant->id)->where('is_hod',true)->count(),
            'reports_today' => \Illuminate\Support\Facades\Schema::hasTable('staff_work_reports')
                ? DB::table('staff_work_reports')->where('tenant_id',$tenant->id)->where('report_date',$today)->count() : 0,
            'schedule_creators' => DB::table('staff_members')->where('tenant_id',$tenant->id)
                ->where('is_schedule_creator',true)->count(),
        ];
        $counts['attendance_percent'] = $counts['total']
            ? (int) round(100 * $counts['present_today'] / max(1, DB::table('staff_members')
                ->where('tenant_id',$tenant->id)->where('status','active')->count())) : 0;
        return response()->view('staff.index', [
            'tenant' => $tenant, 'staff' => $staff, 'filters' => $filters, 'counts' => $counts,
            'departments' => DB::table('staff_members')->where('tenant_id',$tenant->id)
                ->whereNotNull('department')->where('department','!=','')->distinct()->orderBy('department')->pluck('department'),
            'preview' => session('staff_import_preview'),
            'loginPreview' => session('staff_login_import_preview'),
            'departmentsWithoutHod' => $this->departmentsWithoutHod($tenant->id),
            'departmentStats' => $this->departmentStats($tenant->id, $today),
            'missingReports' => StaffRoles::missingReportAlerts($tenant->id, $today),
            'hodByDepartment' => DB::table('staff_members')->where('tenant_id',$tenant->id)
                ->where('is_hod',true)->get()
                ->mapWithKeys(fn ($h) => [($h->hod_department ?: $h->department) => $h]),
        ])->header('Cache-Control', 'private, no-store');
    }

    /** Upload Excel/CSV: header row auto-detected (real file header is row 4), preview first. */
    public function upload(Request $request, Tenant $tenant, JeeWorkbook $workbook)
    {
        $this->authorizeAdmin($request, $tenant);
        $file = $request->validate(['file' => 'required|file|max:5120'])['file'];
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['csv','xlsx'], true)) {
            throw ValidationException::withMessages(['file' => 'Upload the staff Excel (.xlsx) or CSV file.']);
        }
        $csv = $extension === 'xlsx' ? $workbook->csv($file->getRealPath()) : $file->get();
        [$rows, $errors] = $this->parse($csv, $file->getClientOriginalName());
        $request->session()->put('staff_import_preview', ['rows' => $rows, 'errors' => $errors]);
        return back()->with('status', 'Staff import preview ready: '.count($rows)
            .' staff row(s) can import, '.count($errors).' error(s). Review below, then confirm.');
    }

    public function confirmUpload(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request, $tenant);
        $preview = $request->session()->pull('staff_import_preview');
        if (!$preview || empty($preview['rows'])) {
            return back()->with('status', 'Nothing to apply. Upload the staff Excel file first.');
        }
        $created = 0; $updated = 0;
        DB::transaction(function () use ($tenant, $preview, &$created, &$updated) {
            foreach ($preview['rows'] as $row) {
                $hasProofreader = $row['_has_proofreader'] ?? false;
                unset($row['_has_proofreader']);
                $existing = DB::table('staff_members')->where('tenant_id',$tenant->id)
                    ->where('emp_id',$row['emp_id'])->first();
                if ($existing) {
                    if (!$hasProofreader) unset($row['is_proofreader']);
                    DB::table('staff_members')->where('id',$existing->id)
                        ->update($row + ['updated_at' => now()]);
                    $updated++;
                    $staffId = $existing->id;
                } else {
                    $staffId = DB::table('staff_members')->insertGetId($row + [
                        'tenant_id' => $tenant->id, 'created_at' => now(), 'updated_at' => now()]);
                    $created++;
                }
                if ($hasProofreader) {
                    $staff = DB::table('staff_members')->find($staffId);
                    $this->syncProofreaderAccess($tenant->id, $staff);
                }
            }
        });
        return back()->with('status', "Staff import applied: $created created, $updated updated (matched by Emp. ID).");
    }

    public function update(Request $request, Tenant $tenant, int $staff)
    {
        $this->authorizeAdmin($request, $tenant);
        $data = $request->validate([
            'emp_id' => 'required|string|max:40', 'name' => 'required|string|max:160',
            'designation' => 'nullable|string|max:160', 'department' => 'nullable|string|max:160',
            'blood_group' => 'nullable|string|max:10', 'emergency_contact' => 'nullable|string|max:80',
            'address' => 'nullable|string|max:1000', 'city' => 'nullable|string|max:120',
            'pincode' => 'nullable|string|max:12',
            'status' => ['required', Rule::in(['active','inactive'])],
        ]);
        $row = $this->staffOr404($tenant->id, $staff);
        $dupe = DB::table('staff_members')->where('tenant_id',$tenant->id)
            ->where('emp_id', trim($data['emp_id']))->where('id','!=',$staff)->exists();
        if ($dupe) throw ValidationException::withMessages(['emp_id' => 'That Emp. ID is already used by another staff member.']);
        DB::table('staff_members')->where('id',$staff)->update([
            'emp_id' => trim($data['emp_id']), 'name' => trim($data['name']),
            'designation' => $data['designation'] ?: null, 'department' => $data['department'] ?: null,
            'blood_group' => $data['blood_group'] ?: null, 'emergency_contact' => $data['emergency_contact'] ?: null,
            'address' => $data['address'] ?: null, 'city' => $data['city'] ?: null,
            'pincode' => $data['pincode'] ?: null, 'status' => $data['status'], 'updated_at' => now()]);
        return back()->with('status', 'Saved '.$row->emp_id.' — '.trim($data['name']).'.');
    }

    public function download(Request $request, Tenant $tenant, MockPdfExcelWriter $writer)
    {
        $this->authorizeAdmin($request, $tenant);
        $rows = $this->staffQuery($tenant->id)->orderBy('s.emp_id')->get()->map(fn ($s) => [
            $s->emp_id, $s->name, $s->designation ?? '', $s->department ?? '', $s->blood_group ?? '',
            $s->emergency_contact ?? '', $s->address ?? '', $s->city ?? '', $s->pincode ?? '',
            $s->source_file ?? '', $s->is_proofreader ? 'yes' : 'no', $s->username ?? '', $s->status,
        ])->all();
        return response($writer->bytesFromRows(self::EXPORT_COLUMNS, $rows, 'Staff'), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="staff-directory.xlsx"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function proofreader(Request $request, Tenant $tenant, int $staff)
    {
        $this->authorizeAdmin($request, $tenant);
        $row = $this->staffOr404($tenant->id, $staff);
        $make = !$row->is_proofreader;
        DB::transaction(function () use ($tenant, $staff, $make) {
            DB::table('staff_members')->where('id',$staff)
                ->update(['is_proofreader' => $make, 'updated_at' => now()]);
            $this->syncProofreaderAccess($tenant->id, DB::table('staff_members')->find($staff));
        });
        $note = $make && !$row->user_id ? ' Login not linked yet — use Create/link login.' : '';
        return back()->with('status', ($make ? 'Proofreader added: ' : 'Proofreader removed: ')
            .$row->name.' ('.$row->emp_id.').'.$note);
    }

    /** Create separate staff login: username = password = Emp ID lowercase. */
    public function createLogin(Request $request, Tenant $tenant, int $staff)
    {
        $this->authorizeAdmin($request, $tenant);
        $row = $this->staffOr404($tenant->id, $staff);
        $result = StaffRoles::createLogin($tenant->id, $row, $request->user()->id);
        if ($result['state'] === 'existing') {
            return back()->with('status', 'Login already linked for '.$row->name
                .($result['username'] ? ' (username '.$result['username'].')' : '')
                .' — password unchanged.');
        }
        if ($result['state'] === 'taken') {
            return back()->with('status', 'Username '.$result['username']
                .' is already taken by another account — nothing changed. '
                .'Link manually or rename the Emp. ID.');
        }
        $this->syncProofreaderAccess($tenant->id, DB::table('staff_members')->find($staff));
        if ($result['state'] === 'linked') {
            return back()->with('status', 'Staff login ready for '.$row->name
                .': username '.$result['username'].', password '.$result['password']
                .' (Emp ID in lowercase, separate from site owner/admin login).');
        }
        return back()->with('status', 'Staff login created for '.$row->name
            .': username '.$result['username'].', password '.$result['password']
            .' (Emp ID in lowercase, separate from site owner/admin login). My Staff access is on'
            .($row->is_proofreader ? '; proofreader access is on.' : '.'));
    }

    /** Template: current staff, username = password = Emp ID lowercase prefilled. */
    public function downloadLoginTemplate(Request $request, Tenant $tenant, MockPdfExcelWriter $writer)
    {
        $this->authorizeAdmin($request, $tenant);
        $rows = $this->staffQuery($tenant->id)->orderBy('s.emp_id')->get()->map(fn ($s) => [
            $s->emp_id, strtolower(trim($s->emp_id)), $s->name, strtolower(trim($s->emp_id)),
        ])->all();
        PasswordManager::audit($tenant->id, $request->user()->id,
            'staff_login.template_download', null, ['count' => count($rows)]);
        return response($writer->bytesFromRows(
            ['Emp ID', 'Login ID', 'Name', 'Password'], $rows, 'Staff Logins'), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="staff-login-passwords.xlsx"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Bulk staff logins from Excel/CSV: preview first, passwords never shown back. */
    public function uploadLogins(Request $request, Tenant $tenant, JeeWorkbook $workbook)
    {
        $this->authorizeAdmin($request, $tenant);
        $file = $request->validate(['file' => 'required|file|max:5120'])['file'];
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['csv', 'xlsx'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Upload the staff login Excel (.xlsx) or CSV file.']);
        }
        $csv = $extension === 'xlsx' ? $workbook->csv($file->getRealPath()) : $file->get();
        [$rows, $skipped, $errors] = $this->parseLogins($tenant->id, $csv);
        // Passwords stay server-side in the session until confirm.
        $request->session()->put('staff_login_import_preview',
            ['rows' => $rows, 'skipped' => $skipped, 'errors' => $errors]);
        return back()->with('status', 'Staff login preview ready: '.count($rows)
            .' login(s) can be created/updated, '.count($skipped).' skipped, '
            .count($errors).' error(s). Review below, then confirm.');
    }

    public function confirmUploadLogins(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request, $tenant);
        $preview = $request->session()->pull('staff_login_import_preview');
        if (!$preview || empty($preview['rows'])) {
            return back()->with('status',
                'Nothing to apply. Upload the staff login Excel file first.');
        }
        $created = 0; $updated = 0; $skipped = count($preview['skipped'] ?? []);
        DB::transaction(function () use ($request, $tenant, $preview, &$created, &$updated, &$skipped) {
            foreach ($preview['rows'] as $row) {
                $staff = DB::table('staff_members')->where('tenant_id', $tenant->id)
                    ->where('id', $row['staff_id'])->first();
                if (!$staff) { $skipped++; continue; }
                $result = StaffRoles::applyLoginPassword(
                    $tenant->id, $request->user()->id, $staff, $row['password']);
                if ($result['state'] === 'created') $created++;
                elseif (in_array($result['state'], ['updated', 'linked_updated'], true)) $updated++;
                else $skipped++; // owner / username taken since preview
            }
            PasswordManager::audit($tenant->id, $request->user()->id,
                'staff_login.bulk_import', null,
                ['created' => $created, 'updated' => $updated, 'skipped' => $skipped,
                 'errors' => count($preview['errors'] ?? [])]);
        });
        return back()->with('status', "Staff logins applied: $created created, "
            ."$updated password(s) updated, $skipped skipped. "
            .'Blank passwords were skipped; the site owner/admin login was never changed (SES014 uses separate ses014 login).');
    }

    public function attendance(Request $request, Tenant $tenant)
    {
        $actor = $this->authorizeFullOrHod($request, $tenant);
        $hodDepartment = $actor['full'] ? null : StaffRoles::hodDepartment($actor['staff']);
        $date = $request->query('date', Carbon::now('Asia/Kolkata')->toDateString());
        $month = $request->query('month', substr($date, 0, 7));
        $staff = DB::table('staff_members')->where('tenant_id',$tenant->id)
            ->where('status','active')
            ->when($hodDepartment, fn ($q) => $q->where('department',$hodDepartment))
            ->orderBy('emp_id')->get();
        $marks = DB::table('staff_attendance')->where('tenant_id',$tenant->id)->whereNotNull('staff_member_id')
            ->where('attendance_date',$date)->get()->keyBy('staff_member_id');
        $summary = [];
        $rows = DB::table('staff_attendance')->where('tenant_id',$tenant->id)->whereNotNull('staff_member_id')
            ->where('attendance_date','like',$month.'-%')
            ->selectRaw('staff_member_id, status, COUNT(*) as c')
            ->groupBy('staff_member_id','status')->get();
        foreach ($rows as $r) $summary[$r->staff_member_id][$r->status] = (int) $r->c;
        return response()->view('staff.attendance', [
            'tenant' => $tenant, 'staff' => $staff, 'marks' => $marks, 'date' => $date,
            'month' => $month, 'summary' => $summary, 'statuses' => self::ATTENDANCE,
            'canEdit' => $actor['full'], 'hodDepartment' => $hodDepartment,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function saveAttendance(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request, $tenant);
        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'attendance' => 'nullable|array',
            'attendance.*.status' => ['nullable', Rule::in(self::ATTENDANCE)],
            'attendance.*.check_in' => 'nullable|date_format:H:i',
            'attendance.*.check_out' => 'nullable|date_format:H:i',
            'attendance.*.note' => 'nullable|string|max:255',
        ]);
        $validIds = DB::table('staff_members')->where('tenant_id',$tenant->id)->pluck('id')->flip();
        $saved = 0;
        DB::transaction(function () use ($tenant, $request, $data, $validIds, &$saved) {
            foreach (($data['attendance'] ?? []) as $staffId => $mark) {
                if (!isset($validIds[(int) $staffId])) continue;
                if (empty($mark['status'])) {
                    DB::table('staff_attendance')->where('staff_member_id',$staffId)
                        ->where('attendance_date',$data['date'])->delete();
                    continue;
                }
                DB::table('staff_attendance')->updateOrInsert(
                    ['staff_member_id' => (int) $staffId, 'attendance_date' => $data['date']],
                    ['tenant_id' => $tenant->id, 'status' => $mark['status'],
                     'check_in' => ($mark['check_in'] ?? null) ?: null, 'check_out' => ($mark['check_out'] ?? null) ?: null,
                     'note' => ($mark['note'] ?? null) ?: null, 'marked_by' => $request->user()->id,
                     'updated_at' => now(),
                     'created_at' => DB::table('staff_attendance')->where('staff_member_id',$staffId)
                        ->where('attendance_date',$data['date'])->value('created_at') ?? now()]);
                $saved++;
            }
        });
        return back()->with('status', "Attendance saved for {$data['date']}: $saved staff marked.");
    }

    public function allPresent(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request, $tenant);
        $data = $request->validate(['date' => 'required|date_format:Y-m-d']);
        $staff = DB::table('staff_members')->where('tenant_id',$tenant->id)
            ->where('status','active')->pluck('id');
        DB::transaction(function () use ($tenant, $request, $data, $staff) {
            foreach ($staff as $staffId) {
                $existing = DB::table('staff_attendance')->where('staff_member_id',$staffId)
                    ->where('attendance_date',$data['date'])->first();
                DB::table('staff_attendance')->updateOrInsert(
                    ['staff_member_id' => $staffId, 'attendance_date' => $data['date']],
                    ['tenant_id' => $tenant->id, 'status' => 'present',
                     'check_in' => $existing->check_in ?? null, 'check_out' => $existing->check_out ?? null,
                     'note' => $existing->note ?? null, 'marked_by' => $request->user()->id,
                     'updated_at' => now(), 'created_at' => $existing->created_at ?? now()]);
            }
        });
        return back()->with('status', 'All '.$staff->count().' active staff marked present on '.$data['date'].'.');
    }

    public function leave(Request $request, Tenant $tenant)
    {
        $actor = $this->authorizeFullOrHod($request, $tenant);
        $hodDepartment = $actor['full'] ? null : StaffRoles::hodDepartment($actor['staff']);
        $filters = $request->only(['status','type']);
        $requests = DB::table('staff_leave_requests as r')
            ->join('staff_members as s','s.id','=','r.staff_member_id')
            ->leftJoin('staff_members as h','h.id','=','r.hod_staff_member_id')
            ->where('r.tenant_id',$tenant->id)
            ->when($hodDepartment, fn ($q) => $q->where('s.department',$hodDepartment))
            ->when(!empty($filters['status']), fn ($q) => $q->where('r.status',$filters['status']))
            ->when(!empty($filters['type']), fn ($q) => $q->where('r.type',$filters['type']))
            ->orderByDesc('r.id')
            ->get(['r.*','s.name as staff_name','s.emp_id','s.department',
                'h.name as hod_name','h.emp_id as hod_emp_id']);
        // Leave calendar: approved + pending leave/permission by day (month).
        $month = $request->query('month', Carbon::now('Asia/Kolkata')->format('Y-m'));
        if (!preg_match('/\A\d{4}-\d{2}\z/', (string) $month)) {
            $month = Carbon::now('Asia/Kolkata')->format('Y-m');
        }
        $calendar = [];
        $monthStart = Carbon::parse($month.'-01');
        $monthEnd = $monthStart->copy()->endOfMonth();
        foreach ($requests as $r) {
            if (!in_array($r->status, ['approved','pending','pending_hod','pending_owner'], true)) continue;
            $from = Carbon::parse($r->type === 'permission' ? $r->permission_date : $r->from_date);
            $to = Carbon::parse($r->type === 'permission' ? $r->permission_date : $r->to_date);
            for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
                if ($day->lt($monthStart) || $day->gt($monthEnd)) continue;
                $calendar[$day->toDateString()][] = $r;
            }
        }
        ksort($calendar);
        return response()->view('staff.leave', [
            'tenant' => $tenant, 'requests' => $requests, 'filters' => $filters,
            'types' => self::LEAVE_TYPES, 'canCreate' => $actor['full'],
            'hodDepartment' => $hodDepartment, 'month' => $month, 'calendar' => $calendar,
            'queueCounts' => [
                'pending_hod' => $requests->where('status','pending_hod')->count(),
                'pending_owner' => $requests->whereIn('status',['pending','pending_owner'])->count()],
            'staff' => DB::table('staff_members')->where('tenant_id',$tenant->id)
                ->where('status','active')->orderBy('emp_id')->get(['id','emp_id','name']),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function storeLeave(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request, $tenant);
        $data = $request->validate([
            'staff_member_id' => 'required|integer',
            'type' => ['required', Rule::in(self::LEAVE_TYPES)],
            'from_date' => 'nullable|date_format:Y-m-d', 'to_date' => 'nullable|date_format:Y-m-d',
            'permission_date' => 'nullable|date_format:Y-m-d',
            'permission_hours' => 'nullable|numeric|min:0.5|max:12',
            'reason' => 'nullable|string|max:1000',
        ]);
        $staff = DB::table('staff_members')->where('tenant_id',$tenant->id)
            ->where('id',$data['staff_member_id'])->first();
        abort_unless($staff, 404);
        if ($data['type'] === 'permission') {
            if (empty($data['permission_date']) || empty($data['permission_hours'])) {
                throw ValidationException::withMessages(['permission_date' => 'Permission needs a date and hours.']);
            }
            $data['from_date'] = $data['to_date'] = $data['permission_date'];
        } else {
            if (empty($data['from_date']) || empty($data['to_date']) || $data['to_date'] < $data['from_date']) {
                throw ValidationException::withMessages(['from_date' => 'Leave needs a valid from/to date range.']);
            }
            if (Carbon::parse($data['from_date'])->diffInDays(Carbon::parse($data['to_date'])) > 62) {
                throw ValidationException::withMessages(['to_date' => 'Leave range is too long (max 63 days).']);
            }
            $data['permission_date'] = null; $data['permission_hours'] = null;
        }
        $status = $this->insertLeave($tenant->id, $staff, $data, $request->user()->id);
        return back()->with('status', 'Request created for '.$staff->name.' ('.$this->label($data['type']).') — '
            .($status === 'pending_hod' ? 'pending HOD approval, then Owner.' : 'pending Owner approval.'));
    }

    /**
     * Approval chain: assigned HOD -> Owner final ONLY. No self-approval;
     * the two stages must be different people. Attendance reflects only
     * after final approval.
     */
    public function reviewLeave(Request $request, Tenant $tenant, int $leaveRequest)
    {
        $actor = $this->authorizeFullOrHod($request, $tenant);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved','rejected'])],
            'review_note' => 'nullable|string|max:255',
        ]);
        $row = DB::table('staff_leave_requests')->where('tenant_id',$tenant->id)
            ->where('id',$leaveRequest)->first();
        abort_unless($row, 404);
        $applicant = DB::table('staff_members')->find($row->staff_member_id);
        $status = $row->status === 'pending' ? 'pending_owner' : $row->status;
        if (!in_array($status, ['pending_hod','pending_owner'], true)) {
            return back()->with('status', 'That request was already '.$row->status.' — nothing changed.');
        }
        $isHodStage = $status === 'pending_hod';
        // No self-approval (applicant staff record or applicant login).
        abort_if($actor['staff'] && (int) $actor['staff']->id === (int) $row->staff_member_id, 403,
            'You cannot approve your own leave request.');
        abort_if($applicant && (int) ($applicant->user_id ?? 0) === (int) $request->user()->id, 403,
            'You cannot approve your own leave request.');
        $assignedHodId = (int) ($row->hod_staff_member_id ?? 0);
        if (!$assignedHodId && $applicant) {
            $assignedHodId = (int) (StaffRoles::hodFor($applicant)->id ?? 0);
        }
        $canHod = $actor['staff'] && $assignedHodId
            && (int) $actor['staff']->id === $assignedHodId;
        $isOwner = (bool) ($actor['staff']->is_owner ?? false)
            || ($request->attributes->get('tenantMembership')->role ?? null) === 'owner';
        if ($isHodStage) {
            abort_unless($canHod, 403, 'Only the assigned department HOD can approve this stage.');
        } else {
            abort_unless($isOwner, 403, 'Only the Owner can give final approval.');
            abort_if(!empty($row->hod_reviewed_by)
                && (int) $row->hod_reviewed_by === (int) $request->user()->id, 403,
                'HOD and Owner approval must be by different people.');
        }
        $note = ($data['review_note'] ?? null) ?: null;
        $message = DB::transaction(function () use ($tenant, $request, $row, $applicant, $data, $note, $isHodStage) {
            if ($data['decision'] === 'rejected') {
                DB::table('staff_leave_requests')->where('id',$row->id)->update([
                    'status' => 'rejected', 'rejected_stage' => $isHodStage ? 'hod' : 'owner',
                    'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
                    'review_note' => $note,
                    ($isHodStage ? 'hod_reviewed_by' : 'owner_reviewed_by') => $request->user()->id,
                    ($isHodStage ? 'hod_reviewed_at' : 'owner_reviewed_at') => now(),
                    ($isHodStage ? 'hod_review_note' : 'owner_review_note') => $note,
                    'updated_at' => now()]);
                return 'Request rejected at '.($isHodStage ? 'HOD' : 'Owner').' stage.';
            }
            if ($isHodStage) {
                DB::table('staff_leave_requests')->where('id',$row->id)->update([
                    'status' => 'pending_owner',
                    'hod_reviewed_by' => $request->user()->id, 'hod_reviewed_at' => now(),
                    'hod_review_note' => $note, 'updated_at' => now()]);
                StaffRoles::notify($tenant->id, StaffRoles::fullPowerStaffIds($tenant->id),
                    'leave_pending_owner',
                    'Leave awaiting Owner approval: '.($applicant->emp_id ?? '').' '
                        .($applicant->name ?? ''),
                    $this->label($row->type).' approved by HOD; final Owner approval pending.',
                    null, 'staff_leave_request', (int) $row->id);
                return 'HOD approved — now pending Owner final approval.';
            }
            DB::table('staff_leave_requests')->where('id',$row->id)->update([
                'status' => 'approved',
                'owner_reviewed_by' => $request->user()->id, 'owner_reviewed_at' => now(),
                'owner_review_note' => $note,
                'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
                'review_note' => $note, 'updated_at' => now()]);
            // Reflect in attendance without overwriting present/late/half-day.
            $attStatus = $row->type === 'permission' ? 'permission' : 'leave';
            $from = Carbon::parse($row->type === 'permission' ? $row->permission_date : $row->from_date);
            $to = Carbon::parse($row->type === 'permission' ? $row->permission_date : $row->to_date);
            for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
                $date = $day->toDateString();
                $existing = DB::table('staff_attendance')->where('staff_member_id',$row->staff_member_id)
                    ->where('attendance_date',$date)->first();
                if ($existing && !in_array($existing->status, ['absent','leave','permission'], true)) continue;
                DB::table('staff_attendance')->updateOrInsert(
                    ['staff_member_id' => $row->staff_member_id, 'attendance_date' => $date],
                    ['tenant_id' => $tenant->id, 'status' => $attStatus,
                     'check_in' => $existing->check_in ?? null, 'check_out' => $existing->check_out ?? null,
                     'note' => $this->label($row->type).' approved'.($row->type === 'permission'
                        ? ' ('.rtrim(rtrim((string) $row->permission_hours,'0'),'.').' hrs)' : ''),
                     'marked_by' => $request->user()->id, 'updated_at' => now(),
                     'created_at' => $existing->created_at ?? now()]);
            }
            return 'Request approved (Owner final). Attendance updated for those dates.';
        });
        return back()->with('status', $message);
    }

    /** Staff self-service: own profile, attendance, leave, work report, schedule. */
    public function myStaff(Request $request, Tenant $tenant)
    {
        $staff = $this->ownStaff($request, $tenant);
        $today = Carbon::now('Asia/Kolkata')->toDateString();
        $date = $request->query('date', $today);
        if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', (string) $date)) $date = $today;
        $attendance = DB::table('staff_attendance')->where('staff_member_id',$staff->id)
            ->where('attendance_date',$today)->first();
        $report = DB::table('staff_work_reports')->where('staff_member_id',$staff->id)
            ->where('report_date',$date)->first();
        $todayReport = $date === $today ? $report : DB::table('staff_work_reports')
            ->where('staff_member_id',$staff->id)->where('report_date',$today)->first();
        $requests = DB::table('staff_leave_requests')->where('staff_member_id',$staff->id)
            ->orderByDesc('id')->limit(20)->get();
        $schedule = null; $ownClasses = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('schedule_days')) {
            $schedule = DB::table('schedule_days')->where('tenant_id',$tenant->id)
                ->where('schedule_date',$today)->where('status','published')->first();
            if ($schedule) $ownClasses = StaffScheduleController::ownClasses($schedule, $staff);
        }
        $actor = StaffRoles::actor($request, $tenant->id);
        $dashboard = ($actor['full'] || $actor['hod'])
            ? $this->roleDashboard($tenant->id, $actor, $today) : null;
        if ($actor['full'] || $actor['hod']) {
            StaffRoles::missingReportAlerts($tenant->id, $today);
        }
        return response()->view('staff.my', [
            'actor' => $actor, 'dashboard' => $dashboard,
            'notifications' => \Illuminate\Support\Facades\Schema::hasTable('staff_notifications')
                ? DB::table('staff_notifications')->where('tenant_id',$tenant->id)
                    ->where('recipient_staff_member_id',$staff->id)
                    ->orderByDesc('id')->limit(20)->get() : collect(),
            'tenant' => $tenant, 'staff' => $staff, 'today' => $today, 'date' => $date,
            'attendance' => $attendance, 'report' => $report, 'todayReport' => $todayReport,
            'requests' => $requests, 'types' => self::LEAVE_TYPES,
            'leaveSummary' => $this->leaveSummary($staff->id),
            'proofreadCounts' => $this->proofreadCounts($tenant->id, $staff->user_id, $date),
            'schedule' => $schedule, 'ownClasses' => $ownClasses,
            'recentReports' => DB::table('staff_work_reports')->where('staff_member_id',$staff->id)
                ->orderByDesc('report_date')->limit(7)->get(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function saveWorkReport(Request $request, Tenant $tenant)
    {
        $staff = $this->ownStaff($request, $tenant);
        $data = $request->validate([
            'report_date' => 'required|date_format:Y-m-d',
            'work_done' => 'required|string|max:5000',
            'classes_count' => 'nullable|integer|min:0|max:50',
            'class_topics' => 'nullable|string|max:2000',
            'students_handled' => 'nullable|integer|min:0|max:5000',
            'proofreading_exam' => 'nullable|string|max:160',
            'proofreading_questions' => 'nullable|integer|min:0|max:10000',
            'other_work' => 'nullable|string|max:2000',
            'tomorrow_plan' => 'nullable|string|max:2000',
            'issues' => 'nullable|string|max:2000',
        ]);
        $existing = DB::table('staff_work_reports')->where('staff_member_id',$staff->id)
            ->where('report_date',$data['report_date'])->first();
        DB::table('staff_work_reports')->updateOrInsert(
            ['staff_member_id' => $staff->id, 'report_date' => $data['report_date']],
            ['tenant_id' => $tenant->id, 'work_done' => trim($data['work_done']),
             'classes_count' => $data['classes_count'] ?? null,
             'class_topics' => ($data['class_topics'] ?? null) ?: null,
             'students_handled' => $data['students_handled'] ?? null,
             'proofreading_exam' => ($data['proofreading_exam'] ?? null) ?: null,
             'proofreading_questions' => $data['proofreading_questions'] ?? null,
             'other_work' => ($data['other_work'] ?? null) ?: null,
             'tomorrow_plan' => ($data['tomorrow_plan'] ?? null) ?: null,
             'issues' => ($data['issues'] ?? null) ?: null,
             'submitted_at' => $existing->submitted_at ?? now(),
             'created_at' => $existing->created_at ?? now(), 'updated_at' => now()]);
        $reportId = DB::table('staff_work_reports')->where('staff_member_id',$staff->id)
            ->where('report_date',$data['report_date'])->value('id');
        StaffRoles::notify($tenant->id, StaffRoles::fullPowerStaffIds($tenant->id),
            'work_report_submitted',
            'Work report: '.$staff->emp_id.' '.$staff->name.' ('.$data['report_date'].')',
            \Illuminate\Support\Str::limit(trim($data['work_done']), 200),
            (int) $staff->id, 'staff_work_report', (int) $reportId, $data['report_date']);
        return back()->with('status', 'Work done report saved for '.$data['report_date']
            .'. Owner/Administrator inbox updated.');
    }

    public function myLeave(Request $request, Tenant $tenant)
    {
        $staff = $this->ownStaff($request, $tenant);
        $data = $this->validateLeaveData($request);
        $status = $this->insertLeave($tenant->id, $staff, $data, $request->user()->id);
        return back()->with('status', 'Your '.$this->label($data['type']).' request is '
            .($status === 'pending_hod' ? 'pending HOD approval, then Owner final approval.'
                : 'pending Owner approval.'));
    }

    public function myAttendance(Request $request, Tenant $tenant)
    {
        $staff = $this->ownStaff($request, $tenant);
        $data = $request->validate(['action' => ['required', Rule::in(['check_in','check_out'])]]);
        $now = Carbon::now('Asia/Kolkata');
        $today = $now->toDateString();
        $existing = DB::table('staff_attendance')->where('staff_member_id',$staff->id)
            ->where('attendance_date',$today)->first();
        if ($data['action'] === 'check_out' && empty($existing->check_in)) {
            return back()->with('status', 'Check in first — check-out needs a check-in today.');
        }
        // Approved leave/permission/holiday is never overwritten by check-in.
        $keepStatus = $existing && in_array($existing->status,
            ['leave', 'permission', 'holiday'], true) ? $existing->status : 'present';
        $values = ['tenant_id' => $tenant->id, 'status' => $keepStatus,
            'check_in' => $existing->check_in ?? null, 'check_out' => $existing->check_out ?? null,
            'note' => $existing->note ?? null, 'marked_by' => $request->user()->id,
            'created_at' => $existing->created_at ?? now(), 'updated_at' => now()];
        $values[$data['action']] = $now->format('H:i:s');
        DB::table('staff_attendance')->updateOrInsert(
            ['staff_member_id' => $staff->id, 'attendance_date' => $today], $values);
        return back()->with('status', ($data['action'] === 'check_in' ? 'Checked in' : 'Checked out')
            .' at '.$now->format('h:i A').' IST.');
    }

    /** Admin: daily work reports, submitted/missing, export. */
    public function workReports(Request $request, Tenant $tenant)
    {
        $actor = $this->authorizeFullOrHod($request, $tenant);
        $today = Carbon::now('Asia/Kolkata')->toDateString();
        $date = $request->query('date', $today);
        if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', (string) $date)) $date = $today;
        $department = $actor['full'] ? $request->query('department')
            : StaffRoles::hodDepartment($actor['staff']);
        $staff = DB::table('staff_members')->where('tenant_id',$tenant->id)->where('status','active')
            ->when($department, fn ($q) => $q->where('department',$department))
            ->orderBy('emp_id')->get();
        $reports = DB::table('staff_work_reports')->where('tenant_id',$tenant->id)
            ->where('report_date',$date)->get()->keyBy('staff_member_id');
        $proofreads = [];
        foreach ($staff as $s) {
            if ($s->user_id) $proofreads[$s->id] = $this->proofreadCounts($tenant->id, $s->user_id, $date);
        }
        return response()->view('staff.work-reports', [
            'tenant' => $tenant, 'date' => $date, 'department' => $department,
            'staff' => $staff, 'reports' => $reports, 'proofreads' => $proofreads,
            'submitted' => $staff->filter(fn ($s) => isset($reports[$s->id]))->count(),
            'departments' => DB::table('staff_members')->where('tenant_id',$tenant->id)
                ->whereNotNull('department')->where('department','!=','')->distinct()
                ->orderBy('department')->pluck('department'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function exportWorkReports(Request $request, Tenant $tenant, MockPdfExcelWriter $writer)
    {
        $actor = $this->authorizeFullOrHod($request, $tenant);
        $data = $request->validate([
            'from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'department' => 'nullable|string|max:160',
        ]);
        $rows = DB::table('staff_work_reports as r')
            ->join('staff_members as s','s.id','=','r.staff_member_id')
            ->where('r.tenant_id',$tenant->id)->whereBetween('r.report_date',[$data['from'],$data['to']])
            ->when(!empty($data['department']) || !$actor['full'],
                fn ($q) => $q->where('s.department', $actor['full']
                    ? $data['department'] : StaffRoles::hodDepartment($actor['staff'])))
            ->orderBy('r.report_date')->orderBy('s.emp_id')
            ->get(['r.*','s.emp_id','s.name','s.department'])
            ->map(fn ($r) => [$r->report_date,$r->emp_id,$r->name,$r->department ?? '',$r->work_done,
                $r->classes_count ?? '',$r->class_topics ?? '',$r->students_handled ?? '',
                $r->proofreading_exam ?? '',$r->proofreading_questions ?? '',$r->other_work ?? '',
                $r->tomorrow_plan ?? '',$r->issues ?? '',$r->submitted_at ?? '',$r->updated_at ?? ''])->all();
        return response($writer->bytesFromRows(
            ['Date','Emp. ID','Name','Department','Work done','Classes','Class topics','Students handled',
             'Proofreading exam','Proofreading questions','Other work','Tomorrow plan','Issues / support',
             'Submitted at','Updated at'], $rows, 'Work Reports'), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="staff-work-reports.xlsx"',
            'Cache-Control' => 'private, no-store']);
    }

    /** Full powers pick Schedule Creators (multiple allowed). */
    public function scheduleCreators(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request, $tenant);
        $data = $request->validate(['staff_ids' => 'nullable|array',
            'staff_ids.*' => 'integer']);
        $ids = array_values(array_unique(array_map('intval', $data['staff_ids'] ?? [])));
        $valid = DB::table('staff_members')->where('tenant_id',$tenant->id)
            ->whereIn('id',$ids)->pluck('id')->all();
        if (count($valid) !== count($ids)) abort(404);
        DB::transaction(function () use ($tenant, $ids) {
            DB::table('staff_members')->where('tenant_id',$tenant->id)
                ->update(['is_schedule_creator' => false, 'updated_at' => now()]);
            if ($ids) DB::table('staff_members')->where('tenant_id',$tenant->id)
                ->whereIn('id',$ids)->update(['is_schedule_creator' => true, 'updated_at' => now()]);
        });
        $names = $ids ? DB::table('staff_members')->whereIn('id',$ids)->pluck('name')->implode(', ') : 'none';
        return back()->with('status', 'Schedule Creators saved ('.count($ids).'): '.$names
            .'. Only they, Owner/Administrator and site admin can create/edit the daily schedule.');
    }

    /** Per-staff role assignment: creator / Owner / Administrator / HOD. */
    public function roles(Request $request, Tenant $tenant, int $staff)
    {
        $actor = $this->authorizeAdmin($request, $tenant);
        $row = $this->staffOr404($tenant->id, $staff);
        $data = $request->validate([
            'is_schedule_creator' => 'nullable|boolean',
            'is_owner' => 'nullable|boolean',
            'is_administrator' => 'nullable|boolean',
            'is_hod' => 'nullable|boolean',
            'hod_department' => 'nullable|string|max:160',
        ]);
        $makeOwner = !empty($data['is_owner']);
        // Administrator has all powers except removing the Owner/site owner.
        if (!$actor['site_admin'] && empty($actor['staff']->is_owner)
            && $makeOwner !== (bool) $row->is_owner) {
            abort(403, 'Administrator cannot change the Owner. Only Owner/site admin can.');
        }
        $isHod = !empty($data['is_hod']);
        $hodDepartment = $isHod ? (($data['hod_department'] ?? null) ?: $row->department) : null;
        if ($isHod && !$hodDepartment) {
            throw ValidationException::withMessages(['hod_department' =>
                'Choose the department this HOD heads.']);
        }
        DB::transaction(function () use ($tenant, $staff, $data, $makeOwner, $isHod, $hodDepartment) {
            if ($makeOwner) {
                DB::table('staff_members')->where('tenant_id',$tenant->id)
                    ->where('id','!=',$staff)->update(['is_owner' => false, 'updated_at' => now()]);
            }
            if ($isHod) {
                DB::table('staff_members')->where('tenant_id',$tenant->id)
                    ->where('id','!=',$staff)->where('is_hod',true)
                    ->where(fn ($q) => $q->where('hod_department',$hodDepartment)
                        ->orWhere(fn ($w) => $w->whereNull('hod_department')
                            ->where('department',$hodDepartment)))
                    ->update(['is_hod' => false, 'hod_department' => null, 'updated_at' => now()]);
            }
            DB::table('staff_members')->where('id',$staff)->update([
                'is_schedule_creator' => !empty($data['is_schedule_creator']),
                'is_owner' => $makeOwner,
                'is_administrator' => !empty($data['is_administrator']),
                'is_hod' => $isHod, 'hod_department' => $hodDepartment,
                'updated_at' => now()]);
        });
        return back()->with('status', 'Roles saved for '.$row->name.' ('.$row->emp_id.').');
    }

    /** Assign one HOD per department (initial assignment is editable here). */
    public function hods(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request, $tenant);
        $data = $request->validate(['hod' => 'nullable|array', 'hod.*' => 'nullable|integer']);
        $departments = DB::table('staff_members')->where('tenant_id',$tenant->id)
            ->whereNotNull('department')->where('department','!=','')
            ->distinct()->pluck('department')->all();
        DB::transaction(function () use ($tenant, $data, $departments) {
            foreach (($data['hod'] ?? []) as $department => $staffId) {
                if (!in_array($department, $departments, true)) continue;
                DB::table('staff_members')->where('tenant_id',$tenant->id)
                    ->where('is_hod',true)
                    ->where(fn ($q) => $q->where('hod_department',$department)
                        ->orWhere(fn ($w) => $w->whereNull('hod_department')
                            ->where('department',$department)))
                    ->update(['is_hod' => false, 'hod_department' => null, 'updated_at' => now()]);
                if ($staffId) {
                    $exists = DB::table('staff_members')->where('tenant_id',$tenant->id)
                        ->where('id',(int) $staffId)->exists();
                    abort_unless($exists, 404);
                    DB::table('staff_members')->where('id',(int) $staffId)
                        ->update(['is_hod' => true, 'hod_department' => $department,
                            'updated_at' => now()]);
                }
            }
        });
        return back()->with('status', 'HOD assignments saved. Leave goes HOD first, then Owner.');
    }

    public function markNotificationsRead(Request $request, Tenant $tenant)
    {
        $staff = $this->ownStaff($request, $tenant);
        DB::table('staff_notifications')->where('tenant_id',$tenant->id)
            ->where('recipient_staff_member_id',$staff->id)->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);
        return back()->with('status', 'Inbox marked read.');
    }

    private function ownStaff(Request $request, Tenant $tenant): object
    {
        $staff = DB::table('staff_members')->where('tenant_id',$tenant->id)
            ->where('user_id',$request->user()->id)->where('status','active')->first();
        abort_unless($staff, 403, 'This login is not linked to a staff member.');
        return $staff;
    }

    private function validateLeaveData(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(self::LEAVE_TYPES)],
            'from_date' => 'nullable|date_format:Y-m-d', 'to_date' => 'nullable|date_format:Y-m-d',
            'permission_date' => 'nullable|date_format:Y-m-d',
            'permission_hours' => 'nullable|numeric|min:0.5|max:12',
            'reason' => 'nullable|string|max:1000',
        ]);
        if ($data['type'] === 'permission') {
            if (empty($data['permission_date']) || empty($data['permission_hours'])) {
                throw ValidationException::withMessages(['permission_date' => 'Permission needs a date and hours.']);
            }
            $data['from_date'] = $data['to_date'] = $data['permission_date'];
        } else {
            if (empty($data['from_date']) || empty($data['to_date']) || $data['to_date'] < $data['from_date']) {
                throw ValidationException::withMessages(['from_date' => 'Leave needs a valid from/to date range.']);
            }
            if (Carbon::parse($data['from_date'])->diffInDays(Carbon::parse($data['to_date'])) > 62) {
                throw ValidationException::withMessages(['to_date' => 'Leave range is too long (max 63 days).']);
            }
            $data['permission_date'] = null; $data['permission_hours'] = null;
        }
        return $data;
    }

    private function insertLeave(int $tenantId, object $staff, array $data, int $userId): string
    {
        [$status, $hodId] = StaffRoles::initialLeaveStage($staff);
        $id = DB::table('staff_leave_requests')->insertGetId([
            'tenant_id' => $tenantId, 'staff_member_id' => $staff->id, 'type' => $data['type'],
            'from_date' => $data['from_date'], 'to_date' => $data['to_date'],
            'permission_date' => $data['permission_date'], 'permission_hours' => $data['permission_hours'],
            'reason' => ($data['reason'] ?? null) ?: null, 'status' => $status,
            'hod_staff_member_id' => $hodId,
            'requested_by' => $userId, 'created_at' => now(), 'updated_at' => now()]);
        $recipients = $status === 'pending_hod' && $hodId
            ? [$hodId] : StaffRoles::fullPowerStaffIds($tenantId);
        StaffRoles::notify($tenantId, $recipients,
            $status === 'pending_hod' ? 'leave_pending_hod' : 'leave_pending_owner',
            'Leave approval needed: '.$staff->emp_id.' '.$staff->name,
            $this->label($data['type']).' — '.($status === 'pending_hod'
                ? 'HOD approval first, then Owner.' : 'Owner approval.'),
            (int) $staff->id, 'staff_leave_request', (int) $id);
        return $status;
    }

    private function departmentsWithoutHod(int $tenantId): array
    {
        $departments = DB::table('staff_members')->where('tenant_id',$tenantId)
            ->where('status','active')->whereNotNull('department')->where('department','!=','')
            ->distinct()->orderBy('department')->pluck('department');
        $hodDepartments = DB::table('staff_members')->where('tenant_id',$tenantId)
            ->where('is_hod',true)->get()
            ->map(fn ($h) => $h->hod_department ?: $h->department)->filter()->unique();
        return $departments->diff($hodDepartments)->values()->all();
    }

    /** Department staff counts + today's attendance % + reports. */
    private function departmentStats(int $tenantId, string $today): array
    {
        $stats = [];
        $staff = DB::table('staff_members')->where('tenant_id',$tenantId)
            ->where('status','active')->get(['id','department']);
        $attendance = DB::table('staff_attendance')->where('tenant_id',$tenantId)
            ->whereNotNull('staff_member_id')->where('attendance_date',$today)
            ->get(['staff_member_id','status'])->keyBy('staff_member_id');
        $reports = DB::table('staff_work_reports')->where('tenant_id',$tenantId)
            ->where('report_date',$today)->pluck('staff_member_id')->flip();
        foreach ($staff->groupBy(fn ($s) => $s->department ?: '—') as $department => $rows) {
            $present = $rows->filter(fn ($s) => isset($attendance[$s->id])
                && in_array($attendance[$s->id]->status, ['present','late','half_day'], true))->count();
            $stats[] = ['department' => $department, 'staff' => $rows->count(),
                'present' => $present,
                'attendance_percent' => $rows->count() ? (int) round(100 * $present / $rows->count()) : 0,
                'reports' => $rows->filter(fn ($s) => isset($reports[$s->id]))->count()];
        }
        return $stats;
    }

    /** Owner/Administrator all-staff dashboard; HOD department dashboard. */
    private function roleDashboard(int $tenantId, array $actor, string $today): array
    {
        $department = $actor['full'] ? null : StaffRoles::hodDepartment($actor['staff']);
        $staff = DB::table('staff_members')->where('tenant_id',$tenantId)
            ->where('status','active')
            ->when($department, fn ($q) => $q->where('department',$department))
            ->orderBy('emp_id')->get();
        $reports = DB::table('staff_work_reports')->where('tenant_id',$tenantId)
            ->where('report_date',$today)->get()->keyBy('staff_member_id');
        $attendance = DB::table('staff_attendance')->where('tenant_id',$tenantId)
            ->whereNotNull('staff_member_id')->where('attendance_date',$today)
            ->get()->keyBy('staff_member_id');
        $leave = DB::table('staff_leave_requests as r')
            ->join('staff_members as s','s.id','=','r.staff_member_id')
            ->where('r.tenant_id',$tenantId)
            ->when($department, fn ($q) => $q->where('s.department',$department))
            ->get(['r.*','s.name as staff_name','s.emp_id','s.department']);
        return [
            'department' => $department, 'staff' => $staff,
            'submitted' => $staff->filter(fn ($s) => isset($reports[$s->id]))->values(),
            'missing' => $staff->filter(fn ($s) => !isset($reports[$s->id]))->values(),
            'reports' => $reports,
            'present' => $staff->filter(fn ($s) => isset($attendance[$s->id])
                && in_array($attendance[$s->id]->status, ['present','late','half_day'], true))->count(),
            'on_leave' => $staff->filter(fn ($s) => isset($attendance[$s->id])
                && in_array($attendance[$s->id]->status, ['leave','permission'], true))->count(),
            'pending_hod' => $leave->where('status','pending_hod')->values(),
            'pending_owner' => $leave->whereIn('status',['pending','pending_owner'])->values(),
            'approved_by_type' => $leave->where('status','approved')->groupBy('type')
                ->map(fn ($rows) => $rows->count())->all(),
        ];
    }

    private function leaveSummary(int $staffId): array
    {
        $year = Carbon::now('Asia/Kolkata')->year;
        $summary = [];
        foreach (self::LEAVE_TYPES as $type) $summary[$type] = 0;
        $rows = DB::table('staff_leave_requests')->where('staff_member_id',$staffId)
            ->where('status','approved')->whereYear('from_date',$year)->get();
        foreach ($rows as $r) {
            $summary[$r->type] += $r->type === 'permission'
                ? (float) $r->permission_hours
                : Carbon::parse($r->from_date)->diffInDays(Carbon::parse($r->to_date)) + 1;
        }
        return $summary;
    }

    /** System proofread count for a user on a date (IST day). */
    private function proofreadCounts(int $tenantId, ?int $userId, string $date): array
    {
        if (!$userId || !\Illuminate\Support\Facades\Schema::hasTable('mock_question_proofreads')) {
            return ['total' => 0, 'by_exam' => []];
        }
        $rows = DB::table('mock_question_proofreads')->where('tenant_id',$tenantId)
            ->where('faculty_user_id',$userId)
            ->whereBetween('done_at', [$date.' 00:00:00', $date.' 23:59:59'])
            ->selectRaw('track, mock_id, COUNT(*) as c')->groupBy('track','mock_id')->get();
        return ['total' => (int) $rows->sum('c'),
            'by_exam' => $rows->map(fn ($r) => strtoupper($r->track).' mock #'.$r->mock_id.': '.$r->c)->all()];
    }

    /** Keep linked login's faculty-reviewer access in step with the proofreader flag. */
    private function syncProofreaderAccess(int $tenantId, object $staff): void
    {
        if (!$staff->user_id) return;
        $user = DB::table('users')->find($staff->user_id);
        if (!$user) return;
        $membership = DB::table('tenant_memberships')->where('tenant_id',$tenantId)
            ->where('user_id',$user->id)->first();
        if ($membership && in_array($membership->role, ['owner','org_admin'], true)) return;
        if (true) { // linked staff: self-service always; proofreader gates editor in middleware
            $username = $user->username ?: strtolower(trim($staff->emp_id));
            $taken = DB::table('users')->where('username',$username)->where('id','!=',$user->id)->exists();
            if ($taken) return;
            DB::table('users')->where('id',$user->id)->update([
                'username' => $username, 'is_demo' => true, 'emp_id' => $staff->emp_id,
                'faculty_subject' => in_array($staff->department, MockFacultyDemo::SUBJECTS, true)
                    ? $staff->department : $user->faculty_subject,
                'updated_at' => now()]);
            $identity = MockFacultyDemo::reviewerIdentity($username, 'preserve-existing-1', $staff->name,
                in_array($staff->department, MockFacultyDemo::SUBJECTS, true) ? $staff->department : null);
            $identity['emp_id'] = $staff->emp_id;
            (new MockFacultyDemo())->run($tenantId, false, $identity, preserveExisting: true);
        }
    }

    /**
     * Bulk-login sheet: Emp ID (or Login ID), Password, optional Name.
     * Blank password = skip; unknown emp / short password / duplicate /
     * username taken = error; SES014 gets separate ses014 login, site owner/admin never changed.
     * @return array{0:array,1:array,2:array} rows, skipped, errors
     */
    private function parseLogins(int $tenantId, string $csv): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $csv) ?: [];
        $aliases = [
            'emp_id' => ['empid', 'employeeid', 'empno', 'employeeno', 'staffid'],
            'login_id' => ['loginid', 'username', 'login'],
            'password' => ['password'],
            'name' => ['name', 'employeename', 'staffname'],
        ];
        $headerAt = null; $index = [];
        foreach ($lines as $i => $line) {
            if ($i > 15) break;
            $cells = array_map(fn ($h) => preg_replace('/[^a-z0-9]/', '',
                strtolower(trim((string) $h))), str_getcsv($line));
            $found = [];
            foreach ($aliases as $field => $names) {
                foreach ($names as $name) {
                    $pos = array_search($name, $cells, true);
                    if ($pos !== false) { $found[$field] = $pos; break; }
                }
            }
            if (isset($found['password']) && (isset($found['emp_id']) || isset($found['login_id']))) {
                $headerAt = $i; $index = $found; break;
            }
        }
        if ($headerAt === null) {
            return [[], [], ['Header row not found — the sheet needs Emp ID '
                .'(or Login ID) and Password columns (Name is optional). '
                .'Download the template from this page and fill the Password column.']];
        }
        $staff = $this->staffQuery($tenantId)->get();
        $byEmp = $staff->keyBy(fn ($s) => strtoupper(trim($s->emp_id)));
        $byLogin = $staff->filter(fn ($s) => $s->username)
            ->keyBy(fn ($s) => strtolower(trim($s->username)));
        $rows = []; $skipped = []; $errors = []; $seen = [];
        foreach (array_slice($lines, $headerAt + 1) as $offset => $line) {
            if (trim($line) === '') continue;
            $cells = str_getcsv($line);
            $get = fn ($field) => isset($index[$field])
                ? trim((string) ($cells[$index[$field]] ?? '')) : '';
            $lineNo = $headerAt + $offset + 2;
            $empId = $get('emp_id'); $loginId = $get('login_id');
            $password = $get('password'); $name = $get('name');
            if ($empId === '' && $loginId === '' && $password === '' && $name === '') continue;
            if ($empId === '' && $loginId === '') {
                $errors[] = "Row $lineNo: Emp ID or Login ID is required."; continue;
            }
            $member = $empId !== '' ? ($byEmp[strtoupper($empId)] ?? null)
                : ($byLogin[strtolower($loginId)] ?? $byEmp[strtoupper($loginId)] ?? null);
            if (!$member) {
                $errors[] = "Row $lineNo: unknown Emp ID '".($empId ?: $loginId)."'.";
                continue;
            }
            if ($empId !== '' && $loginId !== ''
                && strcasecmp($loginId, strtolower(trim($member->emp_id))) !== 0
                && strcasecmp($loginId, (string) $member->username) !== 0) {
                $errors[] = "Row $lineNo ({$member->emp_id}): Login ID '$loginId' does not match "
                    .'this staff member (login is '.($member->username ?: strtolower(trim($member->emp_id))).').';
                continue;
            }
            if (isset($seen[$member->id])) {
                $errors[] = "Row $lineNo ({$member->emp_id}): duplicate row for this staff member.";
                continue;
            }
            $seen[$member->id] = true;
            if ($password === '') {
                $skipped[] = "Row $lineNo ({$member->emp_id} {$member->name}): blank password — skipped, login unchanged.";
                continue;
            }
            if (strlen($password) < 6) {
                $errors[] = "Row $lineNo ({$member->emp_id}): password must be at least 6 characters.";
                continue;
            }
            if (strlen($password) > 72) {
                $errors[] = "Row $lineNo ({$member->emp_id}): password must be at most 72 characters.";
                continue;
            }
            $classified = StaffRoles::classifyLoginPassword($tenantId, $member);
            if ($classified['state'] === 'skipped_owner') {
                $skipped[] = "Row $lineNo ({$member->emp_id} {$member->name}): Emp-ID username belongs to site owner/admin — skipped, that password is never changed here.";
                continue;
            }
            if ($classified['state'] === 'taken') {
                $errors[] = "Row $lineNo ({$member->emp_id}): username {$classified['username']} "
                    .'is already taken by another account — nothing will change for this row.';
                continue;
            }
            $rows[] = ['staff_id' => (int) $member->id, 'emp_id' => $member->emp_id,
                'login_id' => $classified['username'], 'name' => $member->name,
                'action' => $classified['state'], 'password' => $password];
        }
        return [$rows, $skipped, $errors];
    }

    private function parse(string $csv, string $uploadedName): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $csv) ?: [];
        $aliases = [
            'emp_id' => ['empid','employeeid','empno','employeeno','staffid'],
            'name' => ['name','employeename','staffname'],
            'designation' => ['designationrole','designation','role'],
            'department' => ['departmentsubject','department','subject'],
            'blood_group' => ['bloodgroup'], 'emergency_contact' => ['emergencycontact','emergencycontactnumber','contact'],
            'address' => ['address'], 'city' => ['citydistrict','city','district'],
            'pincode' => ['pincode','pin'], 'source_file' => ['sourcefile','source'],
            'status' => ['status'], 'is_proofreader' => ['proofreader','isproofreader'],
        ];
        $headerAt = null; $index = [];
        foreach ($lines as $i => $line) {
            if ($i > 15) break;
            $cells = array_map(fn ($h) => preg_replace('/[^a-z0-9]/','', strtolower(trim((string) $h))), str_getcsv($line));
            $found = [];
            foreach ($aliases as $field => $names) {
                foreach ($names as $name) {
                    $pos = array_search($name, $cells, true);
                    if ($pos !== false) { $found[$field] = $pos; break; }
                }
            }
            if (isset($found['emp_id'], $found['name'])) { $headerAt = $i; $index = $found; break; }
        }
        if ($headerAt === null) {
            return [[], ['Header row not found — the sheet needs Emp. ID and Name columns '
                .'(Designation / Role, Department / Subject, Blood Group, Emergency Contact, '
                .'Address, City / District, Pincode, Source File are picked up automatically).']];
        }
        $rows = []; $errors = []; $seen = [];
        foreach (array_slice($lines, $headerAt + 1) as $offset => $line) {
            if (trim($line) === '') continue;
            $cells = str_getcsv($line);
            $get = fn ($field) => isset($index[$field]) ? trim((string) ($cells[$index[$field]] ?? '')) : '';
            $lineNo = $headerAt + $offset + 2;
            $empId = $get('emp_id'); $name = $get('name');
            if ($empId === '' && $name === '') continue;
            if ($empId === '' || $name === '') { $errors[] = "Row $lineNo: Emp. ID and Name are both required."; continue; }
            if (isset($seen[strtolower($empId)])) { $errors[] = "Row $lineNo: duplicate Emp. ID $empId in this file."; continue; }
            $seen[strtolower($empId)] = true;
            $status = strtolower($get('status')) ?: 'active';
            if (!in_array($status, ['active','inactive'], true)) { $errors[] = "Row $lineNo ($empId): status must be active or inactive."; continue; }
            $proof = strtolower($get('is_proofreader'));
            $rows[] = [
                'emp_id' => $empId, 'name' => $name,
                'designation' => $get('designation') ?: null, 'department' => $get('department') ?: null,
                'blood_group' => $get('blood_group') ?: null, 'emergency_contact' => $get('emergency_contact') ?: null,
                'address' => $get('address') ?: null, 'city' => $get('city') ?: null,
                'pincode' => $get('pincode') ?: null,
                'source_file' => $get('source_file') ?: $uploadedName,
                'status' => $status,
                'is_proofreader' => in_array($proof, ['yes','1','true','y'], true),
                '_has_proofreader' => isset($index['is_proofreader']),
            ];
        }
        return [$rows, $errors];
    }

    private function staffQuery(int $tenantId)
    {
        return DB::table('staff_members as s')
            ->leftJoin('users as u','u.id','=','s.user_id')
            ->where('s.tenant_id',$tenantId)
            ->select(['s.*','u.username']);
    }

    private function staffOr404(int $tenantId, int $staff): object
    {
        $row = DB::table('staff_members')->where('tenant_id',$tenantId)->where('id',$staff)->first();
        abort_unless($row, 404);
        return $row;
    }

    public function label(string $value): string
    {
        return ucwords(str_replace('_',' ', $value));
    }

    /** Full staff powers: site admin/owner, staff Owner, Administrator. */
    private function authorizeAdmin(Request $request, ?Tenant $tenant = null): array
    {
        $actor = StaffRoles::actor($request, $tenant?->id ?? 0);
        abort_unless($actor['full'], 403,
            'Staff Management is for the Owner, Administrator and site admin only.');
        return $actor;
    }

    /** Full powers or HOD (department-scoped views). */
    private function authorizeFullOrHod(Request $request, Tenant $tenant): array
    {
        $actor = StaffRoles::actor($request, $tenant->id);
        abort_unless($actor['full'] || $actor['hod'], 403);
        return $actor;
    }
}
