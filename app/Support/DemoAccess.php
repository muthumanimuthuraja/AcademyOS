<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class DemoAccess
{
    public function canOpen(User $user): bool
    {
        if (!config('academy.demo_enabled')) return false;

        $hasAdminWorkspace = $user->memberships()
            ->where('active', true)
            ->whereIn('role', ['owner', 'org_admin'])
            ->whereHas('tenant', fn ($query) => $query->whereIn('status', ['trial', 'active']))
            ->exists();

        if ($hasAdminWorkspace) {
            return true;
        }

        $hasInstitutionAssignment = $user->memberships()->where('active', true)->exists();
        $hasStudentRecord = DB::table('student_account_links')->where('user_id', $user->id)->exists();

        return !$hasInstitutionAssignment && !$hasStudentRecord;
    }
}
