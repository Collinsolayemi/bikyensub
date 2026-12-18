<?php

namespace App\Services\MoneyTransfer;

interface PaymentGatewayInterface
{
    public function getName(): string;

    public function initiateCardCharge(array $payload): array;

    public function initiatePayout(array $payload): array;

    public function verifyTransaction(string $reference): array;

    public function fetchBanks(string $countryCode = 'NG'): array;
}
