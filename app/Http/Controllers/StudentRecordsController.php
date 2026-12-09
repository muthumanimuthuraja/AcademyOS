<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Support\MockClassEligibility;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class StudentRecordsController
{
    private function authorizeRecords(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin', 'branch_admin'], true), 403);
    }

    private function batches(Tenant $tenant)
    {
        return DB::table('academic_batches')
            ->join('branches', 'branches.id', '=', 'academic_batches.branch_id')
            ->where('branches.tenant_id', $tenant->id)->where('branches.active', true);
    }

    public function index(Request $request, Tenant $tenant)
    {
        $this->authorizeRecords($request);
        $branches = $tenant->branches()->where('active', true)->orderBy('name')->get();
        // Show only the two A batches; other batches/students are retained.
        $batches = $this->batches($tenant)
            ->whereIn('academic_batches.name', MockClassEligibility::A_BATCHES)
            ->orderByRaw('CASE WHEN academic_batches.name = ? THEN 0 ELSE 1 END', [MockClassEligibility::A_BATCHES[0]])
            ->get(['academic_batches.*', 'branches.name as branch_name']);

        return view('records.index', compact('tenant', 'branches', 'batches'));
    }

    public function branch(Request $request, Tenant $tenant)
    {
        $this->authorizeRecords($request);
        $data = $request->validate([
            'code' => ['required', 'regex:/^[A-Za-z0-9_-]{1,30}$/D'],
            'name' => 'required|string|max:120',
        ]);
        $tenant->branches()->firstOrCreate(['code' => strtoupper($data['code'])], ['name' => $data['name']]);

        return back()->with('status', 'Branch is available in the directory.');
    }

    public function batch(Request $request, Tenant $tenant)
    {
        $this->authorizeRecords($request);
        $data = $request->validate([
            'branch_id' => 'required|integer',
            'name' => 'required|string|max:80',
            'academic_year' => ['required', 'regex:/^20[0-9]{2}-20[0-9]{2}$/D'],
        ]);
        [$start, $end] = explode('-', $data['academic_year']);
        if ((int) $end !== (int) $start + 1) {
            throw ValidationException::withMessages(['academic_year' => 'Enter consecutive academic years, such as 2026-2027.']);
        }
        $tenant->branches()->where('active', true)->findOrFail($data['branch_id']);
        DB::table('academic_batches')->upsert([$data], ['branch_id', 'academic_year', 'name'], ['name']);

        return back()->with('status', 'Batch is available in the directory.');
    }

    public function show(Request $request, Tenant $tenant, int $batch)
    {
        $this->authorizeRecords($request);
        $record = $this->batches($tenant)->where('academic_batches.id', $batch)
            ->first(['academic_batches.*', 'branches.name as branch_name']) ?? abort(404);
        $students = DB::table('student_records')
            ->leftJoin('school_completions', 'school_completions.student_record_id', '=', 'student_records.id')
            ->where('academic_batch_id', $batch)->orderBy('roll')
            ->paginate(50, ['student_records.*', 'school_completions.certificate_number', 'school_completions.revoked_at']);

        return view('records.batch', compact('tenant', 'record', 'students'));
    }

    public function student(Request $request, Tenant $tenant, int $batch)
    {
        $this->authorizeRecords($request);
        abort_unless($this->batches($tenant)->where('academic_batches.id', $batch)->exists(), 404);
        $data = $request->validate([
            'roll' => ['required', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]{0,39}$/D'],
            'name' => 'required|string|max:120',
        ]);
        DB::table('student_records')->upsert(
            [['academic_batch_id' => $batch] + $data],
            ['academic_batch_id', 'roll'],
            ['name']
        );

        return back()->with('status', 'Student record saved.');
    }


    public function editStudent(Request $request, Tenant $tenant, int $batch, int $student)
    {
        $this->authorizeRecords($request);
        $record = $this->batches($tenant)->where('academic_batches.id', $batch)
            ->first(['academic_batches.*', 'branches.name as branch_name']) ?? abort(404);
        $stu = DB::table('student_records')->where('academic_batch_id', $batch)
            ->where('id', $student)->first() ?? abort(404);
        $link = DB::table('student_account_links')->where('tenant_id', $tenant->id)
            ->where('student_record_id', $student)->first();
        $profile = $link ? DB::table('student_profiles')->where('user_id', $link->user_id)
            ->first(['preferred_name', 'date_of_birth', 'contact_phone', 'photo_mime']) : null;
        $allBatches = $this->batches($tenant)->orderBy('academic_batches.name')
            ->get(['academic_batches.id', 'academic_batches.name', 'branches.name as branch_name']);
        return view('records.student-edit', compact('tenant', 'record', 'stu', 'profile', 'allBatches'));
    }

    public function updateStudent(Request $request, Tenant $tenant, int $batch, int $student)
    {
        $this->authorizeRecords($request);
        abort_unless($this->batches($tenant)->where('academic_batches.id', $batch)->exists(), 404);
        $stu = DB::table('student_records')->where('academic_batch_id', $batch)
            ->where('id', $student)->first() ?? abort(404);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'roll' => ['required', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]{0,39}$/D'],
            'academic_batch_id' => 'required|integer',
            'phone' => ['nullable', 'string', 'max:40', 'regex:/\A[+0-9 ()-]*\z/'],
            'email' => 'nullable|email|max:255',
            'preferred_name' => 'nullable|string|max:100',
            'date_of_birth' => 'nullable|date_format:Y-m-d|before_or_equal:today|after:1900-01-01',
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:/\A[+0-9 ()-]*\z/'],
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:512|dimensions:max_width=1600,max_height=1600',
            'remove_photo' => 'sometimes|boolean',
        ]);
        abort_unless($this->batches($tenant)->where('academic_batches.id', $data['academic_batch_id'])->exists(), 404);
        $duplicate = DB::table('student_records')->where('academic_batch_id', $data['academic_batch_id'])
            ->where('roll', $data['roll'])->where('id', '!=', $student)->exists();
        if ($duplicate) throw ValidationException::withMessages(
            ['roll' => 'This roll number already exists in that batch.']);
        DB::transaction(function () use ($request, $tenant, $student, $data) {
            DB::table('student_records')->where('id', $student)->update([
                'name' => $data['name'], 'roll' => $data['roll'],
                'academic_batch_id' => $data['academic_batch_id'],
                'phone' => $data['phone'] ?? null,
                'email' => isset($data['email']) && $data['email'] ? mb_strtolower($data['email']) : null,
            ]);
            $link = DB::table('student_account_links')->where('tenant_id', $tenant->id)
                ->where('student_record_id', $student)->first();
            if ($link) {
                DB::table('users')->where('id', $link->user_id)->update(['name' => $data['name']]);
                $fields = ['preferred_name' => $data['preferred_name'] ?? null,
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                    'contact_phone' => $data['contact_phone'] ?? null];
                if ($file = $request->file('photo')) {
                    $fields += ['photo' => base64_encode($file->get()), 'photo_mime' => $file->getMimeType()];
                } elseif ($request->boolean('remove_photo')) {
                    $fields += ['photo' => null, 'photo_mime' => null];
                }
                DB::table('student_profiles')->upsert(
                    [['user_id' => $link->user_id] + $fields], ['user_id'], array_keys($fields));
            }
        });
        return redirect()->route('tenant.records.show', [$tenant, $data['academic_batch_id']])
            ->with('status', 'Student profile saved.');
    }

    public function admissions(Request $request, Tenant $tenant, int $batch)
    {
        $this->authorizeRecords($request);
        $record = $this->batches($tenant)->where('academic_batches.id', $batch)
            ->first(['academic_batches.*', 'branches.name as branch_name']) ?? abort(404);
        $applications = DB::table('admission_applications')
            ->where('admission_applications.academic_batch_id', $batch)
            ->leftJoin('student_records', 'student_records.id', '=', 'admission_applications.student_record_id')
            ->orderByDesc('admission_applications.id')
            ->paginate(30, ['admission_applications.*', 'student_records.roll']);

        return view('records.admissions', compact('tenant', 'record', 'applications'));
    }

    public function apply(Request $request, Tenant $tenant, int $batch)
    {
        $this->authorizeRecords($request);
        abort_unless($this->batches($tenant)->where('academic_batches.id', $batch)->exists(), 404);
        $data = $request->validate([
            'applicant' => 'required|string|max:120',
            'reference' => ['required', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]{0,39}$/D'],
        ]);
        try {
            DB::table('admission_applications')->insert(['academic_batch_id' => $batch,
                'applicant' => $data['applicant'], 'reference' => strtoupper($data['reference']),
                'created_at' => now(), 'updated_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['reference' => 'This application reference already exists in this batch.']);
        }

        return back()->with('status', 'Application recorded.');
    }

    public function enroll(Request $request, Tenant $tenant, int $batch, int $application)
    {
        $this->authorizeRecords($request);
        abort_unless($this->batches($tenant)->where('academic_batches.id', $batch)->exists(), 404);
        $data = $request->validate(['roll' => ['required', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]{0,39}$/D']]);

        try {
            $created = DB::transaction(function () use ($batch, $application, $data) {
                $query = DB::table('admission_applications')->where('academic_batch_id', $batch)->where('id', $application);
                // Acquire the SQLite write reservation before reading. MySQL may report
                // zero changed rows when updated_at already contains this timestamp.
                (clone $query)->whereNull('student_record_id')->update(['updated_at' => now()]);
                $record = $query->lockForUpdate()->first() ?? abort(404);
                if ($record->student_record_id !== null) {
                    return false;
                }
                $id = DB::table('student_records')->insertGetId([
                    'academic_batch_id' => $batch, 'roll' => $data['roll'], 'name' => $record->applicant,
                ]);
                $query->update(['student_record_id' => $id]);

                return true;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['roll' => 'This roll number already exists in this batch.']);
        }

        return back()->with('status', $created ? 'Student enrolled in the batch.' : 'This application is already enrolled.');
    }

    public function attendance(Request $request, Tenant $tenant, int $batch)
    {
        $this->authorizeRecords($request);
        $record = $this->batches($tenant)->where('academic_batches.id', $batch)
            ->first(['academic_batches.*', 'branches.name as branch_name']) ?? abort(404);
        $date = $request->validate(['date' => 'sometimes|required|date_format:Y-m-d'])['date']
            ?? now($tenant->timezone)->toDateString();
        $students = DB::table('student_records')->where('academic_batch_id', $batch)
            ->leftJoin('daily_attendance', function ($join) use ($date) {
                $join->on('student_records.id', '=', 'daily_attendance.student_record_id')
                    ->where('daily_attendance.attendance_date', $date);
            })
            ->orderBy('roll')->orderBy('student_records.id')
            ->paginate(50, ['student_records.*', 'daily_attendance.status'])->withQueryString();

        return view('records.attendance', compact('tenant', 'record', 'date', 'students'));
    }

    public function saveAttendance(Request $request, Tenant $tenant, int $batch)
    {
        $this->authorizeRecords($request);
        abort_unless($this->batches($tenant)->where('academic_batches.id', $batch)->exists(), 404);
        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'page' => 'nullable|integer|min:1',
            'marks' => 'required|array|max:50',
            'marks.*' => 'nullable|in:present,absent,late,excused',
        ]);
        $ids = array_keys($data['marks']);
        if (count(array_filter($ids, fn ($id) => is_int($id) && $id > 0)) !== count($ids)
            || DB::table('student_records')->where('academic_batch_id', $batch)->whereIn('id', $ids)->count() !== count($ids)) {
            throw ValidationException::withMessages(['marks' => 'Every student must belong to this batch.']);
        }

        $rows = [];
        $now = now();
        foreach ($data['marks'] as $id => $status) {
            if ($status === null) {
                continue;
            }
            $rows[] = [
                'student_record_id' => $id, 'attendance_date' => $data['date'],
                'status' => $status, 'marked_by' => $request->user()->id,
                'created_at' => $now, 'updated_at' => $now,
            ];
        }
        DB::table('daily_attendance')->upsert($rows, ['student_record_id', 'attendance_date'], ['status', 'marked_by', 'updated_at']);

        return redirect()->route('tenant.records.attendance', [$tenant, $batch, 'date' => $data['date'], 'page' => $data['page'] ?? 1])
            ->with('status', $rows ? 'Attendance saved.' : 'Select a status for at least one student.');
    }

    public function markAllPresent(Request $request, Tenant $tenant, int $batch)
    {
        $this->authorizeRecords($request);
        abort_unless($this->batches($tenant)->where('academic_batches.id', $batch)->exists(), 404);
        $date = $request->validate(['date' => 'required|date_format:Y-m-d'])['date'];
        $markedBy = $request->user()->id;
        $count = 0;

        DB::transaction(function () use ($batch, $date, $markedBy, &$count) {
            DB::table('student_records')->where('academic_batch_id', $batch)->orderBy('id')
                ->chunkById(500, function ($students) use ($date, $markedBy, &$count) {
                    $now = now();
                    $rows = $students->map(fn ($student) => [
                        'student_record_id' => $student->id,
                        'attendance_date' => $date,
                        'status' => 'present',
                        'marked_by' => $markedBy,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all();
                    DB::table('daily_attendance')->upsert(
                        $rows, ['student_record_id', 'attendance_date'], ['status', 'marked_by', 'updated_at']
                    );
                    $count += count($rows);
                });
        });

        return redirect()->route('tenant.records.attendance', [$tenant, $batch, 'date' => $date])
            ->with('status', "$count students marked present for $date.");
    }

    public function attendanceReport(Request $request, Tenant $tenant, int $batch)
    {
        $this->authorizeRecords($request);
        $record = $this->batches($tenant)->where('academic_batches.id', $batch)
            ->first(['academic_batches.*', 'branches.name as branch_name']) ?? abort(404);
        $filters = $request->validate([
            'month' => 'sometimes|required|date_format:Y-m',
            'students' => 'sometimes|required|in:all,absences',
            'format' => 'sometimes|required|in:csv',
        ]);
        $month = $filters['month'] ?? now($tenant->timezone)->format('Y-m');
        $start = Carbon::createFromFormat('!Y-m', $month, $tenant->timezone);
        $marked = DB::table('daily_attendance')
            ->join('student_records', 'student_records.id', '=', 'daily_attendance.student_record_id')
            ->where('student_records.academic_batch_id', $batch)
            ->where('attendance_date', '>=', $start->toDateString())
            ->where('attendance_date', '<', $start->copy()->addMonth()->toDateString());
        $byStudent = $this->attendanceCounts(clone $marked)
            ->addSelect('student_record_id')->groupBy('student_record_id');
        $students = DB::table('student_records')
            ->where('academic_batch_id', $batch)
            ->leftJoinSub($byStudent, 'recorded', 'recorded.student_record_id', '=', 'student_records.id')
            ->select(['student_records.roll', 'student_records.name'])
            ->selectRaw('COALESCE(recorded.present, 0) as present, COALESCE(recorded.absent, 0) as absent,
                COALESCE(recorded.late, 0) as late, COALESCE(recorded.excused, 0) as excused')
            ->orderBy('student_records.roll')->orderBy('student_records.id');
        $studentFilter = $filters['students'] ?? 'all';
        if ($studentFilter === 'absences') {
            $students->where('recorded.absent', '>', 0);
        }

        if (isset($filters['format'])) {
            return response()->streamDownload(function () use ($students) {
                $stream = fopen('php://output', 'w');
                fputcsv($stream, ['Roll', 'Student', 'Present', 'Absent', 'Late', 'Excused', 'Attendance %'], ',', '"', '');
                foreach ($students->cursor() as $student) {
                    $attended = $student->present + $student->late;
                    $required = $attended + $student->absent;
                    fputcsv($stream, [
                        $this->csvCell($student->roll), $this->csvCell($student->name),
                        $student->present, $student->absent, $student->late, $student->excused,
                        $required ? number_format(100 * $attended / $required, 1, '.', '') : '',
                    ], ',', '"', '');
                }
                fclose($stream);
            }, "attendance-$month.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
        }

        $days = $this->attendanceCounts($marked)->addSelect('attendance_date')
            ->groupBy('attendance_date')->orderBy('attendance_date')->get();
        $students = $students->paginate(50)->appends(['month' => $month, 'students' => $studentFilter]);

        return response()->view('records.attendance-report', compact('tenant', 'record', 'month', 'studentFilter', 'days', 'students'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function attendanceCounts(Builder $query): Builder
    {
        return $query->selectRaw("SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
            SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused");
    }

    private function csvCell(string $value): string
    {
        return preg_match('/^(?:[\\x09\\x0a\\x0d]|\\s*[=+@\\x2d])/u', $value) ? "'".$value : $value;
    }

    public function roster(Request $request, Tenant $tenant, int $batch)
    {
        $this->authorizeRecords($request);
        abort_unless($this->batches($tenant)->where('academic_batches.id', $batch)->exists(), 404);
        $students = DB::table('student_records')->where('academic_batch_id', $batch)->orderBy('roll')->cursor();

        return response()->streamDownload(function () use ($students) {
            $stream = fopen('php://output', 'w');
            foreach ($students as $student) {
                fputcsv($stream, [$this->csvCell($student->roll), $this->csvCell($student->name)], ',', '"', '');
            }
            fclose($stream);
        }, 'batch-roster.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
