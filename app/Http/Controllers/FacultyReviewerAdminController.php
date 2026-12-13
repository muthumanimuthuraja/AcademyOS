<?php
namespace App\Http\Controllers;
use App\Models\Tenant;
use App\Services\JeeWorkbook;
use App\Services\MockFacultyDemo;
use App\Services\MockPdfExcelWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
/**
 * Admin (owner/org_admin) faculty reviewer management: editable table of
 * faculty1..50 + shared demo, Excel download/upload to update/correct
 * name, emp id, school, subject (password only if column filled).
 * Passwords are hashed; never stored or shown in plaintext. Excel
 * Password column is blank for existing accounts (admin resets to set a
 * new one, shown once). Seed command prints initial passwords once.
 */
class FacultyReviewerAdminController
{
    public const COLUMNS = ['Username', 'Password', 'Name', 'Emp ID', 'School', 'Subject', 'Status'];

    public function index(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request);
        return response()->view('mock-tests.faculty-reviewers', [
            'tenant' => $tenant,
            'reviewers' => MockFacultyDemo::reviewers($tenant->id),
            'subjects' => MockFacultyDemo::SUBJECTS,
            'preview' => session('faculty_upload_preview'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, Tenant $tenant, int $user)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'emp_id' => 'nullable|string|max:40',
            'school' => 'nullable|string|max:160',
            'subject' => ['nullable', Rule::in(MockFacultyDemo::SUBJECTS)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
        $target = $this->target($tenant, $user);
        DB::transaction(function () use ($tenant, $target, $data) {
            DB::table('users')->where('id', $target->id)->update([
                'name' => trim($data['name']), 'emp_id' => $data['emp_id'] ?: null,
                'school' => $data['school'] ?: null, 'faculty_subject' => $data['subject'] ?: null,
                'updated_at' => now()]);
            DB::table('tenant_memberships')->where('tenant_id', $tenant->id)
                ->where('user_id', $target->id)
                ->update(['active' => $data['status'] === 'active', 'updated_at' => now()]);
            // Keep the linked student record name in step (lobby/results label).
            DB::table('student_records')->whereIn('id', DB::table('student_account_links')
                ->where('tenant_id', $tenant->id)->where('user_id', $target->id)
                ->pluck('student_record_id'))->update(['name' => trim($data['name'])]);
        });
        return back()->with('status', "Saved {$target->username}.");
    }

    public function resetPassword(Request $request, Tenant $tenant, int $user)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate(['password' => 'nullable|string|min:6|max:72']);
        $target = $this->target($tenant, $user);
        $password = $data['password'] ?: $target->username.'@123';
        DB::table('users')->where('id', $target->id)->update([
            'password' => Hash::make($password), 'must_change_password' => false, 'updated_at' => now()]);
        return back()->with('status',
            "Password reset for {$target->username}: $password (shown once — give it to the faculty).");
    }

    public function download(Request $request, Tenant $tenant, MockPdfExcelWriter $writer)
    {
        $this->authorizeAdmin($request);
        $rows = array_map(fn ($r) => [
            $r['username'], '', $r['name'], $r['emp_id'] ?? '', $r['school'] ?? '',
            $r['faculty_subject'] ?? '', $r['active'] ? 'active' : 'inactive',
        ], MockFacultyDemo::reviewers($tenant->id));
        return response($writer->bytesFromRows(self::COLUMNS, $rows, 'Faculty'), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="faculty-accounts.xlsx"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Upload Excel/CSV: preview + error report first, confirm applies. */
    public function upload(Request $request, Tenant $tenant, JeeWorkbook $workbook)
    {
        $this->authorizeAdmin($request);
        $file = $request->validate(['file' => 'required|file|max:5120'])['file'];
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['csv', 'xlsx'], true)) {
            throw ValidationException::withMessages(['file' => 'Upload the faculty Excel (.xlsx) or CSV file.']);
        }
        $csv = $extension === 'xlsx' ? $workbook->csv($file->getRealPath()) : $file->get();
        [$rows, $errors] = $this->parse($tenant, $csv);
        $request->session()->put('faculty_upload_preview', ['rows' => $rows, 'errors' => $errors]);
        return back()->with('status', 'Upload preview ready: '.count($rows)
            .' row(s) can update, '.count($errors).' error(s). Review below, then confirm.');
    }

    public function confirmUpload(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request);
        $preview = $request->session()->pull('faculty_upload_preview');
        if (!$preview || empty($preview['rows'])) {
            return back()->with('status', 'Nothing to apply. Upload the Excel file first.');
        }
        $updated = 0;
        DB::transaction(function () use ($tenant, $preview, &$updated) {
            foreach ($preview['rows'] as $row) {
                $user = DB::table('users')->where('username', $row['username'])
                    ->where('is_demo', true)->first();
                if (!$user) continue;
                $patch = ['name' => $row['name'], 'emp_id' => $row['emp_id'] ?: null,
                    'school' => $row['school'] ?: null,
                    'faculty_subject' => $row['subject'] ?: null, 'updated_at' => now()];
                if (!empty($row['password'])) $patch['password'] = Hash::make($row['password']);
                DB::table('users')->where('id', $user->id)->update($patch);
                if (!empty($row['status'])) {
                    DB::table('tenant_memberships')->where('tenant_id', $tenant->id)
                        ->where('user_id', $user->id)
                        ->update(['active' => $row['status'] === 'active', 'updated_at' => now()]);
                }
                DB::table('student_records')->whereIn('id', DB::table('student_account_links')
                    ->where('tenant_id', $tenant->id)->where('user_id', $user->id)
                    ->pluck('student_record_id'))->update(['name' => $row['name']]);
                $updated++;
            }
        });
        return back()->with('status', "Faculty Excel applied: $updated account(s) updated.");
    }

