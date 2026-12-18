<?php

namespace App\Http\Controllers\API\MoneyTransfer;

use App\Http\Controllers\Controller;
use App\Models\MoneyTransfer\MtfNotificationSetting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function getNotifications(Request $request)
    {
        $settings = MtfNotificationSetting::firstOrCreate(['user_id' => $request->user()->id]);

        return response()->json(['data' => $settings]);
    }

    public function updateNotifications(Request $request)
    {
        $validated = $request->validate([
            'transfer_success' => 'sometimes|boolean',
            'exchange_rate_updates' => 'sometimes|boolean',
            'transfer_alerts' => 'sometimes|boolean',
            'security_alerts' => 'sometimes|boolean',
            'new_device_login' => 'sometimes|boolean',
            'service_updates' => 'sometimes|boolean',
            'promotions' => 'sometimes|boolean',
        ]);

        $settings = MtfNotificationSetting::updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated
        );

        return response()->json(['message' => 'Notification settings saved', 'data' => $settings]);
    }
}
