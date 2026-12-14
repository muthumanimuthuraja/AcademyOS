<?php
namespace App\Http\Controllers;
use App\Models\Tenant;
use App\Services\JeeWorkbook;
use App\Services\MockFacultyDemo;
use App\Services\MockPdfExcelWriter;
use App\Services\PasswordManager;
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
        $this->authorizeAdmin($request);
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
            'pending' => DB::table('staff_leave_requests')->where('tenant_id',$tenant->id)->where('status','pending')->count(),
        ];
        return response()->view('staff.index', [
            'tenant' => $tenant, 'staff' => $staff, 'filters' => $filters, 'counts' => $counts,
            'departments' => DB::table('staff_members')->where('tenant_id',$tenant->id)
                ->whereNotNull('department')->where('department','!=','')->distinct()->orderBy('department')->pluck('department'),
            'preview' => session('staff_import_preview'),
        ])->header('Cache-Control', 'private, no-store');
    }

    /** Upload Excel/CSV: header row auto-detected (real file header is row 4), preview first. */
    public function upload(Request $request, Tenant $tenant, JeeWorkbook $workbook)
    {
        $this->authorizeAdmin($request);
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
        $this->authorizeAdmin($request);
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
        $this->authorizeAdmin($request);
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
        $this->authorizeAdmin($request);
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
        $this->authorizeAdmin($request);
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

    /** Create faculty-reviewer login username = emp_id lowercase; shown once; never overwrites. */
    public function createLogin(Request $request, Tenant $tenant, int $staff)
    {
        $this->authorizeAdmin($request);
        $row = $this->staffOr404($tenant->id, $staff);
        if ($row->user_id) {
            $username = DB::table('users')->where('id',$row->user_id)->value('username');
            return back()->with('status', 'Login already linked for '.$row->name
                .($username ? ' (username '.$username.')' : '').' — password unchanged.');
        }
        $username = strtolower(trim($row->emp_id));
        $existing = DB::table('users')->where('username',$username)->first();
        if ($existing) {
            if (!empty($existing->is_demo) && ($existing->emp_id ?? null) === $row->emp_id) {
                DB::transaction(function () use ($tenant, $staff, $existing) {
                    DB::table('staff_members')->where('id',$staff)->update([
                        'user_id' => $existing->id, 'is_proofreader' => true, 'updated_at' => now()]);
                    $this->syncProofreaderAccess($tenant->id, DB::table('staff_members')->find($staff));
                });
                return back()->with('status', 'Existing login '.$username.' linked to '.$row->name
                    .' — password unchanged (reset it in Password Manager if needed).');
            }
            return back()->with('status', 'Username '.$username.' is already taken by another account — '
                .'nothing changed. Link manually or rename the Emp. ID.');
        }
        $password = PasswordManager::generatePassword();
        $subject = in_array($row->department, MockFacultyDemo::SUBJECTS, true) ? $row->department : null;
        $identity = MockFacultyDemo::reviewerIdentity($username, $password, $row->name, $subject);
        $identity['emp_id'] = $row->emp_id;
        $report = (new MockFacultyDemo())->run($tenant->id, false, $identity, preserveExisting: true);
        DB::table('staff_members')->where('id',$staff)->update([
            'user_id' => $report['user_id'], 'is_proofreader' => true, 'updated_at' => now()]);
        return back()->with('status', 'Proofreader login created for '.$row->name
            .': username '.$username.', password '.$password
            .' — shown once only, give it to them now. Faculty reviewer/proofread access is on.');
    }

    public function attendance(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request);
        $date = $request->query('date', Carbon::now('Asia/Kolkata')->toDateString());
        $month = $request->query('month', substr($date, 0, 7));
        $staff = DB::table('staff_members')->where('tenant_id',$tenant->id)
            ->where('status','active')->orderBy('emp_id')->get();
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
        ])->header('Cache-Control', 'private, no-store');
    }

    public function saveAttendance(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request);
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
        $this->authorizeAdmin($request);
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
        $this->authorizeAdmin($request);
        $filters = $request->only(['status','type']);
        $requests = DB::table('staff_leave_requests as r')
            ->join('staff_members as s','s.id','=','r.staff_member_id')
            ->where('r.tenant_id',$tenant->id)
            ->when(!empty($filters['status']), fn ($q) => $q->where('r.status',$filters['status']))
            ->when(!empty($filters['type']), fn ($q) => $q->where('r.type',$filters['type']))
            ->orderByDesc('r.id')
            ->get(['r.*','s.name as staff_name','s.emp_id']);
        return response()->view('staff.leave', [
            'tenant' => $tenant, 'requests' => $requests, 'filters' => $filters,
            'types' => self::LEAVE_TYPES,
            'staff' => DB::table('staff_members')->where('tenant_id',$tenant->id)
                ->where('status','active')->orderBy('emp_id')->get(['id','emp_id','name']),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function storeLeave(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request);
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
        DB::table('staff_leave_requests')->insert([
            'tenant_id' => $tenant->id, 'staff_member_id' => $staff->id, 'type' => $data['type'],
            'from_date' => $data['from_date'], 'to_date' => $data['to_date'],
            'permission_date' => $data['permission_date'], 'permission_hours' => $data['permission_hours'],
            'reason' => ($data['reason'] ?? null) ?: null, 'status' => 'pending',
            'requested_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('status', 'Request created for '.$staff->name.' ('.$this->label($data['type']).') — pending approval.');
    }

    public function reviewLeave(Request $request, Tenant $tenant, int $leaveRequest)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved','rejected'])],
            'review_note' => 'nullable|string|max:255',
        ]);
        $row = DB::table('staff_leave_requests')->where('tenant_id',$tenant->id)
            ->where('id',$leaveRequest)->first();
        abort_unless($row, 404);
        if ($row->status !== 'pending') {
            return back()->with('status', 'That request was already '.$row->status.' — nothing changed.');
        }
        DB::transaction(function () use ($tenant, $request, $row, $data) {
            DB::table('staff_leave_requests')->where('id',$row->id)->update([
                'status' => $data['decision'], 'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(), 'review_note' => ($data['review_note'] ?? null) ?: null, 'updated_at' => now()]);
            if ($data['decision'] !== 'approved') return;
            // Reflect in attendance without overwriting a present/late/half-day mark.
            $status = $row->type === 'permission' ? 'permission' : 'leave';
            $from = Carbon::parse($row->type === 'permission' ? $row->permission_date : $row->from_date);
            $to = Carbon::parse($row->type === 'permission' ? $row->permission_date : $row->to_date);
            for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
                $date = $day->toDateString();
                $existing = DB::table('staff_attendance')->where('staff_member_id',$row->staff_member_id)
                    ->where('attendance_date',$date)->first();
                if ($existing && !in_array($existing->status, ['absent','leave','permission'], true)) continue;
                DB::table('staff_attendance')->updateOrInsert(
                    ['staff_member_id' => $row->staff_member_id, 'attendance_date' => $date],
                    ['tenant_id' => $tenant->id, 'status' => $status,
                     'check_in' => $existing->check_in ?? null, 'check_out' => $existing->check_out ?? null,
                     'note' => $this->label($row->type).' approved'.($row->type === 'permission'
                        ? ' ('.rtrim(rtrim((string) $row->permission_hours,'0'),'.').' hrs)' : ''),
                     'marked_by' => $request->user()->id, 'updated_at' => now(),
                     'created_at' => $existing->created_at ?? now()]);
            }
        });
        return back()->with('status', 'Request '.$data['decision'].'.'
            .($data['decision'] === 'approved' ? ' Attendance updated for those dates.' : ''));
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
        if ($staff->is_proofreader) {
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
        } elseif ($membership && $membership->role === MockFacultyDemo::ROLE) {
            DB::table('tenant_memberships')->where('id',$membership->id)
                ->update(['active' => false, 'updated_at' => now()]);
        }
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

    private function authorizeAdmin(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role,
            ['owner','org_admin'], true), 403);
    }
}
