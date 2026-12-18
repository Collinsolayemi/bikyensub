<?php

namespace App\Models\Hlt;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Model;

class HltConversation extends Model
{
    protected $table = 'hlt_conversations';

    protected $fillable = [
        'type',
        'name',
        'description',
        'photo_url',
        'invite_code',
        'privacy',
        'vendor_id',
        'created_by',
        'translation_enabled',
        'source_lang',
        'target_lang',
        'last_message_at',
    ];

    protected $casts = [
        'translation_enabled' => 'boolean',
        'last_message_at' => 'datetime',
    ];

    public function participants()
    {
        return $this->hasMany(HltConversationParticipant::class, 'conversation_id');
    }

    public function messages()
    {
        return $this->hasMany(HltMessage::class, 'conversation_id');
    }

    public function lastMessage()
    {
        return $this->hasOne(HltMessage::class, 'conversation_id')->latestOfMany();
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
