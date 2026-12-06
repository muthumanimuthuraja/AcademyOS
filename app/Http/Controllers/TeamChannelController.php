<?php

namespace App\Http\Controllers;

use App\Models\TeamMessage;
use App\Models\Tenant;
use Illuminate\Http\Request;

class TeamChannelController
{
    public const CHANNELS = [
        'general' => ['General', 'Institution-wide notices and staff updates.'],
        'teaching' => ['Teaching', 'Class preparation, syllabus coverage and faculty coordination.'],
        'exams' => ['Exam operations', 'Exam schedules, marking handovers and moderation updates.'],
    ];

    public function index(Request $request, Tenant $tenant, string $channel = 'general')
    {
        $this->authorizeStaff($request, $channel);
        $filters = $request->validate(['q' => 'nullable|string|max:120']);
        $query = trim($filters['q'] ?? '');
        $messages = $this->messages($tenant, $channel)->whereNull('parent_id')
            ->when($query !== '', fn ($builder) => $builder->where('body', 'like', '%'.$query.'%'))
            ->with('author:id,name')->withCount('replies')->latest('id')->simplePaginate(25)->withQueryString();
        $thread = null;

        return response()->view('team.index', compact('tenant', 'channel', 'messages', 'thread'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function thread(Request $request, Tenant $tenant, string $channel, int $thread)
    {
        $this->authorizeStaff($request, $channel);
        $thread = $this->messages($tenant, $channel)->whereNull('parent_id')
            ->with('author:id,name')->findOrFail($thread);
        $messages = $thread->replies()->with('author:id,name')->latest('id')->simplePaginate(25);

        return response()->view('team.index', compact('tenant', 'channel', 'messages', 'thread'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, Tenant $tenant, string $channel)
    {
        $this->authorizeStaff($request, $channel);
        $data = $request->validate([
            'body' => 'required|string|max:4000',
            'parent_id' => 'nullable|integer|min:1',
            'request_id' => 'required|uuid',
        ]);
        $thread = isset($data['parent_id'])
            ? $this->messages($tenant, $channel)->whereNull('parent_id')->findOrFail($data['parent_id'])
            : null;
        $message = TeamMessage::firstOrCreate([
            'tenant_id' => $tenant->id, 'author_id' => $request->user()->id, 'request_id' => $data['request_id'],
        ], [
            'channel' => $channel, 'parent_id' => $thread?->id, 'body' => $data['body'],
        ]);

        return redirect()->route(
            $message->parent_id ? 'tenant.team.thread' : 'tenant.team.index',
            $message->parent_id ? [$tenant, $message->channel, $message->parent_id] : [$tenant, $message->channel],
        )->with('status', 'Message posted.');
    }

    private function authorizeStaff(Request $request, string $channel): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role, [
            'owner', 'org_admin', 'branch_admin', 'faculty', 'teacher',
        ], true), 403);
        abort_unless(isset(self::CHANNELS[$channel]), 404);
    }

    private function messages(Tenant $tenant, string $channel)
    {
        return TeamMessage::where('tenant_id', $tenant->id)->where('channel', $channel);
    }
}
