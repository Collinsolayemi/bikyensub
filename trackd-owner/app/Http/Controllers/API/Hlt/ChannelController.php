<?php

namespace App\Http\Controllers\API\Hlt;

use App\Http\Controllers\Controller;
use App\Models\Hlt\HltChannel;
use App\Models\Hlt\HltChannelMember;
use App\Models\Hlt\HltChannelPost;
use Illuminate\Http\Request;

class ChannelController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $tab = $request->query('tab', 'discover'); // discover|my_channels
        $category = $request->query('category');
        $search = $request->query('search');

        $channels = HltChannel::query()
            ->when($tab === 'my_channels', fn ($q) => $q->whereHas('members', fn ($m) => $m->where('user_id', $userId)))
            ->when($tab === 'discover', fn ($q) => $q->where('type', 'public'))
            ->when($category && $category !== 'All', fn ($q) => $q->where('category', $category))
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderByDesc('is_featured')
            ->orderByDesc('follower_count')
            ->paginate(20);

        return response()->json(['tab' => $tab, 'data' => $channels]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'photo_url' => 'nullable|string|max:1000',
            'type' => 'sometimes|in:public,private',
            'category' => 'sometimes|string|max:60',
            'who_can_post' => 'sometimes|in:admins,everyone',
            'who_can_comment' => 'sometimes|in:everyone,followers,none',
            'admin_ids' => 'nullable|array',
            'admin_ids.*' => 'integer|exists:users,id',
        ]);

        $userId = $request->user()->id;

        $channel = HltChannel::create([
            'owner_id' => $userId,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'photo_url' => $validated['photo_url'] ?? null,
            'type' => $validated['type'] ?? 'public',
            'category' => $validated['category'] ?? 'Community',
            'who_can_post' => $validated['who_can_post'] ?? 'admins',
            'who_can_comment' => $validated['who_can_comment'] ?? 'everyone',
            'follower_count' => 1,
        ]);

        HltChannelMember::create([
            'channel_id' => $channel->id,
            'user_id' => $userId,
            'role' => 'admin',
        ]);

        foreach (array_unique($validated['admin_ids'] ?? []) as $adminId) {
            if ((int) $adminId !== $userId) {
                HltChannelMember::create([
                    'channel_id' => $channel->id,
                    'user_id' => $adminId,
                    'role' => 'admin',
                ]);
                $channel->increment('follower_count');
            }
        }

        return response()->json(['data' => $channel->load('members.user:id,name')], 201);
    }

    public function show(Request $request, int $channelId)
    {
        $channel = HltChannel::with('owner:id,name', 'members.user:id,name')->findOrFail($channelId);
        $isFollowing = HltChannelMember::where('channel_id', $channelId)
            ->where('user_id', $request->user()->id)
            ->exists();

        return response()->json([
            'data' => $channel,
            'is_following' => $isFollowing,
        ]);
    }

    public function update(Request $request, int $channelId)
    {
        $channel = HltChannel::where('owner_id', $request->user()->id)->findOrFail($channelId);
        $validated = $request->validate([
            'name' => 'sometimes|string|max:100',
            'description' => 'nullable|string|max:500',
            'photo_url' => 'nullable|string|max:1000',
            'type' => 'sometimes|in:public,private',
            'category' => 'sometimes|string|max:60',
            'who_can_post' => 'sometimes|in:admins,everyone',
            'who_can_comment' => 'sometimes|in:everyone,followers,none',
        ]);

        $channel->update($validated);

        return response()->json(['data' => $channel]);
    }

    public function follow(Request $request, int $channelId)
    {
        $channel = HltChannel::findOrFail($channelId);
        $member = HltChannelMember::firstOrCreate(
            ['channel_id' => $channelId, 'user_id' => $request->user()->id],
            ['role' => 'follower']
        );

        if ($member->wasRecentlyCreated) {
            $channel->increment('follower_count');
        }

        return response()->json(['message' => 'Following channel', 'follower_count' => $channel->fresh()->follower_count]);
    }

    public function unfollow(Request $request, int $channelId)
    {
        $channel = HltChannel::findOrFail($channelId);
        $deleted = HltChannelMember::where('channel_id', $channelId)
            ->where('user_id', $request->user()->id)
            ->where('role', '!=', 'admin')
            ->delete();

        if ($deleted > 0 && $channel->follower_count > 0) {
            $channel->decrement('follower_count');
        }

        return response()->json(['message' => 'Unfollowed channel', 'follower_count' => $channel->fresh()->follower_count]);
    }

    public function posts(int $channelId)
    {
        HltChannel::findOrFail($channelId);
        $posts = HltChannelPost::with('author:id,name')
            ->where('channel_id', $channelId)
            ->latest('id')
            ->paginate(25);

        return response()->json(['data' => $posts]);
    }

    public function createPost(Request $request, int $channelId)
    {
        $channel = HltChannel::findOrFail($channelId);
        $userId = $request->user()->id;

        if ($channel->who_can_post === 'admins') {
            $isAdmin = HltChannelMember::where('channel_id', $channelId)
                ->where('user_id', $userId)
                ->where('role', 'admin')
                ->exists();
            if (!$isAdmin) {
                return response()->json(['message' => 'Only channel admins can post'], 403);
            }
        }

        $validated = $request->validate([
            'body' => 'required_without:media_url|nullable|string|max:5000',
            'media_url' => 'nullable|string|max:1000',
            'media_type' => 'nullable|string|max:30',
        ]);

        $post = HltChannelPost::create([
            'channel_id' => $channelId,
            'author_id' => $userId,
            'body' => $validated['body'] ?? null,
            'media_url' => $validated['media_url'] ?? null,
            'media_type' => $validated['media_type'] ?? null,
        ]);

        return response()->json(['data' => $post->load('author:id,name')], 201);
    }
}
