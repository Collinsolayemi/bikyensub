<?php

namespace App\Models\Hlt;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HltStatusView extends Model
{
    protected $table = 'hlt_status_views';
    public $timestamps = false;

    protected $fillable = ['status_id', 'viewer_id', 'viewed_at'];

    protected $casts = ['viewed_at' => 'datetime'];

    public function viewer()
    {
        return $this->belongsTo(User::class, 'viewer_id');
    }
}
