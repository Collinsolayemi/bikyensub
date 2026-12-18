<?php

namespace App\Models\Hlt;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HltChannelPost extends Model
{
    protected $table = 'hlt_channel_posts';

    protected $fillable = [
        'channel_id',
        'author_id',
        'body',
        'media_url',
        'media_type',
        'likes_count',
    ];

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
