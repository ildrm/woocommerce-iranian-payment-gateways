<?php

declare(strict_types=1);

namespace IranPaymentGateways\Contracts;

/** Returns the simple string result of a SOAP operation using the pinned merchant contract. */
interface SoapTransport
{
    /** @param array<string, string|int> $parameters */
    public function call(string $wsdl, string $method, #[\SensitiveParameter] array $parameters): string;
}
