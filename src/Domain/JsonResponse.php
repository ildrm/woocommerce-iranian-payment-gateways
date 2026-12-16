<?php

declare(strict_types=1);

namespace IranPaymentGateways\Domain;

final readonly class JsonResponse
{
    /** @param array<string, mixed> $body */
    public function __construct(public int $status, public array $body)
    {
    }
}
