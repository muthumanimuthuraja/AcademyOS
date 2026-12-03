<?php

namespace App\Http\Controllers;

use App\Support\MockClassEligibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MockTestPortalController
{
    public function index(Request $request, MockClassEligibility $eligibility)
    {
        $track = strtolower((string) $request->query('track', 'jee'));
        abort_unless(in_array($track, ['jee', 'neet'], true), 404);
        $mockTable = $track === 'jee' ? 'jee_mocks' : 'neet_mocks';
        $publishedTenants = DB::table($mockTable)->select('tenant_id')->distinct()->pluck('tenant_id');
        $rows = DB::table('academic_batches as batches')
            ->join('student_records as students', 'students.academic_batch_id', '=', 'batches.id')
            ->join('branches as campuses', 'campuses.id', '=', 'batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'campuses.tenant_id')
            ->where('campuses.active', true)->whereIn('tenants.status', ['trial', 'active'])
            ->whereIn('tenants.id', $publishedTenants)
            ->orderBy('batches.name')->orderBy('campuses.name')
            ->get(['batches.id', 'batches.name as class_name', 'campuses.name as campus', 'students.roll']);
        $classes = $rows->filter(fn ($row) => $eligibility->eligible($row->class_name, $row->roll, strtoupper($track)))
            ->unique('id')->map(fn ($row) => (object) ['id' => $row->id, 'label' => $row->class_name.' · '.$row->campus])->values();

        return response()->view('mock-tests.index', compact('track', 'classes'))->header('Cache-Control', 'private, no-store');
    }

    public function enter(Request $request, MockClassEligibility $eligibility)
    {
        $data = $request->validate(['track' => 'required|in:jee,neet', 'batch_id' => 'required|integer|min:1', 'roll' => 'required|string|max:40']);
        $batch = DB::table('academic_batches as batches')->join('branches as campuses', 'campuses.id', '=', 'batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'campuses.tenant_id')->where('batches.id', $data['batch_id'])
            ->where('campuses.active', true)->whereIn('tenants.status', ['trial', 'active'])
            ->first(['batches.id', 'batches.name', 'tenants.id as tenant_id']);
        $student = $batch ? DB::table('student_records')->where('academic_batch_id', $batch->id)
            ->where('roll', trim($data['roll']))->first(['id', 'roll']) : null;
        if (!$batch || !$student || !$eligibility->eligible($batch->name, $student->roll, strtoupper($data['track']))) {
            throw ValidationException::withMessages(['roll' => 'No published mock is available for these details. Check the class and roll number.']);
        }
        $grade = $eligibility->grade($batch->name, $student->roll);
        $table = $data['track'] === 'jee' ? 'jee_mocks' : 'neet_mocks';
        $mock = DB::table($table)->where('tenant_id', $batch->tenant_id)->where('grade', $grade)->orderByDesc('id')
            ->get()->first(fn ($candidate) => in_array((int) $student->id,
                json_decode($candidate->candidates, true, flags: JSON_THROW_ON_ERROR), true));
        if (!$mock) throw ValidationException::withMessages(['roll' => 'No published mock is available for these details. Check the class and roll number.']);

        $request->session()->put('mock_test_access', [
            'track' => $data['track'], 'student_record_id' => (int) $student->id,
            'mock_id' => (int) $mock->id, 'expires_at' => now()->addHours(4)->timestamp,
        ]);

        return redirect()->route($data['track'].'.index');
    }

    public function exit(Request $request)
    {
        $request->session()->forget('mock_test_access');

        return redirect()->route($request->user() ? 'dashboard' : 'home');
    }
}
