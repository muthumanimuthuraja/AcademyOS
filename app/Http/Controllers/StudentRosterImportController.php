<?php

namespace App\\Http\\Controllers;

use App\\Models\\Tenant;
use App\\Models\\User;
use App\\Services\\StudentRosterSheet;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Crypt;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Str;
use Illuminate\\Validation\\ValidationException;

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
        $credentialRows = [];

        DB::transaction(function () use ($byClass, $branch, $data, $timestamp, $tenant, $request, &$credentialRows) {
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
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                }
                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('student_records')->upsert(
                        $chunk,
                        ['academic_batch_id', 'roll'],
                        ['name', 'phone', 'email', 'updated_at']
                    );
                }

                $recordsByRoll = DB::table('student_records')
                    ->where('academic_batch_id', $batchId)
                    ->whereIn('roll', $students->pluck('roll'))
                    ->get(['id', 'roll', 'name'])->keyBy('roll');

                foreach ($students as $student) {
                    $record = $recordsByRoll->get($student['roll']);
                    $linked = DB::table('student_account_links')
                        ->where('student_record_id', $record->id)->exists();
                    if ($linked) {
                        continue;
                    }

                    $temporaryPassword = Str::random(32);
                    $user = User::create([
                        'name' => $student['name'],
                        'email' => 'student-'.$record->id.'@accounts.simplify.invalid',
                        'password' => $temporaryPassword,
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

                    $credentialRows[] = [$student['class'], $student['roll'], $student['name'], $temporaryPassword];
                }
            }

            if ($credentialRows) {
                $csv = fopen('php://temp', 'w+');
                fputcsv($csv, ['Class', 'Roll number (username)', 'Student name', 'Temporary password']);
                foreach ($credentialRows as $row) {
                    fputcsv($csv, $row);
                }
                rewind($csv);
                $payload = stream_get_contents($csv);
                fclose($csv);

                DB::table('student_credential_exports')->insert([
                    'tenant_id' => $tenant->id,
                    'created_by' => $request->user()->id,
                    'encrypted_payload' => Crypt::encryptString($payload),
                    'expires_at' => now()->addDay(),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
            }
        }, 3);

        $export = DB::table('student_credential_exports')
            ->where('tenant_id', $tenant->id)
            ->where('created_by', $request->user()->id)
            ->where('created_at', '>=', $timestamp)
            ->latest('id')->first();

        $message = count($records).' students imported across '.$byClass->count().' classes; '.$excluded.' NCRT-class rows excluded.';
        if (!$credentialRows) {
            $message .= ' Existing linked accounts were preserved; no passwords were reset.';
        }

        return redirect()->route('tenant.records.index', $tenant)
            ->with('status', $message)
            ->with('credential_export_id', $export->id ?? null);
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
