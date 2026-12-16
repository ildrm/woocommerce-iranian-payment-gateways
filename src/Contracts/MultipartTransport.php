<?php

declare(strict_types=1);

namespace IranPaymentGateways\Contracts;

use IranPaymentGateways\Domain\JsonResponse;

interface MultipartTransport
{
    /** @param array<string, string|int> $fields
     * @param array<string, string> $headers
     */
    public function postMultipart(string $url, #[\SensitiveParameter] array $fields, #[\SensitiveParameter] array $headers): JsonResponse;
}
