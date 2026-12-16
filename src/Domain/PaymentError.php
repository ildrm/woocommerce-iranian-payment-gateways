<?php

declare(strict_types=1);

namespace IranPaymentGateways\Domain;

final class PaymentError extends \RuntimeException
{
    public function __construct(public readonly string $reason, public readonly ?int $providerCode = null)
    {
        parent::__construct($reason);
    }
}
