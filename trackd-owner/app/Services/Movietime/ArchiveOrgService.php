<?php

namespace App\Services\Movietime;

use App\Models\Movietime\MtCategory;
use App\Models\Movietime\MtTitle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class ArchiveOrgService
{
    private const SEARCH_URL = 'https://archive.org/advancedsearch.php';
    private const META_URL = 'https://archive.org/metadata';
    private const S3_URL = 'https://s3.us.archive.org';

    public function hasS3Credentials(): bool
    {
        $access = (string) (env('ARCHIVE_ORG_ACCESS_KEY') ?: setting('mt_archive_access_key', ''));
        $secret = (string) (env('ARCHIVE_ORG_SECRET_KEY') ?: setting('mt_archive_secret_key', ''));

        return $access !== '' && $secret !== '';
    }

    public function search(string $query, int $rows = 20, int $page = 1): array
    {
        $q = trim($query) !== ''
            ? "mediatype:(movies) AND ({$query})"
            : 'mediatype:(movies)';

        $response = Http::timeout(25)->get(self::SEARCH_URL, [
            'q' => $q,
            'fl[]' => 'identifier,title,description,year,downloads',
            'rows' => $rows,
            'page' => $page,
            'output' => 'json',
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Archive.org search failed: ' . $response->body());
        }

        $docs = $response->json('response.docs', []);
        return array_map(function ($doc) {
            $id = $doc['identifier'] ?? '';
            return [
                'identifier' => $id,
                'title' => $doc['title'] ?? $id,
                'description' => is_array($doc['description'] ?? null)
                    ? implode(' ', $doc['description'])
                    : ($doc['description'] ?? ''),
                'year' => $doc['year'] ?? null,
                'downloads' => $doc['downloads'] ?? 0,
                'poster_url' => $id ? "https://archive.org/services/img/{$id}" : null,
            ];
        }, $docs);
    }

    public function importToLocal(string $identifier, ?int $userId = null, ?int $categoryId = null): MtTitle
    {
        $response = Http::timeout(25)->get(self::META_URL . "/{$identifier}");
        if ($response->failed()) {
            throw new RuntimeException('Archive.org metadata lookup failed: ' . $response->body());
        }

        $meta = $response->json('metadata', []);
        $files = $response->json('files', []);

        $videoFile = collect($files)->first(function ($f) {
            $name = strtolower($f['name'] ?? '');
            return str_ends_with($name, '.mp4') || str_ends_with($name, '.mkv') || str_ends_with($name, '.webm');
        });

        if (!$videoFile) {
            throw new RuntimeException("No playable MP4/MKV/WEBM file found in Archive.org item '{$identifier}'.");
        }

        $streamUrl = "https://archive.org/download/{$identifier}/" . rawurlencode($videoFile['name']);
        $titleText = is_array($meta['title'] ?? null) ? ($meta['title'][0] ?? $identifier) : ($meta['title'] ?? $identifier);
        $desc = is_array($meta['description'] ?? null) ? implode("\n", $meta['description']) : ($meta['description'] ?? null);
        $year = isset($meta['year']) ? (int) (is_array($meta['year']) ? $meta['year'][0] : $meta['year']) : null;

        $title = MtTitle::updateOrCreate(
            ['archive_identifier' => $identifier],
            [
                'type' => 'movie',
                'source' => 'archive_org',
                'title' => $titleText,
                'synopsis' => $desc,
                'poster_url' => "https://archive.org/services/img/{$identifier}",
                'stream_url' => $streamUrl,
                'download_url' => $streamUrl,
                'quality' => 'HD',
                'release_year' => $year ?: null,
                'uploaded_by' => $userId,
                'is_active' => true,
            ]
        );

        $catIds = [];
        if ($categoryId) {
            $catIds[] = $categoryId;
        }
        $subjects = $meta['subject'] ?? [];
        if (is_string($subjects)) {
            $subjects = array_map('trim', explode(';', str_replace(',', ';', $subjects)));
        }
        if (is_array($subjects)) {
            $existingCats = MtCategory::all();
            foreach ($subjects as $subj) {
                foreach ($existingCats as $cat) {
                    if (stripos((string) $subj, $cat->name) !== false) {
                        $catIds[] = $cat->id;
                    }
                }
            }
        }
        if (!empty($catIds)) {
            $title->categories()->syncWithoutDetaching(array_unique($catIds));
        }

        return $title->load('categories');
    }

    /**
     * Upload a file to Internet Archive using the IAS3 API (md-write-adv.html).
     */
    public function uploadFile(UploadedFile $file, string $identifier, string $title, string $filename): string
    {
        $access = (string) (env('ARCHIVE_ORG_ACCESS_KEY') ?: setting('mt_archive_access_key', ''));
        $secret = (string) (env('ARCHIVE_ORG_SECRET_KEY') ?: setting('mt_archive_secret_key', ''));

        if ($access === '' || $secret === '') {
            throw new RuntimeException('Archive.org S3 access_key and secret_key are not configured.');
        }

        $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '-', strtolower($identifier));
        $url = self::S3_URL . "/{$safeId}/" . rawurlencode($filename);

        $response = Http::timeout(300)
            ->withHeaders([
                'Authorization' => "LOW {$access}:{$secret}",
                'x-archive-auto-make-bucket' => '1',
                'x-archive-meta-mediatype' => 'movies',
                'x-archive-meta-title' => $title,
            ])
            ->withBody(file_get_contents($file->getRealPath()), $file->getMimeType() ?: 'application/octet-stream')
            ->put($url);

        if ($response->failed()) {
            throw new RuntimeException('Archive.org S3 upload failed: ' . $response->body());
        }

        return "https://archive.org/download/{$safeId}/" . rawurlencode($filename);
    }
}
