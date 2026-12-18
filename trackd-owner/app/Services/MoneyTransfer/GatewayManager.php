<?php

namespace App\Services\MoneyTransfer;

class GatewayManager
{
    public function resolve(?string $gateway = null): PaymentGatewayInterface
    {
        $driver = strtolower($gateway ?: (string) setting('mtf_active_gateway', 'flutterwave'));

        return match ($driver) {
            'flutterwave' => new FlutterwaveGateway(),
            default => new AlternativeGateway(),
        };
    }
}
