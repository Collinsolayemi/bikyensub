<?php

namespace App\Models\MoneyTransfer;

use Illuminate\Database\Eloquent\Model;

class MtfExchangeRate extends Model
{
    protected $table = 'mtf_exchange_rates';

    protected $fillable = ['base_currency', 'target_currency', 'rate', 'change_percent'];

    protected $casts = [
        'rate' => 'float',
        'change_percent' => 'float',
    ];
}
