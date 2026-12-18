<?php

namespace App\Http\Controllers\API\Movietime;

use App\Http\Controllers\Controller;
use App\Models\Movietime\MtEpisode;
use App\Models\Movietime\MtNotification;
use App\Models\Movietime\MtTitle;
use App\Services\Movietime\ArchiveOrgService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    public function uploadTitle(Request $request, ArchiveOrgService $archive)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'sometimes|in:movie,series,live_tv,kids',
            'tagline' => 'nullable|string|max:255',
            'synopsis' => 'nullable|string|max:5000',
            'quality' => 'sometimes|string|max:20',
            'age_rating' => 'sometimes|string|max:20',
            'imdb_rating' => 'nullable|numeric|min:0|max:10',
            'release_year' => 'nullable|integer|min:1900|max:2100',
            'duration_min' => 'nullable|integer|min:1',
            'is_trending' => 'sometimes|boolean',
            'is_nollywood' => 'sometimes|boolean',
            'is_featured_hero' => 'sometimes|boolean',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'integer|exists:mt_categories,id',
            'poster_url' => 'nullable|string|max:1000',
            'backdrop_url' => 'nullable|string|max:1000',
            'trailer_url' => 'nullable|string|max:1000',
            'stream_url' => 'nullable|string|max:1000',
            'download_url' => 'nullable|string|max:1000',
            'poster_file' => 'nullable|image|max:10240',
            'backdrop_file' => 'nullable|image|max:10240',
            'video_file' => 'nullable|file|mimetypes:video/mp4,video/quicktime,video/x-matroska,video/webm|max:512000',
        ]);

        $useArchive = $archive->hasS3Credentials() && ($request->input('storage_driver', 'archive_org') === 'archive_org');
        $archiveId = 'movietime-' . Str::slug($validated['title']) . '-' . time();

        $posterUrl = $validated['poster_url'] ?? null;
        if ($request->hasFile('poster_file')) {
            if ($useArchive) {
                $posterUrl = $archive->uploadFile($request->file('poster_file'), $archiveId, $validated['title'], 'poster_' . $request->file('poster_file')->getClientOriginalName());
            } else {
                $path = $request->file('poster_file')->store('movietime/posters', 'public');
                $posterUrl = url('storage/' . $path);
            }
        }

        $backdropUrl = $validated['backdrop_url'] ?? null;
        if ($request->hasFile('backdrop_file')) {
            $path = $request->file('backdrop_file')->store('movietime/backdrops', 'public');
            $backdropUrl = url('storage/' . $path);
        }

        $streamUrl = $validated['stream_url'] ?? null;
        if ($request->hasFile('video_file')) {
            if ($useArchive) {
                $streamUrl = $archive->uploadFile($request->file('video_file'), $archiveId, $validated['title'], $request->file('video_file')->getClientOriginalName());
            } else {
                $path = $request->file('video_file')->store('movietime/videos', 'public');
                $streamUrl = url('storage/' . $path);
            }
        }

        $title = MtTitle::create([
            'type' => $validated['type'] ?? 'movie',
            'source' => 'manual',
            'title' => $validated['title'],
            'tagline' => $validated['tagline'] ?? null,
            'synopsis' => $validated['synopsis'] ?? null,
            'poster_url' => $posterUrl,
            'backdrop_url' => $backdropUrl,
            'trailer_url' => $validated['trailer_url'] ?? null,
            'stream_url' => $streamUrl,
            'download_url' => $validated['download_url'] ?? $streamUrl,
            'quality' => $validated['quality'] ?? 'HD',
            'age_rating' => $validated['age_rating'] ?? '16+',
            'imdb_rating' => $validated['imdb_rating'] ?? null,
            'release_year' => $validated['release_year'] ?? (int) date('Y'),
            'duration_min' => $validated['duration_min'] ?? null,
            'is_trending' => $validated['is_trending'] ?? false,
            'is_nollywood' => $validated['is_nollywood'] ?? false,
            'is_featured_hero' => $validated['is_featured_hero'] ?? false,
            'uploaded_by' => $request->user()->id,
            'is_active' => true,
        ]);

        if (!empty($validated['category_ids'])) {
            $title->categories()->sync($validated['category_ids']);
        }

        MtNotification::create([
            'category' => 'new_releases',
            'badge_label' => 'New Release',
            'title' => $title->title,
            'body' => 'Now streaming on MovieTime',
            'thumbnail_url' => $title->poster_url,
            'target_title_id' => $title->id,
        ]);

        return response()->json(['message' => 'Movie uploaded successfully', 'data' => $title->load('categories')], 201);
    }

    public function uploadEpisode(Request $request, int $titleId)
    {
        $series = MtTitle::findOrFail($titleId);

        $validated = $request->validate([
            'season_number' => 'required|integer|min:1',
            'episode_number' => 'required|integer|min:1',
            'name' => 'required|string|max:255',
            'synopsis' => 'nullable|string|max:3000',
            'duration_min' => 'nullable|integer|min:1',
            'thumbnail_url' => 'nullable|string|max:1000',
            'stream_url' => 'nullable|string|max:1000',
            'download_url' => 'nullable|string|max:1000',
            'video_file' => 'nullable|file|mimetypes:video/mp4,video/quicktime,video/x-matroska,video/webm|max:512000',
        ]);

        $streamUrl = $validated['stream_url'] ?? null;
        if ($request->hasFile('video_file')) {
            $path = $request->file('video_file')->store('movietime/episodes', 'public');
            $streamUrl = url('storage/' . $path);
        }

        $episode = MtEpisode::create([
            'title_id' => $series->id,
            'season_number' => $validated['season_number'],
            'episode_number' => $validated['episode_number'],
            'name' => $validated['name'],
            'synopsis' => $validated['synopsis'] ?? null,
            'thumbnail_url' => $validated['thumbnail_url'] ?? null,
            'duration_min' => $validated['duration_min'] ?? null,
            'stream_url' => $streamUrl,
            'download_url' => $validated['download_url'] ?? $streamUrl,
        ]);

        return response()->json(['message' => 'Episode uploaded', 'data' => $episode], 201);
    }

    public function updateTitle(Request $request, int $id)
    {
        $title = MtTitle::findOrFail($id);
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'synopsis' => 'nullable|string|max:5000',
            'stream_url' => 'nullable|string|max:1000',
            'trailer_url' => 'nullable|string|max:1000',
            'is_trending' => 'sometimes|boolean',
            'is_nollywood' => 'sometimes|boolean',
            'is_featured_hero' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ]);

        $title->update($validated);

        return response()->json(['data' => $title]);
    }

    public function deleteTitle(int $id)
    {
        MtTitle::findOrFail($id)->delete();

        return response()->json(['message' => 'Title deleted']);
    }
}
