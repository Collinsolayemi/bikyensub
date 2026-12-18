<?php

namespace App\Services\Movietime;

use App\Models\Movietime\MtCategory;
use App\Models\Movietime\MtTitle;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class TmdbService
{
    private const BASE_URL = 'https://api.themoviedb.org/3';
    private const IMAGE_BASE = 'https://image.tmdb.org/t/p/w780';

    public function getApiKey(): string
    {
        $key = (string) (env('TMDB_API_KEY') ?: setting('mt_tmdb_api_key', ''));
        if (empty($key)) {
            throw new RuntimeException('TMDB_API_KEY is not configured on the backend.');
        }

        return $key;
    }

    public function search(string $query, string $type = 'multi', int $page = 1): array
    {
        $apiKey = $this->getApiKey();
        $endpoint = in_array($type, ['movie', 'tv'], true) ? "/search/{$type}" : '/search/multi';

        $response = Http::timeout(20)->get(self::BASE_URL . $endpoint, [
            'api_key' => $apiKey,
            'query' => $query,
            'page' => $page,
        ]);

        if ($response->failed()) {
            throw new RuntimeException('TMDB search failed: ' . $response->body());
        }

        return $response->json();
    }

    public function getTrending(string $mediaType = 'all', string $timeWindow = 'week'): array
    {
        $apiKey = $this->getApiKey();
        $response = Http::timeout(20)->get(self::BASE_URL . "/trending/{$mediaType}/{$timeWindow}", [
            'api_key' => $apiKey,
        ]);

        if ($response->failed()) {
            throw new RuntimeException('TMDB trending failed: ' . $response->body());
        }

        return $response->json();
    }

    public function getDetails(string $mediaType, int $tmdbId): array
    {
        $apiKey = $this->getApiKey();
        $endpoint = $mediaType === 'series' || $mediaType === 'tv' ? "/tv/{$tmdbId}" : "/movie/{$tmdbId}";

        $response = Http::timeout(20)->get(self::BASE_URL . $endpoint, [
            'api_key' => $apiKey,
            'append_to_response' => 'videos,credits',
        ]);

        if ($response->failed()) {
            throw new RuntimeException('TMDB details failed: ' . $response->body());
        }

        return $response->json();
    }

    public function importToLocal(string $mediaType, int $tmdbId, ?int $userId = null): MtTitle
    {
        $data = $this->getDetails($mediaType, $tmdbId);
        $isSeries = in_array($mediaType, ['series', 'tv'], true);

        $trailerKey = collect($data['videos']['results'] ?? [])
            ->first(fn ($v) => ($v['site'] ?? '') === 'YouTube' && ($v['type'] ?? '') === 'Trailer')['key'] ?? null;

        $castCrew = collect($data['credits']['cast'] ?? [])->take(12)->map(fn ($c) => [
            'name' => $c['name'] ?? '',
            'character' => $c['character'] ?? '',
            'avatar_url' => !empty($c['profile_path']) ? self::IMAGE_BASE . $c['profile_path'] : null,
        ])->values()->all();

        $releaseDate = $isSeries ? ($data['first_air_date'] ?? null) : ($data['release_date'] ?? null);

        $title = MtTitle::updateOrCreate(
            ['tmdb_id' => $tmdbId],
            [
                'type' => $isSeries ? 'series' : 'movie',
                'source' => 'tmdb',
                'title' => $isSeries ? ($data['name'] ?? 'Untitled') : ($data['title'] ?? 'Untitled'),
                'tagline' => $data['tagline'] ?? null,
                'synopsis' => $data['overview'] ?? null,
                'poster_url' => !empty($data['poster_path']) ? self::IMAGE_BASE . $data['poster_path'] : null,
                'backdrop_url' => !empty($data['backdrop_path']) ? self::IMAGE_BASE . $data['backdrop_path'] : null,
                'trailer_url' => $trailerKey ? "https://www.youtube.com/watch?v={$trailerKey}" : null,
                'quality' => 'HD',
                'imdb_rating' => isset($data['vote_average']) ? round((float) $data['vote_average'], 1) : null,
                'release_year' => $releaseDate ? (int) substr($releaseDate, 0, 4) : null,
                'duration_min' => $data['runtime'] ?? ($data['episode_run_time'][0] ?? null),
                'cast_crew' => $castCrew,
                'uploaded_by' => $userId,
                'is_active' => true,
            ]
        );

        $categoryIds = [];
        foreach ($data['genres'] ?? [] as $genre) {
            $name = $genre['name'] ?? null;
            if ($name) {
                $cat = MtCategory::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name, 'is_active' => true]
                );
                $categoryIds[] = $cat->id;
            }
        }
        if (!empty($categoryIds)) {
            $title->categories()->syncWithoutDetaching($categoryIds);
        }

        return $title->load('categories');
    }
}
