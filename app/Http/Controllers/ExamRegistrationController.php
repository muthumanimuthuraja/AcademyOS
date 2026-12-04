<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamRegistrationController
{
    private function batches(Request $request, Tenant $tenant)
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin'], true), 403);

        return DB::table('academic_batches')
            ->join('branches', 'branches.id', '=', 'academic_batches.branch_id')
            ->where('branches.tenant_id', $tenant->id)->where('branches.active', true);
    }

    public function index(Request $request, Tenant $tenant)
    {
        $batches = $this->batches($request, $tenant)
            ->orderBy('academic_batches.name')->get(['academic_batches.*', 'branches.name as branch_name']);
        $sittings = $this->batches($request, $tenant)
            ->join('exam_sittings', 'exam_sittings.academic_batch_id', '=', 'academic_batches.id')
            ->orderByDesc('exam_sittings.exam_date')->orderByDesc('exam_sittings.id')
            ->paginate(20, ['exam_sittings.*', 'academic_batches.name as batch_name']);

        return view('exams.registrations', compact('tenant', 'batches', 'sittings'));
    }

    public function store(Request $request, Tenant $tenant)
    {
        $batches = $this->batches($request, $tenant);
        $data = $request->validate([
            'batch_id' => 'required|integer',
            'title' => 'required|string|max:120',
            'exam_date' => 'required|date_format:Y-m-d',
            'paper_sets' => ['required', 'string', 'max:250',
                'regex:/\A[A-Za-z0-9][A-Za-z0-9_-]{0,23}(?:,\s*[A-Za-z0-9][A-Za-z0-9_-]{0,23}){0,9}\z/'],
        ]);
        abort_unless($batches->where('academic_batches.id', $data['batch_id'])->exists(), 404);
        $sets = array_map(fn ($set) => strtoupper(trim($set)), explode(',', $data['paper_sets']));
        if (count(array_unique($sets)) !== count($sets)) {
            throw ValidationException::withMessages(['paper_sets' => 'Use a different code for each paper set.']);
        }

        $sitting = DB::table('exam_sittings')->insertGetId([
            'academic_batch_id' => $data['batch_id'],
            'title' => $data['title'],
            'exam_date' => $data['exam_date'],
            'paper_sets' => json_encode($sets, JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('tenant.exam-registrations.show', [$tenant, $sitting]);
    }

    private function sitting(Request $request, Tenant $tenant, int $id)
    {
        return $this->batches($request, $tenant)
            ->join('exam_sittings', 'exam_sittings.academic_batch_id', '=', 'academic_batches.id')
            ->where('exam_sittings.id', $id)->first(['exam_sittings.*', 'academic_batches.name as batch_name']) ?? abort(404);
    }

    public function show(Request $request, Tenant $tenant, int $sitting)
    {
        $exam = $this->sitting($request, $tenant, $sitting);
        $sets = json_decode($exam->paper_sets, true, flags: JSON_THROW_ON_ERROR);
        $filters = $request->validate([
            'registration' => 'sometimes|in:all,assigned,unregistered',
            'sort' => 'sometimes|in:roll,name',
            'direction' => 'sometimes|in:asc,desc',
            'search' => 'sometimes|nullable|string|max:100',
        ]);
        $candidates = DB::table('student_records as students')
            ->leftJoin('exam_registrations as registrations', function ($join) use ($exam) {
                $join->on('registrations.student_record_id', '=', 'students.id')->where('registrations.exam_sitting_id', $exam->id);
            })
            ->where('students.academic_batch_id', $exam->academic_batch_id);
        if (($filters['registration'] ?? 'all') === 'assigned') $candidates->whereNotNull('registrations.paper_set');
        if (($filters['registration'] ?? 'all') === 'unregistered') $candidates->whereNull('registrations.paper_set');
        if (filled($filters['search'] ?? null)) {
            $term = '%'.addcslashes($filters['search'], '%_\\').'%';
            $candidates->where(fn ($query) => $query->where('students.roll', 'like', $term)->orWhere('students.name', 'like', $term));
        }
        $candidates = $candidates->orderBy('students.'.($filters['sort'] ?? 'roll'), $filters['direction'] ?? 'asc')
            ->orderBy('students.id')->paginate(30, ['students.*', 'registrations.paper_set'])->withQueryString();

        return view('exams.candidates', compact('tenant', 'exam', 'sets', 'candidates'));
    }

    public function assign(Request $request, Tenant $tenant, int $sitting)
    {
        $exam = $this->sitting($request, $tenant, $sitting);
        $data = $request->validate(['student_record_id' => 'required|integer', 'paper_set' => 'required|string|max:24']);
        abort_unless(DB::table('student_records')->where('id', $data['student_record_id'])
            ->where('academic_batch_id', $exam->academic_batch_id)->exists(), 404);

        if (! in_array($data['paper_set'], json_decode($exam->paper_sets, true, flags: JSON_THROW_ON_ERROR), true)) {
            throw ValidationException::withMessages(['paper_set' => 'Choose a paper set assigned to this exam.']);
        }

        DB::table('exam_registrations')->upsert([[
            'exam_sitting_id' => $exam->id,
            'student_record_id' => $data['student_record_id'],
            'paper_set' => $data['paper_set'],
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['exam_sitting_id', 'student_record_id'], ['paper_set', 'updated_at']);

        return back()->with('registration_saved', 'Paper set saved.');
    }

    public function assignMany(Request $request, Tenant $tenant, int $sitting)
    {
        $exam = $this->sitting($request, $tenant, $sitting);
        $data = $request->validate([
            'students' => 'required|array|min:1|max:2000',
            'students.*' => 'required|integer|distinct',
            'paper_set' => 'required|string|max:24',
        ]);
        if (!in_array($data['paper_set'], json_decode($exam->paper_sets, true, flags: JSON_THROW_ON_ERROR), true)) {
            throw ValidationException::withMessages(['paper_set' => 'Choose a paper set assigned to this exam.']);
        }
        $ids = DB::table('student_records')->where('academic_batch_id', $exam->academic_batch_id)
            ->whereIn('id', $data['students'])->pluck('id');
        abort_unless($ids->count() === count($data['students']), 404);
        $now = now();
        foreach ($ids->chunk(500) as $chunk) {
            DB::table('exam_registrations')->upsert($chunk->map(fn ($id) => [
                'exam_sitting_id' => $exam->id, 'student_record_id' => $id,
                'paper_set' => $data['paper_set'], 'created_at' => $now, 'updated_at' => $now,
            ])->all(), ['exam_sitting_id', 'student_record_id'], ['paper_set', 'updated_at']);
        }
        return back()->with('registration_saved', $ids->count().' students assigned to set '.$data['paper_set'].'.');
    }
}
