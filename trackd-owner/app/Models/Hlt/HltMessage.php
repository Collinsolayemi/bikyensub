<?php

namespace App\Models\Hlt;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HltMessage extends Model
{
    protected $table = 'hlt_messages';

    protected $fillable = [
        'conversation_id',
        'sender_id',
        'reply_to_id',
        'type',
        'body',
        'translated_body',
        'source_lang',
        'target_lang',
        'attachments',
        'cart_payload',
    ];

    protected $casts = [
        'attachments' => 'array',
        'cart_payload' => 'array',
    ];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function replyTo()
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }
}
