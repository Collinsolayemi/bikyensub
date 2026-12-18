<?php

namespace App\Models\Hlt;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HltBlockedContact extends Model
{
    protected $table = 'hlt_blocked_contacts';

    protected $fillable = ['user_id', 'blocked_user_id'];

    public function blockedUser()
    {
        return $this->belongsTo(User::class, 'blocked_user_id');
    }
}
