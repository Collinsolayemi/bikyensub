<?php

namespace App\Models\Movietime;

use Illuminate\Database\Eloquent\Model;

class MtNotification extends Model
{
    protected $table = 'mt_notifications';

    protected $fillable = [
        'user_id',
        'category',
        'badge_label',
        'title',
        'body',
        'thumbnail_url',
        'target_title_id',
        'is_read',
    ];

    protected $casts = ['is_read' => 'boolean'];
}
