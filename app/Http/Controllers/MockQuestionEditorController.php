<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\MockQuestionEditor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Faculty/admin question editor: list ALL JEE/NEET questions (published
 * mocks, bank, imports), surface errored questions with exact reasons,
 * select a question number and rectify it with a real in-site edit.
 */
class MockQuestionEditorController
{

    /** Faculty landing: Question Paper Editor -> select exam -> edit. */
    public function hub(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request);
        $exams = [];
        foreach (['jee' => 'JEE', 'neet' => 'NEET', 'prime' => 'Prime Foundation'] as $track => $label) {
            foreach (DB::table($track.'_mocks')->where('tenant_id', $tenant->id)
                    ->orderByDesc('id')->get() as $m) {
                $settings = json_decode($m->settings ?? '', true) ?: [];
                $exams[] = ['track' => $track, 'label' => $label, 'id' => (int) $m->id,
                    'title' => $m->title, 'grade' => $m->grade,
                    'questions' => count(json_decode($m->questions, true) ?: []),
                    'locked' => !empty($settings['entry_closed'])];
            }
        }
        return response()->view('mock-tests.question-editor-hub', [
            'tenant' => $tenant, 'exams' => $exams,
            'isAdmin' => in_array($request->attributes->get('tenantMembership')->role,
                ['owner', 'org_admin'], true),
        ])->header('Cache-Control', 'private, no-store');
    }

    /** Edit Questions -> SAME student console, faculty proofread view. */
    public function console(Request $request, Tenant $tenant, string $track, int $mock)
    {
        $this->authorizeAdmin($request);
        $exam = DB::table($track.'_mocks')->where('tenant_id', $tenant->id)->find($mock) ?? abort(404);
        $user = $request->user();
        // Faculty's own linked FAC/demo record; owner/admin uses shared demo.
        $recordId = DB::table('student_account_links')->where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)->value('student_record_id');
        if (!$recordId || !\App\Services\MockFacultyDemo::isDemoRecord((int) $recordId)) {
            $recordId = \App\Services\MockFacultyDemo::recordIdForTenant($tenant->id);
        }
        abort_unless($recordId, 403, 'No faculty record linked to your login.');
        $record = DB::table('student_records')->find((int) $recordId) ?? abort(404);
        $attempts = app(match ($track) {
            'jee' => \App\Services\JeeMockAttempts::class,
            'neet' => \App\Services\NeetMockAttempts::class,
            default => \App\Services\PrimeMockAttempts::class,
        });
        $attempt = $attempts->get($exam, (int) $recordId);
        if ($attempt && $attempt->submitted_at !== null) {
            DB::table($track.'_attempts')->where($track.'_mock_id', $exam->id)
                ->where('student_record_id', $recordId)->delete();
            $attempt = null;
        }
        if (!$attempt) $attempts->start($exam, (int) $recordId, (string) $record->roll);
        return redirect()->route($track.'.attempt', [$mock, (int) $recordId]);
    }

    /** EmpID for audit: staff record first, then user emp_id/username. */
    public static function empId($user, int $tenantId): ?string
    {
        if (!$user) return null;
        if (\Illuminate\Support\Facades\Schema::hasTable('staff_members')) {
            $emp = DB::table('staff_members')->where('tenant_id', $tenantId)
                ->where('user_id', $user->id)->value('emp_id');
            if ($emp) return strtoupper($emp);
        }
        return strtoupper((string) ($user->emp_id ?? $user->username ?? '')) ?: null;
    }

    public function indexJee(Request $request, Tenant $tenant)
    {
        return $this->index($request, $tenant, 'jee');
    }

    public function indexNeet(Request $request, Tenant $tenant)
    {
        return $this->index($request, $tenant, 'neet');
    }

    public function editJee(Request $request, Tenant $tenant, string $source, int $id, ?int $number = null)
    {
        return $this->edit($request, $tenant, 'jee', $source, $id, $number);
    }

    public function editNeet(Request $request, Tenant $tenant, string $source, int $id, ?int $number = null)
    {
        return $this->edit($request, $tenant, 'neet', $source, $id, $number);
    }

    public function updateJee(Request $request, Tenant $tenant, string $source, int $id, ?int $number = null)
    {
        return $this->update($request, $tenant, 'jee', $source, $id, $number);
    }

    public function updateNeet(Request $request, Tenant $tenant, string $source, int $id, ?int $number = null)
    {
        return $this->update($request, $tenant, 'neet', $source, $id, $number);
    }

    public function indexPrime(Request $request, Tenant $tenant) { return $this->index($request, $tenant, 'prime'); }
    public function editPrime(Request $request, Tenant $tenant, string $source, int $id, ?int $number = null) { return $this->edit($request, $tenant, 'prime', $source, $id, $number); }
    public function updatePrime(Request $request, Tenant $tenant, string $source, int $id, ?int $number = null) { return $this->update($request, $tenant, 'prime', $source, $id, $number); }
    public function imagePrime(Request $request, Tenant $tenant) { return $this->image($request, $tenant); }
    public function imageJee(Request $request, Tenant $tenant) { return $this->image($request, $tenant); }
    public function imageNeet(Request $request, Tenant $tenant) { return $this->image($request, $tenant); }
    /** Paste/drop/file image upload from editor text boxes. */
    private function image(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request);
        $file = $request->validate(['image' => 'required|file|max:5120'])['image'];
        $mime = $file->getMimeType();
        $ext = ['image/png'=>'png','image/jpeg'=>'jpg','image/gif'=>'gif','image/webp'=>'webp'][$mime] ?? null;
        if (!$ext || @getimagesize($file->getRealPath()) === false) {
            throw ValidationException::withMessages(['image' => 'Paste a PNG, JPG, GIF or WebP image up to 5 MB.']);
        }
        $uuid = (string) Str::uuid();
        $dir = storage_path('app/private/mock-question-assets/'.$tenant->id.'/'.$uuid);
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $name = 'editor-'.Str::random(12).'.'.$ext;
        $file->move($dir, $name);
        $url = '/mock-assets/'.$tenant->id.'/'.$uuid.'/'.$name;
        return response()->json(['url' => $url, 'token' => '[[image:'.$url.']]']);
    }

    private function index(Request $request, Tenant $tenant, string $track)
    {
        $this->authorizeAdmin($request);
        $filters = $request->validate([
            'source' => 'nullable|in:all,mock,bank,import',
            'mock_id' => 'nullable|integer',
            'import_id' => 'nullable|integer',
            'subject' => 'nullable|string|max:40',
            'number' => 'nullable|integer|min:1|max:1000',
            'status' => 'nullable|in:all,errors,ok',
            'q' => 'nullable|string|max:200',
        ]);
        $editor = app(MockQuestionEditor::class);
        $items = $editor->list($tenant->id, $track, $filters);
        $errorCount = count(array_filter($items, fn ($item) => $item['errors'] !== []));

        return response()->view('mock-tests.question-editor-index', [
            'tenant' => $tenant, 'track' => $track, 'items' => $items,
            'filters' => $filters, 'errorCount' => $errorCount,
            'sources' => $editor->sources($tenant->id, $track),
            'subjects' => $track === 'neet' ? ['Physics', 'Chemistry', 'Biology']
                : ($track === 'prime' ? ['Mathematics', 'Physics', 'Chemistry', 'Biology'] : ['Physics', 'Chemistry', 'Mathematics']),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function edit(Request $request, Tenant $tenant, string $track, string $source, int $id, ?int $number)
    {
        $this->authorizeAdmin($request);
        abort_unless(in_array($source, ['mock', 'bank', 'import'], true), 404);
        $found = app(MockQuestionEditor::class)->find($tenant->id, $track, $source, $id, $number);
        $filters = array_filter($request->only(['source','mock_id','import_id','subject','status','q']),
            fn ($v) => $v !== null && $v !== '');
        $items = app(MockQuestionEditor::class)->list($tenant->id, $track,
            array_merge(['source' => $source], $filters, ['source' => $filters['source'] ?? $source]));
        $pos = null;
        foreach ($items as $i => $item) {
            if ($item['source'] === $source && (int) $item['source_id'] === $id
                && ($source === 'bank' || (int) $item['number'] === (int) $number)) { $pos = $i; break; }
        }
        $prev = $pos !== null && $pos > 0 ? $items[$pos - 1] : null;
        $next = $pos !== null && $pos < count($items) - 1 ? $items[$pos + 1] : null;

        return response()->view('mock-tests.question-editor-edit', [
            'tenant' => $tenant, 'track' => $track, 'source' => $source,
            'sourceId' => $id, 'number' => $number, 'found' => $found,
            'prev' => $prev, 'next' => $next, 'filters' => $filters,
            'invalidQuestions' => $source === 'mock'
                ? app(\App\Services\MockExamSettings::class)->invalidQuestions(
                    DB::table($track.'_mocks')->where('tenant_id', $tenant->id)->find($id) ?? (object) ['settings' => null])
                : [],
            'subjects' => $track === 'neet' ? ['Physics', 'Chemistry', 'Biology']
                : ($track === 'prime' ? ['Mathematics', 'Physics', 'Chemistry', 'Biology'] : ['Physics', 'Chemistry', 'Mathematics']),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function update(Request $request, Tenant $tenant, string $track, string $source, int $id, ?int $number)
    {
        $this->authorizeAdmin($request);
        abort_unless(in_array($source, ['mock', 'bank', 'import'], true), 404);
        $subjects = $track === 'neet' ? ['Physics', 'Chemistry', 'Biology']
            : ($track === 'prime' ? ['Mathematics', 'Physics', 'Chemistry', 'Biology'] : ['Physics', 'Chemistry', 'Mathematics']);
        $data = $request->validate([
            'subject' => ['required', Rule::in($subjects)],
            'grade' => $track === 'prime' ? 'required|integer|in:6,7,8,9,10' : 'required|integer|in:11,12',
            'chapter' => 'nullable|string|max:200',
            'portion' => 'nullable|string|max:200',
            'difficulty' => 'nullable|string|max:40',
            'kind' => ['required', Rule::in(in_array($track, ['neet', 'prime'], true) ? ['mcq'] : ['mcq', 'numerical'])],
            'question' => 'required|string|max:10000',
            'option_a' => 'nullable|string|max:2000',
            'option_b' => 'nullable|string|max:2000',
            'option_c' => 'nullable|string|max:2000',
            'option_d' => 'nullable|string|max:2000',
            'answer' => 'required|string|max:20',
            'solution' => 'required|string|max:12000',
            'editor_note' => 'nullable|string|max:500',
            'confirm_attempts' => 'nullable|boolean',
        ]);
        if ($data['kind'] === 'mcq') {
            foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $field) {
                if (trim((string) ($data[$field] ?? '')) === '') {
                    throw ValidationException::withMessages([$field => 'All options A-D are required for MCQ.']);
                }
            }
            if (!in_array(strtoupper(trim($data['answer'])), ['A', 'B', 'C', 'D'], true)) {
                throw ValidationException::withMessages(['answer' => 'MCQ answer must be A, B, C or D.']);
            }
        } elseif (!preg_match('/\A-?\d{1,9}(?:\.\d{1,6})?\z/D', trim($data['answer']))) {
            throw ValidationException::withMessages(['answer' => 'Numerical answer must be an integer.']);
        }
        $note = $data['editor_note'] ?? null;
        $confirmAttempts = !empty($data['confirm_attempts']);
        unset($data['editor_note'], $data['confirm_attempts']);
        if ($source === 'mock' && !$confirmAttempts) {
            $realAttempts = app(\App\Services\MockProofread::class)
                ->realAttempts($tenant->id, $track, $id);
            if ($realAttempts > 0) {
                return back()->withInput()->with('status',
                    "⚠ $realAttempts real student attempt(s) exist on this exam. "
                    .'Tick "Confirm: real attempts exist" below and Save rectified again. '
                    .'Saved answers stay; stored scores recalculate.');
            }
        }
        $before = app(MockQuestionEditor::class)->find($tenant->id, $track, $source, $id, $number);
        $summary = app(MockQuestionEditor::class)->save(
            $tenant->id, $track, $source, $id, $number, $data, $request->user()?->id, $note);

        // Admin Faculty Activity: who changed which question, field-level.
        $changes = \App\Services\MockProofread::fieldChanges($before['row'], $data);
        if ($changes !== []) {
            DB::table('audit_logs')->insert([
                'tenant_id' => $tenant->id, 'actor_user_id' => $request->user()?->id,
                'action' => 'mock.question.editor_change',
                'entity_type' => $track.'_'.$source, 'entity_id' => (string) $id,
                'metadata' => json_encode(['track' => $track, 'source' => $source,
                    'mock_id' => $source === 'mock' ? $id : null,
                    'question_number' => $number, 'exam_title' => $before['label'],
                    'faculty' => $request->user()?->name, 'emp_id' => self::empId($request->user(), $tenant->id), 'changes' => $changes,
                    'note' => $note, 'synced' => $summary]),
                'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]);
        }

        $message = 'Question saved and synchronized (mock: '.$summary['mock']
            .', bank: '.$summary['bank'].', import: '.$summary['import'].'). Saved answers unchanged; stored scores recalculated.';
        if ($summary['errors'] !== []) {
            $message .= ' Still flagged: '.implode(' ', $summary['errors']);
        }

        $filterQuery = array_filter($request->only(['source','mock_id','import_id','subject','status','q']),
            fn ($v) => $v !== null && $v !== '');
        $editUrl = route("tenant.$track.questions.edit", [
            'tenant' => $tenant, 'source' => $source, 'id' => $id, 'number' => $number,
        ]).($filterQuery ? '?'.http_build_query($filterQuery) : '');

        return redirect()->to($editUrl)->with('status', $message);
    }

    private function authorizeAdmin(Request $request): void
    {
        $role = $request->attributes->get('tenantMembership')->role;
        // Faculty demo may rectify questions here and nowhere else
        // (ResolveTenant already blocks all other tenant routes for demo).
        $tenant = $request->route('tenant');
        $staffFaculty = $tenant && \Illuminate\Support\Facades\Schema::hasTable('staff_members')
            && DB::table('staff_members')->where('tenant_id', $tenant->id)
                ->where('user_id', $request->user()?->id)->where('status', 'active')->exists();
        abort_unless(in_array($role, ['owner', 'org_admin'], true) || $staffFaculty
            || ($role === \App\Services\MockFacultyDemo::ROLE
                && \App\Services\MockFacultyDemo::isFacultyDemoUser($request->user())), 403);
    }
}
