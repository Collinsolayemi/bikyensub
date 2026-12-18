<?php

namespace App\Models\Hlt;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HltChannelMember extends Model
{
    protected $table = 'hlt_channel_members';

    protected $fillable = ['channel_id', 'user_id', 'role'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
