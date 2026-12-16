<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\Zibal;

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Domain\CallbackFields;
use IranPaymentGateways\Domain\CallbackUrl;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;

final class Zibal
{
    private const HOST = 'https://gateway.zibal.ir';

    public function __construct(
        private readonly JsonTransport $transport,
        #[\SensitiveParameter] private readonly string $merchant,
    ) {
        if (!preg_match('/\A[A-Za-z0-9_-]{8,128}\z/D', $merchant)) {
            throw new PaymentError('invalid_credentials');
        }
    }

    /** @return list<string> */
    public static function endpoints(): array
    {
        return [self::HOST . '/v1/request', self::HOST . '/v1/verify'];
    }

    /** @return array{authority: string, redirect: string} */
    public function request(Money $money, string $attempt, string $callback): array
    {
        $rials = $money->integerRials(PHP_INT_MAX);
        if ($rials <= 1000) {
            throw new PaymentError('provider_amount_limit');
        }
        if (!preg_match('/\A[A-Za-z0-9_-]{1,50}\z/D', $attempt)) {
            throw new PaymentError('invalid_request_reference');
        }
        CallbackUrl::requireHttps($callback);
        $reply = $this->transport->post(self::HOST . '/v1/request', [
            'merchant' => $this->merchant,
            'amount' => $rials,
            'callbackUrl' => $callback,
            'orderId' => $attempt,
        ]);
        if ($reply->status !== 200 || ($reply->body['result'] ?? null) !== 100) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        $authority = $this->number($reply->body['trackId'] ?? null, 'invalid_authority');
        return ['authority' => $authority, 'redirect' => self::HOST . '/start/' . $authority];
    }

    public function callback(string $method, string $query): ?string
    {
        if ($method !== 'GET') {
            throw new PaymentError('invalid_callback');
        }
        $fields = CallbackFields::read($query, ['success', 'trackId']);
        if (($fields['success'] ?? '') !== '1') {
            return null;
        }
        return $this->number($fields['trackId'] ?? null, 'invalid_authority');
    }

    public function verify(Money $money, string $storedAuthority, string $returnedAuthority): string
    {
        $authority = $this->number($storedAuthority, 'invalid_authority');
        if (!hash_equals($authority, $returnedAuthority)) {
            throw new PaymentError('reference_mismatch');
        }
        $rials = $money->integerRials(PHP_INT_MAX);
        $reply = $this->transport->post(self::HOST . '/v1/verify', [
            'merchant' => $this->merchant,
            'trackId' => $authority,
        ]);
        if ($reply->status !== 200 || ($reply->body['result'] ?? null) !== 100 || ($reply->body['status'] ?? null) !== 1) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        if (($reply->body['amount'] ?? null) !== $rials) {
            throw new PaymentError('amount_mismatch');
        }
        if (array_key_exists('trackId', $reply->body) && $this->number($reply->body['trackId'], 'invalid_authority') !== $authority) {
            throw new PaymentError('reference_mismatch');
        }
        return $this->number($reply->body['refNumber'] ?? null, 'unbound_receipt');
    }

    private function number(mixed $value, string $reason): string
    {
        if ((!is_string($value) && !is_int($value)) || !preg_match('/\A[1-9][0-9]{0,31}\z/D', (string) $value)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Only fixed internal diagnostic keys are passed.
            throw new PaymentError($reason);
        }
        return (string) $value;
    }
}
