<?php

namespace App\Models\Hlt;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HltStatus extends Model
{
    protected $table = 'hlt_statuses';

    protected $fillable = [
        'user_id',
        'media_type',
        'media_url',
        'text',
        'background_color',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function views()
    {
        return $this->hasMany(HltStatusView::class, 'status_id');
    }
}
