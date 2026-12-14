<?php
namespace App\Http\Controllers;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Daily Schedule / Timetable builder. Admin + up to 2 selected Schedule
 * Creators edit; other linked staff view the published schedule only.
 * Structure is versioned JSON: sections -> columns + rows -> cells
 * (text, teacher staff ids, free-text teachers, colour, colspan).
 */
class StaffScheduleController
{
    public const COLORS = ['#fef3c7','#dbeafe','#dcfce7','#fce7f3','#ede9fe','#ffedd5','#e0f2fe','#f1f5f9','#ffffff'];

    public function index(Request $request, Tenant $tenant)
    {
        [$staff, $isAdmin, $canEdit] = $this->actor($request, $tenant);
        $today = Carbon::now('Asia/Kolkata')->toDateString();
        $date = $request->query('date', $today);
        if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', (string) $date)) $date = $today;
        $day = DB::table('schedule_days')->where('tenant_id',$tenant->id)
            ->where('schedule_date',$date)->first();
        if ($day && $day->status !== 'published' && !$canEdit) $day = null;
        $data = $day ? (json_decode($day->data, true) ?: self::template()) : self::template();
        $allStaff = DB::table('staff_members')->where('tenant_id',$tenant->id)
            ->where('status','active')->orderBy('emp_id')
            ->get(['id','emp_id','name','department','is_schedule_creator','user_id']);
        $names = $allStaff->pluck('name','id')->all();
        $ownClasses = ($day && $staff) ? self::ownClasses($day, $staff) : [];
        $whatsapp = $day && $day->status === 'published'
            ? 'https://wa.me/?text='.rawurlencode($this->shareText($tenant, $day, $data, $names)) : null;
        return response()->view('staff.schedule', [
            'tenant' => $tenant, 'date' => $date, 'today' => $today, 'day' => $day,
            'data' => $data, 'canEdit' => $canEdit, 'isAdmin' => $isAdmin, 'staff' => $staff,
            'allStaff' => $allStaff, 'names' => $names, 'colors' => self::COLORS,
            'ownClasses' => $ownClasses, 'whatsapp' => $whatsapp,
            'creators' => $allStaff->where('is_schedule_creator', true)->values(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $request, Tenant $tenant)
    {
        [, , $canEdit] = $this->actor($request, $tenant);
        abort_unless($canEdit, 403, 'Only admin and selected Schedule Creators can edit the schedule.');
        $input = $request->validate([
            'schedule_date' => 'required|date_format:Y-m-d',
            'title' => 'nullable|string|max:160',
            'quote' => 'nullable|string|max:255',
            'status' => ['required', Rule::in(['draft','published'])],
            'data_json' => 'required|string|max:200000',
        ]);
        $decoded = json_decode($input['data_json'], true);
        if (!is_array($decoded)) throw ValidationException::withMessages(['data_json' => 'Schedule data is invalid.']);
        $data = $this->sanitize($decoded, $tenant->id);
        $this->store($tenant->id, $input['schedule_date'], $input['title'] ?: 'Daily Schedule',
            $input['quote'] ?: null, $input['status'], $data, $request->user()->id);
        return redirect()->route('tenant.schedule.index', [$tenant, 'date' => $input['schedule_date']])
            ->with('status', 'Schedule '.($input['status'] === 'published' ? 'published' : 'saved as draft')
                .' for '.$input['schedule_date'].'.');
    }

    public function copyPrevious(Request $request, Tenant $tenant)
    {
        [, , $canEdit] = $this->actor($request, $tenant);
        abort_unless($canEdit, 403, 'Only admin and selected Schedule Creators can edit the schedule.');
        $input = $request->validate(['schedule_date' => 'required|date_format:Y-m-d',
            'replace' => 'nullable|boolean']);
        $previous = DB::table('schedule_days')->where('tenant_id',$tenant->id)
            ->where('schedule_date','<',$input['schedule_date'])
            ->orderByDesc('schedule_date')->first();
        if (!$previous) return back()->with('status', 'No previous schedule found to copy.');
        $existing = DB::table('schedule_days')->where('tenant_id',$tenant->id)
            ->where('schedule_date',$input['schedule_date'])->first();
        if ($existing && empty($input['replace'])) {
            return back()->with('status', 'A schedule already exists for '.$input['schedule_date']
                .' — tick Replace to overwrite it with '.$previous->schedule_date.'.');
        }
        $this->store($tenant->id, $input['schedule_date'], $previous->title, $previous->quote,
            'draft', json_decode($previous->data, true) ?: self::template(), $request->user()->id);
        return redirect()->route('tenant.schedule.index', [$tenant, 'date' => $input['schedule_date']])
            ->with('status', 'Copied '.$previous->schedule_date.' schedule to '.$input['schedule_date']
                .' as draft — edit and publish.');
    }

    private function store(int $tenantId, string $date, string $title, ?string $quote,
        string $status, array $data, int $userId): void
    {
        DB::transaction(function () use ($tenantId, $date, $title, $quote, $status, $data, $userId) {
            $existing = DB::table('schedule_days')->where('tenant_id',$tenantId)
                ->where('schedule_date',$date)->first();
            $version = $existing ? (int) $existing->version + 1 : 1;
            $values = ['title' => $title, 'quote' => $quote, 'status' => $status,
                'data' => json_encode($data), 'version' => $version, 'updated_by' => $userId,
                'published_by' => $status === 'published' ? $userId : ($existing->published_by ?? null),
                'published_at' => $status === 'published' ? now() : ($existing->published_at ?? null),
                'updated_at' => now()];
            if ($existing) {
                DB::table('schedule_days')->where('id',$existing->id)->update($values);
                $id = $existing->id;
            } else {
                $id = DB::table('schedule_days')->insertGetId($values + [
                    'tenant_id' => $tenantId, 'schedule_date' => $date,
                    'created_by' => $userId, 'created_at' => now()]);
            }
            DB::table('schedule_day_versions')->insert([
                'schedule_day_id' => $id, 'version' => $version, 'status' => $status,
                'data' => json_encode($data), 'saved_by' => $userId,
                'created_at' => now(), 'updated_at' => now()]);
        });
    }

    /** @return array{0:?object,1:bool,2:bool} staff, isAdmin, canEdit */
    private function actor(Request $request, Tenant $tenant): array
    {
        $role = $request->attributes->get('tenantMembership')->role;
        $isAdmin = in_array($role, ['owner','org_admin'], true);
        $staff = DB::table('staff_members')->where('tenant_id',$tenant->id)
            ->where('user_id',$request->user()->id)->where('status','active')->first();
        abort_unless($isAdmin || $staff, 403, 'Schedule is for admin and linked staff only.');
        return [$staff, $isAdmin, $isAdmin || (bool) ($staff->is_schedule_creator ?? false)];
    }

    private function sanitize(array $data, int $tenantId): array
    {
        $validStaff = DB::table('staff_members')->where('tenant_id',$tenantId)->pluck('id')
            ->map(fn ($id) => (int) $id)->flip()->all();
        $sections = [];
        foreach (array_slice(is_array($data['sections'] ?? null) ? $data['sections'] : [], 0, 12) as $si => $section) {
            if (!is_array($section)) continue;
            $columns = array_slice(array_map(fn ($c) => mb_substr(trim((string) $c), 0, 60),
                is_array($section['columns'] ?? null) ? $section['columns'] : []), 0, 16);
            if (!$columns) $columns = ['Period 1'];
            $rows = [];
            foreach (array_slice(is_array($section['rows'] ?? null) ? $section['rows'] : [], 0, 40) as $row) {
                if (!is_array($row)) continue;
                $cells = [];
                foreach (array_slice(is_array($row['cells'] ?? null) ? $row['cells'] : [], 0, 16) as $cell) {
                    if (!is_array($cell)) continue;
                    $teachers = array_values(array_filter(array_map('intval',
                        is_array($cell['teachers'] ?? null) ? $cell['teachers'] : []),
                        fn ($id) => isset($validStaff[$id])));
                    $color = in_array($cell['color'] ?? '', self::COLORS, true) ? $cell['color'] : '#ffffff';
                    $cells[] = [
                        'text' => mb_substr(trim((string) ($cell['text'] ?? '')), 0, 300),
                        'teachers' => $teachers,
                        'teacher_text' => mb_substr(trim((string) ($cell['teacher_text'] ?? '')), 0, 200),
                        'color' => $color,
                        'colspan' => max(1, min(count($columns), (int) ($cell['colspan'] ?? 1))),
                    ];
                }
                $rows[] = ['label' => mb_substr(trim((string) ($row['label'] ?? '')), 0, 80),
                    'cells' => $cells];
            }
            $sections[] = [
                'title' => mb_substr(trim((string) ($section['title'] ?? 'Section '.($si + 1))), 0, 120),
                'type' => in_array($section['type'] ?? '', ['blocks','grid'], true) ? $section['type'] : 'grid',
                'columns' => $columns, 'rows' => $rows,
            ];
        }
        if (!$sections) throw ValidationException::withMessages(['data_json' => 'Add at least one section.']);
        return ['sections' => $sections];
    }

    /** Cells belonging to a staff member (teacher id or name in free text). */
    public static function ownClasses(object $day, object $staff): array
    {
        $data = json_decode($day->data, true) ?: [];
        $own = [];
        foreach (($data['sections'] ?? []) as $section) {
            foreach (($section['rows'] ?? []) as $row) {
                foreach (($row['cells'] ?? []) as $ci => $cell) {
                    $mine = in_array((int) $staff->id, array_map('intval', $cell['teachers'] ?? []), true)
                        || ($cell['teacher_text'] ?? '') !== ''
                            && stripos($cell['teacher_text'], $staff->name) !== false;
                    if ($mine) $own[] = [
                        'section' => $section['title'] ?? '', 'row' => $row['label'] ?? '',
                        'column' => $section['columns'][$ci] ?? '', 'text' => $cell['text'] ?? '',
                    ];
                }
            }
        }
        return $own;
    }

    private function shareText(Tenant $tenant, object $day, array $data, array $names): string
    {
        $lines = ['📅 '.$day->title.' — '.Carbon::parse($day->schedule_date)->format('l, d M Y')];
        foreach (($data['sections'] ?? []) as $section) {
            $lines[] = "\n".($section['title'] ?? 'Section');
            foreach (($section['rows'] ?? []) as $row) {
                $cells = [];
                foreach (($row['cells'] ?? []) as $cell) {
                    $teachers = collect($cell['teachers'] ?? [])->map(fn ($id) => $names[$id] ?? null)
                        ->filter()->implode(', ');
                    $label = trim(($cell['text'] ?? '').($teachers ? ' ('.$teachers.')' : '')
                        .(!empty($cell['teacher_text']) ? ' ('.$cell['teacher_text'].')' : ''));
                    if ($label !== '') $cells[] = $label;
                }
                if ($cells) $lines[] = trim(($row['label'] ?? '').': '.implode(' | ', $cells));
            }
        }
        if ($day->quote) $lines[] = "\n“".$day->quote.'”';
        $lines[] = route('tenant.schedule.index', [$tenant, 'date' => $day->schedule_date]);
        return implode("\n", $lines);
    }

    /** Starter structure like the printed daily schedule; no teacher names. */
    public static function template(): array
    {
        $periods = ['8:00–8:40','8:40–9:20','9:20–10:00','10:00–10:40',
            '11:00–11:40','11:40–12:20','12:20–1:00','2:00–2:40'];
        $cell = fn ($text = '', $color = '#ffffff', $span = 1) => [
            'text' => $text, 'teachers' => [], 'teacher_text' => '', 'color' => $color, 'colspan' => $span];
        $gridRow = fn ($label) => ['label' => $label,
            'cells' => array_map(fn () => $cell(), $periods)];
        return ['sections' => [
            ['title' => 'Senior Classes Timetable', 'type' => 'blocks', 'columns' => $periods, 'rows' => [
                ['label' => 'Class 12', 'cells' => [$cell('Morning block', '#dbeafe', 4), $cell('Afternoon block', '#dcfce7', 4)]],
                ['label' => 'Class 11', 'cells' => [$cell('Morning block', '#fce7f3', 4), $cell('Afternoon block', '#fef3c7', 4)]],
            ]],
            ['title' => 'Grade 10', 'type' => 'grid', 'columns' => $periods, 'rows' => [
                $gridRow('10-A'), $gridRow('10-B'),
            ]],
            ['title' => 'Prime Classes', 'type' => 'grid', 'columns' => $periods, 'rows' => [
                $gridRow('Prime-A'), $gridRow('Prime-B'),
            ]],
            ['title' => 'Teachers Timetable', 'type' => 'grid', 'columns' => $periods, 'rows' => [
                $gridRow('Teacher 1'), $gridRow('Teacher 2'), $gridRow('Teacher 3'),
            ]],
        ]];
    }
}
