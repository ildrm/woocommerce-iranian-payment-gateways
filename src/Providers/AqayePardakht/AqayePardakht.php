<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\AqayePardakht;

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Domain\CallbackFields;
use IranPaymentGateways\Domain\CallbackUrl;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;

final class AqayePardakht
{
    private const HOST = 'https://panel.aqayepardakht.ir';
    public const API_VERSION = 'v2';
    public const MIN_AMOUNT_IRR = 10000;
    public const MAX_AMOUNT_IRR = 4000000000;

    public function __construct(
        private readonly JsonTransport $transport,
        private readonly Environment $environment,
        #[\SensitiveParameter] private readonly string $pin,
    ) {
        if (!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D', $pin)
            || ($environment === Environment::SANDBOX) !== ($pin === 'sandbox')) {
            throw new PaymentError('invalid_credentials');
        }
    }

    /** @return list<string> */
    public static function endpoints(): array
    {
        return [self::HOST . '/api/v2/create', self::HOST . '/api/v2/verify'];
    }

    /** @return array{authority: string, redirect: string} */
    public function request(Money $money, string $attempt, string $callback): array
    {
        CallbackUrl::requireHttps($callback);
        if (!preg_match('/\A[A-Za-z0-9_-]{1,50}\z/D', $attempt)) {
            throw new PaymentError('invalid_request_reference');
        }
        $response = $this->transport->post(self::HOST . '/api/v2/create', [
            'pin' => $this->pin,
            'amount' => $this->tomans($money),
            'callback' => $callback,
            'invoice_id' => $attempt,
            'callback_method' => 'GET',
        ]);
        if ($response->status !== 200 || ($response->body['status'] ?? null) !== 'success') {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        $authority = $this->authority($response->body['transid'] ?? null);
        $prefix = $this->environment === Environment::SANDBOX ? '/startpay/sandbox/' : '/startpay/';
        return ['authority' => $authority, 'redirect' => self::HOST . $prefix . $authority];
    }

    /** @return array{authority: string, order: string}|null */
    public function callback(string $method, string $query): ?array
    {
        if (!in_array($method, ['GET', 'POST'], true)) {
            throw new PaymentError('invalid_callback');
        }
        $fields = CallbackFields::read($query, ['transid', 'invoice_id', 'status']);
        if (($fields['status'] ?? '') !== '1') {
            return null;
        }
        $order = $fields['invoice_id'] ?? '';
        if (!preg_match('/\A[A-Za-z0-9_-]{1,50}\z/D', $order)) {
            throw new PaymentError('invalid_callback');
        }
        return ['authority' => $this->authority($fields['transid'] ?? null), 'order' => $order];
    }

    public function verify(Money $money, string $storedAuthority, string $returnedAuthority): string
    {
        $authority = $this->authority($storedAuthority);
        if (!hash_equals($authority, $returnedAuthority)) {
            throw new PaymentError('reference_mismatch');
        }
        $response = $this->transport->post(self::HOST . '/api/v2/verify', [
            'pin' => $this->pin,
            'amount' => $this->tomans($money),
            'transid' => $authority,
        ]);
        if ($response->status !== 200 || ($response->body['status'] ?? null) !== 'success'
            || ($response->body['code'] ?? null) !== '1') {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        // Verify binds the original amount and transid. The hosted tracking number is not echoed.
        return $authority;
    }

    private function tomans(Money $money): int
    {
        $amount = $money->integerTomans(400000000);
        if ($amount < 1000) {
            throw new PaymentError('provider_amount_limit');
        }
        return $amount;
    }

    private function authority(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D', $value)) {
            throw new PaymentError('invalid_authority');
        }
        return $value;
    }
}
