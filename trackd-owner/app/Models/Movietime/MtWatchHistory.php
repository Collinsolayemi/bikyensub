<?php

namespace App\Models\Movietime;

use Illuminate\Database\Eloquent\Model;

class MtWatchHistory extends Model
{
    protected $table = 'mt_watch_history';

    protected $fillable = [
        'user_id',
        'title_id',
        'episode_id',
        'progress_seconds',
        'duration_seconds',
        'progress_percent',
        'completed',
        'last_watched_at',
    ];

    protected $casts = [
        'completed' => 'boolean',
        'last_watched_at' => 'datetime',
    ];

    public function title()
    {
        return $this->belongsTo(MtTitle::class, 'title_id');
    }

    public function episode()
    {
        return $this->belongsTo(MtEpisode::class, 'episode_id');
    }
}
