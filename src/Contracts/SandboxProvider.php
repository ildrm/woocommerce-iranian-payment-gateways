<?php

declare(strict_types=1);

namespace IranPaymentGateways\Contracts;

use IranPaymentGateways\Domain\Money;

/** An isolated hosted test profile. The checkout layer owns all order state. */
interface SandboxProvider
{
    /** Null denotes missing or invalid configuration. An empty string denotes an anonymous profile. */
    public function credentialFingerprint(): ?string;

    public function minimum(): int;

    public function maximum(): int;

    public function increment(): int;

    /** @return array{authority: string, redirect: string} */
    public function request(Money $money, string $attempt, string $callback): array;

    /** @return array{authority: string, order: ?string}|null */
    public function callback(string $method, string $query): ?array;

    public function verify(Money $money, string $attempt, string $authority): string;
}
