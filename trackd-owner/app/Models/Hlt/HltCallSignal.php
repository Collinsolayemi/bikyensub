<?php

namespace App\Models\Hlt;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HltCallSignal extends Model
{
    protected $table = 'hlt_call_signals';

    protected $fillable = [
        'call_id',
        'sender_id',
        'target_user_id',
        'signal_type',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
