<?php

declare(strict_types=1);

namespace IranPaymentGateways\Infrastructure;

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Domain\JsonResponse;
use IranPaymentGateways\Domain\PaymentError;
use JsonException;

final class WpJsonTransport implements JsonTransport
{
    /** @param list<string> $allowedEndpoints */
    public function __construct(private readonly array $allowedEndpoints)
    {
    }

    public function post(string $url, array $body, #[\SensitiveParameter] array $headers = []): JsonResponse
    {
        if (!str_starts_with($url, 'https://') || !in_array($url, $this->allowedEndpoints, true)) {
            throw new PaymentError('unapproved_endpoint');
        }
        $payload = wp_json_encode($body);
        if (!is_string($payload)) {
            throw new PaymentError('invalid_request');
        }
        $response = wp_safe_remote_post($url, [
            'timeout' => 8,
            'redirection' => 0,
            'sslverify' => true,
            'reject_unsafe_urls' => true,
            'limit_response_size' => 32769,
            'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json'] + $headers,
            'body' => $payload,
        ]);
        if (is_wp_error($response)) {
            throw new PaymentError('network_outcome_unknown');
        }
        $raw = wp_remote_retrieve_body($response);
        if ($raw === '' || strlen($raw) > 32768) {
            throw new PaymentError('invalid_response');
        }
        try {
            $decoded = json_decode($raw, true, 12, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (JsonException) {
            throw new PaymentError('invalid_response');
        }
        if (!is_array($decoded) || array_is_list($decoded)) {
            throw new PaymentError('invalid_response');
        }

        return new JsonResponse((int) wp_remote_retrieve_response_code($response), $decoded);
    }
}
