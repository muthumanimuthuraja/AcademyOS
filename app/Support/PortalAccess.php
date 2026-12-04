<?php

namespace App\Support;

use App\Models\TenantMembership;

class PortalAccess
{
    public const LABELS = [
        'school' => 'School',
        'institute' => 'Institute',
        'admin' => 'Administrator',
        'faculty' => 'Faculty',
        'student' => 'Student',
    ];

    public static function matches(string $portal, TenantMembership $membership): bool
    {
        return match ($portal) {
            'school' => $membership->tenant->type === 'school'
                && in_array($membership->role, ['owner', 'org_admin', 'branch_admin'], true),
            'institute' => in_array($membership->tenant->type, ['academy', 'institute', 'chain'], true)
                && in_array($membership->role, ['owner', 'org_admin', 'branch_admin'], true),
            'admin' => in_array($membership->role, ['owner', 'org_admin', 'branch_admin'], true),
            'faculty' => in_array($membership->role, ['faculty', 'teacher'], true),
            'student' => $membership->role === 'student',
            default => false,
        };
    }

    public static function roleLabel(string $role): string
    {
        return match ($role) {
            'owner' => 'Owner',
            'org_admin' => 'Institution administrator',
            'branch_admin' => 'Branch administrator',
            'faculty', 'teacher' => 'Faculty',
            'student' => 'Student',
            default => 'Member',
        };
    }
}
