<?php

namespace App\Models\MoneyTransfer;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MtfRecipient extends Model
{
    protected $table = 'mtf_recipients';

    protected $fillable = [
        'user_id',
        'country',
        'country_code',
        'currency',
        'recipient_name',
        'bank_name',
        'bank_code',
        'account_number',
        'sort_code',
        'nickname',
        'is_trusted',
    ];

    protected $casts = ['is_trusted' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
