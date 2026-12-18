<?php

namespace App\Models\MoneyTransfer;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MtfTransfer extends Model
{
    protected $table = 'mtf_transfers';

    protected $fillable = [
        'reference',
        'user_id',
        'recipient_id',
        'recipient_snapshot',
        'corridor',
        'payment_method',
        'gateway',
        'gateway_reference',
        'source_currency',
        'target_currency',
        'amount',
        'fee',
        'fx_margin',
        'exchange_rate',
        'total_paid',
        'receive_amount',
        'status',
        'tracking_steps',
        'metadata',
    ];

    protected $casts = [
        'recipient_snapshot' => 'array',
        'tracking_steps' => 'array',
        'metadata' => 'array',
        'amount' => 'float',
        'fee' => 'float',
        'fx_margin' => 'float',
        'exchange_rate' => 'float',
        'total_paid' => 'float',
        'receive_amount' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function recipient()
    {
        return $this->belongsTo(MtfRecipient::class, 'recipient_id');
    }
}