    private function parse(Tenant $tenant, string $csv): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($csv)) ?: [];
        if (!$lines) return [[], ['File is empty.']];
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv(array_shift($lines)));
        $index = [];
        foreach (['username', 'password', 'name', 'emp id', 'school', 'subject', 'status'] as $col) {
            $index[$col] = array_search($col, $header, true);
        }
        if ($index['username'] === false) return [[], ['Missing Username column.']];
        $known = collect(MockFacultyDemo::reviewers($tenant->id))->pluck('username')->all();
        $rows = []; $errors = [];
        foreach ($lines as $i => $line) {
            if (trim($line) === '') continue;
            $cells = str_getcsv($line);
            $get = fn ($col) => $index[$col] === false ? '' : trim((string) ($cells[$index[$col]] ?? ''));
            $username = strtolower($get('username'));
            $lineNo = $i + 2;
            if (!in_array($username, $known, true)) {
                $errors[] = "Row $lineNo: unknown username '$username' (only existing faculty accounts can be updated).";
                continue;
            }
            $subject = $get('subject');
            if ($subject !== '' && !in_array($subject, MockFacultyDemo::SUBJECTS, true)) {
                $errors[] = "Row $lineNo ($username): subject must be ".implode(', ', MockFacultyDemo::SUBJECTS).'.';
                continue;
            }
            $status = strtolower($get('status'));
            if ($status !== '' && !in_array($status, ['active', 'inactive'], true)) {
                $errors[] = "Row $lineNo ($username): status must be active or inactive.";
                continue;
            }
            $password = $get('password');
            if ($password !== '' && strlen($password) < 6) {
                $errors[] = "Row $lineNo ($username): password must be at least 6 characters (or leave blank to keep).";
                continue;
            }
            $name = $get('name');
            if ($name === '') {
                $errors[] = "Row $lineNo ($username): name is required.";
                continue;
            }
            $rows[] = ['username' => $username, 'password' => $password, 'name' => $name,
                'emp_id' => $get('emp id'), 'school' => $get('school'),
                'subject' => $subject, 'status' => $status];
        }
        return [$rows, $errors];
    }

    private function target(Tenant $tenant, int $user): object
    {
        $target = DB::table('users as u')->join('tenant_memberships as m', 'm.user_id', '=', 'u.id')
            ->where('m.tenant_id', $tenant->id)->where('u.id', $user)->where('u.is_demo', true)
            ->first(['u.id', 'u.username']);
        abort_unless($target, 404);
        return $target;
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role,
            ['owner', 'org_admin'], true), 403);
    }
}
