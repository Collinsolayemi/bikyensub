<?php

namespace App\Models\Hlt;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Model;

class HltCart extends Model
{
    protected $table = 'hlt_carts';

    protected $fillable = [
        'user_id',
        'vendor_id',
        'status',
        'conversation_id',
        'message_id',
        'total_amount',
    ];

    protected $casts = [
        'total_amount' => 'float',
    ];

    public function items()
    {
        return $this->hasMany(HltCartItem::class, 'cart_id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function recalculateTotal(): void
    {
        $total = $this->items()->get()->sum(fn ($item) => $item->unit_price * $item->quantity);
        $this->update(['total_amount' => $total]);
    }
}
