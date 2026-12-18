<?php

namespace App\Models\Movietime;

use Illuminate\Database\Eloquent\Model;

class MtWatchlist extends Model
{
    protected $table = 'mt_watchlist';

    protected $fillable = ['user_id', 'title_id'];

    public function title()
    {
        return $this->belongsTo(MtTitle::class, 'title_id');
    }
}
