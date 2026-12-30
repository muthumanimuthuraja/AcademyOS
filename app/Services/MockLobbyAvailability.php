<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-student lobby rule (Muthu 2026-12-15): a real student sees only
 * the GT exams they can still attend. Exams they already submitted
 * (old records) are hidden from the lobby — their results stay in
 * My Results — while not-started exams show normally and in-progress
 * attempts show as Resume. Faculty/demo and tenant admins see every
 * exam, submitted included, so proofreading/preview is unaffected.
 */
class MockLobbyAvailability
{
    /**
     * Annotate each [mock, record, class] row with attempt status as a
     * 4th element ('not_started'|'in_progress'|'submitted') and, unless
     * $seeAll, drop submitted rows.
     *
     * @return array{0: array, 1: int} [visible rows, hidden submitted count]
     */
    public function filter(string $track, array $available, bool $seeAll): array
    {
        if ($available === []) {
            return [[], 0];
        }
        $mockIds = array_values(array_unique(array_map(fn ($a) => (int) $a[0]->id, $available)));
        $recordIds = array_values(array_unique(array_map(fn ($a) => (int) $a[1]->id, $available)));
        $attempts = DB::table($track.'_attempts')
            ->whereIn($track.'_mock_id', $mockIds)
            ->whereIn('student_record_id', $recordIds)
            ->get([$track.'_mock_id as mock_id', 'student_record_id', 'submitted_at'])
            ->keyBy(fn ($a) => $a->mock_id.':'.$a->student_record_id);

        $visible = [];
        $hidden = 0;
        foreach ($available as $row) {
            $attempt = $attempts->get($row[0]->id.':'.$row[1]->id);
            $status = $attempt === null ? 'not_started'
                : ($attempt->submitted_at !== null ? 'submitted' : 'in_progress');
            $row[] = $status;
            if ($status === 'submitted' && ! $seeAll && ! str_contains(strtoupper((string) ($row[0]->title ?? '')), 'GT') && ! preg_match('/FP\s*OT\s*\d+/i', (string) ($row[0]->title ?? ''))) {
                $hidden++;
                continue;
            }
            $visible[] = $row;
        }

        return [$visible, $hidden];
    }

    /** Faculty/demo (is_demo) and tenant owner/org/branch admins see all. */
    public static function seesAll($user, iterable $tenantIds): bool
    {
        if (! $user) {
            return false;
        }
        if (MockFacultyDemo::isFacultyDemoUser($user) || ! empty($user->is_platform_admin)) {
            return true;
        }
        $tenantIds = array_values(array_unique(array_map('intval', iterator_to_array(
            is_array($tenantIds) ? new \ArrayIterator($tenantIds) : $tenantIds
        ))));
        if ($tenantIds === [] || ! Schema::hasTable('tenant_memberships')) {
            return false;
        }

        return DB::table('tenant_memberships')
            ->where('user_id', $user->id)
            ->whereIn('tenant_id', $tenantIds)
            ->whereIn('role', ['owner', 'org_admin', 'branch_admin'])
            ->where('active', true)
            ->exists();
    }
}
