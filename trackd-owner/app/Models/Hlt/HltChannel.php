<?php

namespace App\Models\Hlt;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HltChannel extends Model
{
    protected $table = 'hlt_channels';

    protected $fillable = [
        'owner_id',
        'name',
        'description',
        'photo_url',
        'type',
        'category',
        'is_verified',
        'is_featured',
        'who_can_post',
        'who_can_comment',
        'follower_count',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'is_featured' => 'boolean',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members()
    {
        return $this->hasMany(HltChannelMember::class, 'channel_id');
    }

    public function posts()
    {
        return $this->hasMany(HltChannelPost::class, 'channel_id');
    }
}
