<?php

declare(strict_types=1);

namespace IranPaymentGateways\Contracts;

use IranPaymentGateways\Domain\JsonResponse;

interface FormTransport
{
    /** @param array<string, string|int> $fields */
    public function postForm(string $url, #[\SensitiveParameter] array $fields): JsonResponse;
}
