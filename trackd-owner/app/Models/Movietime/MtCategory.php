<?php

namespace App\Models\Movietime;

use Illuminate\Database\Eloquent\Model;

class MtCategory extends Model
{
    protected $table = 'mt_categories';

    protected $fillable = ['name', 'slug', 'icon_url', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function titles()
    {
        return $this->belongsToMany(MtTitle::class, 'mt_category_title', 'category_id', 'title_id');
    }
}
