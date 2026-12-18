<?php

namespace App\Http\Controllers\API\Hlt;

use App\Http\Controllers\Controller;
use App\Models\Hlt\HltConversation;
use App\Models\Hlt\HltConversationParticipant;
use App\Models\Hlt\HltMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GroupController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $filter = $request->query('filter', 'all'); // all|my_groups|discover|business
        $search = $request->query('search');

        $groups = HltConversation::withCount('participants')
            ->where('type', 'group')
            ->when($filter === 'my_groups', fn ($q) => $q->whereHas('participants', fn ($p) => $p->where('user_id', $userId)))
            ->when($filter === 'discover', fn ($q) => $q->where('privacy', 'public'))
            ->when($filter === 'business', fn ($q) => $q->whereNotNull('vendor_id'))
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->latest('updated_at')
            ->paginate(20);

        return response()->json(['filter' => $filter, 'data' => $groups]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'photo_url' => 'nullable|string|max:1000',
            'privacy' => 'sometimes|in:members_only,public',
            'member_ids' => 'required|array|min:1|max:255',
            'member_ids.*' => 'integer|exists:users,id',
        ]);

        $userId = $request->user()->id;

        $group = HltConversation::create([
            'type' => 'group',
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'photo_url' => $validated['photo_url'] ?? null,
            'invite_code' => strtoupper(Str::random(10)),
            'privacy' => $validated['privacy'] ?? 'members_only',
            'created_by' => $userId,
        ]);

        HltConversationParticipant::create([
            'conversation_id' => $group->id,
            'user_id' => $userId,
            'role' => 'admin',
        ]);

        foreach (array_unique($validated['member_ids']) as $memberId) {
            if ((int) $memberId !== $userId) {
                HltConversationParticipant::create([
                    'conversation_id' => $group->id,
                    'user_id' => $memberId,
                    'role' => 'member',
                ]);
            }
        }

        return response()->json([
            'data' => $group->load('participants.user:id,name,phone'),
        ], 201);
    }

    public function show(Request $request, int $groupId)
    {
        $group = HltConversation::with('participants.user:id,name,phone')
            ->where('type', 'group')
            ->findOrFail($groupId);

        $mediaCount = HltMessage::where('conversation_id', $groupId)
            ->whereIn('type', ['image', 'video', 'audio'])
            ->count();
        $docsCount = HltMessage::where('conversation_id', $groupId)
            ->where('type', 'document')
            ->count();

        return response()->json([
            'data' => $group,
            'counts' => [
                'members' => $group->participants->count(),
                'media' => $mediaCount,
                'documents' => $docsCount,
            ],
        ]);
    }

    public function update(Request $request, int $groupId)
    {
        $userId = $request->user()->id;
        $participant = HltConversationParticipant::where('conversation_id', $groupId)
            ->where('user_id', $userId)
            ->firstOrFail();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:120',
            'description' => 'nullable|string|max:500',
            'photo_url' => 'nullable|string|max:1000',
            'privacy' => 'sometimes|in:members_only,public',
            'mute_notifications' => 'sometimes|boolean',
        ]);

        if (array_key_exists('mute_notifications', $validated)) {
            $participant->update(['is_muted' => $validated['mute_notifications']]);
            unset($validated['mute_notifications']);
        }

        $group = HltConversation::where('type', 'group')->findOrFail($groupId);
        if (!empty($validated) && $participant->role === 'admin') {
            $group->update($validated);
        }

        return response()->json(['data' => $group->fresh('participants.user:id,name,phone')]);
    }

    public function addMembers(Request $request, int $groupId)
    {
        $group = HltConversation::where('type', 'group')->findOrFail($groupId);
        $validated = $request->validate([
            'member_ids' => 'required|array|min:1',
            'member_ids.*' => 'integer|exists:users,id',
        ]);

        $currentCount = $group->participants()->count();
        $newIds = array_unique($validated['member_ids']);
        if ($currentCount + count($newIds) > 256) {
            return response()->json(['message' => 'Group member limit is 256'], 422);
        }

        foreach ($newIds as $memberId) {
            HltConversationParticipant::firstOrCreate(
                ['conversation_id' => $groupId, 'user_id' => $memberId],
                ['role' => 'member']
            );
        }

        return response()->json(['message' => 'Members added', 'total_members' => $group->participants()->count()]);
    }

    public function removeMember(Request $request, int $groupId, int $userId)
    {
        HltConversationParticipant::where('conversation_id', $groupId)
            ->where('user_id', $userId)
            ->delete();

        return response()->json(['message' => 'Member removed']);
    }

    public function joinByCode(Request $request)
    {
        $validated = $request->validate(['invite_code' => 'required|string']);

        $group = HltConversation::where('type', 'group')
            ->where('invite_code', $validated['invite_code'])
            ->firstOrFail();

        if ($group->participants()->count() >= 256) {
            return response()->json(['message' => 'Group is full (256 members max)'], 422);
        }

        HltConversationParticipant::firstOrCreate(
            ['conversation_id' => $group->id, 'user_id' => $request->user()->id],
            ['role' => 'member']
        );

        return response()->json(['message' => 'Joined group', 'data' => $group]);
    }
}
