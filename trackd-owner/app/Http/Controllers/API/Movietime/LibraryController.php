<?php

namespace App\Http\Controllers\API\Movietime;

use App\Http\Controllers\Controller;
use App\Models\Movietime\MtNotification;
use App\Models\Movietime\MtTitle;
use App\Models\Movietime\MtWatchHistory;
use App\Models\Movietime\MtWatchlist;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    public function watchlist(Request $request)
    {
        $items = MtWatchlist::with('title.categories')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(24);

        return response()->json(['data' => $items]);
    }

    public function addToWatchlist(Request $request, int $titleId)
    {
        MtTitle::findOrFail($titleId);
        $item = MtWatchlist::firstOrCreate([
            'user_id' => $request->user()->id,
            'title_id' => $titleId,
        ]);

        return response()->json(['message' => 'Added to watchlist', 'data' => $item], 201);
    }

    public function removeFromWatchlist(Request $request, int $titleId)
    {
        MtWatchlist::where('user_id', $request->user()->id)->where('title_id', $titleId)->delete();

        return response()->json(['message' => 'Removed from watchlist']);
    }

    public function clearWatchlist(Request $request)
    {
        MtWatchlist::where('user_id', $request->user()->id)->delete();

        return response()->json(['message' => 'Watchlist cleared']);
    }

    public function history(Request $request)
    {
        $type = $request->query('type'); // movie|series|live_tv
        $items = MtWatchHistory::with('title.categories', 'episode')
            ->where('user_id', $request->user()->id)
            ->when($type && $type !== 'all', fn ($q) => $q->whereHas('title', fn ($t) => $t->where('type', $type)))
            ->latest('last_watched_at')
            ->paginate(24);

        return response()->json(['data' => $items]);
    }

    public function updateProgress(Request $request, int $titleId)
    {
        MtTitle::findOrFail($titleId);
        $validated = $request->validate([
            'episode_id' => 'nullable|integer|exists:mt_episodes,id',
            'progress_seconds' => 'required|integer|min:0',
            'duration_seconds' => 'required|integer|min:1',
        ]);

        $percent = min(100, (int) round(($validated['progress_seconds'] / $validated['duration_seconds']) * 100));

        $history = MtWatchHistory::updateOrCreate(
            ['user_id' => $request->user()->id, 'title_id' => $titleId],
            [
                'episode_id' => $validated['episode_id'] ?? null,
                'progress_seconds' => $validated['progress_seconds'],
                'duration_seconds' => $validated['duration_seconds'],
                'progress_percent' => $percent,
                'completed' => $percent >= 95,
                'last_watched_at' => now(),
            ]
        );

        return response()->json(['data' => $history]);
    }

    public function deleteHistoryItem(Request $request, int $titleId)
    {
        MtWatchHistory::where('user_id', $request->user()->id)->where('title_id', $titleId)->delete();

        return response()->json(['message' => 'Removed from watch history']);
    }

    public function clearHistory(Request $request)
    {
        MtWatchHistory::where('user_id', $request->user()->id)->delete();

        return response()->json(['message' => 'Watch history cleared']);
    }

    public function notifications(Request $request)
    {
        $userId = $request->user()->id;
        $category = $request->query('category', 'all'); // all|updates|new_releases|others

        $notifications = MtNotification::where(function ($q) use ($userId) {
            $q->whereNull('user_id')->orWhere('user_id', $userId);
        })
            ->when($category !== 'all', fn ($q) => $q->where('category', $category))
            ->latest('id')
            ->paginate(25);

        return response()->json(['data' => $notifications]);
    }

    public function markNotificationRead(int $id)
    {
        $n = MtNotification::findOrFail($id);
        $n->update(['is_read' => true]);

        return response()->json(['data' => $n]);
    }

    public function clearNotifications(Request $request)
    {
        MtNotification::where('user_id', $request->user()->id)->delete();

        return response()->json(['message' => 'Notifications cleared']);
    }
}
