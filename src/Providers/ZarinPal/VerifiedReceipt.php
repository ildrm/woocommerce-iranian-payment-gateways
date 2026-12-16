<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\ZarinPal;

use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\Money;

final readonly class VerifiedReceipt
{
    public function __construct(
        public Environment $environment,
        public string $authority,
        public string $reference,
        public Money $amount,
        public bool $alreadyVerified,
    ) {
    }
}
