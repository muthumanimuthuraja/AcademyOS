<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\StudentRosterSheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentRosterImportController
{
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
        $data = $request->validate([
            'branch_id' => 'required|integer',
            'academic_year' => ['required', 'regex:/^20[0-9]{2}-20[0-9]{2}$/D'],
            'file' => 'required|file|mimes:xlsx,csv,txt|max:4096',
        ]);
        [$start, $end] = array_map('intval', explode('-', $data['academic_year']));
        if ($end !== $start + 1) {
            throw ValidationException::withMessages(['academic_year' => 'Enter consecutive years, such as 2026-2027.']);
        }
        $branch = $tenant->branches()->where('active', true)->findOrFail($data['branch_id']);
        $records = $reader->read($request->file('file'));
        $preview = $this->summarize($records);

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
        $data = $request->validate([
            'branch_id' => 'required|integer',
            'academic_year' => ['required', 'regex:/^20[0-9]{2}-20[0-9]{2}$/D'],
            'confirm' => 'accepted',
            'file' => 'required|file|mimes:xlsx,csv,txt|max:4096',
        ]);
        [$start, $end] = array_map('intval', explode('-', $data['academic_year']));
        if ($end !== $start + 1) {
            throw ValidationException::withMessages(['academic_year' => 'Enter consecutive years, such as 2026-2027.']);
        }

        $branch = $tenant->branches()->where('active', true)->findOrFail($data['branch_id']);
        $records = $reader->read($request->file('file'));
        $this->assertNoDuplicateRolls($records);
        $byClass = collect($records)->groupBy('class');
        $timestamp = now();

        DB::transaction(function () use ($byClass, $branch, $data, $timestamp) {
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
            }
        }, 3);

        return redirect()->route('tenant.records.index', $tenant)
            ->with('status', count($records).' roster rows imported or updated across '.$byClass->count().' classes. Existing demo or historical records were not removed.');
    }

    private function summarize(array $records): array
    {
        $this->assertNoDuplicateRolls($records);
        $byClass = collect($records)->groupBy('class');
        return [
            'total' => count($records),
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
