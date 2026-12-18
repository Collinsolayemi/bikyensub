<?php

namespace App\Http\Controllers\API\Movietime;

use App\Http\Controllers\Controller;
use App\Models\Movietime\MtCategory;
use App\Models\Movietime\MtEpisode;
use App\Models\Movietime\MtNotification;
use App\Models\Movietime\MtTitle;
use App\Models\Movietime\MtWatchHistory;
use App\Models\Movietime\MtWatchlist;
use App\Services\Movietime\ArchiveOrgService;
use App\Services\Movietime\TmdbService;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function home(Request $request)
    {
        $userId = $request->user()->id;

        $hero = MtTitle::with('categories')->where('is_active', true)->where('is_featured_hero', true)->latest('id')->take(4)->get();
        if ($hero->isEmpty()) {
            $hero = MtTitle::with('categories')->where('is_active', true)->latest('id')->take(4)->get();
        }

        $trending = MtTitle::with('categories')->where('is_active', true)->where('is_trending', true)->latest('id')->take(12)->get();
        $nollywood = MtTitle::with('categories')->where('is_active', true)->where('is_nollywood', true)->latest('id')->take(12)->get();
        $newReleases = MtTitle::with('categories')->where('is_active', true)->latest('id')->take(12)->get();
        $categories = MtCategory::where('is_active', true)->orderBy('name')->get();

        $continueWatching = MtWatchHistory::with('title', 'episode')
            ->where('user_id', $userId)
            ->where('completed', false)
            ->latest('last_watched_at')
            ->take(10)
            ->get();

        $unreadNotifications = MtNotification::where(function ($q) use ($userId) {
            $q->whereNull('user_id')->orWhere('user_id', $userId);
        })->where('is_read', false)->count();

        return response()->json([
            'data' => [
                'hero' => $hero,
                'trending' => $trending,
                'categories' => $categories,
                'nollywood_picks' => $nollywood,
                'new_releases' => $newReleases,
                'continue_watching' => $continueWatching,
                'unread_notifications' => $unreadNotifications,
            ],
        ]);
    }

    public function categories()
    {
        return response()->json([
            'data' => MtCategory::where('is_active', true)->withCount('titles')->orderBy('name')->get(),
        ]);
    }

    public function titles(Request $request)
    {
        $type = $request->query('type'); // movie|series|live_tv|kids
        $category = $request->query('category');
        $trending = $request->boolean('trending');
        $nollywood = $request->boolean('nollywood');

        $titles = MtTitle::with('categories')
            ->where('is_active', true)
            ->when($type && $type !== 'all', fn ($q) => $q->where('type', $type))
            ->when($category, fn ($q) => $q->whereHas('categories', fn ($c) => $c->where('slug', $category)->orWhere('name', $category)))
            ->when($trending, fn ($q) => $q->where('is_trending', true))
            ->when($nollywood, fn ($q) => $q->where('is_nollywood', true))
            ->latest('id')
            ->paginate(24);

        return response()->json(['data' => $titles]);
    }

    public function search(Request $request)
    {
        $q = $request->query('q', '');
        $type = $request->query('type', 'all');
        $category = $request->query('category');

        $results = MtTitle::with('categories')
            ->where('is_active', true)
            ->when($type && $type !== 'all', fn ($query) => $query->where('type', $type))
            ->when($category, fn ($query) => $query->whereHas('categories', fn ($c) => $c->where('slug', $category)))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('title', 'like', "%{$q}%")
                        ->orWhere('synopsis', 'like', "%{$q}%")
                        ->orWhere('tagline', 'like', "%{$q}%");
                });
            })
            ->latest('id')
            ->paginate(24);

        return response()->json([
            'trending_searches' => ['Action', 'Drama', 'Comedy', 'Nollywood'],
            'data' => $results,
        ]);
    }

    public function show(Request $request, int $id)
    {
        $title = MtTitle::with(['categories', 'episodes'])->findOrFail($id);
        $userId = $request->user()->id;

        $inWatchlist = MtWatchlist::where('user_id', $userId)->where('title_id', $id)->exists();
        $history = MtWatchHistory::where('user_id', $userId)->where('title_id', $id)->first();

        $similar = MtTitle::where('is_active', true)
            ->where('id', '!=', $id)
            ->where('type', $title->type)
            ->latest('id')
            ->take(8)
            ->get();

        return response()->json([
            'data' => $title,
            'in_watchlist' => $inWatchlist,
            'watch_progress' => $history,
            'seasons' => $title->episodes->pluck('season_number')->unique()->values(),
            'similar' => $similar,
        ]);
    }

    public function seasonEpisodes(int $id, int $season)
    {
        MtTitle::findOrFail($id);
        $episodes = MtEpisode::where('title_id', $id)
            ->where('season_number', $season)
            ->orderBy('episode_number')
            ->get();

        return response()->json(['season' => $season, 'data' => $episodes]);
    }

    public function tmdbSearch(Request $request, TmdbService $tmdb)
    {
        $validated = $request->validate([
            'q' => 'required|string|max:120',
            'type' => 'sometimes|in:multi,movie,tv',
            'page' => 'sometimes|integer|min:1',
        ]);

        try {
            $res = $tmdb->search($validated['q'], $validated['type'] ?? 'multi', $validated['page'] ?? 1);
            return response()->json(['data' => $res]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }
    }

    public function tmdbImport(Request $request, TmdbService $tmdb)
    {
        $validated = $request->validate([
            'tmdb_id' => 'required|integer',
            'type' => 'required|in:movie,series,tv',
        ]);

        try {
            $title = $tmdb->importToLocal($validated['type'], $validated['tmdb_id'], $request->user()->id);
            return response()->json(['message' => 'Imported from TMDB', 'data' => $title], 201);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }
    }

    public function archiveSearch(Request $request, ArchiveOrgService $archive)
    {
        $validated = $request->validate([
            'q' => 'required|string|max:120',
            'rows' => 'sometimes|integer|min:1|max:50',
            'page' => 'sometimes|integer|min:1',
        ]);

        try {
            $results = $archive->search(
                $validated['q'],
                $validated['rows'] ?? 20,
                $validated['page'] ?? 1
            );

            return response()->json(['data' => $results]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }
    }

    public function archiveImport(Request $request, ArchiveOrgService $archive)
    {
        $validated = $request->validate([
            'identifier' => 'required|string|max:200',
        ]);

        try {
            $title = $archive->importToLocal($validated['identifier'], $request->user()->id);
            return response()->json(['message' => 'Imported from Archive.org', 'data' => $title], 201);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }
    }
}
