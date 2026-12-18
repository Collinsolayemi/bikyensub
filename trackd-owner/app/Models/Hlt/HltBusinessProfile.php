<?php

namespace App\Models\Hlt;

use App\Models\Vendor;
use Illuminate\Database\Eloquent\Model;

class HltBusinessProfile extends Model
{
    protected $table = 'hlt_business_profiles';

    protected $fillable = [
        'vendor_id',
        'is_verified',
        'cover_url',
        'whatsapp_phone',
        'business_hours',
        'payment_methods',
        'trust_badges',
        'follower_count',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'business_hours' => 'array',
        'payment_methods' => 'array',
        'trust_badges' => 'array',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }
}
