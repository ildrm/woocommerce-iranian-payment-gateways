<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\Damavand;

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Domain\CallbackUrl;
use IranPaymentGateways\Domain\JsonResponse;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;

final class Damavand
{
    private const API = 'https://ecd.shaparak.ir/ipg_ecd/';

    public function __construct(
        private readonly JsonTransport $transport,
        private readonly string $terminal,
        #[\SensitiveParameter] private readonly string $key,
    ) {
        if (!preg_match('/\A[0-9]{1,20}\z/D', $terminal) || $key === '' || strlen($key) > 256) {
            throw new PaymentError('invalid_credentials');
        }
    }

    /** @return list<string> */
    public static function endpoints(): array
    {
        return [self::API . 'PayRequest', self::API . 'PayConfirmation'];
    }

    public function request(Money $money, string $attempt, \DateTimeImmutable $clock, string $callback): string
    {
        if (!preg_match('/\A[A-Za-z0-9]{1,40}\z/D', $attempt)) {
            throw new PaymentError('invalid_request_reference');
        }
        CallbackUrl::requireHttps($callback);
        $rials = $money->integerRials(PHP_INT_MAX);
        $date = $clock->format('Y/m/d');
        $time = $clock->format('H:i');
        // This legacy checksum is part of the v2 request contract. It does not authenticate callback data.
        $checksum = hash('sha1', $this->terminal . $attempt . $rials . $date . $time . $callback . $this->key);
        $response = $this->transport->post(self::API . 'PayRequest', [
            'TerminalNumber' => $this->terminal,
            'BuyID' => $attempt,
            'Amount' => $rials,
            'Date' => $date,
            'Time' => $time,
            'RedirectURL' => $callback,
            'Language' => 'fa',
            'CheckSum' => $checksum,
        ]);
        return $this->authority($this->accepted($response));
    }

    /** @return array{url: string, fields: array{Token: string}} */
    public function handoff(string $authority): array
    {
        return ['url' => self::API . 'PayStart', 'fields' => ['Token' => $this->authority($authority)]];
    }

    /** @param array<string, mixed> $callback Decoded provider POST. Fields only correlate the stored attempt. */
    public function confirm(Money $money, string $storedAuthority, string $storedOrder, array $callback): string
    {
        $authority = $this->authority($storedAuthority);
        if (($callback['State'] ?? null) !== '1' || ($callback['Token'] ?? null) !== $authority
            || ($callback['BuyID'] ?? null) !== $storedOrder || ($callback['Amount'] ?? null) !== $money->rials) {
            throw new PaymentError('reference_mismatch');
        }
        $result = $this->accepted($this->transport->post(self::API . 'PayConfirmation', ['Token' => $authority]));
        if ($result !== $storedOrder) {
            throw new PaymentError('receipt_mismatch');
        }
        // PayConfirmation echoes the authenticated purchase ID. The browser's bank reference is untrusted.
        return $result;
    }

    private function accepted(JsonResponse $response): string
    {
        $value = $response->body['Res'] ?? null;
        if ($response->status !== 200 || ($response->body['State'] ?? null) !== 1 || !is_string($value) || $value === ''
            || ($response->body['ErrorCode'] ?? null) !== '') {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        return $value;
    }

    private function authority(string $value): string
    {
        if (!preg_match('/\A[A-Fa-f0-9]{32,64}\z/D', $value)) {
            throw new PaymentError('invalid_authority');
        }
        return $value;
    }
}
