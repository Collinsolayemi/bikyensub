<?php

namespace App\Models\Hlt;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

class HltCartItem extends Model
{
    protected $table = 'hlt_cart_items';

    protected $fillable = [
        'cart_id',
        'product_id',
        'name',
        'unit_price',
        'quantity',
        'image_url',
    ];

    protected $casts = [
        'unit_price' => 'float',
        'quantity' => 'integer',
    ];

    public function cart()
    {
        return $this->belongsTo(HltCart::class, 'cart_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
