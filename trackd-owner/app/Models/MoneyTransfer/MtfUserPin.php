<?php

namespace App\Models\MoneyTransfer;

use Illuminate\Database\Eloquent\Model;

class MtfUserPin extends Model
{
    protected $table = 'mtf_user_pins';

    protected $fillable = ['user_id', 'pin_hash'];
    protected $hidden = ['pin_hash'];
}
