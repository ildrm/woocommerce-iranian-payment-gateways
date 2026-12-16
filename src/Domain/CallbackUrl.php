<?php

declare(strict_types=1);

namespace IranPaymentGateways\Domain;

final class CallbackUrl
{
    public static function requireHttps(string $url): void
    {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Pure provider contracts run without WordPress.
        $parts = parse_url($url);
        if (!filter_var($url, FILTER_VALIDATE_URL) || $parts === false || ($parts['scheme'] ?? null) !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            throw new PaymentError('invalid_callback_url');
        }
    }
}
