<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\PanaPal;

use IranPaymentGateways\Contracts\FormTransport;
use IranPaymentGateways\Domain\CallbackFields;
use IranPaymentGateways\Domain\CallbackUrl;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;

final class PanaPal
{
    private const HOST = 'https://paanapardakht.com';
    private const API = self::HOST . '/webservice/rest/';

    public function __construct(
        private readonly FormTransport $transport,
        #[\SensitiveParameter] private readonly string $merchant,
    ) {
        if (!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D', $merchant)) {
            throw new PaymentError('invalid_credentials');
        }
    }

    /** @return list<string> */
    public static function endpoints(): array
    {
        return [self::API . 'PaymentRequest', self::API . 'PaymentVerification'];
    }

    /** @return array{authority: string, redirect: string} */
    public function request(Money $money, int $invoice, string $callback): array
    {
        if ($invoice < 1) {
            throw new PaymentError('invalid_request_reference');
        }
        CallbackUrl::requireHttps($callback);
        $reply = $this->transport->postForm(self::API . 'PaymentRequest', [
            'MerchantID' => $this->merchant,
            'Amount' => $money->integerTomans(PHP_INT_MAX),
            'InvoiceID' => $invoice,
            'CallbackURL' => $callback,
        ]);
        if ($reply->status !== 200 || ($reply->body['Status'] ?? null) !== 100) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        $url = $reply->body['PaymentUrl'] ?? null;
        if (!is_string($url) || !preg_match('~\Ahttps://paanapardakht\.com/startPay/([A-Za-z0-9_-]{1,128})\z~D', $url, $parts)) {
            throw new PaymentError('unapproved_redirect');
        }
        if (array_key_exists('Authority', $reply->body) && $reply->body['Authority'] !== $parts[1]) {
            throw new PaymentError('reference_mismatch');
        }
        return ['authority' => $parts[1], 'redirect' => $url];
    }

    public function callback(string $method, string $body): ?string
    {
        if ($method !== 'POST') {
            throw new PaymentError('invalid_callback');
        }
        $fields = CallbackFields::read($body, ['PaymentStatus', 'Authority']);
        return ($fields['PaymentStatus'] ?? '') === 'OK' ? $this->authority($fields['Authority'] ?? '') : null;
    }

    public function verify(Money $money, string $storedAuthority, string $returnedAuthority): string
    {
        $authority = $this->authority($storedAuthority);
        if (!hash_equals($authority, $returnedAuthority)) {
            throw new PaymentError('reference_mismatch');
        }
        $amount = $money->integerTomans(PHP_INT_MAX);
        $reply = $this->transport->postForm(self::API . 'PaymentVerification', [
            'MerchantID' => $this->merchant,
            'Authority' => $authority,
            'Amount' => $amount,
        ]);
        if ($reply->status !== 200 || ($reply->body['Status'] ?? null) !== 100) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        if (($reply->body['Amount'] ?? null) !== $amount) {
            throw new PaymentError('amount_mismatch');
        }
        $reference = $reply->body['RefID'] ?? null;
        if (!is_string($reference) || !preg_match('/\A[1-9][0-9]{0,31}\z/D', $reference)) {
            throw new PaymentError('unbound_receipt');
        }
        return $reference;
    }

    private function authority(string $value): string
    {
        if (!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D', $value)) {
            throw new PaymentError('invalid_authority');
        }
        return $value;
    }
}
