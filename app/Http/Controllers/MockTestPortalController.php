<?php

namespace App\Http\Controllers;

use App\Support\MockClassEligibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class MockTestPortalController
{
    public function index(Request $request, MockClassEligibility $eligibility)
    {
        $requestedTrack = $request->query('track');
        if ($requestedTrack === null && Auth::check()) {
            $candidateRows = DB::table('student_records as students')
                ->join('student_account_links as links', 'links.student_record_id', '=', 'students.id')
                ->join('academic_batches as batches', 'batches.id', '=', 'students.academic_batch_id')
                ->where('links.user_id', Auth::id())->get(['students.id', 'students.roll', 'batches.name']);
            foreach (['neet', 'jee'] as $candidateTrack) {
                $table = $candidateTrack === 'jee' ? 'jee_mocks' : 'neet_mocks';
                $hasAssignment = $candidateRows->contains(function ($candidate) use ($candidateTrack, $table, $eligibility) {
                    $grade = $eligibility->grade($candidate->name, $candidate->roll);
                    if ($grade === null || !$eligibility->eligible($candidate->name, $candidate->roll, $candidateTrack, $grade)) return false;
                    return DB::table($table)->where('grade', $grade)->get(['candidates'])->contains(fn ($mock) => in_array((int) $candidate->id, json_decode($mock->candidates, true, flags: JSON_THROW_ON_ERROR), true));
                });
                if ($hasAssignment) { $requestedTrack = $candidateTrack; break; }
            }
        }
        $track = $requestedTrack ?? 'jee';
        abort_unless(is_string($track) && in_array(strtolower($track), ['jee', 'neet'], true), 404);
        $track = strtolower($track);
        $mockTable = $track === 'jee' ? 'jee_mocks' : 'neet_mocks';
        $assigned = [];
        foreach (DB::table($mockTable)->select('tenant_id', 'grade', 'candidates')->cursor() as $mock) {
            foreach (json_decode($mock->candidates, true, flags: JSON_THROW_ON_ERROR) as $record) {
                $assigned[$mock->tenant_id][$mock->grade][$record] = true;
            }
        }
        $rows = DB::table('academic_batches as batches')
            ->join('student_records as students', 'students.academic_batch_id', '=', 'batches.id')
            ->join('branches as campuses', 'campuses.id', '=', 'batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'campuses.tenant_id')
            ->where('campuses.active', true)->whereIn('tenants.status', ['trial', 'active'])
            ->join('student_account_links as links', 'links.student_record_id', '=', 'students.id')
            ->whereColumn('links.tenant_id', 'tenants.id')
            ->whereIn('tenants.id', array_keys($assigned))
            ->orderBy('batches.name')->orderBy('campuses.name')
            ->get(['batches.id', 'batches.name as class_name', 'campuses.name as campus', 'students.roll', 'students.id as student_id', 'tenants.id as tenant_id']);
        $classes = $rows->filter(function ($row) use ($eligibility, $assigned, $track) {
            $grade = $eligibility->grade($row->class_name, $row->roll);
            return $grade !== null
                && ($grade === 12
                    ? $eligibility->eligibleRestricted($row->class_name, $row->roll, $track)
                    : $eligibility->eligible($row->class_name, $row->roll, $track, $grade))
                && isset($assigned[$row->tenant_id][$grade][$row->student_id]);
        })
            ->unique('id')->map(fn ($row) => (object) ['id' => $row->id, 'label' => $row->class_name.' · '.$row->campus])->values();

        $selected = $request->query('class');
        $chosenClass = is_string($selected) ? $classes->first(fn ($class) => (string) $class->id === $selected) : null;
        abort_if($request->has('class') && !$chosenClass, 404);

        return response()->view('mock-tests.index', compact('track', 'classes', 'chosenClass'))->header('Cache-Control', 'private, no-store');
    }

    public function enter(Request $request, MockClassEligibility $eligibility)
    {
        $data = $request->validate(['track' => 'required|in:jee,neet', 'batch_id' => 'required|integer|min:1', 'roll' => 'required|string|max:40',
            'password' => 'required|string|max:72']);
        $batch = DB::table('academic_batches as batches')->join('branches as campuses', 'campuses.id', '=', 'batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'campuses.tenant_id')->where('batches.id', $data['batch_id'])
            ->where('campuses.active', true)->whereIn('tenants.status', ['trial', 'active'])
            ->first(['batches.id', 'batches.name', 'tenants.id as tenant_id']);
        $student = $batch ? DB::table('student_records as students')
            ->join('student_account_links as links', 'links.student_record_id', '=', 'students.id')
            ->join('users', 'users.id', '=', 'links.user_id')
            ->where('links.tenant_id', $batch->tenant_id)->where('students.academic_batch_id', $batch->id)
            ->where('students.roll', trim($data['roll']))
            ->first(['students.id', 'students.roll', 'users.id as user_id', 'users.password', 'users.must_change_password']) : null;
        $invalid = ['roll' => 'Check your class, roll number, password and mock assignment.'];
        $grade = $eligibility->grade($batch->name, $student->roll ?? '');
        if (!$student || !Hash::check($data['password'], $student->password)
            || !($grade === 12
                ? $eligibility->eligibleRestricted($batch->name, $student->roll, $data['track'])
                : $eligibility->eligible($batch->name, $student->roll, $data['track']))) {
            throw ValidationException::withMessages($invalid);
        }
        $table = $data['track'] === 'jee' ? 'jee_mocks' : 'neet_mocks';
        $mocks = DB::table($table)->where('tenant_id', $batch->tenant_id)->where('grade', $grade)->orderByDesc('id')
            ->get()->filter(fn ($candidate) => in_array((int) $student->id,
                json_decode($candidate->candidates, true, flags: JSON_THROW_ON_ERROR), true));
        if ($mocks->isEmpty()) throw ValidationException::withMessages($invalid);

        $request->session()->regenerate();
        $request->session()->forget('mock_test_access');
        if ($student->must_change_password) {
            Auth::loginUsingId($student->user_id);

            return redirect()->route('password.edit');
        }

        $request->session()->put('mock_test_access', [
            'user_id' => (int) $student->user_id,
            'track' => $data['track'], 'student_record_id' => (int) $student->id,
            'mock_ids' => $mocks->pluck('id')->map(fn ($id) => (int) $id)->all(), 'expires_at' => now()->addHours(4)->timestamp,
        ]);

        return redirect()->route($data['track'].'.index');
    }

    public function exit(Request $request)
    {
        $request->session()->forget('mock_test_access');

        return redirect()->route($request->user() ? 'dashboard' : 'home');
    }
}
