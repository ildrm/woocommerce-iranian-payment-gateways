<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\TabaPay;

use IranPaymentGateways\Contracts\MultipartTransport;
use IranPaymentGateways\Domain\CallbackFields;
use IranPaymentGateways\Domain\CallbackUrl;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\JsonResponse;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;

final class TabaPay
{
    private const HOST = 'https://api.tabapay.ir';
    private const UUID = '/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/iD';

    public function __construct(
        private readonly MultipartTransport $transport,
        private readonly Environment $environment,
        #[\SensitiveParameter] private readonly string $merchant,
    ) {
        if (!preg_match(self::UUID, $merchant)) {
            throw new PaymentError('invalid_credentials');
        }
    }

    /** @return list<string> */
    public static function endpoints(Environment $environment): array
    {
        $base = self::HOST . ($environment === Environment::SANDBOX ? '/v1/sandbox/' : '/v1/');
        return [$base . 'create', $base . 'verify'];
    }

    /** @return array{authority: string, redirect: string} */
    public function request(Money $money, string $callback): array
    {
        CallbackUrl::requireHttps($callback);
        if (strlen($callback) > 2048) {
            throw new PaymentError('invalid_callback_url');
        }
        $reply = $this->accepted($this->transport->postMultipart(self::endpoints($this->environment)[0], [
            'amount' => $this->rials($money),
            'callbackURL' => $callback,
        ], $this->headers()));
        $authority = $this->authority($reply['token'] ?? null);
        $path = $this->environment === Environment::SANDBOX ? '/sandbox/pay/' : '/pay/';
        $redirect = self::HOST . $path . $authority;
        if (($reply['url'] ?? null) !== $redirect) {
            throw new PaymentError('unapproved_redirect');
        }
        return ['authority' => $authority, 'redirect' => $redirect];
    }

    /** @return array{authority: string, amount: string}|null */
    public function callback(string $method, string $query): ?array
    {
        if ($method !== 'GET') {
            throw new PaymentError('invalid_callback');
        }
        $fields = CallbackFields::read($query, ['status', 'responseCode', 'token', 'amount']);
        if (($fields['status'] ?? '') !== 'success' || ($fields['responseCode'] ?? '') !== '1') {
            return null;
        }
        $amount = $fields['amount'] ?? '';
        if (!preg_match('/\A[1-9][0-9]{0,8}\z/D', $amount)) {
            throw new PaymentError('invalid_callback');
        }
        return ['authority' => $this->authority($fields['token'] ?? null), 'amount' => $amount];
    }

    public function verify(Money $money, string $storedAuthority, string $callbackQuery): string
    {
        $authority = $this->authority($storedAuthority);
        $amount = $this->rials($money);
        $returned = $this->callback('GET', $callbackQuery);
        if ($returned === null || !hash_equals($authority, $returned['authority']) || $returned['amount'] !== (string) $amount) {
            throw new PaymentError('reference_mismatch');
        }
        $reply = $this->accepted($this->transport->postMultipart(self::endpoints($this->environment)[1], [
            'token' => $authority,
            'amount' => $amount,
        ], $this->headers()));
        if (($reply['token'] ?? null) !== $authority || ($reply['amount'] ?? null) !== $amount) {
            throw new PaymentError('receipt_mismatch');
        }
        $reference = $reply['shaparakRefNumber'] ?? null;
        if (!is_string($reference) || !preg_match('/\A[0-9]{12}\z/D', $reference) || trim($reference, '0') === '') {
            throw new PaymentError('unbound_receipt');
        }
        return $reference;
    }

    private function accepted(JsonResponse $response): array
    {
        if ($response->status !== 200 || ($response->body['status'] ?? null) !== 'success'
            || ($response->body['responseCode'] ?? null) !== 1) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        return $response->body;
    }

    private function authority(mixed $value): string
    {
        if (!is_string($value) || !preg_match(self::UUID, $value)) {
            throw new PaymentError('invalid_authority');
        }
        return $value;
    }

    private function rials(Money $money): int
    {
        $amount = $money->integerRials(500000000);
        if ($amount < 100000) {
            throw new PaymentError('provider_amount_limit');
        }
        return $amount;
    }

    /** @return array{Authorization: string} */
    private function headers(): array
    {
        return ['Authorization' => 'Bearer ' . $this->merchant];
    }
}
