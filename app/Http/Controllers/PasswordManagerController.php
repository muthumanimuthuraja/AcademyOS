<?php
namespace App\Http\Controllers;
use App\Models\Tenant;
use App\Services\JeeWorkbook;
use App\Services\MockPdfExcelWriter;
use App\Services\PasswordManager;
use App\Services\SingleSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * ONE Password Manager page for every login (admin / faculty /
 * students, all batches, schools/institutes). Owner/org_admin only.
 * Existing passwords are hashed and can never be displayed; admin
 * resets or generates a new one (shown once), sets student password
 * = roll number, activates/deactivates, bulk actions, Excel
 * export/import. Every action audit-logged without password values.
 */
class PasswordManagerController
{
    public const COLUMNS = ['Login ID', 'Password', 'Name', 'Type', 'Batch/Class',
        'School/Institute', 'Subject', 'Emp ID', 'Status'];

    public function index(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request);
        $filters = $request->only(['type', 'batch', 'school', 'status', 'q']);
        $all = PasswordManager::accounts($tenant->id);
        return response()->view('mock-tests.password-manager', [
            'tenant' => $tenant,
            'accounts' => PasswordManager::filter($all, $filters),
            'filters' => $filters,
            'counts' => collect($all)->countBy('type')->all() + ['all' => count($all)],
            'batches' => collect($all)->flatMap(fn ($a) => $a['batches'])->unique()->sort()->values(),
            'schools' => collect($all)->pluck('school')->filter()->unique()->sort()->values(),
            'audit' => PasswordManager::recentAudit($tenant->id),
            'preview' => session('password_import_preview'),
            'generated' => session('password_manager_generated'),
        ])->header('Cache-Control', 'private, no-store');
    }

    /** Admin types a new password, or generate (shown once in flash). */
    public function reset(Request $request, Tenant $tenant, int $user)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'password' => 'nullable|string|min:6|max:72',
            'generate' => 'nullable|boolean',
        ]);
        $account = $this->target($tenant, $user);
        $this->guardOwner($request, $account);
        $password = !empty($data['generate'])
            ? PasswordManager::generatePassword()
            : ($data['password'] ?? null);
        if (!$password) {
            throw ValidationException::withMessages([
                'password' => 'Type a new password (min 6) or tick Generate.']);
        }
        PasswordManager::setPassword($tenant->id, $request->user()->id, $account,
            $password, !empty($data['generate'])
                ? 'password_manager.generate' : 'password_manager.reset');
        return back()->with('status', "Password set for {$account['login_id']} "
            ."({$account['name']}): $password — shown once only, give it to them now. "
            .'It cannot be shown again.');
    }

    /** Student password = roll number (first roll if several records). */
    public function setRoll(Request $request, Tenant $tenant, int $user)
    {
        $this->authorizeAdmin($request);
        $account = $this->target($tenant, $user);
        $this->guardOwner($request, $account);
        abort_unless($account['type'] === 'student' && $account['rolls'], 422,
            'Password = roll number is for student accounts only.');
        PasswordManager::setPassword($tenant->id, $request->user()->id, $account,
            $account['rolls'][0], 'password_manager.reset_to_roll');
        return back()->with('status', "Password for {$account['name']} set to roll number "
            ."{$account['rolls'][0]}.");
    }

    /** Force logout: account's active session dies on next request. */
    public function forceLogout(Request $request, Tenant $tenant, int $user)
    {
        $this->authorizeAdmin($request);
        $account = $this->target($tenant, $user);
        $this->guardOwner($request, $account);
        SingleSession::forceLogout($account['id']);
        PasswordManager::audit($tenant->id, $request->user()->id,
            'password_manager.force_logout', $account);
        return back()->with('status', "Force logout done for {$account['login_id']} "
            ."({$account['name']}). Their current session ends on the next click; "
            .'saved exam answers are preserved.');
    }

    public function toggleActive(Request $request, Tenant $tenant, int $user)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate(['active' => 'required|boolean']);
        $account = $this->target($tenant, $user);
        $this->guardOwner($request, $account);
        abort_if($account['id'] === $request->user()->id, 422,
            'You cannot deactivate your own login.');
        PasswordManager::setActive($tenant->id, $request->user()->id, $account,
            (bool) $data['active']);
        return back()->with('status', ($data['active'] ? 'Activated ' : 'Deactivated ')
            ."{$account['login_id']} ({$account['name']}).");
    }

    /** Bulk: reset selected students to roll / generate for selected faculty. */
    public function bulk(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'action' => ['required', Rule::in(['reset_to_roll', 'generate'])],
            'user_ids' => 'required|array|min:1|max:1000',
            'user_ids.*' => 'integer',
        ]);
        $accounts = collect(PasswordManager::accounts($tenant->id))
            ->whereIn('id', $data['user_ids'])->values();
        $done = []; $skipped = []; $generated = [];
        DB::transaction(function () use ($request, $tenant, $data, $accounts,
            &$done, &$skipped, &$generated) {
            foreach ($accounts as $account) {
                if ($data['action'] === 'reset_to_roll') {
                    if ($account['type'] !== 'student' || !$account['rolls']) {
                        $skipped[] = $account['login_id']; continue;
                    }
                    PasswordManager::setPassword($tenant->id, $request->user()->id,
                        $account, $account['rolls'][0],
                        'password_manager.bulk_reset_to_roll');
                    $done[] = $account['login_id'];
                } elseif ($account['type'] === 'admin') {
                    $skipped[] = $account['login_id'].' (admin excluded from bulk)';
                    continue;
                } else {
                    $password = PasswordManager::generatePassword();
                    PasswordManager::setPassword($tenant->id, $request->user()->id,
                        $account, $password, 'password_manager.bulk_generate');
                    $generated[] = ['login_id' => $account['login_id'],
                        'name' => $account['name'], 'password' => $password];
                    $done[] = $account['login_id'];
                }
            }
            PasswordManager::audit($tenant->id, $request->user()->id,
                'password_manager.bulk', null,
                ['bulk_action' => $data['action'], 'count' => count($done),
                 'skipped' => count($skipped)]);
        });
        $message = 'Bulk done: '.count($done).' account(s) updated'
            .($skipped ? '; skipped (no roll): '.implode(', ', $skipped) : '').'.';
        if ($generated) {
            $message .= ' Generated passwords are listed below ONCE — copy/download now.';
            $request->session()->flash('password_manager_generated', $generated);
        }
        return back()->with('status', $message);
    }

    /** Excel of current filter; Password blank = unchanged on import. */
    public function download(Request $request, Tenant $tenant, MockPdfExcelWriter $writer)
    {
        $this->authorizeAdmin($request);
        $accounts = PasswordManager::filter(PasswordManager::accounts($tenant->id),
            $request->only(['type', 'batch', 'school', 'status', 'q']));
        $rows = array_map(fn ($a) => [
            $a['login_id'], '', $a['name'], $a['type'],
            implode(', ', $a['batches']), $a['school'] ?? '',
            $a['subject'] ?? '', $a['emp_id'] ?? '',
            $a['active'] ? 'active' : 'inactive',
        ], $accounts);
        PasswordManager::audit($tenant->id, $request->user()->id,
            'password_manager.export', null, ['count' => count($rows)]);
        return response($writer->bytesFromRows(self::COLUMNS, $rows, 'Passwords'), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="password-manager.xlsx"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Import Excel/CSV (Login ID + Password) with preview + errors. */
    public function upload(Request $request, Tenant $tenant, JeeWorkbook $workbook)
    {
        $this->authorizeAdmin($request);
        $file = $request->validate(['file' => 'required|file|max:5120'])['file'];
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['csv', 'xlsx'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Upload the Password Manager Excel (.xlsx) or CSV file.']);
        }
        $csv = $extension === 'xlsx' ? $workbook->csv($file->getRealPath()) : $file->get();
        [$rows, $errors] = $this->parse($tenant, $csv);
        // Preview in session WITHOUT password values shown back in page;
        // passwords stay server-side in session until confirm.
        $request->session()->put('password_import_preview',
            ['rows' => $rows, 'errors' => $errors]);
        return back()->with('status', 'Import preview ready: '.count($rows)
            .' password(s) can be set, '.count($errors).' error(s). Review below, then confirm.');
    }

    public function confirmUpload(Request $request, Tenant $tenant)
    {
        $this->authorizeAdmin($request);
        $preview = $request->session()->pull('password_import_preview');
        if (!$preview || empty($preview['rows'])) {
            return back()->with('status', 'Nothing to apply. Upload the Excel file first.');
        }
        $accounts = collect(PasswordManager::accounts($tenant->id))->keyBy('id');
        $updated = 0;
        DB::transaction(function () use ($request, $tenant, $preview, $accounts, &$updated) {
            foreach ($preview['rows'] as $row) {
                $account = $accounts->get($row['user_id']);
                if (!$account) continue;
                if (($account['role'] ?? null) === 'owner'
                    && $request->attributes->get('tenantMembership')->role !== 'owner') continue;
                PasswordManager::setPassword($tenant->id, $request->user()->id,
                    $account, $row['password'], 'password_manager.import');
                $updated++;
            }
            PasswordManager::audit($tenant->id, $request->user()->id,
                'password_manager.import_confirm', null, ['count' => $updated]);
        });
        return back()->with('status', "Password import applied: $updated password(s) set.");
    }

    private function parse(Tenant $tenant, string $csv): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($csv)) ?: [];
        if (!$lines) return [[], ['File is empty.']];
        $header = array_map(fn ($h) => strtolower(trim((string) $h)),
            str_getcsv(array_shift($lines)));
        $loginIdx = array_search('login id', $header, true);
        if ($loginIdx === false) $loginIdx = array_search('username', $header, true);
        $passwordIdx = array_search('password', $header, true);
        if ($loginIdx === false || $passwordIdx === false) {
            return [[], ['Missing Login ID / Password columns.']];
        }
        $accounts = PasswordManager::accounts($tenant->id);
        $rows = []; $errors = []; $seen = [];
        foreach ($lines as $i => $line) {
            if (trim($line) === '') continue;
            $cells = str_getcsv($line);
            $loginId = trim((string) ($cells[$loginIdx] ?? ''));
            $password = trim((string) ($cells[$passwordIdx] ?? ''));
            $lineNo = $i + 2;
            if ($password === '') continue; // blank = keep current
            $account = PasswordManager::findByLoginId($accounts, $loginId);
            if (!$account) {
                $errors[] = "Row $lineNo: unknown login id '$loginId'.";
                continue;
            }
            if (strlen($password) < 6) {
                $errors[] = "Row $lineNo ($loginId): password must be at least 6 characters.";
                continue;
            }
            if (isset($seen[$account['id']])) {
                $errors[] = "Row $lineNo ($loginId): duplicate row for same account.";
                continue;
            }
            $seen[$account['id']] = true;
            $rows[] = ['user_id' => $account['id'], 'login_id' => $account['login_id'],
                'name' => $account['name'], 'password' => $password];
        }
        return [$rows, $errors];
    }

    /** Owner password/session/active only changeable by the owner. */
    private function guardOwner(Request $request, array $account): void
    {
        $actorRole = $request->attributes->get('tenantMembership')->role;
        abort_if(($account['role'] ?? null) === 'owner' && $actorRole !== 'owner', 403,
            'Only the owner can change the owner login.');
    }

    private function target(Tenant $tenant, int $user): array
    {
        $account = collect(PasswordManager::accounts($tenant->id))
            ->firstWhere('id', $user);
        abort_unless($account, 404);
        return $account;
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role,
            ['owner', 'org_admin'], true), 403);
    }
}
