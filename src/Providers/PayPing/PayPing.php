<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\PayPing;

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Domain\CallbackFields;
use IranPaymentGateways\Domain\CallbackUrl;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;

final class PayPing
{
    private const API = 'https://api.payping.ir/v3/pay';
    private const MAX_AMOUNT_IRT = 2147483647;

    public function __construct(
        private readonly JsonTransport $transport,
        #[\SensitiveParameter] private readonly string $token,
    ) {
        if (!preg_match('/\A[A-Za-z0-9._~+\/-]{1,4096}={0,2}\z/D', $token)) {
            throw new PaymentError('invalid_credentials');
        }
    }

    /** @return list<string> */
    public static function endpoints(): array
    {
        return [self::API, self::API . '/verify'];
    }

    /** @return array{authority: string, redirect: string} */
    public function request(Money $money, string $attempt, string $callback): array
    {
        CallbackUrl::requireHttps($callback);
        $amount = $money->integerTomans(self::MAX_AMOUNT_IRT);
        $response = $this->transport->post(self::API, [
            'amount' => $amount,
            'returnUrl' => $callback,
            'clientRefId' => $this->order($attempt),
        ], $this->headers());
        if ($response->status !== 200 || ($response->body['amount'] ?? null) !== $amount) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        $authority = $this->authority($response->body['paymentCode'] ?? null);
        return ['authority' => $authority, 'redirect' => self::API . '/start/' . $authority];
    }

    /** @return array{authority: string, order: string, amount: int, reference: int}|null */
    public function callback(string $method, string $body): ?array
    {
        if ($method !== 'POST') {
            throw new PaymentError('invalid_callback');
        }
        $fields = CallbackFields::read($body, ['status', 'data']);
        if (($fields['status'] ?? '') !== '1') {
            return null;
        }
        try {
            $data = json_decode($fields['data'] ?? '', true, 6, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new PaymentError('invalid_callback');
        }
        if (!is_array($data) || !is_string($data['clientRefId'] ?? null)
            || !is_int($data['amount'] ?? null) || !is_int($data['paymentRefId'] ?? null)
            || $data['amount'] < 1 || $data['paymentRefId'] < 1) {
            throw new PaymentError('invalid_callback');
        }
        return [
            'authority' => $this->authority($data['paymentCode'] ?? null),
            'order' => $this->order($data['clientRefId']),
            'amount' => $data['amount'],
            'reference' => $data['paymentRefId'],
        ];
    }

    public function verify(Money $money, string $storedAuthority, string $storedOrder, string $callbackBody): string
    {
        $authority = $this->authority($storedAuthority);
        $order = $this->order($storedOrder);
        $amount = $money->integerTomans(self::MAX_AMOUNT_IRT);
        $return = $this->callback('POST', $callbackBody);
        if ($return === null || !hash_equals($authority, $return['authority']) || $order !== $return['order'] || $amount !== $return['amount']) {
            throw new PaymentError('reference_mismatch');
        }
        $response = $this->transport->post(self::API . '/verify', [
            'amount' => $amount,
            'paymentCode' => $authority,
            'paymentRefId' => $return['reference'],
        ], $this->headers());
        if ($response->status !== 200) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        $receipt = $response->body;
        if (($receipt['amount'] ?? null) !== $amount || ($receipt['clientRefId'] ?? null) !== $order
            || ($receipt['code'] ?? null) !== $authority || ($receipt['paymentRefId'] ?? null) !== $return['reference']) {
            throw new PaymentError('receipt_mismatch');
        }
        return (string) $return['reference'];
    }

    /** @return array{Authorization: string} */
    private function headers(): array
    {
        return ['Authorization' => 'Bearer ' . $this->token];
    }

    private function authority(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D', $value)) {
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
