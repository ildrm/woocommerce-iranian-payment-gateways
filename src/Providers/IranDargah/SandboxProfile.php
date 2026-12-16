<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\IranDargah;

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Contracts\SandboxProvider;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;

final class SandboxProfile implements SandboxProvider
{
    public function __construct(
        private readonly JsonTransport $transport,
        #[\SensitiveParameter] private readonly string $token,
    ) {
    }

    public function credentialFingerprint(): ?string
    {
        if (!IranDargah::acceptsToken(Environment::SANDBOX, $this->token)) {
            return null;
        }
        // Only a keyed digest belongs in the attempt table.
        return hash_hmac('sha256', $this->token, wp_salt('auth'));
    }

    public function minimum(): int
    {
        return IranDargah::MIN_AMOUNT_IRR;
    }

    public function maximum(): int
    {
        return IranDargah::SANDBOX_MAX_AMOUNT_IRR;
    }

    public function increment(): int
    {
        return 1;
    }

    public function request(Money $money, string $attempt, string $callback): array
    {
        return $this->client()->request($money, $attempt, $attempt, $callback, 'GET');
    }

    public function callback(string $method, string $query): ?array
    {
        return IranDargah::callback($method, $query, 'GET');
    }

    public function verify(Money $money, string $attempt, string $authority): string
    {
        return $this->client()->verify($money, $authority, $authority)['reference'];
    }

    private function client(): IranDargah
    {
        if ($this->credentialFingerprint() === null) {
            throw new PaymentError('invalid_credentials');
        }
        return new IranDargah($this->transport, Environment::SANDBOX, $this->token);
    }
}
