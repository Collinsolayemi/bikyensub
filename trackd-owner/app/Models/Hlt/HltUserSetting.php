<?php

namespace App\Models\Hlt;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HltUserSetting extends Model
{
    protected $table = 'hlt_user_settings';

    protected $fillable = [
        'user_id',
        'preferred_language',
        'auto_translate',
        'ringtone_id',
        'notify_incoming_calls',
        'notify_missed_calls',
        'notify_call_ended',
        'is_online',
        'last_seen_at',
    ];

    protected $casts = [
        'auto_translate' => 'boolean',
        'notify_incoming_calls' => 'boolean',
        'notify_missed_calls' => 'boolean',
        'notify_call_ended' => 'boolean',
        'is_online' => 'boolean',
        'last_seen_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
