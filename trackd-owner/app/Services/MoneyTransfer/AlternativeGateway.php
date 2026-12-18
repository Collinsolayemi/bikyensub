<?php

namespace App\Services\MoneyTransfer;

use Illuminate\Support\Facades\Http;

class AlternativeGateway implements PaymentGatewayInterface
{
    public function getName(): string
    {
        return (string) (setting('mtf_alt_gateway_name', 'paystack') ?: 'paystack');
    }

    private function secretKey(): string
    {
        return (string) (env('ALT_GATEWAY_SECRET_KEY') ?: setting('mtf_alt_secret_key', ''));
    }

    public function initiateCardCharge(array $payload): array
    {
        $key = $this->secretKey();
        if ($key === '') {
            return [
                'mode' => 'sandbox',
                'gateway' => $this->getName(),
                'gateway_reference' => 'ALT-SBX-' . $payload['reference'],
                'payment_link' => null,
                'status' => 'processing',
            ];
        }

        // Paystack-compatible initialization endpoint (configurable for any alternative gateway)
        $baseUrl = rtrim((string) setting('mtf_alt_base_url', 'https://api.paystack.co'), '/');
        $res = Http::withToken($key)->timeout(25)->post("{$baseUrl}/transaction/initialize", [
            'reference' => $payload['reference'],
            'email' => $payload['email'],
            'amount' => (int) round($payload['total_paid'] * 100),
            'currency' => $payload['source_currency'] ?? 'NGN',
        ]);

        return [
            'mode' => 'live',
            'gateway' => $this->getName(),
            'gateway_reference' => $payload['reference'],
            'payment_link' => $res->json('data.authorization_url'),
            'status' => $res->successful() ? 'processing' : 'failed',
            'raw' => $res->json(),
        ];
    }

    public function initiatePayout(array $payload): array
    {
        return [
            'mode' => $this->secretKey() === '' ? 'sandbox' : 'live',
            'gateway' => $this->getName(),
            'gateway_reference' => 'ALT-PAY-' . $payload['reference'],
            'status' => 'processing',
        ];
    }

    public function verifyTransaction(string $reference): array
    {
        $key = $this->secretKey();
        if ($key === '') {
            return ['status' => 'completed', 'gateway' => $this->getName(), 'mode' => 'sandbox'];
        }

        $baseUrl = rtrim((string) setting('mtf_alt_base_url', 'https://api.paystack.co'), '/');
        $res = Http::withToken($key)->timeout(20)->get("{$baseUrl}/transaction/verify/{$reference}");

        return [
            'status' => $res->json('data.status') === 'success' ? 'completed' : 'processing',
            'gateway' => $this->getName(),
            'raw' => $res->json(),
        ];
    }

    public function fetchBanks(string $countryCode = 'NG'): array
    {
        return self::defaultBanks($countryCode);
    }

    public static function defaultBanks(string $countryCode = 'NG'): array
    {
        return match (strtoupper($countryCode)) {
            'GB' => [
                ['code' => 'BARC', 'name' => 'Barclays Bank UK'],
                ['code' => 'HSBC', 'name' => 'HSBC UK'],
                ['code' => 'LLOY', 'name' => 'Lloyds Bank'],
                ['code' => 'MONZ', 'name' => 'Monzo Bank'],
            ],
            'US' => [
                ['code' => 'CHASUS', 'name' => 'Chase Bank'],
                ['code' => 'BOFAUS', 'name' => 'Bank of America'],
                ['code' => 'WELLS', 'name' => 'Wells Fargo'],
            ],
            default => [
                ['code' => '044', 'name' => 'Access Bank'],
                ['code' => '058', 'name' => 'GTBank'],
                ['code' => '011', 'name' => 'First Bank of Nigeria'],
                ['code' => '033', 'name' => 'United Bank for Africa (UBA)'],
                ['code' => '057', 'name' => 'Zenith Bank'],
                ['code' => '035', 'name' => 'Wema Bank'],
                ['code' => '50211', 'name' => 'Kuda Microfinance Bank'],
            ],
        };
    }
}
