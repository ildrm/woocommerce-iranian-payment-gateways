<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\NextPay;

use IranPaymentGateways\Contracts\FormTransport;
use IranPaymentGateways\Domain\CallbackFields;
use IranPaymentGateways\Domain\CallbackUrl;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;

final class NextPay
{
    private const API = 'https://nextpay.org/nx/gateway/';
    private const UUID = '/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/iD';

    public function __construct(
        private readonly FormTransport $transport,
        #[\SensitiveParameter] private readonly string $apiKey,
    ) {
        if (!preg_match(self::UUID, $apiKey)) {
            throw new PaymentError('invalid_credentials');
        }
    }

    /** @return list<string> */
    public static function endpoints(): array
    {
        return [self::API . 'token', self::API . 'verify'];
    }

    /** @return array{authority: string, redirect: string} */
    public function request(Money $money, string $order, string $callback): array
    {
        $this->order($order);
        CallbackUrl::requireHttps($callback);
        $response = $this->transport->postForm(self::API . 'token', [
            'api_key' => $this->apiKey,
            'amount' => $money->integerTomans(PHP_INT_MAX),
            'order_id' => $order,
            'callback_uri' => $callback,
            'currency' => 'IRT',
        ]);
        if ($response->status !== 200 || ($response->body['code'] ?? null) !== -1) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        $authority = $this->authority($response->body['trans_id'] ?? null);
        return ['authority' => $authority, 'redirect' => self::API . 'payment/' . $authority];
    }

    /** @return array{authority: string, order: string, amount: string} */
    public function callback(string $method, string $query): array
    {
        if ($method !== 'GET') {
            throw new PaymentError('invalid_callback');
        }
        $fields = CallbackFields::read($query, ['trans_id', 'order_id', 'amount']);
        $amount = $fields['amount'] ?? '';
        if (!preg_match('/\A[1-9][0-9]{0,18}\z/D', $amount)) {
            throw new PaymentError('invalid_callback');
        }
        return [
            'authority' => $this->authority($fields['trans_id'] ?? null),
            'order' => $this->order($fields['order_id'] ?? ''),
            'amount' => $amount,
        ];
    }

    public function verify(Money $money, string $storedAuthority, string $order, string $callbackQuery): string
    {
        $callback = $this->callback('GET', $callbackQuery);
        $authority = $this->authority($storedAuthority);
        $amount = $money->integerTomans(PHP_INT_MAX);
        if (!hash_equals($authority, $callback['authority']) || $this->order($order) !== $callback['order']
            || (string) $amount !== $callback['amount']) {
            throw new PaymentError('reference_mismatch');
        }
        $response = $this->transport->postForm(self::API . 'verify', [
            'api_key' => $this->apiKey,
            'trans_id' => $authority,
            'amount' => $amount,
            'currency' => 'IRT',
        ]);
        if ($response->status !== 200 || ($response->body['code'] ?? null) !== 0) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        if (($response->body['amount'] ?? null) !== $amount || ($response->body['order_id'] ?? null) !== $order) {
            throw new PaymentError('receipt_mismatch');
        }
        $reference = $response->body['Shaparak_Ref_Id'] ?? null;
        if (!is_string($reference) || !preg_match('/\A[0-9]{1,32}\z/D', $reference) || trim($reference, '0') === '') {
            throw new PaymentError('unbound_receipt');
        }
        return $reference;
    }

    private function authority(mixed $value): string
    {
        if (!is_string($value) || !preg_match(self::UUID, $value)) {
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
