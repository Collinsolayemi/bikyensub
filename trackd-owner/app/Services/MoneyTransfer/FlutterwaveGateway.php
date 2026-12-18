<?php

namespace App\Services\MoneyTransfer;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FlutterwaveGateway implements PaymentGatewayInterface
{
    private const V3_BASE_URL = 'https://api.flutterwave.com/v3';
    private const V4_LIVE_BASE_URL = 'https://f4bexperience.flutterwave.com';
    private const V4_SANDBOX_BASE_URL = 'https://developersandbox-api.flutterwave.com';
    private const V4_TOKEN_URL = 'https://idp.flutterwave.com/realms/flutterwave/protocol/openid-connect/token';

    public function getName(): string
    {
        return 'flutterwave';
    }

    private function apiVersion(): string
    {
        $version = strtolower((string) (env('FLW_API_VERSION') ?: setting('mtf_flw_api_version', 'v4')));
        return $version === 'v3' ? 'v3' : 'v4';
    }

    private function v4BaseUrl(): string
    {
        $env = strtolower((string) (env('FLW_ENVIRONMENT') ?: setting('mtf_flw_environment', 'live')));
        return $env === 'sandbox' ? self::V4_SANDBOX_BASE_URL : self::V4_LIVE_BASE_URL;
    }

    private function v4ClientId(): string
    {
        return (string) (env('FLW_CLIENT_ID') ?: setting('mtf_flw_client_id', ''));
    }

    private function v4ClientSecret(): string
    {
        return (string) (env('FLW_CLIENT_SECRET') ?: setting('mtf_flw_client_secret', ''));
    }

    private function v3SecretKey(): string
    {
        return (string) (env('FLW_SECRET_KEY') ?: setting('mtf_flw_secret_key', ''));
    }

    private function hasV4Credentials(): bool
    {
        return $this->v4ClientId() !== '' && $this->v4ClientSecret() !== '';
    }

    private function v4AccessToken(): string
    {
        $cached = Cache::get('mtf_flw_v4_access_token');
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $clientId = $this->v4ClientId();
        $clientSecret = $this->v4ClientSecret();
        if ($clientId === '' || $clientSecret === '') {
            return '';
        }

        $res = Http::asForm()->timeout(20)->post(self::V4_TOKEN_URL, [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'grant_type' => 'client_credentials',
        ]);

        $token = (string) ($res->json('access_token') ?? '');
        if ($res->successful() && $token !== '') {
            $ttl = max(60, ((int) $res->json('expires_in', 600)) - 60);
            Cache::put('mtf_flw_v4_access_token', $token, $ttl);
            return $token;
        }

        return '';
    }

    private function v4Http(string $token, ?string $idempotencyKey = null): PendingRequest
    {
        $headers = [
            'X-Trace-Id' => (string) Str::uuid(),
        ];

        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $headers['X-Idempotency-Key'] = $idempotencyKey;
        }

