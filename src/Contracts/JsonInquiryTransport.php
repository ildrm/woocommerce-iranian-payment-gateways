<?php

declare(strict_types=1);

namespace IranPaymentGateways\Contracts;

use IranPaymentGateways\Domain\JsonResponse;

interface JsonInquiryTransport extends JsonTransport
{
    /** @param array<string, string> $headers */
    public function get(string $url, #[\SensitiveParameter] array $headers): JsonResponse;
}
