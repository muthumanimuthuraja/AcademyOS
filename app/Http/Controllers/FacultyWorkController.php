<?php

namespace App\Http\Controllers;

use App\Models\FacultyWorkLog;
use App\Models\Tenant;
use App\Services\FacultyWorkMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FacultyWorkController
{
    public function index(Request $request, Tenant $tenant)
    {
        $this->authorizeCoordinator($request);
        $filters = $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
            'branch_id' => 'nullable|integer',
            'faculty' => 'nullable|string|max:120',
        ]);
        $date = $filters['date'] ?? now($tenant->timezone)->toDateString();
        $branchId = $filters['branch_id'] ?? null;
        $faculty = $filters['faculty'] ?? null;
        if ($branchId !== null) {
            $tenant->branches()->findOrFail($branchId);
        }

        $branches = $tenant->branches()->orderBy('name')->get();
        $reports = FacultyWorkLog::where('tenant_id', $tenant->id)
            ->where('work_date', $date)
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->when($faculty, fn ($query) => $query->where('faculty', $faculty))
            ->with('branch')->latest('id')->paginate(20)->withQueryString();

        $retryDraft = $request->session()->get('faculty-work-draft');
        if ($retryDraft) {
            $retryDraft['branch'] = $branches->find($retryDraft['data']['branch_id']);
            if (!$retryDraft['branch']?->active) {
                $retryDraft = null;
            }
        }

        return response()->view('faculty-work.index', compact('tenant', 'branches', 'reports', 'date', 'branchId', 'faculty', 'retryDraft'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request, Tenant $tenant, FacultyWorkMessage $parser)
    {
        $this->authorizeCoordinator($request);
        $data = $request->validate($this->reportRules() + ['message' => 'required|string|max:12000']);
        $branch = $tenant->branches()->where('active', true)->findOrFail($data['branch_id']);
        if (!mb_check_encoding($data['message'], 'UTF-8')) {
            throw ValidationException::withMessages(['message' => 'Use UTF-8 text for the work update.']);
        }

        $draft = $parser->split($data['message']);
        if (count($draft['entries']) > 30) {
            throw ValidationException::withMessages(['message' => 'Paste one faculty update of up to 30 grade entries at a time.']);
        }

        $draft['entries'][] = ['grade' => null, 'activity' => 'Other', 'notes' => ''];

        return response()->view('faculty-work.preview', compact('tenant', 'branch', 'data', 'draft'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, Tenant $tenant)
    {
        $this->authorizeCoordinator($request);
        $validator = Validator::make($request->all(), $this->reportRules() + [
            'entries' => 'required|array|min:1|max:31',
            'entries.*' => 'required|array:grade,activity,notes',
            'entries.*.grade' => 'nullable|integer|min:1|max:12',
            'entries.*.notes' => 'nullable|string|max:1000',
            'entries.*.activity' => ['required', Rule::in(FacultyWorkMessage::ACTIVITIES)],
        ]);
        if ($validator->fails()) {
            return redirect()->route('tenant.faculty-work.index', $tenant)->withErrors($validator);
        }
        $data = $validator->validated();
        $branch = $tenant->branches()->where('active', true)->findOrFail($data['branch_id']);
        $entries = collect($data['entries'])
            ->filter(fn ($entry) => filled($entry['notes'] ?? null))
            ->map(fn ($entry) => [
                'grade' => isset($entry['grade']) ? (int) $entry['grade'] : null,
                'activity' => $entry['activity'],
                'notes' => $entry['notes'],
            ])->values()->all();

        if (!$entries) {
            return redirect()->route('tenant.faculty-work.index', $tenant)
                ->withErrors(['entries' => 'Enter at least one reviewed activity.'])
                ->with('faculty-work-draft', [
                    'data' => $data, 'draft' => ['entries' => $data['entries'], 'unclassified' => []],
                ]);
        }

        $fingerprint = hash('sha256', json_encode([
            mb_strtolower($data['faculty']), mb_strtolower($data['subject']), $entries,
        ], JSON_THROW_ON_ERROR));
        $report = FacultyWorkLog::firstOrCreate([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'work_date' => $data['work_date'],
            'fingerprint' => $fingerprint,
        ], [
            'faculty' => $data['faculty'],
            'subject' => $data['subject'],
            'entries' => $entries,
            'recorded_by' => $request->user()->id,
        ]);

        return redirect()->route('tenant.faculty-work.index', [
            'tenant' => $tenant, 'date' => $data['work_date'], 'branch_id' => $branch->id,
        ])->with('status', $report->wasRecentlyCreated ? 'Work update saved.' : 'This work update is already saved.');
    }

    private function reportRules(): array
    {
        return [
            'branch_id' => 'required|integer',
            'work_date' => 'required|date_format:Y-m-d',
            'faculty' => 'required|string|max:120',
            'subject' => 'required|string|max:80',
        ];
    }

    private function authorizeCoordinator(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin'], true), 403);
    }
}
