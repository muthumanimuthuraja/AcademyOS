<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchoolCompletionController
{
    private function student(Tenant $tenant, int $batch, int $student)
    {
        abort_unless($tenant->type === 'school', 404);
        return DB::table('student_records as students')
            ->join('academic_batches as batches', 'batches.id', '=', 'students.academic_batch_id')
            ->join('branches', 'branches.id', '=', 'batches.branch_id')
            ->where('branches.tenant_id', $tenant->id)->where('branches.active', true)
            ->where('batches.id', $batch)->where('students.id', $student)
            ->first(['students.id', 'students.name', 'students.roll', 'batches.name as class_name',
                'batches.academic_year', 'branches.name as branch_name']) ?? abort(404);
    }

    private function admin(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin'], true), 403);
    }

    public function issue(Request $request, Tenant $tenant, int $batch, int $student)
    {
        $this->admin($request);
        $record = $this->student($tenant, $batch, $student);
        $data = $request->validate(['completed_on' => 'required|date_format:Y-m-d|before_or_equal:today']);
        $firstYear = (int) substr($record->academic_year, 0, 4);
        if ((int) substr($data['completed_on'], 0, 4) < $firstYear) {
            throw ValidationException::withMessages(['completed_on' => 'The completion date must be within or after this academic year.']);
        }
        $existing = DB::table('school_completions')->where('student_record_id', $student)->first();
        if ($existing) {
            return back()->with('status', $existing->revoked_at ? 'This certificate was revoked. Contact the school administrator.' : 'A completion certificate was already issued.');
        }
        $created = DB::table('school_completions')->insertOrIgnore([
            'student_record_id' => $student,
            'certificate_number' => 'SC-'.strtoupper(bin2hex(random_bytes(8))),
            'completed_on' => $data['completed_on'],
            'issued_by' => $request->user()->id,
            'issued_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        return back()->with('status', $created ? 'Completion certificate issued.' : 'A completion certificate already exists.');
    }

    public function revoke(Request $request, Tenant $tenant, int $batch, int $student)
    {
        $this->admin($request);
        $this->student($tenant, $batch, $student);
        DB::table('school_completions')->where('student_record_id', $student)->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'revoked_by' => $request->user()->id, 'updated_at' => now()]);
        return back()->with('status', 'Certificate revoked.');
    }

    public function download(Request $request, Tenant $tenant, int $batch, int $student)
    {
        $record = $this->student($tenant, $batch, $student);
        $membership = $request->attributes->get('tenantMembership');
        if (!in_array($membership->role, ['owner', 'org_admin'], true)) {
            abort_unless($membership->role === 'student' && DB::table('student_account_links')
                ->where('tenant_id', $tenant->id)->where('student_record_id', $student)
                ->where('user_id', $request->user()->id)->exists(), 403);
        }
        $completion = DB::table('school_completions')->where('student_record_id', $student)
            ->whereNull('revoked_at')->first() ?? abort(404);
        return $this->pdf($tenant, $record, $completion);
    }

    public function mine(Request $request)
    {
        $certificates = DB::table('school_completions as completions')
            ->join('student_account_links as links', 'links.student_record_id', '=', 'completions.student_record_id')
            ->join('student_records as students', 'students.id', '=', 'completions.student_record_id')
            ->join('academic_batches as batches', 'batches.id', '=', 'students.academic_batch_id')
            ->join('branches', 'branches.id', '=', 'batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'branches.tenant_id')
            ->where('links.user_id', $request->user()->id)->whereColumn('links.tenant_id', 'tenants.id')
            ->where('tenants.type', 'school')->whereIn('tenants.status', ['trial', 'active'])
            ->whereNull('completions.revoked_at')
            ->orderByDesc('completions.issued_at')
            ->get(['completions.id', 'completions.certificate_number', 'students.name',
                'batches.name as class_name', 'tenants.name as school_name']);
        return response()->view('records.my-certificates', compact('certificates'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function myDownload(Request $request, int $certificate)
    {
        $linked = DB::table('school_completions as completions')
            ->join('student_account_links as links', 'links.student_record_id', '=', 'completions.student_record_id')
            ->join('student_records as students', 'students.id', '=', 'completions.student_record_id')
            ->join('academic_batches as batches', 'batches.id', '=', 'students.academic_batch_id')
            ->join('branches', 'branches.id', '=', 'batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'branches.tenant_id')
            ->where('completions.id', $certificate)->where('links.user_id', $request->user()->id)
            ->whereColumn('links.tenant_id', 'tenants.id')->whereNull('completions.revoked_at')
            ->where('tenants.type', 'school')->whereIn('tenants.status', ['trial', 'active'])
            ->first(['completions.*', 'tenants.id as tenant_id', 'students.id as student_id', 'batches.id as batch_id']) ?? abort(404);
        $tenant = Tenant::findOrFail($linked->tenant_id);
        $record = $this->student($tenant, $linked->batch_id, $linked->student_id);
        return $this->pdf($tenant, $record, $linked);
    }

    private function pdf(Tenant $tenant, object $record, object $completion)
    {
        $html = view('records.completion-certificate', [
            'tenant' => $tenant, 'record' => $record, 'completion' => $completion,
        ])->render();
        $pdf = new Dompdf(new Options(['isRemoteEnabled' => false]));
        $pdf->loadHtml($html);
        $pdf->setPaper('a4', 'landscape');
        $pdf->render();
        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="completion-'.$completion->certificate_number.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
