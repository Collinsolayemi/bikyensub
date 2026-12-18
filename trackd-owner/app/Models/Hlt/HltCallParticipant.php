<?php

namespace App\Models\Hlt;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HltCallParticipant extends Model
{
    protected $table = 'hlt_call_participants';

    protected $fillable = [
        'call_id',
        'user_id',
        'status',
        'recording_consent',
        'joined_at',
        'left_at',
    ];

    protected $casts = [
        'recording_consent' => 'boolean',
        'joined_at' => 'datetime',
        'left_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
