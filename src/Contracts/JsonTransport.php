<?php

declare(strict_types=1);

namespace IranPaymentGateways\Contracts;

use IranPaymentGateways\Domain\JsonResponse;

interface JsonTransport
{
    /** @param array<string, mixed> $body */
    public function post(string $url, #[\SensitiveParameter] array $body, #[\SensitiveParameter] array $headers = []): JsonResponse;
}
