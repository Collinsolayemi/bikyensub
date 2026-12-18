<?php

namespace App\Models\Hlt;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HltConversationParticipant extends Model
{
    protected $table = 'hlt_conversation_participants';

    protected $fillable = [
        'conversation_id',
        'user_id',
        'role',
        'is_muted',
        'unread_count',
        'last_read_at',
    ];

    protected $casts = [
        'is_muted' => 'boolean',
        'last_read_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function conversation()
    {
        return $this->belongsTo(HltConversation::class, 'conversation_id');
    }
}
