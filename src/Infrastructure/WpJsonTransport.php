<?php

declare(strict_types=1);

namespace IranPaymentGateways\Infrastructure;

use IranPaymentGateways\Contracts\JsonInquiryTransport;
use IranPaymentGateways\Contracts\FormTransport;
use IranPaymentGateways\Contracts\MultipartTransport;
use IranPaymentGateways\Domain\JsonResponse;
use IranPaymentGateways\Domain\PaymentError;
use JsonException;

final class WpJsonTransport implements JsonInquiryTransport, FormTransport, MultipartTransport
{
    /** @param list<string> $allowedEndpoints */
    public function __construct(private readonly array $allowedEndpoints)
    {
    }

    public function post(string $url, #[\SensitiveParameter] array $body, #[\SensitiveParameter] array $headers = []): JsonResponse
    {
        $payload = wp_json_encode($body === [] ? (object) [] : $body);
        if (!is_string($payload)) {
            throw new PaymentError('invalid_request');
        }
        return $this->send('POST', $url, $payload, ['Content-Type' => 'application/json'] + $headers);
    }

    public function postForm(string $url, #[\SensitiveParameter] array $fields): JsonResponse
    {
        return $this->send('POST', $url, http_build_query($fields, '', '&', PHP_QUERY_RFC3986), [
            'Content-Type' => 'application/x-www-form-urlencoded',
        ]);
    }

    public function get(string $url, #[\SensitiveParameter] array $headers): JsonResponse
    {
        return $this->send('GET', $url, null, $headers);
    }

    public function postMultipart(string $url, #[\SensitiveParameter] array $fields, #[\SensitiveParameter] array $headers): JsonResponse
    {
        $boundary = 'irpg-' . bin2hex(random_bytes(24));
        $parts = [];
        foreach ($fields as $name => $value) {
            if (!preg_match('/\A[A-Za-z0-9_-]+\z/D', $name)) {
                throw new PaymentError('invalid_request');
            }
            $parts[] = '--' . $boundary . "\r\nContent-Disposition: form-data; name=\"" . $name . "\"\r\n\r\n" . $value;
        }
        $parts[] = '--' . $boundary . "--\r\n";
        return $this->send('POST', $url, implode("\r\n", $parts), [
            'Content-Type' => 'multipart/form-data; boundary=' . $boundary,
        ] + $headers);
    }

    private function send(string $method, string $url, #[\SensitiveParameter] ?string $payload, #[\SensitiveParameter] array $headers): JsonResponse
    {
        if (!str_starts_with($url, 'https://') || !in_array($url, $this->allowedEndpoints, true)) {
            throw new PaymentError('unapproved_endpoint');
        }
        $args = [
            'method' => $method,
            'timeout' => 8,
            'redirection' => 0,
            'sslverify' => true,
            'reject_unsafe_urls' => true,
            'limit_response_size' => 32769,
            'headers' => ['Accept' => 'application/json'] + $headers,
        ];
        if ($payload !== null) {
            $args['body'] = $payload;
        }
        $response = wp_safe_remote_request($url, $args);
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