        return Http::withToken($token)->withHeaders($headers)->timeout(25);
    }

    public function initiateCardCharge(array $payload): array
    {
        if ($this->apiVersion() === 'v4') {
            return $this->initiateV4CardCharge($payload);
        }

        return $this->initiateV3CardCharge($payload);
    }

    private function initiateV4CardCharge(array $payload): array
    {
        if (!$this->hasV4Credentials()) {
            return [
                'mode' => 'sandbox',
                'api_version' => 'v4',
                'gateway' => 'flutterwave',
                'gateway_reference' => 'FLW-SBX-' . $payload['reference'],
                'payment_link' => null,
                'status' => 'processing',
            ];
        }

        $token = $this->v4AccessToken();
        if ($token === '') {
            return [
                'mode' => 'live',
                'api_version' => 'v4',
                'gateway' => 'flutterwave',
                'gateway_reference' => $payload['reference'],
                'payment_link' => null,
                'status' => 'failed',
                'error' => 'Unable to authenticate with Flutterwave V4 OAuth.',
            ];
        }

        $res = $this->v4Http($token, $payload['reference'])->post($this->v4BaseUrl() . '/charges', [
            'reference' => $payload['reference'],
            'amount' => $payload['total_paid'],
            'currency' => $payload['source_currency'] ?? 'NGN',
            'redirect_url' => $payload['redirect_url'] ?? url('/api/money-transfer/webhook/flutterwave'),
            'customer' => [
                'email' => $payload['email'],
                'name' => $payload['name'],
            ],
            'meta' => [
                'source' => 'trackd_money_transfer',
            ],
        ]);

        $paymentLink = $res->json('data.next_action.redirect_url.url')
            ?? $res->json('data.link')
            ?? $res->json('data.authorization.redirect');

        return [
            'mode' => 'live',
            'api_version' => 'v4',
            'gateway' => 'flutterwave',
            'gateway_reference' => (string) ($res->json('data.id') ?? $payload['reference']),
            'payment_link' => $paymentLink,
            'status' => $res->successful() ? 'processing' : 'failed',
            'raw' => $res->json(),
        ];
    }

    private function initiateV3CardCharge(array $payload): array
    {
        $key = $this->v3SecretKey();
        if ($key === '') {
            return [
                'mode' => 'sandbox',
                'api_version' => 'v3',
                'gateway' => 'flutterwave',
                'gateway_reference' => 'FLW-SBX-' . $payload['reference'],
                'payment_link' => null,
                'status' => 'processing',
            ];
        }

        $res = Http::withToken($key)->timeout(25)->post(self::V3_BASE_URL . '/payments', [
            'tx_ref' => $payload['reference'],
            'amount' => $payload['total_paid'],
            'currency' => $payload['source_currency'] ?? 'NGN',
            'redirect_url' => $payload['redirect_url'] ?? url('/api/money-transfer/webhook/flutterwave'),
            'customer' => [
                'email' => $payload['email'],
                'name' => $payload['name'],
            ],
            'customizations' => [
                'title' => 'TrackD Money Transfer',
            ],
        ]);

        return [
            'mode' => 'live',
            'api_version' => 'v3',
            'gateway' => 'flutterwave',
            'gateway_reference' => $payload['reference'],
            'payment_link' => $res->json('data.link'),
            'status' => $res->successful() ? 'processing' : 'failed',
            'raw' => $res->json(),
        ];
    }

    public function initiatePayout(array $payload): array
    {
        if ($this->apiVersion() === 'v4') {
            return $this->initiateV4Payout($payload);
        }

        return $this->initiateV3Payout($payload);
    }

    private function initiateV4Payout(array $payload): array
    {
        if (!$this->hasV4Credentials()) {
            return [
                'mode' => 'sandbox',
                'api_version' => 'v4',
                'gateway' => 'flutterwave',
                'gateway_reference' => 'FLW-TX-' . $payload['reference'],
                'status' => 'processing',
            ];
        }

        $token = $this->v4AccessToken();
        if ($token === '') {
            return [
                'mode' => 'live',
                'api_version' => 'v4',
                'gateway' => 'flutterwave',
                'gateway_reference' => $payload['reference'],
                'status' => 'failed',
                'error' => 'Unable to authenticate with Flutterwave V4 OAuth.',
            ];
        }

        $res = $this->v4Http($token, $payload['reference'])->post($this->v4BaseUrl() . '/transfers', [
            'reference' => $payload['reference'],
            'amount' => $payload['receive_amount'],
            'currency' => $payload['target_currency'] ?? 'NGN',
            'narration' => 'Money Transfer - ' . ($payload['recipient_name'] ?? ''),
            'recipient' => [
                'bank_code' => $payload['bank_code'] ?? '044',
                'account_number' => $payload['account_number'],
                'name' => $payload['recipient_name'] ?? '',
            ],
        ]);

        return [
            'mode' => 'live',
            'api_version' => 'v4',
            'gateway' => 'flutterwave',
            'gateway_reference' => (string) ($res->json('data.id') ?? $payload['reference']),
            'status' => $res->successful() ? 'processing' : 'failed',
            'raw' => $res->json(),
        ];
    }

    private function initiateV3Payout(array $payload): array
    {
        $key = $this->v3SecretKey();
        if ($key === '') {
            return [
                'mode' => 'sandbox',
                'api_version' => 'v3',
                'gateway' => 'flutterwave',
                'gateway_reference' => 'FLW-TX-' . $payload['reference'],
                'status' => 'processing',
            ];
        }

        $res = Http::withToken($key)->timeout(25)->post(self::V3_BASE_URL . '/transfers', [
            'account_bank' => $payload['bank_code'] ?? '044',
            'account_number' => $payload['account_number'],
            'amount' => $payload['receive_amount'],
            'currency' => $payload['target_currency'] ?? 'NGN',
            'reference' => $payload['reference'],
            'narration' => 'Money Transfer - ' . ($payload['recipient_name'] ?? ''),
        ]);

        return [
            'mode' => 'live',
            'api_version' => 'v3',
            'gateway' => 'flutterwave',
            'gateway_reference' => (string) ($res->json('data.id') ?? $payload['reference']),
            'status' => $res->successful() ? 'processing' : 'failed',
            'raw' => $res->json(),
        ];
    }

    public function verifyTransaction(string $reference): array
    {
        if ($this->apiVersion() === 'v4') {
            return $this->verifyV4Transaction($reference);
        }

        return $this->verifyV3Transaction($reference);
    }

    private function verifyV4Transaction(string $reference): array
    {
        if (!$this->hasV4Credentials()) {
            return ['status' => 'completed', 'gateway' => 'flutterwave', 'api_version' => 'v4', 'mode' => 'sandbox'];
        }

        $token = $this->v4AccessToken();
        if ($token === '') {
            return ['status' => 'processing', 'gateway' => 'flutterwave', 'api_version' => 'v4', 'error' => 'OAuth failed'];
        }

        $res = $this->v4Http($token)->get($this->v4BaseUrl() . '/charges', [
            'reference' => $reference,
        ]);

        $chargeStatus = strtolower((string) ($res->json('data.0.status') ?? $res->json('data.status') ?? ''));
        $isSuccess = in_array($chargeStatus, ['succeeded', 'successful', 'completed'], true);

        return [
            'status' => $isSuccess ? 'completed' : 'processing',
            'gateway' => 'flutterwave',
            'api_version' => 'v4',
            'raw' => $res->json(),
        ];
    }

    private function verifyV3Transaction(string $reference): array
    {
        $key = $this->v3SecretKey();
        if ($key === '') {
            return ['status' => 'completed', 'gateway' => 'flutterwave', 'api_version' => 'v3', 'mode' => 'sandbox'];
        }

        $res = Http::withToken($key)->timeout(20)->get(self::V3_BASE_URL . '/transactions/verify_by_reference', [
            'tx_ref' => $reference,
        ]);

        return [
            'status' => $res->json('data.status') === 'successful' ? 'completed' : 'processing',
            'gateway' => 'flutterwave',
            'api_version' => 'v3',
            'raw' => $res->json(),
        ];
    }

    public function fetchBanks(string $countryCode = 'NG'): array
    {
        if ($this->apiVersion() === 'v4') {
            if ($this->hasV4Credentials()) {
                $token = $this->v4AccessToken();
                if ($token !== '') {
                    $res = $this->v4Http($token)->get($this->v4BaseUrl() . '/banks', [
                        'country' => strtoupper($countryCode),
                    ]);
                    if ($res->successful() && is_array($res->json('data'))) {
                        return $res->json('data');
                    }
                }
            }

            return AlternativeGateway::defaultBanks($countryCode);
        }

        $key = $this->v3SecretKey();
        if ($key !== '') {
            $res = Http::withToken($key)->timeout(15)->get(self::V3_BASE_URL . "/banks/{$countryCode}");
            if ($res->successful() && is_array($res->json('data'))) {
                return $res->json('data');
            }
        }

        return AlternativeGateway::defaultBanks($countryCode);
    }
}
