<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\IranDargah;

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\CallbackFields;
use IranPaymentGateways\Domain\JsonResponse;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;

final class IranDargah
{
    public const API_VERSION = 'v2';
    public const MIN_AMOUNT_IRR = 100000;
    public const SANDBOX_MAX_AMOUNT_IRR = 10000000;
    private const PRODUCTION_MAX_AMOUNT_IRR = 4000000000;
    private const PRODUCTION = 'https://ipg.irandargah.com';
    private const SANDBOX = 'https://sandbox.irandargah.com';
    private readonly string $host;

    public function __construct(
        private readonly JsonTransport $transport,
        private readonly Environment $environment,
        #[\SensitiveParameter] private readonly string $token,
    ) {
        if (!self::acceptsToken($environment, $token)) {
            throw new PaymentError('invalid_credentials');
        }
        $this->host = self::host($environment);
    }

    public static function acceptsToken(Environment $environment, string $token): bool
    {
        $prefix = $environment === Environment::PRODUCTION ? 'idg_live_' : 'idg_test_';
        return (bool) preg_match('/\A' . $prefix . '[A-Za-z0-9._~-]{1,256}\z/D', $token);
    }

    /** @return list<string> */
    public static function endpoints(Environment $environment): array
    {
        $host = self::host($environment);
        return [$host . '/v2/payments', $host . '/v2/verifications'];
    }

    /** @return array{authority: string, redirect: string} */
    public function request(Money $money, string $attemptReference, string $idempotencyKey, string $callback, string $callbackMethod = 'POST'): array
    {
        if (!preg_match('/\A[A-Za-z0-9_-]{1,50}\z/D', $attemptReference) || !preg_match('/\A[A-Za-z0-9_-]{16,64}\z/D', $idempotencyKey)) {
            throw new PaymentError('invalid_request_reference');
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- The pure provider protocol runs without WordPress.
        $callbackParts = parse_url($callback);
        if (strlen($callback) > 500 || !filter_var($callback, FILTER_VALIDATE_URL) || $callbackParts === false
            || ($callbackParts['scheme'] ?? null) !== 'https' || isset($callbackParts['user']) || isset($callbackParts['fragment'])) {
            throw new PaymentError('invalid_callback_url');
        }

        if (!in_array($callbackMethod, ['GET', 'POST'], true)) {
            throw new PaymentError('invalid_callback');
        }
        $response = $this->transport->post($this->host . '/v2/payments', [
            'amount' => $this->rials($money),
            'order_id' => $attemptReference,
            'callback_url' => $callback,
            'action' => $callbackMethod,
            'direct_verify' => false,
        ], $this->headers() + ['Idempotency-Key' => $idempotencyKey]);

        $transaction = $this->requireData($response, 'transaction');
        $authority = $this->authority($transaction['authority'] ?? null);
        $redirect = $this->host . '/startpay/' . $authority;
        if (($transaction['gateway_url'] ?? null) !== $redirect) {
            throw new PaymentError('unapproved_redirect');
        }
        return ['authority' => $authority, 'redirect' => $redirect];
    }

    /** @return array{authority: string, order: string}|null */
    public static function callback(string $method, string $encoded, string $expectedMethod): ?array
    {
        if ($method !== $expectedMethod || !in_array($method, ['GET', 'POST'], true)) {
            throw new PaymentError('invalid_callback');
        }
        $fields = CallbackFields::read($encoded, ['authority', 'order_id', 'status_code']);
        if (!in_array($fields['status_code'] ?? '', ['100', '201'], true)) {
            return null;
        }
        $order = $fields['order_id'] ?? '';
        if (!preg_match('/\A[A-Za-z0-9_-]{1,50}\z/D', $order)) {
            throw new PaymentError('invalid_callback');
        }
        return ['authority' => self::authority($fields['authority'] ?? null), 'order' => $order];
    }

    /** @return array{environment: Environment, authority: string, reference: string, amount: Money} */
    public function verify(Money $money, string $storedAuthority, string $returnedAuthority): array
    {
        $authority = $this->authority($storedAuthority);
        if (!hash_equals($authority, $this->authority($returnedAuthority))) {
            throw new PaymentError('reference_mismatch');
        }
        $rials = $this->rials($money);
        $response = $this->transport->post($this->host . '/v2/verifications', [
            'authority' => $authority,
            'amount' => $rials,
        ], $this->headers());
        $receipt = $this->requireData($response, 'verification');
        if (($receipt['authority'] ?? null) !== $authority) {
            throw new PaymentError('reference_mismatch');
        }
        if (($receipt['amount'] ?? null) !== $rials) {
            throw new PaymentError('amount_mismatch');
        }
        $reference = $receipt['ref_id'] ?? null;
        if (!is_string($reference) || !preg_match('/\A[0-9]{1,32}\z/D', $reference) || trim($reference, '0') === '') {
            throw new PaymentError('unbound_receipt');
        }
        return ['environment' => $this->environment, 'authority' => $authority, 'reference' => $reference, 'amount' => $money];
    }

    private function rials(Money $money): int
    {
        if (PHP_INT_SIZE < 8) {
            throw new PaymentError('unsupported_integer_width');
        }
        $amount = $money->integerRials($this->environment === Environment::SANDBOX ? self::SANDBOX_MAX_AMOUNT_IRR : self::PRODUCTION_MAX_AMOUNT_IRR);
        if ($amount < self::MIN_AMOUNT_IRR) {
            throw new PaymentError('provider_amount_limit');
        }
        return $amount;
    }

    /** @return array{Authorization: string} */
    private function headers(): array
    {
        return ['Authorization' => 'Bearer ' . $this->token];
    }

    private static function host(Environment $environment): string
    {
        return $environment === Environment::PRODUCTION ? self::PRODUCTION : self::SANDBOX;
    }

    private static function authority(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/\A[A-Za-z0-9]{1,64}\z/D', $value)) {
            throw new PaymentError('invalid_authority');
        }
        return $value;
    }

    /** @return array<string, mixed> */
    private function requireData(JsonResponse $response, string $field): array
    {
        $body = $response->body;
        $data = $body['data'] ?? null;
        if ($response->status !== 200 || ($body['success'] ?? null) !== true || ($body['status_code'] ?? null) !== 200
            || !is_array($data) || !is_array($data[$field] ?? null)) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        return $data[$field];
    }
}
