<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\AqayePardakht;

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Contracts\SandboxProvider;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\Money;

final class SandboxProfile implements SandboxProvider
{
    private readonly AqayePardakht $client;

    public function __construct(JsonTransport $transport)
    {
        $this->client = new AqayePardakht($transport, Environment::SANDBOX, 'sandbox');
    }

    public function credentialFingerprint(): string
    {
        return '';
    }

    public function minimum(): int
    {
        return AqayePardakht::MIN_AMOUNT_IRR;
    }

    public function maximum(): int
    {
        return min(PHP_INT_MAX, AqayePardakht::MAX_AMOUNT_IRR);
    }

    public function increment(): int
    {
        return 10;
    }

    public function request(Money $money, string $attempt, string $callback): array
    {
        return $this->client->request($money, $attempt, $callback);
    }

    public function callback(string $method, string $query): ?array
    {
        return $this->client->callback($method, $query);
    }

    public function verify(Money $money, string $attempt, string $authority): string
    {
        return $this->client->verify($money, $authority, $authority);
    }
}
