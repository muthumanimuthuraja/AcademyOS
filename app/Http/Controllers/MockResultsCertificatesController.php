<?php
namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\MockResultsCertificates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MockResultsCertificatesController
{
    private function staff(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role,
            ['owner', 'org_admin', 'branch_admin', 'faculty', 'teacher'], true), 403);
    }

    /** All exams, all students (admin/faculty, immediate). */
    public function results(Request $request, Tenant $tenant, MockResultsCertificates $svc)
    {
        $this->staff($request);
        $examKey = $request->query('exam');
        $class = trim((string) $request->query('class', ''));
        $search = trim((string) $request->query('search', ''));
        $all = $svc->exams($tenant->id);
        $examOptions = collect($all)->map(fn ($e) => ['key' => $e['key'],
            'label' => $e['track_label'].' · '.$e['title']])->all();
        $classes = collect($all)->flatMap(fn ($e) => collect($e['rows'])->pluck('batch'))
            ->filter()->unique()->sort()->values()->all();
        $exams = $examKey ? array_values(array_filter($all, fn ($e) => $e['key'] === $examKey)) : $all;
        foreach ($exams as &$exam) {
            $exam['rows'] = array_values(array_filter($exam['rows'], function ($r) use ($class, $search) {
                if ($class !== '' && $r['batch'] !== $class) return false;
                if ($search !== '' && !str_contains(strtolower($r['name'].' '.$r['roll']), strtolower($search))) return false;
                return true;
            }));
        }
        unset($exam);
        return response()->view('mock-tests.exam-results',
            compact('tenant', 'exams', 'examOptions', 'classes', 'examKey', 'class', 'search'))
            ->header('Cache-Control', 'private, no-store');
    }

    /** Rank-1 certificates list (admin/faculty, immediate). */
    public function certificates(Request $request, Tenant $tenant, MockResultsCertificates $svc)
    {
        $this->staff($request);
        $certificates = collect($svc->certificates($tenant->id))->map(function ($c) use ($tenant) {
            $c['url'] = route('tenant.certificates.show', [$tenant, $c['track'], $c['mock_id'], $c['record_id']]);
            return $c;
        })->all();
        return response()->view('mock-tests.certificates', compact('tenant', 'certificates'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function certificate(Request $request, Tenant $tenant, string $track, int $mock, int $record, MockResultsCertificates $svc)
    {
        $this->staff($request);
        $cert = $svc->certificate($tenant->id, $track, $mock, $record) ?? abort(404);
        return $this->printable($tenant, $cert);
    }

    /** Student certificate page: Rank-1 topper certificates + existing
     *  school completion certificates, own only, publish-gated. */
    public function mine(Request $request, MockResultsCertificates $svc)
    {
        $topperCertificates = $svc->studentCertificates($request->user());
        $certificates = DB::table('school_completions as completions')
            ->join('student_account_links as links', 'links.student_record_id', '=', 'completions.student_record_id')
            ->join('student_records as students', 'students.id', '=', 'completions.student_record_id')
            ->join('academic_batches as batches', 'batches.id', '=', 'students.academic_batch_id')
            ->join('branches', 'branches.id', '=', 'batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'branches.tenant_id')
            ->where('links.user_id', $request->user()->id)->whereColumn('links.tenant_id', 'tenants.id')
            ->where('tenants.type', 'school')->whereIn('tenants.status', ['trial', 'active'])
            ->whereNull('completions.revoked_at')->orderByDesc('completions.issued_at')
            ->get(['completions.id', 'completions.certificate_number', 'students.name',
                'batches.name as class_name', 'tenants.name as school_name']);
        return response()->view('records.my-certificates', compact('certificates', 'topperCertificates'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function myTopper(Request $request, string $track, int $mock, int $record, MockResultsCertificates $svc)
    {
        $link = DB::table('student_account_links')->where('user_id', $request->user()->id)
            ->where('student_record_id', $record)->first() ?? abort(404);
        $cert = collect($svc->studentCertificates($request->user()))
            ->first(fn ($c) => $c['track'] === $track && $c['mock_id'] === $mock && $c['record_id'] === $record)
            ?? abort(404);
        $tenant = Tenant::findOrFail($link->tenant_id);
        return $this->printable($tenant, $cert);
    }

    public function verify(string $id, MockResultsCertificates $svc)
    {
        $cert = $svc->verify($id) ?? abort(404);
        $tenant = Tenant::findOrFail($cert['tenant_id']);
        return response()->view('mock-tests.certificate-verify', compact('tenant', 'cert'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function printable(Tenant $tenant, array $cert)
    {
        return response()->view('mock-tests.certificate', compact('tenant', 'cert'))
            ->header('Cache-Control', 'private, no-store');
    }
}
