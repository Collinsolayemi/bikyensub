<?php

namespace App\Models\MoneyTransfer;

use Illuminate\Database\Eloquent\Model;

class MtfNotificationSetting extends Model
{
    protected $table = 'mtf_notification_settings';

    protected $fillable = [
        'user_id',
        'transfer_success',
        'exchange_rate_updates',
        'transfer_alerts',
        'security_alerts',
        'new_device_login',
        'service_updates',
        'promotions',
    ];

    protected $casts = [
        'transfer_success' => 'boolean',
        'exchange_rate_updates' => 'boolean',
        'transfer_alerts' => 'boolean',
        'security_alerts' => 'boolean',
        'new_device_login' => 'boolean',
        'service_updates' => 'boolean',
        'promotions' => 'boolean',
    ];
}
