<?php
namespace App\Services;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Yearly (school-fixed) teacher timetable. Prime 6-10 daily classes may
 * only use periods where the teacher is FREE here.
 */
class TeacherTimetable
{
    /** key => [label, time, assignable] matching the printed schedule. */
    public const PERIODS = [
        'OHR' => ['OHR', '7:45–8:30', true],
        '1' => ['1', '8:50–9:25', true],
        '2' => ['2', '9:25–10:00', true],
        '3' => ['3', '10:10–10:45', true],
        '4' => ['4', '10:45–11:20', true],
        '5' => ['5', '11:20–11:55', true],
        '6' => ['6', '11:55–12:30', true],
        'LUNCH' => ['LUNCH', '12:30–1:00', false],
        '7' => ['7', '1:00–1:35', true],
        '8' => ['8', '1:35–2:10', true],
        '9' => ['9', '2:10–2:45', true],
        'BREAK' => ['BREAK', '2:55', false],
        'EV1' => ['2:55–3:50', '2:55–3:50', true],
        'EV2' => ['4:00–5:00', '4:00–5:00', true],
    ];
    public const WEEKDAYS = [1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday'];
    public const PRIME_CLASSES = ['6 PRIME','7 PRIME','8 PRIME','9 PRIME','10 PRIME'];

    public static function periodKeys(): array { return array_map('strval', array_keys(self::PERIODS)); }
    public static function assignableKeys(): array {
        return array_map('strval', array_keys(array_filter(self::PERIODS, fn ($p) => $p[2])));
    }
    public static function columnLabels(): array {
        return array_map(fn ($p) => $p[0].' '.$p[1], array_values(self::PERIODS));
    }
    public static function weekdayForDate(string $date): int {
        return Carbon::parse($date)->isoWeekday(); // 1 Mon .. 7 Sun
    }
    /** Map a schedule column label/index to a period key. */
    public static function periodKeyForColumn(string $label, int $index): ?string {
        $label = trim($label);
        foreach (self::PERIODS as $key => $p) {
            if ($label === (string)$key || str_starts_with($label, $p[0].' ') || $label === $p[0]
                || str_contains($label, $p[1])) return (string)$key;
        }
        $keys = self::periodKeys();
        return $keys[$index] ?? null;
    }

    /** @return array staffId => periodKey => row (only stored rows) */
    public static function forWeekday(int $tenantId, int $weekday): array {
        if (!Schema::hasTable('teacher_yearly_timetable')) return [];
        $out = [];
        foreach (DB::table('teacher_yearly_timetable')->where('tenant_id',$tenantId)
            ->where('weekday',$weekday)->get() as $row) {
            $out[(int)$row->staff_member_id][(string)$row->period_key] = $row;
        }
        return $out;
    }

    /** Busy row or null when free (no row = free). */
    public static function busyRow(int $tenantId, int $staffId, int $weekday, string $periodKey): ?object {
        if (!Schema::hasTable('teacher_yearly_timetable')) return null;
        $row = DB::table('teacher_yearly_timetable')->where('tenant_id',$tenantId)
            ->where('staff_member_id',$staffId)->where('weekday',$weekday)
            ->where('period_key',$periodKey)->first();
        return ($row && $row->status !== 'free') ? $row : null;
    }

    /** Free assignable period keys for a teacher on a weekday. */
    public static function freePeriods(int $tenantId, int $staffId, int $weekday): array {
        return array_values(array_filter(self::assignableKeys(),
            fn ($k) => !self::busyRow($tenantId, $staffId, $weekday, $k)));
    }

    public static function setCell(int $tenantId, int $staffId, int $weekday, string $periodKey,
        string $status, ?string $label, ?int $userId): void {
        DB::table('teacher_yearly_timetable')->updateOrInsert(
            ['tenant_id'=>$tenantId,'staff_member_id'=>$staffId,'weekday'=>$weekday,'period_key'=>$periodKey],
            ['status'=>$status,'label'=>$status==='free' ? null : $label,
             'updated_by'=>$userId,'updated_at'=>now(),'created_at'=>now()]);
    }

    /** Teachers section auto-filled from yearly master (read-only in daily). */
    public static function dailyTeachersSection(int $tenantId, string $date, $allStaff): array {
        $weekday = self::weekdayForDate($date);
        $map = self::forWeekday($tenantId, $weekday);
        $rows = [];
        foreach ($allStaff as $s) {
            $cells = [];
            foreach (self::periodKeys() as $key) {
                $row = $map[(int)$s->id][$key] ?? null;
                $text = !$row || $row->status === 'free' ? ''
                    : trim(($row->status === 'invigilation' ? 'INVIGILATION' : 'BUSY')
                        .($row->label ? ' '.$row->label : ''));
                $cells[] = ['text'=>$text,'teachers'=>[],'teacher_text'=>'',
                    'color'=>$row && $row->status !== 'free' ? '#fee2e2' : '#dcfce7','colspan'=>1];
            }
            // Only list teachers who have any yearly entry that weekday.
            if (isset($map[(int)$s->id])) $rows[] = ['label'=>$s->name,'cells'=>$cells];
        }
        if (!$rows) $rows[] = ['label'=>'(yearly timetable not filled yet)',
            'cells'=>array_map(fn () => ['text'=>'','teachers'=>[],'teacher_text'=>'','color'=>'#ffffff','colspan'=>1],
                self::periodKeys())];
        return ['title'=>'Teachers Timetable (yearly — read only)','type'=>'grid','readonly'=>true,
            'columns'=>self::columnLabels(),'rows'=>$rows];
    }

    /**
     * Validate Prime assignments in daily data. Returns error strings.
     * Busy in yearly master, teacher double-booked same period in any
     * section, prime class cell with >1 teacher / overlapping cells.
     */
    public static function primeConflicts(int $tenantId, string $date, array $data, array $names): array {
        $weekday = self::weekdayForDate($date);
        $errors = [];
        $teacherAt = []; // periodKey => staffId => where
        foreach (($data['sections'] ?? []) as $section) {
            // Structural: a section containing Prime class rows IS Prime,
            // even if its title was renamed to dodge the checks.
            $rowLabels = array_map(fn ($r) => strtoupper(trim((string) ($r['label'] ?? ''))),
                $section['rows'] ?? []);
            $isPrime = stripos($section['title'] ?? '', 'prime') !== false
                || array_intersect($rowLabels, self::PRIME_CLASSES) !== [];
            $isTeachers = stripos($section['title'] ?? '', 'teachers timetable') !== false;
            if ($isTeachers) continue;
            foreach (($section['rows'] ?? []) as $row) {
                $col = 0; $classAt = [];
                foreach (($row['cells'] ?? []) as $cell) {
                    $span = max(1,(int)($cell['colspan'] ?? 1));
                    $teachers = array_map('intval', $cell['teachers'] ?? []);
                    for ($i=0;$i<$span;$i++) {
                        $key = self::periodKeyForColumn($section['columns'][$col+$i] ?? '', $col+$i);
                        if (!$key) continue;
                        if ($isPrime) {
                            if (trim((string) ($cell['teacher_text'] ?? '')) !== '')
                                $errors[] = ($row['label'] ?? 'Prime').' period '
                                    .self::PERIODS[$key][0]
                                    .' has a typed teacher name — pick the teacher from the list so conflicts can be checked.';
                            if ($teachers && !self::PERIODS[$key][2])
                                $errors[] = ($row['label'] ?? 'Prime').' period '
                                    .self::PERIODS[$key][0].' is not an assignable period.';
                            if (count($teachers) > 1) $errors[] = ($row['label'] ?? 'Prime')
                                .' period '.self::PERIODS[$key][0].' already has a teacher — one teacher per prime period.';
                            if ($teachers && isset($classAt[$key])) $errors[] = ($row['label'] ?? 'Prime')
                                .' period '.self::PERIODS[$key][0].' already has a teacher assigned.';
                            if ($teachers) $classAt[$key] = true;
                            foreach ($teachers as $tid) {
                                $busy = self::busyRow($tenantId,$tid,$weekday,$key);
                                if ($busy) $errors[] = ($names[$tid] ?? 'Teacher').' is '
                                    .($busy->status === 'invigilation' ? 'on INVIGILATION' : 'BUSY')
                                    .($busy->label ? ' ('.$busy->label.')' : '')
                                    .' in period '.self::PERIODS[$key][0].' ('.self::PERIODS[$key][1].')'
                                    .' on '.(self::WEEKDAYS[$weekday] ?? 'that day')
                                    .' yearly timetable — cannot take '.($row['label'] ?? 'Prime').'. Choose a free period.';
                            }
                        }
                        foreach ($teachers as $tid) {
                            $where = ($section['title'] ?? '').' '.($row['label'] ?? '');
                            if (isset($teacherAt[$key][$tid]) && $teacherAt[$key][$tid] !== $where) {
                                $errors[] = ($names[$tid] ?? 'Teacher').' is already assigned to '
                                    .$teacherAt[$key][$tid].' in period '.self::PERIODS[$key][0]
                                    .' — double booking not allowed.';
                            }
                            $teacherAt[$key][$tid] = $where;
                        }
                    }
                    $col += $span;
                }
            }
        }
        return array_values(array_unique($errors));
    }
}
