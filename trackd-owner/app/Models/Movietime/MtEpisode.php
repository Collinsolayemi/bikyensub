<?php

namespace App\Models\Movietime;

use Illuminate\Database\Eloquent\Model;

class MtEpisode extends Model
{
    protected $table = 'mt_episodes';

    protected $fillable = [
        'title_id',
        'season_number',
        'episode_number',
        'name',
        'synopsis',
        'thumbnail_url',
        'duration_min',
        'stream_url',
        'download_url',
    ];

    public function series()
    {
        return $this->belongsTo(MtTitle::class, 'title_id');
    }
}
