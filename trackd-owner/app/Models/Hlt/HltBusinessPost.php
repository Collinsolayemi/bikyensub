<?php

namespace App\Models\Hlt;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Model;

class HltBusinessPost extends Model
{
    protected $table = 'hlt_business_posts';

    protected $fillable = ['vendor_id', 'author_id', 'type', 'caption', 'media_url'];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
