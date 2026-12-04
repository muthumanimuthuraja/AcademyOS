<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentProfileController
{
    public function edit(Request $request)
    {
        $id = $this->student($request);
        $profile = DB::table('student_profiles')->where('user_id', $id)
            ->first(['preferred_name', 'date_of_birth', 'contact_phone', 'photo_mime']);

        return response()->view('auth.student-profile', compact('profile'))->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request)
    {
        $id = $this->student($request);
        $data = $request->validate([
            'preferred_name' => 'nullable|string|max:100',
            'date_of_birth' => 'nullable|date_format:Y-m-d|before_or_equal:today|after:1900-01-01',
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:/\A[+0-9 ()-]+\z/'],
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:512|dimensions:max_width=1600,max_height=1600',
            'remove_photo' => 'sometimes|boolean',
        ]);
        $fields = [
            'preferred_name' => $data['preferred_name'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null,
        ];
        if ($file = $request->file('photo')) {
            $fields += ['photo' => base64_encode($file->get()), 'photo_mime' => $file->getMimeType()];
        } elseif ($request->boolean('remove_photo')) {
            $fields += ['photo' => null, 'photo_mime' => null];
        }
        DB::table('student_profiles')->upsert([['user_id' => $id] + $fields], ['user_id'], array_keys($fields));

        return back()->with('status', 'Profile saved.');
    }

    public function photo(Request $request)
    {
        $id = $this->student($request);
        $profile = DB::table('student_profiles')->where('user_id', $id)->first(['photo', 'photo_mime']);
        abort_unless($profile?->photo, 404);

        return response(base64_decode($profile->photo), 200, [
            'Content-Type' => $profile->photo_mime, 'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function student(Request $request): int
    {
        $user = $request->user();
        $linked = DB::table('student_account_links as links')
            ->join('student_records as students', 'students.id', '=', 'links.student_record_id')
            ->join('academic_batches as batches', 'batches.id', '=', 'students.academic_batch_id')
            ->join('branches', 'branches.id', '=', 'batches.branch_id')
            ->join('tenants', 'tenants.id', '=', 'branches.tenant_id')
            ->whereColumn('tenants.id', 'links.tenant_id')->where('links.user_id', $user->id)
            ->where('branches.active', true)->whereIn('tenants.status', ['active', 'trial'])->exists();
        abort_unless($linked || $user->memberships()->where('active', true)->where('role', 'student')
            ->whereHas('tenant', fn ($tenant) => $tenant->whereIn('status', ['active', 'trial']))->exists(), 403);

        return (int) $user->id;
    }
}
