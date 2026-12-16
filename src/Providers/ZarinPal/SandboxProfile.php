<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\ZarinPal;

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Contracts\SandboxProvider;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\Money;

final class SandboxProfile implements SandboxProvider
{
    public function __construct(private readonly JsonTransport $transport)
    {
    }

    public function credentialFingerprint(): string
    {
        return '';
    }

    public function minimum(): int
    {
        return 1;
    }

    public function maximum(): int
    {
        return ZarinPal::MAX_AMOUNT_IRR;
    }

    public function increment(): int
    {
        return 1;
    }

    public function request(Money $money, string $attempt, string $callback): array
    {
        $client = new ZarinPal($this->transport, Environment::SANDBOX, $attempt);
        $authority = $client->request($money, $callback, 'WooCommerce Sandbox');
        return ['authority' => $authority, 'redirect' => $client->redirect($authority)];
    }

    public function callback(string $method, string $query): ?array
    {
        $callback = ZarinPal::parseCallback(Environment::SANDBOX, $method, $query);
        return $callback['status'] === 'OK' ? ['authority' => $callback['authority'], 'order' => null] : null;
    }

    public function verify(Money $money, string $attempt, string $authority): string
    {
        $client = new ZarinPal($this->transport, Environment::SANDBOX, $attempt);
        return $client->verify($money, $authority, $authority)->reference;
    }
}
