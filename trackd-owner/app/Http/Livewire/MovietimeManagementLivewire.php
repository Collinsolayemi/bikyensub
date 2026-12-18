<?php

namespace App\Http\Livewire;

use App\Models\Movietime\MtCategory;
use App\Models\Movietime\MtNotification;
use App\Models\Movietime\MtTitle;
use App\Services\Movietime\ArchiveOrgService;
use App\Services\Movietime\TmdbService;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class MovietimeManagementLivewire extends Component
{
    use WithPagination, WithFileUploads;

    public string $activeTab = 'catalog';
    public string $tmdbApiKey = '';
    public string $archiveAccessKey = '';
    public string $archiveSecretKey = '';
    public string $tmdbQuery = '';
    public array $tmdbResults = [];
    public string $archiveQuery = '';
    public array $archiveResults = [];
    public ?int $archiveCategoryId = null;

    // Manual upload form fields
    public string $title = '';
    public string $type = 'movie';
    public string $tagline = '';
    public string $synopsis = '';
    public string $quality = 'HD';
    public string $age_rating = '16+';
    public ?int $release_year = null;
    public ?int $duration_min = null;
    public string $stream_url = '';
    public string $trailer_url = '';
    public string $poster_url = '';
    public bool $is_trending = false;
    public bool $is_nollywood = false;
    public bool $is_featured_hero = false;
    public array $selectedCategories = [];
    public $posterFile;
    public $videoFile;

    public function mount(): void
    {
        $this->tmdbApiKey = (string) setting('mt_tmdb_api_key', '');
        $this->archiveAccessKey = (string) setting('mt_archive_access_key', '');
        $this->archiveSecretKey = (string) setting('mt_archive_secret_key', '');
        $this->release_year = (int) date('Y');
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function uploadMovie(): void
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:movie,series,live_tv,kids',
            'posterFile' => 'nullable|image|max:10240',
            'videoFile' => 'nullable|file|max:512000',
        ]);

        $posterUrl = $this->poster_url ?: null;
        if ($this->posterFile) {
            $posterUrl = url('storage/' . $this->posterFile->store('movietime/posters', 'public'));
        }

        $streamUrl = $this->stream_url ?: null;
        if ($this->videoFile) {
            $streamUrl = url('storage/' . $this->videoFile->store('movietime/videos', 'public'));
        }

        $item = MtTitle::create([
            'type' => $this->type,
            'source' => 'manual',
            'title' => $this->title,
            'tagline' => $this->tagline ?: null,
            'synopsis' => $this->synopsis ?: null,
            'poster_url' => $posterUrl,
            'trailer_url' => $this->trailer_url ?: null,
            'stream_url' => $streamUrl,
            'download_url' => $streamUrl,
            'quality' => $this->quality,
            'age_rating' => $this->age_rating,
            'release_year' => $this->release_year,
            'duration_min' => $this->duration_min,
            'is_trending' => $this->is_trending,
            'is_nollywood' => $this->is_nollywood,
            'is_featured_hero' => $this->is_featured_hero,
            'uploaded_by' => auth()->id(),
            'is_active' => true,
        ]);

        if (!empty($this->selectedCategories)) {
            $item->categories()->sync($this->selectedCategories);
        }

        MtNotification::create([
            'category' => 'new_releases',
            'badge_label' => 'New Release',
            'title' => $item->title,
            'body' => 'Now streaming on MovieTime',
            'thumbnail_url' => $item->poster_url,
            'target_title_id' => $item->id,
        ]);

        $this->reset(['title', 'tagline', 'synopsis', 'stream_url', 'trailer_url', 'poster_url', 'posterFile', 'videoFile', 'selectedCategories']);
        session()->flash('message', 'Movie uploaded successfully.');
        $this->activeTab = 'catalog';
    }

    public function searchTmdb(TmdbService $tmdb): void
    {
        if (trim($this->tmdbQuery) === '') {
            return;
        }
        try {
            $res = $tmdb->search($this->tmdbQuery);
            $this->tmdbResults = $res['results'] ?? [];
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function importFromTmdb(int $tmdbId, string $mediaType, TmdbService $tmdb): void
    {
        try {
            $tmdb->importToLocal($mediaType, $tmdbId, auth()->id());
            session()->flash('message', 'Imported from TMDB into MovieTime catalog.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function toggleTrending(int $id): void
    {
        $t = MtTitle::findOrFail($id);
        $t->update(['is_trending' => !$t->is_trending]);
    }

    public function deleteTitle(int $id): void
    {
        MtTitle::where('id', $id)->delete();
    }

    public function searchArchive(ArchiveOrgService $archive): void
    {
        if (trim($this->archiveQuery) === '') {
            return;
        }
        try {
            $this->archiveResults = $archive->search($this->archiveQuery);
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function importFromArchive(string $identifier, ArchiveOrgService $archive): void
    {
        try {
            $archive->importToLocal($identifier, auth()->id(), $this->archiveCategoryId);
            session()->flash('message', 'Imported from Archive.org into MovieTime catalog.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function saveSettings(): void
    {
        setting([
            'mt_tmdb_api_key' => $this->tmdbApiKey,
            'mt_archive_access_key' => $this->archiveAccessKey,
            'mt_archive_secret_key' => $this->archiveSecretKey,
        ])->save();
        session()->flash('message', 'MovieTime settings saved.');
    }

    public function render()
    {
        $titles = MtTitle::with('categories')->latest('id')->paginate(15);
        $categories = MtCategory::where('is_active', true)->orderBy('name')->get();

        return view('livewire.movietime-management', compact('titles', 'categories'))
            ->layout('layouts.app');
    }
}
