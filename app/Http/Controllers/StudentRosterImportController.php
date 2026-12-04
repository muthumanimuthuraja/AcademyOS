<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\User;
use App\Services\StudentRosterSheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudentRosterImportController
{
    private const EXCLUDED_CLASS = 'GR-12-NCRT (2026-2027)';

    private function authorizeImport(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin'], true), 403);
    }

    public function index(Request $request, Tenant $tenant)
    {
        $this->authorizeImport($request);
        $branches = $tenant->branches()->where('active', true)->orderBy('name')->get();

        return view('records.import', ['tenant' => $tenant, 'branches' => $branches, 'preview' => null]);
    }

    public function preview(Request $request, Tenant $tenant, StudentRosterSheet $reader)
    {
        $this->authorizeImport($request);
        $data = $this->validateUpload($request);
        $branch = $tenant->branches()->where('active', true)->findOrFail($data['branch_id']);
        $all = $reader->read($request->file('file'));
        [$records, $excluded] = $this->includedRecords($all);
        $preview = $this->summarize($records, $excluded);

        return view('records.import', [
            'tenant' => $tenant,
            'branches' => $tenant->branches()->where('active', true)->orderBy('name')->get(),
            'preview' => $preview,
            'branchId' => $branch->id,
            'academicYear' => $data['academic_year'],
        ]);
    }

    public function store(Request $request, Tenant $tenant, StudentRosterSheet $reader)
    {
        $this->authorizeImport($request);
        $data = $this->validateUpload($request, true);
        $branch = $tenant->branches()->where('active', true)->findOrFail($data['branch_id']);
        [$records, $excluded] = $this->includedRecords($reader->read($request->file('file')));
        $this->assertNoDuplicateRolls($records);
        $byClass = collect($records)->groupBy('class');
        $timestamp = now();

        $export = DB::transaction(function () use ($byClass, $branch, $data, $timestamp, $tenant, $request) {
            $credentials = [];
            foreach ($byClass as $class => $students) {
                DB::table('academic_batches')->insertOrIgnore([
                    'branch_id' => $branch->id,
                    'academic_year' => $data['academic_year'],
                    'name' => $class,
                ]);
                $batchId = DB::table('academic_batches')
                    ->where('branch_id', $branch->id)
                    ->where('academic_year', $data['academic_year'])
                    ->where('name', $class)->value('id');

                $rows = [];
                foreach ($students as $student) {
                    $rows[] = [
                        'academic_batch_id' => $batchId,
                        'roll' => $student['roll'],
                        'name' => $student['name'],
                        'phone' => $student['phone'] !== '' ? $student['phone'] : null,
                        'email' => $student['email'] !== '' ? mb_strtolower($student['email']) : null,
                    ];
                }
                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('student_records')->upsert(
                        $chunk,
                        ['academic_batch_id', 'roll'],
                        ['name', 'phone', 'email']
                    );
                }

                $recordsByRoll = DB::table('student_records')
                    ->where('academic_batch_id', $batchId)
                    ->whereIn('roll', $students->pluck('roll'))
                    ->get(['id', 'roll', 'name'])->keyBy('roll');

                foreach ($students as $student) {
                    $record = $recordsByRoll->get($student['roll']);
                    $link = DB::table('student_account_links')
                        ->where('tenant_id', $tenant->id)
                        ->where('student_record_id', $record->id)->first();

                    if ($link) {
                        // A roster re-import must not undo a later admin password update.
                        continue;
                    }

                    $password = Str::random(24);
                    $user = User::create([
                        'name' => $student['name'],
                        'email' => 'student-'.$record->id.'@accounts.simplify.invalid',
                        'password' => $password,
                        'must_change_password' => true,
                    ]);

                    DB::table('student_account_links')->insert([
                        'tenant_id' => $tenant->id,
                        'student_record_id' => $record->id,
                        'user_id' => $user->id,
                        'verified_by' => $request->user()->id,
                        'verified_at' => $timestamp,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ]);
                    $credentials[] = [$class, $record->roll, $password];
                }
            }

            if ($credentials === []) return null;

            $csv = fopen('php://temp', 'w+');
            foreach ([['Class', 'Roll number', 'Temporary password'], ...$credentials] as $row) {
                fputcsv($csv, array_map(fn ($value) => preg_match('/^[=+@\-\t\r\n]/', (string) $value)
                    ? "'".$value : $value, $row), ',', '"', '');
            }
            rewind($csv);
            $payload = Crypt::encryptString(stream_get_contents($csv));
            fclose($csv);

            return DB::table('student_credential_exports')->insertGetId([
                'tenant_id' => $tenant->id, 'created_by' => $request->user()->id, 'encrypted_payload' => $payload,
                'expires_at' => $timestamp->copy()->addHour(), 'created_at' => $timestamp, 'updated_at' => $timestamp,
            ]);
        }, 3);

        $message = count($records).' students imported across '.$byClass->count().' classes; '.$excluded
            .' NCRT-class rows excluded. New student logins must change their temporary password at first sign-in. Existing linked passwords were preserved.';

        return redirect()->route('tenant.records.index', $tenant)->with('status', $message)
            ->with('student_credential_export', $export);
    }

    public function passwords(Request $request, Tenant $tenant)
    {
        $this->authorizeImport($request);

        return view('records.passwords', [
            'tenant' => $tenant,
            'branches' => $tenant->branches()->where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function passwordTemplate(Request $request, Tenant $tenant)
    {
        $this->authorizeImport($request);

        return response("CLASS,ROLLNO,NAME,PASSWORD\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="student-password-update-template.csv"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function updatePasswords(Request $request, Tenant $tenant, StudentRosterSheet $reader)
    {
        $this->authorizeImport($request);
        $data = $this->validateUpload($request, true);
        $branch = $tenant->branches()->where('active', true)->findOrFail($data['branch_id']);
        [$records, $excluded] = $this->includedRecords($reader->read($request->file('file')));
        $this->assertNoDuplicateRolls($records);

        foreach ($records as $student) {
            if ($student['password'] === '' || strlen($student['password']) > 72) {
                throw ValidationException::withMessages([
                    'file' => 'Every included row needs a password of 1–72 bytes in the PASSWORD column.',
                ]);
            }
        }

        $updated = 0;
        $byClass = collect($records)->groupBy('class');
        DB::transaction(function () use ($byClass, $branch, $data, $tenant, &$updated) {
            foreach ($byClass as $class => $students) {
                $batchId = DB::table('academic_batches')
                    ->where('branch_id', $branch->id)
                    ->where('academic_year', $data['academic_year'])
                    ->where('name', $class)->value('id');
                if (!$batchId) {
                    throw ValidationException::withMessages(['file' => "The class $class was not found in the selected campus and academic year."]);
                }

                foreach ($students as $student) {
                    $record = DB::table('student_records')
                        ->where('academic_batch_id', $batchId)
                        ->where('roll', $student['roll'])->first();
                    if (!$record) {
                        throw ValidationException::withMessages(['file' => "A roll number in class $class was not found. No passwords were changed."]);
                    }

                    $link = DB::table('student_account_links')
                        ->where('tenant_id', $tenant->id)
                        ->where('student_record_id', $record->id)->first();
                    if (!$link) {
                        throw ValidationException::withMessages(['file' => "A student in class $class has no linked login yet. No passwords were changed."]);
                    }

                    $user = User::findOrFail($link->user_id);
                    $user->password = $student['password'];
                    $user->must_change_password = false;
                    $user->save();
                    $updated++;
                }
            }
        }, 3);

        return redirect()->route('tenant.records.index', $tenant)
            ->with('status', $updated.' student passwords updated; '.$excluded.' NCRT-class rows excluded.');
    }

    public function downloadCredentials(Request $request, Tenant $tenant, int $export)
    {
        $this->authorizeImport($request);
        $row = DB::table('student_credential_exports')
            ->where('tenant_id', $tenant->id)
            ->where('id', $export)
            ->where('created_by', $request->user()->id)
            ->where('expires_at', '>', now())
            ->first();
        abort_unless($row, 404);

        $contents = Crypt::decryptString($row->encrypted_payload);
        return response($contents, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="student-temporary-logins.csv"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function validateUpload(Request $request, bool $confirm = false): array
    {
        $rules = [
            'branch_id' => 'required|integer',
            'academic_year' => ['required', 'regex:/^20[0-9]{2}-20[0-9]{2}$/D'],
            'file' => 'required|file|mimes:xlsx,csv,txt|max:4096',
        ];
        if ($confirm) {
            $rules['confirm'] = 'accepted';
        }
        $data = $request->validate($rules);
        [$start, $end] = array_map('intval', explode('-', $data['academic_year']));
        if ($end !== $start + 1) {
            throw ValidationException::withMessages(['academic_year' => 'Enter consecutive years, such as 2026-2027.']);
        }

        return $data;
    }

    private function includedRecords(array $records): array
    {
        $included = [];
        $excluded = 0;
        foreach ($records as $record) {
            if ($record['class'] === self::EXCLUDED_CLASS) {
                $excluded++;
                continue;
            }
            $included[] = $record;
        }
        if (!$included) {
            throw ValidationException::withMessages(['file' => 'No students remain after excluding GR-12-NCRT (2026-2027).']);
        }

        return [$included, $excluded];
    }

    private function summarize(array $records, int $excluded): array
    {
        $this->assertNoDuplicateRolls($records);
        $byClass = collect($records)->groupBy('class');

        return [
            'total' => count($records),
            'excluded' => $excluded,
            'excluded_class' => self::EXCLUDED_CLASS,
            'classes' => $byClass->map(fn ($students, $name) => ['name' => $name, 'count' => $students->count()])
                ->sortBy('name')->values()->all(),
            'missing_phone' => count(array_filter($records, fn ($student) => $student['phone'] === '')),
            'missing_email' => count(array_filter($records, fn ($student) => $student['email'] === '')),
        ];
    }

    private function assertNoDuplicateRolls(array $records): void
    {
        $seen = [];
        foreach ($records as $student) {
            $key = mb_strtolower($student['class'])."\0".mb_strtolower($student['roll']);
            if (isset($seen[$key])) {
                throw ValidationException::withMessages(['file' => 'Duplicate roll numbers were found within a class. Correct the file and upload it again.']);
            }
            $seen[$key] = true;
        }
    }
}
