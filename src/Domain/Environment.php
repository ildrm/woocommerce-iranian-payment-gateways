<?php

declare(strict_types=1);

namespace IranPaymentGateways\Domain;

enum Environment: string
{
    case PRODUCTION = 'production';
    case SANDBOX = 'sandbox';
}
