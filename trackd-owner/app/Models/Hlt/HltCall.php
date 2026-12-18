<?php

namespace App\Models\Hlt;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HltCall extends Model
{
    protected $table = 'hlt_calls';

    protected $fillable = [
        'initiator_id',
        'conversation_id',
        'type',
        'status',
        'translation_enabled',
        'source_lang',
        'target_lang',
        'recording_status',
        'recording_requested_by',
        'recording_url',
        'started_at',
        'ended_at',
        'duration_sec',
    ];

    protected $casts = [
        'translation_enabled' => 'boolean',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'duration_sec' => 'integer',
    ];

    public function initiator()
    {
        return $this->belongsTo(User::class, 'initiator_id');
    }

    public function participants()
    {
        return $this->hasMany(HltCallParticipant::class, 'call_id');
    }
}
