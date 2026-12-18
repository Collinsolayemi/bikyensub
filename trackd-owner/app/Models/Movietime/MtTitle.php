<?php

namespace App\Models\Movietime;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MtTitle extends Model
{
    protected $table = 'mt_titles';

    protected $fillable = [
        'type',
        'source',
        'tmdb_id',
        'archive_identifier',
        'title',
        'tagline',
        'synopsis',
        'poster_url',
        'backdrop_url',
        'trailer_url',
        'stream_url',
        'download_url',
        'quality',
        'age_rating',
        'imdb_rating',
        'release_year',
        'duration_min',
        'is_trending',
        'is_nollywood',
        'is_featured_hero',
        'is_active',
        'cast_crew',
        'subtitles',
        'audio_tracks',
        'uploaded_by',
    ];

    protected $casts = [
        'imdb_rating' => 'float',
        'release_year' => 'integer',
        'duration_min' => 'integer',
        'is_trending' => 'boolean',
        'is_nollywood' => 'boolean',
        'is_featured_hero' => 'boolean',
        'is_active' => 'boolean',
        'cast_crew' => 'array',
        'subtitles' => 'array',
        'audio_tracks' => 'array',
    ];

    public function categories()
    {
        return $this->belongsToMany(MtCategory::class, 'mt_category_title', 'title_id', 'category_id');
    }

    public function episodes()
    {
        return $this->hasMany(MtEpisode::class, 'title_id')->orderBy('season_number')->orderBy('episode_number');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
