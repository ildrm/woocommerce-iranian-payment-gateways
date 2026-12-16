<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\IDPay;

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Domain\CallbackFields;
use IranPaymentGateways\Domain\CallbackUrl;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;

final class IDPay
{
    private const API = 'https://api.idpay.ir/v1.1/payment';

    public function __construct(
        private readonly JsonTransport $transport,
        private readonly Environment $environment,
        #[\SensitiveParameter] private readonly string $apiKey,
    ) {
        if (!preg_match('/\A[A-Za-z0-9._~-]{1,256}\z/D', $apiKey)) {
            throw new PaymentError('invalid_credentials');
        }
    }

    /** @return list<string> */
    public static function endpoints(): array
    {
        return [self::API, self::API . '/verify'];
    }

    /** @return array{authority: string, redirect: string} */
    public function request(Money $money, string $order, string $callback): array
    {
        CallbackUrl::requireHttps($callback);
        $response = $this->transport->post(self::API, [
            'order_id' => $this->order($order),
            'amount' => $money->integerRials(PHP_INT_MAX),
            'callback' => $callback,
        ], $this->headers());
        if ($response->status !== 201) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        $authority = $this->authority($response->body['id'] ?? null);
        $path = $this->environment === Environment::SANDBOX ? '/p/ws-sandbox/' : '/p/ws/';
        $redirect = 'https://idpay.ir' . $path . $authority;
        if (($response->body['link'] ?? null) !== $redirect) {
            throw new PaymentError('unapproved_redirect');
        }
        return ['authority' => $authority, 'redirect' => $redirect];
    }

    /** @return array{authority: string, order: string}|null */
    public function callback(string $method, string $fields): ?array
    {
        if (!in_array($method, ['GET', 'POST'], true)) {
            throw new PaymentError('invalid_callback');
        }
        $data = CallbackFields::read($fields, ['id', 'order_id', 'status']);
        if (($data['status'] ?? '') !== '10') {
            return null;
        }
        return [
            'authority' => $this->authority($data['id'] ?? null),
            'order' => $this->order($data['order_id'] ?? ''),
        ];
    }

    public function verify(Money $money, string $storedAuthority, string $storedOrder, string $returnedAuthority, string $returnedOrder): string
    {
        $authority = $this->authority($storedAuthority);
        $order = $this->order($storedOrder);
        if (!hash_equals($authority, $returnedAuthority) || !hash_equals($order, $returnedOrder)) {
            throw new PaymentError('reference_mismatch');
        }
        $amount = $money->integerRials(PHP_INT_MAX);
        $response = $this->transport->post(self::API . '/verify', ['id' => $authority, 'order_id' => $order], $this->headers());
        $receipt = $response->body;
        if ($response->status !== 200 || !in_array($receipt['status'] ?? null, [100, 101], true)) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        if (($receipt['id'] ?? null) !== $authority || ($receipt['order_id'] ?? null) !== $order
            || !in_array($receipt['amount'] ?? null, [$amount, (string) $amount], true)) {
            throw new PaymentError('receipt_mismatch');
        }

        $reference = $receipt['track_id'] ?? null;
        if ((!is_string($reference) && !is_int($reference))
            || !preg_match('/\A[1-9][0-9]{0,31}\z/D', (string) $reference)) {
            throw new PaymentError('unbound_receipt');
        }
        return (string) $reference;
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return [
            'X-API-KEY' => $this->apiKey,
            'X-SANDBOX' => $this->environment === Environment::SANDBOX ? 'true' : 'false',
        ];
    }

    private function authority(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/\A[0-9a-f]{32}\z/D', $value)) {
            throw new PaymentError('invalid_authority');
        }
        return $value;
    }

    private function order(string $value): string
    {
        if (!preg_match('/\A[A-Za-z0-9_-]{1,50}\z/D', $value)) {
            throw new PaymentError('invalid_request_reference');
        }
        return $value;
    }
}
